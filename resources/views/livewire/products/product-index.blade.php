<div class="space-y-6">
    {{-- Filter & Action Bar --}}
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 flex-1 max-w-3xl">
            <div class="relative">
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari nama, SKU, barcode..."
                    class="w-full pl-10 pr-4 py-2.5 rounded-xl bg-white border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                >
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-slate-400 absolute left-3.5 top-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            </div>

            <select wire:model.live="categoryFilter" class="px-3.5 py-2.5 rounded-xl bg-white border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <option value="">Semua Kategori</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                @endforeach
            </select>

            <select wire:model.live="stockFilter" class="px-3.5 py-2.5 rounded-xl bg-white border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <option value="all">Semua Status Stok</option>
                <option value="low">Stok Menipis</option>
                <option value="out">Stok Habis</option>
            </select>
        </div>

        <button
            wire:click="openCreateModal"
            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-sm transition cursor-pointer shrink-0"
        >
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
            <span>Tambah Produk</span>
        </button>
    </div>

    {{-- Table --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-500 text-xs uppercase border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3.5 font-semibold">Produk</th>
                        <th class="px-4 py-3.5 font-semibold">Kategori</th>
                        <th class="px-4 py-3.5 font-semibold">SKU / Barcode</th>
                        <th class="px-4 py-3.5 font-semibold text-right">Harga Modal</th>
                        <th class="px-4 py-3.5 font-semibold text-right">Harga Jual</th>
                        <th class="px-4 py-3.5 font-semibold text-center">Stok</th>
                        <th class="px-4 py-3.5 font-semibold">Status</th>
                        <th class="px-4 py-3.5 font-semibold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($products as $product)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    @if($product->image)
                                        <img src="{{ asset('storage/'.$product->image) }}" alt="{{ $product->name }}" class="w-10 h-10 rounded-lg object-cover border border-slate-200 shrink-0">
                                    @else
                                        <div class="w-10 h-10 rounded-lg bg-slate-100 text-slate-400 flex items-center justify-center shrink-0">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="18" height="18" x="3" y="3" rx="2" ry="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/></svg>
                                        </div>
                                    @endif
                                    <div class="min-w-0">
                                        <p class="font-medium text-slate-800 truncate max-w-[200px]">{{ $product->name }}</p>
                                        <p class="text-xs text-slate-500">Satuan: {{ $product->unit }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ $product->category?->name ?? '-' }}</td>
                            <td class="px-4 py-3">
                                <p class="font-mono text-xs text-slate-700">{{ $product->sku }}</p>
                                <p class="font-mono text-[11px] text-slate-400">{{ $product->barcode ?: 'Tanpa barcode' }}</p>
                            </td>
                            <td class="px-4 py-3 text-right tabular-nums text-slate-600">Rp {{ number_format($product->purchase_price, 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right tabular-nums font-semibold text-slate-800">Rp {{ number_format($product->selling_price, 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-center">
                                @if($product->stock <= 0)
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-700">Habis (0)</span>
                                @elseif($product->stock <= $product->minimum_stock)
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-700">Menipis ({{ $product->stock }})</span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700">{{ $product->stock }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <button wire:click="toggleActive({{ $product->id }})" class="px-2.5 py-1 rounded-full text-xs font-semibold cursor-pointer transition {{ $product->is_active ? 'bg-emerald-100 text-emerald-700 hover:bg-emerald-200' : 'bg-slate-200 text-slate-600 hover:bg-slate-300' }}">
                                    {{ $product->is_active ? 'Aktif' : 'Nonaktif' }}
                                </button>
                            </td>
                            <td class="px-4 py-3 text-right space-x-1.5 whitespace-nowrap">
                                <button wire:click="openDetailModal({{ $product->id }})" class="px-2.5 py-1.5 rounded-lg text-xs font-medium bg-slate-100 text-slate-700 hover:bg-slate-200 cursor-pointer">Detail</button>
                                <button wire:click="openEditModal({{ $product->id }})" class="px-2.5 py-1.5 rounded-lg text-xs font-medium bg-indigo-50 text-indigo-700 hover:bg-indigo-100 cursor-pointer">Edit</button>
                                <button wire:click="confirmDelete({{ $product->id }})" class="px-2.5 py-1.5 rounded-lg text-xs font-medium bg-red-50 text-red-700 hover:bg-red-100 cursor-pointer">Hapus</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-10 text-center text-slate-500">Belum ada produk yang sesuai filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($products->hasPages())
            <div class="px-5 py-3.5 border-t border-slate-200">
                {{ $products->links() }}
            </div>
        @endif
    </div>

    {{-- Modal Form Tambah/Edit --}}
    @if($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 overflow-y-auto">
            <div class="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-2xl p-6 my-8">
                <h2 class="text-lg font-bold text-slate-800 mb-4">
                    {{ $editingId ? 'Edit Produk' : 'Tambah Produk Baru' }}
                </h2>

                <form wire:submit="save" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <label class="block text-sm font-medium text-slate-700 mb-1">Nama Produk</label>
                            <input type="text" wire:model="name" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            @error('name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Kategori</label>
                            <select wire:model="category_id" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                <option value="">-- Pilih Kategori --</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                                @endforeach
                            </select>
                            @error('category_id') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Satuan</label>
                            <input type="text" wire:model="unit" placeholder="pcs / botol / kg" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            @error('unit') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">SKU</label>
                            <input type="text" wire:model="sku" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            @error('sku') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Barcode (Opsional)</label>
                            <input type="text" wire:model="barcode" placeholder="Scan atau ketik barcode" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            @error('barcode') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Harga Modal (Rp)</label>
                            <input type="number" min="0" wire:model="purchase_price" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            @error('purchase_price') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Harga Jual (Rp)</label>
                            <input type="number" min="0" wire:model="selling_price" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            @error('selling_price') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Stok Saat Ini</label>
                            <input type="number" min="0" wire:model="stock" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            @error('stock') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Stok Minimum</label>
                            <input type="number" min="0" wire:model="minimum_stock" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            @error('minimum_stock') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-sm font-medium text-slate-700 mb-1">Deskripsi (Opsional)</label>
                            <textarea wire:model="description" rows="2" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"></textarea>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-sm font-medium text-slate-700 mb-1">Gambar Produk (Maks. 2MB)</label>
                            <input type="file" wire:model="image" accept="image/png,image/jpeg,image/webp" class="w-full text-sm text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                            @error('image') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div class="sm:col-span-2">
                            <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                                <input type="checkbox" wire:model="is_active" class="rounded border-slate-300 text-indigo-600">
                                <span>Produk Aktif (Tampil di Kasir POS)</span>
                            </label>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                        <button type="button" wire:click="$set('showModal', false)" class="px-4 py-2 rounded-xl text-sm font-medium bg-slate-100 text-slate-700 hover:bg-slate-200 cursor-pointer">Batal</button>
                        <button type="submit" wire:loading.attr="disabled" class="px-4 py-2 rounded-xl text-sm font-semibold bg-indigo-600 text-white hover:bg-indigo-700 cursor-pointer">Simpan Produk</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal Detail Produk --}}
    @if($showDetailModal && $detailProduct)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50">
            <div class="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-md p-6">
                <div class="flex items-start justify-between mb-4">
                    <div>
                        <h3 class="text-lg font-bold text-slate-800">{{ $detailProduct->name }}</h3>
                        <p class="text-xs text-slate-500">{{ $detailProduct->category?->name }}</p>
                    </div>
                    <button wire:click="$set('showDetailModal', false)" class="text-slate-400 hover:text-slate-600 cursor-pointer">✕</button>
                </div>

                <div class="space-y-2.5 text-sm">
                    <div class="flex justify-between"><span class="text-slate-500">SKU</span><span class="font-mono font-medium">{{ $detailProduct->sku }}</span></div>
                    <div class="flex justify-between"><span class="text-slate-500">Barcode</span><span class="font-mono">{{ $detailProduct->barcode ?: '-' }}</span></div>
                    <div class="flex justify-between"><span class="text-slate-500">Harga Modal</span><span>Rp {{ number_format($detailProduct->purchase_price, 0, ',', '.') }}</span></div>
                    <div class="flex justify-between"><span class="text-slate-500">Harga Jual</span><span class="font-semibold text-indigo-700">Rp {{ number_format($detailProduct->selling_price, 0, ',', '.') }}</span></div>
                    <div class="flex justify-between"><span class="text-slate-500">Margin Kotor / Unit</span><span class="text-emerald-600 font-medium">Rp {{ number_format($detailProduct->selling_price - $detailProduct->purchase_price, 0, ',', '.') }}</span></div>
                    <div class="flex justify-between"><span class="text-slate-500">Stok / Minimum</span><span>{{ $detailProduct->stock }} {{ $detailProduct->unit }} (Min: {{ $detailProduct->minimum_stock }})</span></div>
                    @if($detailProduct->description)
                        <div class="pt-2 border-t border-slate-100">
                            <p class="text-xs text-slate-500 mb-1">Deskripsi</p>
                            <p class="text-slate-700">{{ $detailProduct->description }}</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- Modal Konfirmasi Hapus --}}
    @if($showDeleteModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50">
            <div class="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-sm p-6">
                <h3 class="text-base font-bold text-slate-800">Hapus Produk?</h3>
                <p class="text-sm text-slate-600 mt-2">Jika produk sudah memiliki riwayat transaksi, produk akan dinonaktifkan dan diarsipkan agar data historis tetap aman.</p>
                <div class="flex justify-end gap-2 mt-5">
                    <button wire:click="$set('showDeleteModal', false)" class="px-4 py-2 rounded-xl text-sm font-medium bg-slate-100 text-slate-700 hover:bg-slate-200 cursor-pointer">Batal</button>
                    <button wire:click="delete" class="px-4 py-2 rounded-xl text-sm font-semibold bg-red-600 text-white hover:bg-red-700 cursor-pointer">Ya, Lanjutkan</button>
                </div>
            </div>
        </div>
    @endif
</div>
