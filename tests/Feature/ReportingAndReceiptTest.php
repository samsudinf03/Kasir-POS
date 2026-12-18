<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\ReportService;
use App\Services\TransactionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportingAndReceiptTest extends TestCase
{
    use RefreshDatabase;

    public function test_gross_profit_uses_historical_purchase_price_snapshot(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::query()->create(['name' => 'Minuman', 'slug' => 'minuman']);

        $product = Product::query()->create([
            'category_id' => $category->id,
            'sku' => 'MNM-01',
            'name' => 'Teh Kemasan',
            'purchase_price' => 3000,
            'selling_price' => 5000,
            'stock' => 20,
            'is_active' => true,
        ]);

        app(TransactionService::class)->checkout(
            userId: $admin->id,
            items: [['product_id' => $product->id, 'quantity' => 4]],
            discount: 2000,
            tax: 0,
            paidAmount: 20000,
            paymentMethod: PaymentMethod::CASH,
        );

        // Ubah harga modal saat ini; laba historis harus tetap memakai snapshot Rp 3.000
        $product->update(['purchase_price' => 4500]);

        $report = app(ReportService::class)->getSalesReport(
            now()->startOfDay(),
            now()->endOfDay()
        );

        // Subtotal = 20.000, Diskon = 2.000 => Net sales = 18.000
        // COGS snapshot = 4 * 3.000 = 12.000
        // Gross profit = 18.000 - 12.000 = 6.000
        $this->assertSame(1, $report['total_transactions']);
        $this->assertSame(18000, $report['total_omzet']);
        $this->assertSame(18000, $report['net_sales']);
        $this->assertSame(12000, $report['total_cogs']);
        $this->assertSame(6000, $report['gross_profit']);
        $this->assertSame(4, $report['total_items_sold']);
    }

    public function test_receipt_authorization_and_sizes_work_correctly(): void
    {
        $kasir1 = User::factory()->kasir()->create();
        $kasir2 = User::factory()->kasir()->create();
        $admin = User::factory()->admin()->create();
        $category = Category::query()->create(['name' => 'Snack', 'slug' => 'snack']);

        $product = Product::query()->create([
            'category_id' => $category->id,
            'sku' => 'SNK-01',
            'name' => 'Biskuit',
            'purchase_price' => 4000,
            'selling_price' => 6000,
            'stock' => 10,
            'is_active' => true,
        ]);

        $trx = app(TransactionService::class)->checkout(
            userId: $kasir1->id,
            items: [['product_id' => $product->id, 'quantity' => 2]],
            discount: 0,
            tax: 0,
            paidAmount: 15000,
            paymentMethod: PaymentMethod::CASH,
        );

        $this->actingAs($kasir1)
            ->get(route('transactions.receipt', ['transaction' => $trx->id, 'size' => '58mm']))
            ->assertOk()
            ->assertSee($trx->invoice_number);

        $this->actingAs($admin)
            ->get(route('transactions.receipt', ['transaction' => $trx->id, 'size' => '80mm']))
            ->assertOk()
            ->assertSee($trx->invoice_number);

        $this->actingAs($kasir2)
            ->get(route('transactions.receipt', ['transaction' => $trx->id]))
            ->assertForbidden();
    }

    public function test_admin_can_export_sales_report_to_pdf_and_excel(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('reports.export.pdf', ['start' => now()->format('Y-m-d'), 'end' => now()->format('Y-m-d')]))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('reports.export.excel', ['start' => now()->format('Y-m-d'), 'end' => now()->format('Y-m-d')]))
            ->assertOk();
    }
}
