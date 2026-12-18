<div class="max-w-2xl">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
        <h2 class="text-base font-bold text-slate-800 mb-1">Identitas Toko & Konfigurasi Struk</h2>
        <p class="text-xs text-slate-500 mb-5">Informasi ini akan tampil pada header aplikasi, halaman kasir, dan struk belanja.</p>

        <form wire:submit="save" class="space-y-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Nama Toko</label>
                <input type="text" wire:model="store_name" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                @error('store_name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Alamat Toko</label>
                <textarea wire:model="store_address" rows="2" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"></textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Nomor Telepon</label>
                    <input type="text" wire:model="store_phone" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Ukuran Kertas Thermal</label>
                    <select wire:model="receipt_paper_size" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        <option value="58mm">Thermal 58 mm</option>
                        <option value="80mm">Thermal 80 mm</option>
                    </select>
                </div>
            </div>

            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
                <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-700 cursor-pointer">
                    <input type="checkbox" wire:model="tax_enabled" class="rounded border-slate-300 text-indigo-600">
                    <span>Aktifkan Pajak Otomatis di Kasir POS</span>
                </label>

                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Persentase Pajak (%)</label>
                    <input type="number" step="0.1" min="0" max="100" wire:model="tax_percentage" class="w-36 px-3 py-2 rounded-xl border border-slate-300 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    @error('tax_percentage') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Pesan Penutup Struk</label>
                <textarea wire:model="receipt_footer" rows="2" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"></textarea>
            </div>

            <div class="pt-2">
                <button type="submit" wire:loading.attr="disabled" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-sm transition cursor-pointer">
                    Simpan Pengaturan
                </button>
            </div>
        </form>
    </div>
</div>
