<?php

namespace App\Http\Controllers;

use App\Enums\TransactionStatus;
use App\Models\StoreSetting;
use App\Models\Transaction;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Shuchkin\SimpleXLSXGen;

class ReportExportController extends Controller
{
    /**
     * Tampilkan halaman cetak struk thermal 58mm / 80mm.
     */
    public function receipt(Transaction $transaction, Request $request): View
    {
        Gate::authorize('view', $transaction);

        $setting = StoreSetting::current();
        $size = in_array($request->query('size'), ['58mm', '80mm'], true)
            ? (string) $request->query('size')
            : $setting->receipt_paper_size;

        return view('prints.receipt', [
            'transaction' => $transaction->load(['details', 'user']),
            'setting' => $setting,
            'size' => $size,
        ]);
    }

    /**
     * Export laporan penjualan & laba kotor ke format PDF.
     */
    public function exportPdf(Request $request, ReportService $reportService): Response
    {
        [$start, $end] = $this->parseRange($request);
        $report = $reportService->getSalesReport($start, $end);
        $setting = StoreSetting::current();

        $pdf = Pdf::loadView('prints.sales-report-pdf', [
            'report' => $report,
            'setting' => $setting,
            'start' => $start,
            'end' => $end,
        ]);

        $filename = 'laporan-penjualan-'.$start->format('Ymd').'-'.$end->format('Ymd').'.pdf';

        return $pdf->download($filename);
    }

    /**
     * Export laporan penjualan & laba kotor ke format Excel (.xlsx).
     */
    public function exportExcel(Request $request, ReportService $reportService): Response
    {
        [$start, $end] = $this->parseRange($request);
        $report = $reportService->getSalesReport($start, $end);

        $transactions = Transaction::query()
            ->with('user')
            ->where('status', TransactionStatus::COMPLETED)
            ->whereBetween('transaction_date', [$start, $end])
            ->orderBy('transaction_date')
            ->get();

        $rows = [
            ['<b>LAPORAN PENJUALAN & ESTIMASI LABA KOTOR</b>'],
            ['Periode', $start->format('d/m/Y').' - '.$end->format('d/m/Y')],
            ['Total Omzet', $report['total_omzet']],
            ['Penjualan Bersih', $report['net_sales']],
            ['Total HPP (Modal)', $report['total_cogs']],
            ['Estimasi Laba Kotor', $report['gross_profit']],
            ['Jumlah Transaksi', $report['total_transactions']],
            ['Total Produk Terjual', $report['total_items_sold']],
            [],
            ['<b>No. Invoice</b>', '<b>Tanggal</b>', '<b>Kasir</b>', '<b>Metode</b>', '<b>Subtotal</b>', '<b>Diskon</b>', '<b>Pajak</b>', '<b>Grand Total</b>'],
        ];

        foreach ($transactions as $trx) {
            $rows[] = [
                $trx->invoice_number,
                $trx->transaction_date?->format('d/m/Y H:i') ?? '',
                $trx->user?->name ?? '-',
                $trx->payment_method->label(),
                $trx->subtotal,
                $trx->discount,
                $trx->tax,
                $trx->grand_total,
            ];
        }

        $filename = 'laporan-penjualan-'.$start->format('Ymd').'-'.$end->format('Ymd').'.xlsx';
        $xlsxContent = (string) SimpleXLSXGen::fromArray($rows);

        return response($xlsxContent, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function parseRange(Request $request): array
    {
        $start = Carbon::parse($request->query('start', now()->format('Y-m-d')))->startOfDay();
        $end = Carbon::parse($request->query('end', now()->format('Y-m-d')))->endOfDay();

        if ($start->gt($end)) {
            return [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
        }

        return [$start, $end];
    }
}
