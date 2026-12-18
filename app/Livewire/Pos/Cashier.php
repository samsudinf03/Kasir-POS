<?php

namespace App\Livewire\Pos;

use App\Enums\PaymentMethod;
use App\Models\Category;
use App\Models\Product;
use App\Models\StoreSetting;
use App\Services\TransactionService;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.pos')]
#[Title('Kasir Point of Sale')]
class Cashier extends Component
{
    public string $search = '';

    public string $categoryId = '';

    public string $barcodeInput = '';

    public ?int $lastTransactionId = null;

    public ?string $lastInvoiceNumber = null;

    public int $lastChangeAmount = 0;

    public bool $showSuccessModal = false;

    /**
     * Cari produk berdasarkan barcode untuk scanner USB / input manual.
     */
    public function scanBarcode(): void
    {
        $code = trim($this->barcodeInput);
        $this->barcodeInput = '';

        if ($code === '') {
            return;
        }

        $product = Product::query()
            ->where('is_active', true)
            ->where(function ($q) use ($code) {
                $q->where('barcode', $code)->orWhere('sku', $code);
            })
            ->first();

        if (! $product) {
            $this->dispatch('notify', message: "Barcode \"{$code}\" tidak ditemukan.", type: 'error');

            return;
        }

        if ($product->stock <= 0) {
            $this->dispatch('notify', message: "Stok produk \"{$product->name}\" habis.", type: 'error');

            return;
        }

        $this->dispatch('pos-add-product', product: [
            'id' => $product->id,
            'name' => $product->name,
            'sku' => $product->sku,
            'price' => $product->selling_price,
            'stock' => $product->stock,
            'unit' => $product->unit,
        ]);
    }

    /**
     * Proses checkout transaksi dari keranjang kasir.
     *
     * @param  array<int, array{product_id: int, quantity: int}>  $items
     */
    public function processCheckout(
        array $items,
        int $discount,
        int $paidAmount,
        string $paymentMethod,
        string $checkoutToken,
        TransactionService $transactionService
    ): void {
        try {
            $method = PaymentMethod::tryFrom($paymentMethod) ?? PaymentMethod::CASH;
            $setting = StoreSetting::current();

            // Hitung subtotal sementara dari DB untuk kalkulasi pajak jika pajak diaktifkan
            $tax = 0;
            if ($setting->tax_enabled && $setting->tax_percentage > 0 && ! empty($items)) {
                $productIds = collect($items)->pluck('product_id')->unique()->all();
                $prices = Product::query()->whereIn('id', $productIds)->pluck('selling_price', 'id');
                $rawSubtotal = 0;
                foreach ($items as $item) {
                    $pid = (int) ($item['product_id'] ?? 0);
                    $qty = (int) ($item['quantity'] ?? 0);
                    $rawSubtotal += ((int) ($prices[$pid] ?? 0)) * $qty;
                }
                $taxableBase = max(0, $rawSubtotal - max(0, $discount));
                $tax = (int) round($taxableBase * ($setting->tax_percentage / 100));
            }

            $transaction = $transactionService->checkout(
                userId: (int) auth()->id(),
                items: $items,
                discount: $discount,
                tax: $tax,
                paidAmount: $paidAmount,
                paymentMethod: $method,
                checkoutToken: $checkoutToken ?: (string) Str::uuid(),
            );

            $this->lastTransactionId = $transaction->id;
            $this->lastInvoiceNumber = $transaction->invoice_number;
            $this->lastChangeAmount = $transaction->change_amount;
            $this->showSuccessModal = true;

            $this->dispatch('pos-checkout-success');
            $this->dispatch('notify', message: "Transaksi {$transaction->invoice_number} berhasil disimpan!", type: 'success');
        } catch (InvalidArgumentException $e) {
            $this->dispatch('notify', message: $e->getMessage(), type: 'error');
        } catch (\Throwable $e) {
            report($e);
            $this->dispatch('notify', message: 'Terjadi kesalahan saat memproses transaksi. Silakan coba lagi.', type: 'error');
        }
    }

    public function closeSuccessModal(): void
    {
        $this->showSuccessModal = false;
    }

    public function render()
    {
        $setting = StoreSetting::current();

        $products = Product::query()
            ->with('category')
            ->where('is_active', true)
            ->when($this->search !== '', function ($query) {
                $term = '%'.trim($this->search).'%';
                $query->where(function ($sub) use ($term) {
                    $sub->where('name', 'like', $term)
                        ->orWhere('sku', 'like', $term)
                        ->orWhere('barcode', 'like', $term);
                });
            })
            ->when($this->categoryId !== '', fn ($q) => $q->where('category_id', $this->categoryId))
            ->orderBy('name')
            ->limit(60)
            ->get();

        return view('livewire.pos.cashier', [
            'products' => $products,
            'categories' => Category::query()->orderBy('name')->get(),
            'taxEnabled' => $setting->tax_enabled,
            'taxPercentage' => $setting->tax_percentage,
            'paperSize' => $setting->receipt_paper_size,
        ]);
    }
}
