<?php

namespace App\Services;

use App\Enums\TransactionStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReportService
{
    /**
     * Ambil ringkasan metrik untuk Dashboard Administrator berdasarkan rentang tanggal.
     *
     * @return array<string, mixed>
     */
    public function getDashboardSummary(Carbon $start, Carbon $end): array
    {
        $report = $this->getSalesReport($start, $end);

        return [
            'omzet' => $report['total_omzet'],
            'total_transactions' => $report['total_transactions'],
            'total_products' => Product::query()->where('is_active', true)->count(),
            'total_categories' => Category::query()->count(),
            'gross_profit' => $report['gross_profit'],
            'top_products' => $report['top_products']->take(5),
            'low_stock_products' => Product::query()
                ->with('category')
                ->where('is_active', true)
                ->whereColumn('stock', '<=', 'minimum_stock')
                ->orderBy('stock')
                ->limit(8)
                ->get(),
            'sales_chart' => $report['daily_series'],
            'recent_transactions' => Transaction::query()
                ->with('user')
                ->whereBetween('transaction_date', [$start, $end])
                ->latest('transaction_date')
                ->limit(8)
                ->get(),
        ];
    }

    /**
     * Hitung laporan penjualan dan estimasi laba kotor berdasarkan snapshot harga modal.
     *
     * @return array<string, mixed>
     */
    public function getSalesReport(Carbon $start, Carbon $end): array
    {
        $baseTransactions = Transaction::query()
            ->where('status', TransactionStatus::COMPLETED)
            ->whereBetween('transaction_date', [$start, $end]);

        $aggregates = (clone $baseTransactions)
            ->selectRaw('
                COUNT(*) as total_transactions,
                COALESCE(SUM(grand_total), 0) as total_omzet,
                COALESCE(SUM(subtotal), 0) as total_subtotal,
                COALESCE(SUM(discount), 0) as total_discount,
                COALESCE(SUM(tax), 0) as total_tax
            ')
            ->first();

        $detailAggregates = TransactionDetail::query()
            ->join('transactions', 'transactions.id', '=', 'transaction_details.transaction_id')
            ->where('transactions.status', TransactionStatus::COMPLETED->value)
            ->whereBetween('transactions.transaction_date', [$start, $end])
            ->selectRaw('
                COALESCE(SUM(transaction_details.quantity), 0) as total_items_sold,
                COALESCE(SUM(transaction_details.purchase_price * transaction_details.quantity), 0) as total_cogs
            ')
            ->first();

        $totalSubtotal = (int) ($aggregates->total_subtotal ?? 0);
        $totalDiscount = (int) ($aggregates->total_discount ?? 0);
        $netSales = max(0, $totalSubtotal - $totalDiscount);
        $totalCogs = (int) ($detailAggregates->total_cogs ?? 0);
        $grossProfit = $netSales - $totalCogs;

        $paymentBreakdown = (clone $baseTransactions)
            ->selectRaw('payment_method, COUNT(*) as count, COALESCE(SUM(grand_total), 0) as total')
            ->groupBy('payment_method')
            ->get()
            ->map(fn ($row): array => [
                'method' => $row->payment_method?->label() ?? (string) $row->payment_method,
                'raw_method' => $row->payment_method?->value ?? (string) $row->payment_method,
                'count' => (int) $row->count,
                'total' => (int) $row->total,
            ]);

        $topProducts = TransactionDetail::query()
            ->join('transactions', 'transactions.id', '=', 'transaction_details.transaction_id')
            ->where('transactions.status', TransactionStatus::COMPLETED->value)
            ->whereBetween('transactions.transaction_date', [$start, $end])
            ->selectRaw('
                transaction_details.product_id,
                transaction_details.product_name,
                transaction_details.sku,
                SUM(transaction_details.quantity) as total_qty,
                SUM(transaction_details.subtotal) as total_revenue,
                SUM((transaction_details.price_at_sale - transaction_details.purchase_price) * transaction_details.quantity) as est_profit
            ')
            ->groupBy('transaction_details.product_id', 'transaction_details.product_name', 'transaction_details.sku')
            ->orderByDesc('total_qty')
            ->limit(10)
            ->get();

        $dailyRows = (clone $baseTransactions)
            ->selectRaw('DATE(transaction_date) as date_key, COUNT(*) as count, COALESCE(SUM(grand_total), 0) as omzet')
            ->groupBy(DB::raw('DATE(transaction_date)'))
            ->orderBy('date_key')
            ->get()
            ->keyBy('date_key');

        $dailySeries = $this->buildDailySeries($start, $end, $dailyRows);

        return [
            'total_transactions' => (int) ($aggregates->total_transactions ?? 0),
            'total_omzet' => (int) ($aggregates->total_omzet ?? 0),
            'net_sales' => $netSales,
            'total_discount' => $totalDiscount,
            'total_tax' => (int) ($aggregates->total_tax ?? 0),
            'total_cogs' => $totalCogs,
            'gross_profit' => $grossProfit,
            'total_items_sold' => (int) ($detailAggregates->total_items_sold ?? 0),
            'payment_breakdown' => $paymentBreakdown,
            'top_products' => $topProducts,
            'daily_series' => $dailySeries,
        ];
    }

    /**
     * Bangun deret harian lengkap agar grafik tidak memiliki tanggal bolong.
     *
     * @return Collection<int, array{date: string, label: string, count: int, omzet: int}>
     */
    private function buildDailySeries(Carbon $start, Carbon $end, Collection $dailyRows): Collection
    {
        $period = CarbonPeriod::create($start->copy()->startOfDay(), $end->copy()->startOfDay());
        $series = collect();

        foreach ($period as $day) {
            $key = $day->format('Y-m-d');
            $row = $dailyRows->get($key);

            $series->push([
                'date' => $key,
                'label' => $day->format('d M'),
                'count' => (int) ($row->count ?? 0),
                'omzet' => (int) ($row->omzet ?? 0),
            ]);
        }

        return $series;
    }
}
