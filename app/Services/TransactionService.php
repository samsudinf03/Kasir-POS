<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Enums\StockMovementType;
use App\Enums\TransactionStatus;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class TransactionService
{
    /**
     * Proses checkout transaksi kasir secara atomik dengan row-level locking dan idempotency.
     *
     * @param  array<int, array{product_id: int, quantity: int}>  $items
     */
    public function checkout(
        int $userId,
        array $items,
        int $discount,
        int $tax,
        int $paidAmount,
        PaymentMethod $paymentMethod,
        ?string $checkoutToken = null,
    ): Transaction {
        if (empty($items)) {
            throw new InvalidArgumentException('Keranjang belanja tidak boleh kosong.');
        }

        if ($discount < 0) {
            throw new InvalidArgumentException('Diskon tidak boleh bernilai negatif.');
        }

        if ($tax < 0) {
            throw new InvalidArgumentException('Pajak tidak boleh bernilai negatif.');
        }

        $normalizedItems = [];
        foreach ($items as $item) {
            $productId = (int) ($item['product_id'] ?? 0);
            $quantity = (int) ($item['quantity'] ?? 0);

            if ($productId <= 0 || $quantity <= 0) {
                throw new InvalidArgumentException('Kuantitas produk harus lebih dari 0.');
            }

            if (isset($normalizedItems[$productId])) {
                $normalizedItems[$productId] += $quantity;
            } else {
                $normalizedItems[$productId] = $quantity;
            }
        }

        $token = $checkoutToken ? trim($checkoutToken) : null;
        if ($token !== null && $token !== '') {
            $existing = Transaction::query()
                ->where('checkout_token', $token)
                ->with(['details', 'user'])
                ->first();

            if ($existing) {
                return $existing;
            }
        } else {
            $token = (string) Str::uuid();
        }

        return DB::transaction(function () use (
            $userId,
            $normalizedItems,
            $discount,
            $tax,
            $paidAmount,
            $paymentMethod,
            $token
        ): Transaction {
            // Cek ulang idempotency di dalam transaksi untuk mencegah race condition double-click
            $existing = Transaction::query()
                ->where('checkout_token', $token)
                ->with(['details', 'user'])
                ->first();

            if ($existing) {
                return $existing;
            }

            $productIds = array_keys($normalizedItems);
            sort($productIds);

            // Kunci baris produk secara berurutan untuk mencegah deadlock dan race condition stok
            $products = Product::query()
                ->whereIn('id', $productIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $subtotal = 0;
            $preparedDetails = [];

            foreach ($normalizedItems as $productId => $quantity) {
                /** @var Product|null $product */
                $product = $products->get($productId);

                if (! $product) {
                    throw new InvalidArgumentException("Produk dengan ID {$productId} tidak ditemukan.");
                }

                if (! $product->is_active) {
                    throw new InvalidArgumentException("Produk \"{$product->name}\" sedang dinonaktifkan.");
                }

                if ($product->stock < $quantity) {
                    throw new InvalidArgumentException(
                        "Stok produk \"{$product->name}\" tidak mencukupi (tersedia {$product->stock}, diminta {$quantity})."
                    );
                }

                $lineSubtotal = $product->selling_price * $quantity;
                $subtotal += $lineSubtotal;

                $preparedDetails[] = [
                    'product' => $product,
                    'quantity' => $quantity,
                    'line_subtotal' => $lineSubtotal,
                ];
            }

            if ($discount > $subtotal) {
                throw new InvalidArgumentException('Diskon tidak boleh melebihi subtotal belanja.');
            }

            $grandTotal = $subtotal - $discount + $tax;

            if ($paidAmount < $grandTotal) {
                throw new InvalidArgumentException('Nominal pembayaran kurang dari total tagihan.');
            }

            $changeAmount = $paidAmount - $grandTotal;
            $invoiceNumber = $this->generateUniqueInvoiceNumber();

            $transaction = Transaction::query()->create([
                'invoice_number' => $invoiceNumber,
                'checkout_token' => $token,
                'user_id' => $userId,
                'subtotal' => $subtotal,
                'total_amount' => $subtotal,
                'discount' => $discount,
                'tax' => $tax,
                'grand_total' => $grandTotal,
                'paid_amount' => $paidAmount,
                'change_amount' => $changeAmount,
                'payment_method' => $paymentMethod,
                'status' => TransactionStatus::COMPLETED,
                'transaction_date' => now(),
            ]);

            foreach ($preparedDetails as $detail) {
                /** @var Product $product */
                $product = $detail['product'];
                $quantity = $detail['quantity'];
                $stockBefore = $product->stock;
                $stockAfter = $stockBefore - $quantity;

                TransactionDetail::query()->create([
                    'transaction_id' => $transaction->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'sku' => $product->sku,
                    'quantity' => $quantity,
                    'purchase_price' => $product->purchase_price,
                    'price_at_sale' => $product->selling_price,
                    'subtotal' => $detail['line_subtotal'],
                ]);

                $product->update(['stock' => $stockAfter]);

                StockMovement::query()->create([
                    'product_id' => $product->id,
                    'user_id' => $userId,
                    'transaction_id' => $transaction->id,
                    'type' => StockMovementType::OUT,
                    'quantity' => $quantity,
                    'stock_before' => $stockBefore,
                    'stock_after' => $stockAfter,
                    'description' => "Penjualan {$invoiceNumber}",
                ]);
            }

            return $transaction->load(['details', 'user']);
        });
    }

    /**
     * Batalkan transaksi yang sudah selesai dan kembalikan stok melalui stock movement.
     */
    public function cancelTransaction(int $transactionId, int $cancelledByUserId, string $reason): Transaction
    {
        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            throw new InvalidArgumentException('Alasan pembatalan wajib diisi.');
        }

        return DB::transaction(function () use ($transactionId, $cancelledByUserId, $trimmedReason): Transaction {
            /** @var Transaction $transaction */
            $transaction = Transaction::query()
                ->whereKey($transactionId)
                ->lockForUpdate()
                ->with('details')
                ->firstOrFail();

            if ($transaction->status === TransactionStatus::CANCELLED) {
                throw new InvalidArgumentException('Transaksi ini sudah dibatalkan sebelumnya.');
            }

            $productIds = $transaction->details
                ->pluck('product_id')
                ->filter()
                ->unique()
                ->sort()
                ->values()
                ->all();

            $products = Product::withTrashed()
                ->whereIn('id', $productIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($transaction->details as $detail) {
                if (! $detail->product_id) {
                    continue;
                }

                /** @var Product|null $product */
                $product = $products->get($detail->product_id);
                if (! $product) {
                    continue;
                }

                $stockBefore = $product->stock;
                $stockAfter = $stockBefore + $detail->quantity;
                $product->update(['stock' => $stockAfter]);

                StockMovement::query()->create([
                    'product_id' => $product->id,
                    'user_id' => $cancelledByUserId,
                    'transaction_id' => $transaction->id,
                    'type' => StockMovementType::RETURN,
                    'quantity' => $detail->quantity,
                    'stock_before' => $stockBefore,
                    'stock_after' => $stockAfter,
                    'description' => "Pembatalan {$transaction->invoice_number}: {$trimmedReason}",
                ]);
            }

            $transaction->update([
                'status' => TransactionStatus::CANCELLED,
                'cancelled_at' => now(),
                'cancelled_by' => $cancelledByUserId,
                'cancellation_reason' => $trimmedReason,
            ]);

            return $transaction->fresh(['details', 'user', 'cancelledBy']);
        });
    }

    /**
     * Hasilkan nomor invoice unik dengan format INV-YYYYMMDD-XXXXXX.
     */
    private function generateUniqueInvoiceNumber(): string
    {
        $prefix = 'INV-'.now()->format('Ymd').'-';

        do {
            $candidate = $prefix.strtoupper(Str::random(6));
        } while (Transaction::query()->where('invoice_number', $candidate)->exists());

        return $candidate;
    }
}
