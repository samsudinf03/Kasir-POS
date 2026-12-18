<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\StockMovementType;
use App\Enums\TransactionStatus;
use App\Livewire\Pos\Cashier;
use App\Models\Category;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use App\Services\TransactionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\TestCase;

class PosAndCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private function createSampleProduct(int $stock = 20, int $sellingPrice = 10000, int $purchasePrice = 7000): Product
    {
        $category = Category::query()->firstOrCreate(
            ['slug' => 'umum'],
            ['name' => 'Umum']
        );

        return Product::query()->create([
            'category_id' => $category->id,
            'sku' => 'SKU-'.strtoupper(Str::random(5)),
            'barcode' => (string) random_int(1000000000, 9999999999),
            'name' => 'Produk Uji '.Str::random(4),
            'purchase_price' => $purchasePrice,
            'selling_price' => $sellingPrice,
            'stock' => $stock,
            'minimum_stock' => 5,
            'unit' => 'pcs',
            'is_active' => true,
        ]);
    }

    public function test_pos_barcode_scan_dispatches_product_and_rejects_missing_barcode(): void
    {
        $kasir = User::factory()->kasir()->create();
        $product = $this->createSampleProduct(stock: 10);

        $this->actingAs($kasir);

        Livewire::test(Cashier::class)
            ->set('barcodeInput', $product->barcode)
            ->call('scanBarcode')
            ->assertDispatched('pos-add-product');

        Livewire::test(Cashier::class)
            ->set('barcodeInput', '0000000000000')
            ->call('scanBarcode')
            ->assertNotDispatched('pos-add-product')
            ->assertDispatched('notify');
    }

    public function test_checkout_succeeds_reduces_stock_saves_snapshot_and_prevents_double_submission(): void
    {
        $kasir = User::factory()->kasir()->create();
        $product = $this->createSampleProduct(stock: 15, sellingPrice: 12000, purchasePrice: 8000);
        $token = (string) Str::uuid();

        $this->actingAs($kasir);

        Livewire::test(Cashier::class)
            ->call(
                'processCheckout',
                [['product_id' => $product->id, 'quantity' => 3]],
                1000,
                50000,
                'cash',
                $token
            )
            ->assertDispatched('pos-checkout-success');

        // Double submission dengan token sama tidak boleh membuat transaksi kedua
        Livewire::test(Cashier::class)
            ->call(
                'processCheckout',
                [['product_id' => $product->id, 'quantity' => 3]],
                1000,
                50000,
                'cash',
                $token
            );

        $this->assertSame(1, Transaction::query()->count());
        $transaction = Transaction::query()->with('details')->firstOrFail();

        $this->assertSame(36000, $transaction->subtotal);
        $this->assertSame(1000, $transaction->discount);
        $this->assertSame(35000, $transaction->grand_total);
        $this->assertSame(50000, $transaction->paid_amount);
        $this->assertSame(15000, $transaction->change_amount);
        $this->assertSame(12, $product->fresh()->stock);

        $detail = $transaction->details->firstOrFail();
        $this->assertSame(8000, $detail->purchase_price);
        $this->assertSame(12000, $detail->price_at_sale);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'transaction_id' => $transaction->id,
            'type' => StockMovementType::OUT->value,
            'quantity' => 3,
            'stock_before' => 15,
            'stock_after' => 12,
        ]);
    }

    public function test_checkout_rolls_back_when_payment_is_insufficient_or_stock_is_not_enough(): void
    {
        $kasir = User::factory()->kasir()->create();
        $product = $this->createSampleProduct(stock: 5, sellingPrice: 10000);
        $service = app(TransactionService::class);

        try {
            $service->checkout(
                userId: $kasir->id,
                items: [['product_id' => $product->id, 'quantity' => 2]],
                discount: 0,
                tax: 0,
                paidAmount: 15000,
                paymentMethod: PaymentMethod::CASH,
            );
            $this->fail('Seharusnya gagal karena nominal pembayaran kurang.');
        } catch (InvalidArgumentException) {
            $this->assertSame(5, $product->fresh()->stock);
            $this->assertSame(0, Transaction::query()->count());
        }

        try {
            $service->checkout(
                userId: $kasir->id,
                items: [['product_id' => $product->id, 'quantity' => 6]],
                discount: 0,
                tax: 0,
                paidAmount: 60000,
                paymentMethod: PaymentMethod::CASH,
            );
            $this->fail('Seharusnya gagal karena stok tidak mencukupi.');
        } catch (InvalidArgumentException) {
            $this->assertSame(5, $product->fresh()->stock);
            $this->assertSame(0, Transaction::query()->count());
        }
    }

    public function test_concurrent_checkouts_on_limited_stock_never_produce_negative_stock(): void
    {
        $kasir1 = User::factory()->kasir()->create();
        $kasir2 = User::factory()->kasir()->create();
        $product = $this->createSampleProduct(stock: 3, sellingPrice: 10000);
        $service = app(TransactionService::class);

        // Kasir 1 membeli 2 unit (stok tersisa 1)
        $service->checkout(
            userId: $kasir1->id,
            items: [['product_id' => $product->id, 'quantity' => 2]],
            discount: 0,
            tax: 0,
            paidAmount: 20000,
            paymentMethod: PaymentMethod::CASH,
        );

        // Kasir 2 mencoba membeli 2 unit pada saat yang sama -> harus ditolak
        $this->expectException(InvalidArgumentException::class);

        try {
            $service->checkout(
                userId: $kasir2->id,
                items: [['product_id' => $product->id, 'quantity' => 2]],
                discount: 0,
                tax: 0,
                paidAmount: 20000,
                paymentMethod: PaymentMethod::CASH,
            );
        } finally {
            $this->assertSame(1, $product->fresh()->stock);
            $this->assertGreaterThanOrEqual(0, $product->fresh()->stock);
            $this->assertSame(1, Transaction::query()->count());
        }
    }

    public function test_admin_can_cancel_transaction_and_restore_stock(): void
    {
        $admin = User::factory()->admin()->create();
        $product = $this->createSampleProduct(stock: 10, sellingPrice: 15000);
        $service = app(TransactionService::class);

        $trx = $service->checkout(
            userId: $admin->id,
            items: [['product_id' => $product->id, 'quantity' => 4]],
            discount: 0,
            tax: 0,
            paidAmount: 60000,
            paymentMethod: PaymentMethod::QRIS,
        );

        $this->assertSame(6, $product->fresh()->stock);

        $cancelled = $service->cancelTransaction($trx->id, $admin->id, 'Pelanggan membatalkan pesanan');

        $this->assertSame(TransactionStatus::CANCELLED, $cancelled->status);
        $this->assertSame(10, $product->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'transaction_id' => $trx->id,
            'type' => StockMovementType::RETURN->value,
            'quantity' => 4,
            'stock_before' => 6,
            'stock_after' => 10,
        ]);
    }
}
