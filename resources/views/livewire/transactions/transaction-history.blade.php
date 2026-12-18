<div class="space-y-6">
    {{-- Filter Bar --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
        <input
            type="text"
            wire:model.live.debounce.300ms="search"
            placeholder="Cari nomor invoice..."
            class="px-3.5 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
        >
        <input type="date" wire:model.live="dateFrom" class="px-3.5 py-2 rounded-xl border border-slate-200 text-sm" title="Dari tanggal">
        <input type="date" wire:model.live="dateTo" class="px-3.5 py-2 rounded-xl border border-slate-200 text-sm" title="Sampai tanggal">

        @if(auth()->user()->isAdmin())
            <select wire:model.live="cashierId" class="px-3.5 py-2 rounded-xl border border-slate-200 text-sm">
                <option value="">Semua Kasir</option>
                @foreach($cashiers as $cashier)
                    <option value="{{ $cashier->id }}">{{ $cashier->name }}</option>
                @endforeach
            </select>
        @endif

        <select wire:model.live="paymentMethod" class="px-3.5 py-2 rounded-xl border border-slate-200 text-sm">
            <option value="">Semua Metode</option>
            @foreach($paymentMethods as $pm)
                <option value="{{ $pm->value }}">{{ $pm->label() }}</option>
            @endforeach
        </select>

        <select wire:model.live="status" class="px-3.5 py-2 rounded-xl border border-slate-200 text-sm">
            <option value="">Semua Status</option>
            @foreach($statuses as $st)
                <option value="{{ $st->value }}">{{ $st->label() }}</option>
            @endforeach
        </select>
    </div>

    {{-- Table --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-500 text-xs uppercase border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3.5 font-semibold">Invoice</th>
                        <th class="px-4 py-3.5 font-semibold">Tanggal</th>
                        <th class="px-4 py-3.5 font-semibold">Kasir</th>
                        <th class="px-4 py-3.5 font-semibold">Metode</th>
                        <th class="px-4 py-3.5 font-semibold text-right">Grand Total</th>
                        <th class="px-4 py-3.5 font-semibold">Status</th>
                        <th class="px-4 py-3.5 font-semibold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($transactions as $trx)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-4 py-3 font-mono text-xs font-semibold text-slate-800">{{ $trx->invoice_number }}</td>
                            <td class="px-4 py-3 text-xs text-slate-600 whitespace-nowrap">{{ $trx->transaction_date?->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $trx->user?->name ?? '-' }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-700">
                                    {{ $trx->payment_method->label() }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right font-bold tabular-nums text-slate-800">Rp {{ number_format($trx->grand_total, 0, ',', '.') }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $trx->status->value === 'cancelled' ? 'bg-red-100 text-red-700' : 'bg-emerald-100 text-emerald-700' }}">
                                    {{ $trx->status->label() }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right space-x-1.5 whitespace-nowrap">
                                <button wire:click="showDetail({{ $trx->id }})" class="px-2.5 py-1.5 rounded-lg text-xs font-medium bg-indigo-50 text-indigo-700 hover:bg-indigo-100 cursor-pointer">Detail</button>
                                <a href="{{ route('transactions.receipt', ['transaction' => $trx->id]) }}" target="_blank" class="px-2.5 py-1.5 rounded-lg text-xs font-medium bg-slate-100 text-slate-700 hover:bg-slate-200">Struk</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-slate-500">Belum ada riwayat transaksi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($transactions->hasPages())
            <div class="px-5 py-3.5 border-t border-slate-200">
                {{ $transactions->links() }}
            </div>
        @endif
    </div>

    {{-- Modal Detail Transaksi --}}
    @if($showDetailModal && $selectedTransaction)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 overflow-y-auto">
            <div class="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-lg p-6 my-8">
                <div class="flex items-start justify-between mb-4">
                    <div>
                        <h3 class="text-base font-bold text-slate-800 font-mono">{{ $selectedTransaction->invoice_number }}</h3>
                        <p class="text-xs text-slate-500">
                            {{ $selectedTransaction->transaction_date?->format('d M Y, H:i') }} • Kasir: {{ $selectedTransaction->user?->name }}
                        </p>
                    </div>
                    <button wire:click="$set('showDetailModal', false)" class="text-slate-400 hover:text-slate-600 cursor-pointer">✕</button>
                </div>

                <div class="border-y border-slate-200 py-3 my-3 space-y-2 max-h-60 overflow-y-auto">
                    @foreach($selectedTransaction->details as $detail)
                        <div class="flex items-center justify-between text-sm">
                            <div>
                                <p class="font-medium text-slate-800">{{ $detail->product_name }}</p>
                                <p class="text-xs text-slate-500">{{ $detail->quantity }} × Rp {{ number_format($detail->price_at_sale, 0, ',', '.') }}</p>
                            </div>
                            <span class="font-semibold tabular-nums text-slate-800">Rp {{ number_format($detail->subtotal, 0, ',', '.') }}</span>
                        </div>
                    @endforeach
                </div>

                <div class="space-y-1.5 text-sm">
                    <div class="flex justify-between text-slate-600"><span>Subtotal</span><span class="tabular-nums">Rp {{ number_format($selectedTransaction->subtotal, 0, ',', '.') }}</span></div>
                    <div class="flex justify-between text-slate-600"><span>Diskon</span><span class="tabular-nums">- Rp {{ number_format($selectedTransaction->discount, 0, ',', '.') }}</span></div>
                    <div class="flex justify-between text-slate-600"><span>Pajak</span><span class="tabular-nums">Rp {{ number_format($selectedTransaction->tax, 0, ',', '.') }}</span></div>
                    <div class="flex justify-between font-bold text-slate-900 text-base pt-1.5 border-t border-slate-100"><span>Grand Total</span><span class="tabular-nums">Rp {{ number_format($selectedTransaction->grand_total, 0, ',', '.') }}</span></div>
                    <div class="flex justify-between text-slate-600"><span>Bayar ({{ $selectedTransaction->payment_method->label() }})</span><span class="tabular-nums">Rp {{ number_format($selectedTransaction->paid_amount, 0, ',', '.') }}</span></div>
                    <div class="flex justify-between text-emerald-700 font-semibold"><span>Kembalian</span><span class="tabular-nums">Rp {{ number_format($selectedTransaction->change_amount, 0, ',', '.') }}</span></div>
                </div>

                @if($selectedTransaction->status->value === 'cancelled')
                    <div class="mt-4 p-3 rounded-xl bg-red-50 border border-red-200 text-xs text-red-800">
                        <p class="font-semibold">Dibatalkan oleh {{ $selectedTransaction->cancelledBy?->name ?? 'Admin' }} pada {{ $selectedTransaction->cancelled_at?->format('d/m/Y H:i') }}</p>
                        <p class="mt-1">Alasan: {{ $selectedTransaction->cancellation_reason }}</p>
                    </div>
                @endif

                <div class="flex flex-wrap justify-between gap-2 mt-5 pt-4 border-t border-slate-100">
                    <div class="flex gap-2">
                        <a href="{{ route('transactions.receipt', ['transaction' => $selectedTransaction->id, 'size' => '58mm']) }}" target="_blank" class="px-3 py-2 rounded-xl text-xs font-semibold bg-slate-800 text-white hover:bg-slate-900">Cetak 58mm</a>
                        <a href="{{ route('transactions.receipt', ['transaction' => $selectedTransaction->id, 'size' => '80mm']) }}" target="_blank" class="px-3 py-2 rounded-xl text-xs font-semibold bg-slate-700 text-white hover:bg-slate-800">Cetak 80mm</a>
                    </div>

                    @if(auth()->user()->isAdmin() && $selectedTransaction->status->value === 'completed')
                        <button wire:click="openCancelModal({{ $selectedTransaction->id }})" class="px-3 py-2 rounded-xl text-xs font-semibold bg-red-50 text-red-700 hover:bg-red-100 cursor-pointer">
                            Batalkan Transaksi
                        </button>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- Modal Pembatalan Transaksi --}}
    @if($showCancelModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50">
            <div class="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-md p-6">
                <h3 class="text-base font-bold text-slate-800">Batalkan Transaksi?</h3>
                <p class="text-xs text-slate-500 mt-1">Stok produk dari transaksi ini akan dikembalikan otomatis melalui riwayat pergerakan stok.</p>

                <form wire:submit="cancelTransaction" class="mt-4 space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Alasan Pembatalan</label>
                        <textarea wire:model="cancellationReason" rows="3" placeholder="Tuliskan alasan pembatalan..." class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-red-500"></textarea>
                        @error('cancellationReason') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex justify-end gap-2">
                        <button type="button" wire:click="$set('showCancelModal', false)" class="px-4 py-2 rounded-xl text-sm font-medium bg-slate-100 text-slate-700 hover:bg-slate-200 cursor-pointer">Tutup</button>
                        <button type="submit" class="px-4 py-2 rounded-xl text-sm font-semibold bg-red-600 text-white hover:bg-red-700 cursor-pointer">Konfirmasi Batal</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
