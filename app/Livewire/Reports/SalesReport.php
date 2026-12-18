<?php

namespace App\Livewire\Reports;

use App\Services\ReportService;
use Carbon\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Laporan Penjualan & Keuntungan')]
class SalesReport extends Component
{
    public string $period = 'daily';

    public string $startDate = '';

    public string $endDate = '';

    public function mount(): void
    {
        $this->startDate = now()->format('Y-m-d');
        $this->endDate = now()->format('Y-m-d');
    }

    public function updatedPeriod(string $value): void
    {
        if ($value !== 'custom') {
            [$start, $end] = $this->resolveDateRange();
            $this->startDate = $start->format('Y-m-d');
            $this->endDate = $end->format('Y-m-d');
        }
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function resolveDateRange(): array
    {
        return match ($this->period) {
            'weekly' => [now()->subDays(6)->startOfDay(), now()->endOfDay()],
            'monthly' => [now()->startOfMonth(), now()->endOfDay()],
            'custom' => [
                Carbon::parse($this->startDate ?: now()->format('Y-m-d'))->startOfDay(),
                Carbon::parse($this->endDate ?: now()->format('Y-m-d'))->endOfDay(),
            ],
            default => [now()->startOfDay(), now()->endOfDay()],
        };
    }

    public function render(ReportService $reportService)
    {
        [$start, $end] = $this->resolveDateRange();
        if ($start->gt($end)) {
            [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
        }

        $report = $reportService->getSalesReport($start, $end);

        return view('livewire.reports.sales-report', [
            'report' => $report,
            'startStr' => $start->format('Y-m-d'),
            'endStr' => $end->format('Y-m-d'),
            'rangeLabel' => $start->format('d M Y').' - '.$end->format('d M Y'),
        ]);
    }
}
