<div class="space-y-6">
    {{-- Filter Periode --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-col md:flex-row md:items-center md:justify-between gap-3 shadow-sm">
        <div>
            <p class="text-xs font-medium text-slate-500">Periode Data</p>
            <p class="text-sm font-semibold text-slate-800">{{ $rangeLabel }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <select wire:model.live="period" class="px-3.5 py-2 rounded-xl border border-slate-200 text-sm bg-slate-50 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <option value="today">Hari Ini</option>
                <option value="yesterday">Kemarin</option>
                <option value="7days">7 Hari Terakhir</option>
                <option value="30days">30 Hari Terakhir</option>
                <option value="this_month">Bulan Ini</option>
                <option value="custom">Rentang Khusus</option>
            </select>

            @if($period === 'custom')
                <input type="date" wire:model.live="startDate" class="px-3 py-2 rounded-xl border border-slate-200 text-sm">
                <span class="text-slate-400 text-xs">s/d</span>
                <input type="date" wire:model.live="endDate" class="px-3 py-2 rounded-xl border border-slate-200 text-sm">
            @endif
        </div>
    </div>

    {{-- KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <p class="text-xs font-medium text-slate-500">Omzet Penjualan</p>
            <p class="text-2xl font-bold text-slate-800 mt-1 tabular-nums">Rp {{ number_format($summary['omzet'], 0, ',', '.') }}</p>
            <p class="text-xs text-indigo-600 mt-1 font-medium">Total tagihan lunas</p>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <p class="text-xs font-medium text-slate-500">Estimasi Laba Kotor</p>
            <p class="text-2xl font-bold text-emerald-600 mt-1 tabular-nums">Rp {{ number_format($summary['gross_profit'], 0, ',', '.') }}</p>
            <p class="text-xs text-slate-400 mt-1">Berdasarkan snapshot modal</p>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <p class="text-xs font-medium text-slate-500">Total Transaksi</p>
            <p class="text-2xl font-bold text-slate-800 mt-1 tabular-nums">{{ number_format($summary['total_transactions'], 0, ',', '.') }}</p>
            <p class="text-xs text-slate-400 mt-1">Transaksi selesai</p>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <p class="text-xs font-medium text-slate-500">Total Produk Aktif</p>
            <p class="text-2xl font-bold text-slate-800 mt-1 tabular-nums">{{ number_format($summary['total_products'], 0, ',', '.') }}</p>
            <p class="text-xs text-slate-400 mt-1">Siap dijual di POS</p>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <p class="text-xs font-medium text-slate-500">Total Kategori</p>
            <p class="text-2xl font-bold text-slate-800 mt-1 tabular-nums">{{ number_format($summary['total_categories'], 0, ',', '.') }}</p>
            <p class="text-xs text-slate-400 mt-1">Kelompok produk</p>
        </div>
    </div>

    {{-- Grafik & Produk Terlaris --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-sm font-bold text-slate-800">Grafik Penjualan Harian</h2>
                <span class="text-xs text-slate-500">Omzet (Rp)</span>
            </div>

            @php
                $chartData = $summary['sales_chart'];
                $maxOmzet = max(1, (int) $chartData->max('omzet'));
            @endphp

            @if($chartData->isEmpty())
                <div class="h-52 flex items-center justify-center text-sm text-slate-400">Belum ada data penjualan.</div>
            @else
                <div class="h-56 flex items-end gap-2 pt-6 overflow-x-auto pb-2">
                    @foreach($chartData as $point)
                        @php
                            $heightPct = $maxOmzet > 0 ? round(($point['omzet'] / $maxOmzet) * 100) : 0;
                        @endphp
                        <div class="flex-1 min-w-[36px] flex flex-col items-center gap-1.5 group">
                            <div class="w-full flex flex-col items-center justify-end h-40">
                                <span class="text-[10px] font-semibold text-slate-600 opacity-0 group-hover:opacity-100 transition mb-1 whitespace-nowrap">
                                    Rp {{ number_format($point['omzet'], 0, ',', '.') }}
                                </span>
                                <div
                                    class="w-full max-w-[32px] rounded-t-lg bg-indigo-500 group-hover:bg-indigo-600 transition-all"
                                    style="height: {{ max(4, $heightPct) }}%"
                                    title="{{ $point['label'] }}: Rp {{ number_format($point['omzet'], 0, ',', '.') }} ({{ $point['count'] }} transaksi)"
                                ></div>
                            </div>
                            <span class="text-[10px] text-slate-500 whitespace-nowrap">{{ $point['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <h2 class="text-sm font-bold text-slate-800 mb-4">Produk Terlaris</h2>
            <div class="space-y-3">
                @forelse($summary['top_products'] as $item)
                    <div class="flex items-center justify-between gap-3 pb-2.5 border-b border-slate-100 last:border-0 last:pb-0">
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-slate-800 truncate">{{ $item->product_name }}</p>
                            <p class="text-xs text-slate-500">{{ $item->total_qty }} terjual</p>
                        </div>
                        <span class="text-xs font-semibold text-indigo-700 tabular-nums shrink-0">
                            Rp {{ number_format($item->total_revenue, 0, ',', '.') }}
                        </span>
                    </div>
                @empty
                    <p class="text-sm text-slate-400 text-center py-8">Belum ada produk terjual pada periode ini.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Stok Menipis & Transaksi Terbaru --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-sm font-bold text-slate-800">Produk Stok Menipis</h2>
                <a href="{{ route('stock.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">Kelola Stok</a>
            </div>
            <div class="space-y-2.5">
                @forelse($summary['low_stock_products'] as $product)
                    <div class="flex items-center justify-between p-2.5 rounded-xl bg-amber-50/70 border border-amber-100">
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-slate-800 truncate">{{ $product->name }}</p>
                            <p class="text-xs text-slate-500">{{ $product->category?->name }} • Min: {{ $product->minimum_stock }}</p>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $product->stock <= 0 ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-800' }}">
                            Sisa {{ $product->stock }}
                        </span>
                    </div>
                @empty
                    <p class="text-sm text-slate-400 text-center py-6">Semua stok produk dalam kondisi aman.</p>
                @endforelse
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-sm font-bold text-slate-800">Transaksi Terbaru</h2>
                <a href="{{ route('transactions.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">Lihat Semua</a>
            </div>
            <div class="space-y-2.5">
                @forelse($summary['recent_transactions'] as $trx)
                    <div class="flex items-center justify-between p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                        <div class="min-w-0">
                            <p class="text-sm font-mono font-semibold text-slate-800">{{ $trx->invoice_number }}</p>
                            <p class="text-xs text-slate-500">{{ $trx->user?->name }} • {{ $trx->transaction_date?->format('d/m H:i') }}</p>
                        </div>
                        <div class="text-right">
                            <p class="text-sm font-bold text-slate-800 tabular-nums">Rp {{ number_format($trx->grand_total, 0, ',', '.') }}</p>
                            <span class="text-[11px] {{ $trx->status->value === 'cancelled' ? 'text-red-600' : 'text-emerald-600' }} font-medium">
                                {{ $trx->status->label() }}
                            </span>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-slate-400 text-center py-6">Belum ada transaksi pada periode ini.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
