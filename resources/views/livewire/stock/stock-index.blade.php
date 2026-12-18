<div class="space-y-6">
    {{-- Peringatan Stok Menipis --}}
    @if($lowStockProducts->isNotEmpty())
        <div class="bg-amber-50 border border-amber-200 rounded-2xl p-4 sm:p-5">
            <div class="flex items-center justify-between gap-3 mb-3">
                <div class="flex items-center gap-2 text-amber-800 font-semibold text-sm">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
                    <span>Peringatan Stok Menipis ({{ $lowStockProducts->count() }} Produk)</span>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                @foreach($lowStockProducts as $item)
                    <div class="bg-white rounded-xl border border-amber-200 p-3 flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-slate-800 truncate">{{ $item->name }}</p>
                            <p class="text-xs text-slate-500">Sisa: <span class="font-bold text-red-600">{{ $item->stock }}</span> / Min: {{ $item->minimum_stock }}</p>
                        </div>
                        <button wire:click="openAdjustModal({{ $item->id }}, 'IN')" class="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-indigo-50 text-indigo-700 hover:bg-indigo-100 shrink-0 cursor-pointer">
                            + Restok
                        </button>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Filter & Aksi --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="flex flex-col sm:flex-row gap-3 flex-1 max-w-xl">
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Cari produk atau keterangan..."
                class="flex-1 px-4 py-2.5 rounded-xl bg-white border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
            >
            <select wire:model.live="typeFilter" class="px-3.5 py-2.5 rounded-xl bg-white border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <option value="">Semua Jenis</option>
                @foreach($types as $t)
                    <option value="{{ $t->value }}">{{ $t->label() }}</option>
                @endforeach
            </select>
        </div>

        <button
            wire:click="openAdjustModal(null, 'IN')"
            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-sm transition cursor-pointer"
        >
            <span>Catat Pergerakan Stok</span>
        </button>
    </div>

    {{-- Riwayat Pergerakan Stok --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-500 text-xs uppercase border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3.5 font-semibold">Waktu</th>
                        <th class="px-4 py-3.5 font-semibold">Produk</th>
                        <th class="px-4 py-3.5 font-semibold">Jenis</th>
                        <th class="px-4 py-3.5 font-semibold text-center">Jumlah</th>
                        <th class="px-4 py-3.5 font-semibold text-center">Sebelum</th>
                        <th class="px-4 py-3.5 font-semibold text-center">Sesudah</th>
                        <th class="px-4 py-3.5 font-semibold">Pengguna</th>
                        <th class="px-4 py-3.5 font-semibold">Keterangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($movements as $move)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-4 py-3 text-xs text-slate-500 whitespace-nowrap">{{ $move->created_at->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-3 font-medium text-slate-800">{{ $move->product?->name ?? '-' }}</td>
                            <td class="px-4 py-3">
                                @php
                                    $badge = match($move->type->value) {
                                        'IN' => 'bg-emerald-100 text-emerald-700',
                                        'OUT' => 'bg-red-100 text-red-700',
                                        'ADJUSTMENT' => 'bg-amber-100 text-amber-700',
                                        'RETURN' => 'bg-indigo-100 text-indigo-700',
                                    };
                                @endphp
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $badge }}">
                                    {{ $move->type->label() }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center font-semibold tabular-nums">{{ $move->quantity }}</td>
                            <td class="px-4 py-3 text-center tabular-nums text-slate-500">{{ $move->stock_before }}</td>
                            <td class="px-4 py-3 text-center tabular-nums font-semibold text-slate-800">{{ $move->stock_after }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $move->user?->name ?? '-' }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $move->description }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-10 text-center text-slate-500">Belum ada riwayat pergerakan stok.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($movements->hasPages())
            <div class="px-5 py-3.5 border-t border-slate-200">
                {{ $movements->links() }}
            </div>
        @endif
    </div>

    {{-- Modal Aksi Stok --}}
    @if($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50">
            <div class="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-md p-6">
                <h2 class="text-lg font-bold text-slate-800 mb-4">Catat Pergerakan Stok</h2>

                <form wire:submit="saveMovement" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Produk</label>
                        <select wire:model="product_id" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            <option value="">-- Pilih Produk --</option>
                            @foreach($products as $p)
                                <option value="{{ $p->id }}">{{ $p->name }} (Stok: {{ $p->stock }})</option>
                            @endforeach
                        </select>
                        @error('product_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Jenis Perubahan</label>
                        <select wire:model="movementType" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            <option value="IN">Stok Masuk (+)</option>
                            <option value="OUT">Stok Keluar (-)</option>
                            <option value="ADJUSTMENT">Penyesuaian Stok Fisik (Set Stok Baru)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">
                            {{ $movementType === 'ADJUSTMENT' ? 'Jumlah Stok Fisik Baru' : 'Jumlah' }}
                        </label>
                        <input type="number" min="{{ $movementType === 'ADJUSTMENT' ? 0 : 1 }}" wire:model="quantity" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        @error('quantity') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Keterangan</label>
                        <input type="text" wire:model="description" placeholder="Contoh: Restok supplier / Barang rusak" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        @error('description') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" wire:click="$set('showModal', false)" class="px-4 py-2 rounded-xl text-sm font-medium bg-slate-100 text-slate-700 hover:bg-slate-200 cursor-pointer">Batal</button>
                        <button type="submit" wire:loading.attr="disabled" class="px-4 py-2 rounded-xl text-sm font-semibold bg-indigo-600 text-white hover:bg-indigo-700 cursor-pointer">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
