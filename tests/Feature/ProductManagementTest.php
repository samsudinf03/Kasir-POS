<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\StockMovementType;
use App\Livewire\Products\ProductIndex;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\TransactionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProductManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_and_update_product_with_initial_stock_movement(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::query()->create(['name' => 'Minuman', 'slug' => 'minuman']);

        $this->actingAs($admin);

        Livewire::test(ProductIndex::class)
            ->call('openCreateModal')
            ->set('category_id', $category->id)
            ->set('sku', 'MNM-999')
            ->set('barcode', '8999999999999')
            ->set('name', 'Kopi Botol 250ml')
            ->set('purchase_price', 4000)
            ->set('selling_price', 6500)
            ->set('stock', 25)
            ->set('minimum_stock', 5)
            ->set('unit', 'botol')
            ->call('save')
            ->assertHasNoErrors();

        $product = Product::query()->where('sku', 'MNM-999')->firstOrFail();
        $this->assertSame(25, $product->stock);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => StockMovementType::IN->value,
            'quantity' => 25,
            'stock_after' => 25,
        ]);

        Livewire::test(ProductIndex::class)
            ->call('openEditModal', $product->id)
            ->set('name', 'Kopi Botol Premium 250ml')
            ->set('selling_price', 7000)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('Kopi Botol Premium 250ml', $product->fresh()->name);
        $this->assertSame(7000, $product->fresh()->selling_price);
    }

    public function test_product_validation_rejects_negative_price_and_duplicate_sku_or_barcode(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::query()->create(['name' => 'Snack', 'slug' => 'snack']);

        Product::query()->create([
            'category_id' => $category->id,
            'sku' => 'SNK-001',
            'barcode' => '111222333',
            'name' => 'Keripik',
            'purchase_price' => 5000,
            'selling_price' => 8000,
            'stock' => 10,
        ]);

        $this->actingAs($admin);

        Livewire::test(ProductIndex::class)
            ->call('openCreateModal')
            ->set('category_id', $category->id)
            ->set('sku', 'SNK-001')
            ->set('barcode', '111222333')
            ->set('name', 'Keripik Duplikat')
            ->set('purchase_price', -100)
            ->set('selling_price', 5000)
            ->set('stock', 5)
            ->call('save')
            ->assertHasErrors(['sku', 'barcode', 'purchase_price']);
    }

    public function test_product_used_in_transaction_is_soft_deleted_instead_of_hard_deleted(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::query()->create(['name' => 'Sembako', 'slug' => 'sembako']);
        $product = Product::query()->create([
            'category_id' => $category->id,
            'sku' => 'SMB-100',
            'name' => 'Beras 5kg',
            'purchase_price' => 60000,
            'selling_price' => 70000,
            'stock' => 10,
            'is_active' => true,
        ]);

        app(TransactionService::class)->checkout(
            userId: $admin->id,
            items: [['product_id' => $product->id, 'quantity' => 1]],
            discount: 0,
            tax: 0,
            paidAmount: 70000,
            paymentMethod: PaymentMethod::CASH,
        );

        $this->actingAs($admin);

        Livewire::test(ProductIndex::class)
            ->call('confirmDelete', $product->id)
            ->call('delete');

        $this->assertSoftDeleted('products', ['id' => $product->id]);
        $this->assertFalse(Product::withTrashed()->findOrFail($product->id)->is_active);
    }
}
