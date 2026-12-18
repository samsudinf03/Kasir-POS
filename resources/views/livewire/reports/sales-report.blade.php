<div class="space-y-6">
    {{-- Filter & Export Toolbar --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 print:hidden">
        <div class="flex flex-wrap items-center gap-2">
            <select wire:model.live="period" class="px-3.5 py-2 rounded-xl border border-slate-200 text-sm bg-slate-50 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <option value="daily">Penjualan Harian (Hari Ini)</option>
                <option value="weekly">Penjualan Mingguan (7 Hari)</option>
                <option value="monthly">Penjualan Bulanan (Bulan Ini)</option>
                <option value="custom">Rentang Tanggal Khusus</option>
            </select>

            @if($period === 'custom')
                <input type="date" wire:model.live="startDate" class="px-3 py-2 rounded-xl border border-slate-200 text-sm">
                <span class="text-slate-400 text-xs">s/d</span>
                <input type="date" wire:model.live="endDate" class="px-3 py-2 rounded-xl border border-slate-200 text-sm">
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button onclick="window.print()" class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-slate-100 text-slate-700 hover:bg-slate-200 cursor-pointer">
                Print Laporan
            </button>
            <a href="{{ route('reports.export.pdf', ['start' => $startStr, 'end' => $endStr]) }}" class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-red-600 text-white hover:bg-red-700">
                Export PDF
            </a>
            <a href="{{ route('reports.export.excel', ['start' => $startStr, 'end' => $endStr]) }}" class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-emerald-600 text-white hover:bg-emerald-700">
                Export Excel (.xlsx)
            </a>
        </div>
    </div>

    {{-- Header Cetak --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <h2 class="text-base font-bold text-slate-800">Ringkasan Penjualan ({{ $rangeLabel }})</h2>
        <p class="text-xs text-slate-500 mt-0.5">Estimasi laba kotor dihitung dari penjualan bersih dikurangi harga modal historis pada saat transaksi.</p>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 mt-4">
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-100">
                <p class="text-xs text-slate-500">Total Omzet</p>
                <p class="text-xl font-bold text-slate-800 mt-1 tabular-nums">Rp {{ number_format($report['total_omzet'], 0, ',', '.') }}</p>
            </div>
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-100">
                <p class="text-xs text-slate-500">Penjualan Bersih</p>
                <p class="text-xl font-bold text-indigo-700 mt-1 tabular-nums">Rp {{ number_format($report['net_sales'], 0, ',', '.') }}</p>
            </div>
            <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-100">
                <p class="text-xs text-emerald-700">Estimasi Laba Kotor</p>
                <p class="text-xl font-bold text-emerald-700 mt-1 tabular-nums">Rp {{ number_format($report['gross_profit'], 0, ',', '.') }}</p>
            </div>
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-100">
                <p class="text-xs text-slate-500">Jumlah Transaksi</p>
                <p class="text-xl font-bold text-slate-800 mt-1 tabular-nums">{{ number_format($report['total_transactions'], 0, ',', '.') }}</p>
            </div>
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-100">
                <p class="text-xs text-slate-500">Total Produk Terjual</p>
                <p class="text-xl font-bold text-slate-800 mt-1 tabular-nums">{{ number_format($report['total_items_sold'], 0, ',', '.') }}</p>
            </div>
        </div>
    </div>

    {{-- Grafik & Metode Pembayaran --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <h3 class="text-sm font-bold text-slate-800 mb-4">Grafik Tren Penjualan</h3>
            @php
                $chart = $report['daily_series'];
                $maxOmzet = max(1, (int) $chart->max('omzet'));
            @endphp
            <div class="h-52 flex items-end gap-2 pt-4 overflow-x-auto pb-2">
                @foreach($chart as $point)
                    @php
                        $pct = $maxOmzet > 0 ? round(($point['omzet'] / $maxOmzet) * 100) : 0;
                    @endphp
                    <div class="flex-1 min-w-[36px] flex flex-col items-center gap-1.5">
                        <div class="w-full flex flex-col items-center justify-end h-36">
                            <div
                                class="w-full max-w-[30px] rounded-t-lg bg-indigo-500"
                                style="height: {{ max(4, $pct) }}%"
                                title="{{ $point['label'] }}: Rp {{ number_format($point['omzet'], 0, ',', '.') }}"
                            ></div>
                        </div>
                        <span class="text-[10px] text-slate-500 whitespace-nowrap">{{ $point['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <h3 class="text-sm font-bold text-slate-800 mb-4">Rincian Metode Pembayaran</h3>
            <div class="space-y-3">
                @forelse($report['payment_breakdown'] as $pm)
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 flex items-center justify-between">
                        <div>
                            <p class="text-sm font-semibold text-slate-800">{{ $pm['method'] }}</p>
                            <p class="text-xs text-slate-500">{{ $pm['count'] }} transaksi</p>
                        </div>
                        <span class="text-sm font-bold text-slate-800 tabular-nums">Rp {{ number_format($pm['total'], 0, ',', '.') }}</span>
                    </div>
                @empty
                    <p class="text-sm text-slate-400 text-center py-6">Belum ada transaksi selesai.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Produk Terlaris --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200">
            <h3 class="text-sm font-bold text-slate-800">Produk Terlaris</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-500 text-xs uppercase border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Produk</th>
                        <th class="px-5 py-3 font-semibold">SKU</th>
                        <th class="px-5 py-3 font-semibold text-center">Qty Terjual</th>
                        <th class="px-5 py-3 font-semibold text-right">Pendapatan</th>
                        <th class="px-5 py-3 font-semibold text-right">Estimasi Laba Kotor</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($report['top_products'] as $item)
                        <tr>
                            <td class="px-5 py-3 font-medium text-slate-800">{{ $item->product_name }}</td>
                            <td class="px-5 py-3 font-mono text-xs text-slate-500">{{ $item->sku ?: '-' }}</td>
                            <td class="px-5 py-3 text-center font-semibold tabular-nums">{{ $item->total_qty }}</td>
                            <td class="px-5 py-3 text-right tabular-nums">Rp {{ number_format($item->total_revenue, 0, ',', '.') }}</td>
                            <td class="px-5 py-3 text-right tabular-nums font-semibold text-emerald-600">Rp {{ number_format($item->est_profit, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-slate-500">Belum ada data produk terjual.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
