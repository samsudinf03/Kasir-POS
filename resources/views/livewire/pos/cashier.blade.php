<div
    x-data="posCart({
        taxEnabled: @js($taxEnabled),
        taxPercentage: @js($taxPercentage),
    })"
    @pos-add-product.window="addProduct($event.detail.product)"
    @pos-checkout-success.window="resetCart()"
    @keydown.window="handleShortcut($event)"
    class="flex-1 flex flex-col lg:flex-row min-h-0"
>
    {{-- Panel Kiri: Katalog Produk --}}
    <section class="flex-1 flex flex-col min-w-0 p-4 gap-4 lg:overflow-y-auto">
        {{-- Search & Barcode Bar --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-3.5 shadow-sm space-y-3">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div class="relative">
                    <input
                        x-ref="searchInput"
                        type="text"
                        wire:model.live.debounce.250ms="search"
                        placeholder="Cari nama produk atau SKU... (F2)"
                        class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                    >
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-slate-400 absolute left-3.5 top-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                </div>

                <form wire:submit="scanBarcode" class="relative flex gap-2">
                    <input
                        x-ref="barcodeInput"
                        type="text"
                        wire:model="barcodeInput"
                        placeholder="Scan barcode lalu Enter... (F3)"
                        class="flex-1 pl-10 pr-4 py-2.5 rounded-xl border border-slate-300 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-indigo-500"
                    >
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-slate-400 absolute left-3.5 top-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 5v14"/><path d="M8 5v14"/><path d="M12 5v14"/><path d="M17 5v14"/><path d="M21 5v14"/></svg>
                    <button type="submit" class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold cursor-pointer">
                        Scan
                    </button>
                </form>
            </div>

            {{-- Filter Kategori --}}
            <div class="flex items-center gap-2 overflow-x-auto pb-1">
                <button
                    type="button"
                    wire:click="$set('categoryId', '')"
                    class="px-3 py-1.5 rounded-xl text-xs font-semibold whitespace-nowrap cursor-pointer transition {{ $categoryId === '' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}"
                >
                    Semua Kategori
                </button>
                @foreach($categories as $category)
                    <button
                        type="button"
                        wire:click="$set('categoryId', '{{ $category->id }}')"
                        class="px-3 py-1.5 rounded-xl text-xs font-semibold whitespace-nowrap cursor-pointer transition {{ (string) $categoryId === (string) $category->id ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}"
                    >
                        {{ $category->name }}
                    </button>
                @endforeach
            </div>
        </div>

        {{-- Grid Produk --}}
        <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-3">
            @forelse($products as $product)
                <button
                    type="button"
                    @click="addProduct({
                        id: {{ $product->id }},
                        name: @js($product->name),
                        sku: @js($product->sku),
                        price: {{ $product->selling_price }},
                        stock: {{ $product->stock }},
                        unit: @js($product->unit)
                    })"
                    @if($product->stock <= 0) disabled @endif
                    class="bg-white rounded-2xl border border-slate-200 p-3 text-left shadow-sm hover:border-indigo-400 hover:shadow transition flex flex-col justify-between gap-2 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
                >
                    <div>
                        <div class="aspect-[4/3] rounded-xl bg-slate-100 overflow-hidden mb-2.5 flex items-center justify-center">
                            @if($product->image)
                                <img src="{{ asset('storage/'.$product->image) }}" alt="{{ $product->name }}" loading="lazy" class="w-full h-full object-cover">
                            @else
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8 text-slate-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>
                            @endif
                        </div>
                        <p class="text-xs font-semibold text-slate-800 line-clamp-2 leading-snug">{{ $product->name }}</p>
                        <p class="text-[11px] text-slate-400 font-mono mt-0.5">{{ $product->sku }}</p>
                    </div>

                    <div class="pt-2 border-t border-slate-100 flex items-center justify-between gap-1">
                        <span class="text-sm font-bold text-indigo-700 tabular-nums">Rp {{ number_format($product->selling_price, 0, ',', '.') }}</span>
                        <span class="text-[11px] px-2 py-0.5 rounded-full font-semibold {{ $product->stock <= 0 ? 'bg-red-100 text-red-700' : ($product->stock <= $product->minimum_stock ? 'bg-amber-100 text-amber-700' : 'bg-emerald-50 text-emerald-700') }}">
                            {{ $product->stock <= 0 ? 'Habis' : 'Stok '.$product->stock }}
                        </span>
                    </div>
                </button>
            @empty
                <div class="col-span-full bg-white rounded-2xl border border-slate-200 p-10 text-center text-sm text-slate-500">
                    Tidak ada produk aktif yang ditemukan.
                </div>
            @endforelse
        </div>
    </section>

    {{-- Panel Kanan: Keranjang & Pembayaran --}}
    <aside class="w-full lg:w-[420px] xl:w-[450px] bg-white border-t lg:border-t-0 lg:border-l border-slate-200 flex flex-col shrink-0">
        <div class="px-4 py-3 border-b border-slate-200 flex items-center justify-between">
            <div>
                <h2 class="text-sm font-bold text-slate-800">Keranjang Belanja</h2>
                <p class="text-[11px] text-slate-500">
                    <span x-text="totalItems"></span> item • F2 Cari • F3 Barcode • F4 Bayar • F8 Proses
                </p>
            </div>
            <button
                type="button"
                @click="resetCart()"
                x-show="cart.length > 0"
                class="text-xs font-semibold text-red-600 hover:underline cursor-pointer"
            >
                Kosongkan
            </button>
        </div>

        {{-- Daftar Item Keranjang --}}
        <div class="flex-1 overflow-y-auto divide-y divide-slate-100 px-4 max-h-[40vh] lg:max-h-none">
            <template x-if="cart.length === 0">
                <div class="py-14 text-center text-slate-400 text-sm">
                    Keranjang masih kosong. Klik produk atau scan barcode untuk menambahkan.
                </div>
            </template>

            <template x-for="(item, index) in cart" :key="item.id">
                <div
                    @click="selectedIndex = index"
                    :class="selectedIndex === index ? 'bg-indigo-50/50 -mx-2 px-2 rounded-xl' : ''"
                    class="py-3 flex items-center justify-between gap-3 transition"
                >
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-semibold text-slate-800 truncate" x-text="item.name"></p>
                        <p class="text-xs text-slate-500 tabular-nums">
                            <span x-text="formatRupiah(item.price)"></span> × <span x-text="item.quantity"></span>
                        </p>
                    </div>

                    <div class="flex items-center gap-1.5 shrink-0">
                        <button type="button" @click.stop="decrement(index)" class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-sm cursor-pointer">-</button>
                        <input
                            type="number"
                            min="1"
                            :max="item.stock"
                            x-model.number="item.quantity"
                            @change="clampQuantity(index)"
                            class="w-12 text-center py-1 rounded-lg border border-slate-200 text-xs font-semibold tabular-nums"
                        >
                        <button type="button" @click.stop="increment(index)" class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-sm cursor-pointer">+</button>
                    </div>

                    <div class="text-right shrink-0 min-w-[82px]">
                        <p class="text-sm font-bold text-slate-800 tabular-nums" x-text="formatRupiah(item.price * item.quantity)"></p>
                        <button type="button" @click.stop="removeItem(index)" class="text-[11px] text-red-500 hover:text-red-700 cursor-pointer">Hapus</button>
                    </div>
                </div>
            </template>
        </div>

        {{-- Ringkasan & Input Pembayaran --}}
        <div class="p-4 border-t border-slate-200 bg-slate-50 space-y-3">
            <div class="space-y-1.5 text-sm">
                <div class="flex justify-between text-slate-600">
                    <span>Subtotal</span>
                    <span class="font-semibold tabular-nums" x-text="formatRupiah(subtotal)"></span>
                </div>

                <div class="flex items-center justify-between gap-2 text-slate-600">
                    <span>Diskon (Rp)</span>
                    <input
                        type="number"
                        min="0"
                        :max="subtotal"
                        x-model.number="discount"
                        class="w-32 px-2.5 py-1 rounded-lg border border-slate-300 bg-white text-right text-sm tabular-nums focus:outline-none focus:ring-2 focus:ring-indigo-500"
                    >
                </div>

                <template x-if="taxEnabled">
                    <div class="flex justify-between text-slate-600">
                        <span>Pajak (<span x-text="taxPercentage"></span>%)</span>
                        <span class="font-semibold tabular-nums" x-text="formatRupiah(taxAmount)"></span>
                    </div>
                </template>

                <div class="flex justify-between text-base font-bold text-slate-900 pt-2 border-t border-slate-200">
                    <span>Grand Total</span>
                    <span class="text-indigo-700 tabular-nums" x-text="formatRupiah(grandTotal)"></span>
                </div>
            </div>

            {{-- Metode Pembayaran --}}
            <div class="grid grid-cols-3 gap-2">
                <button type="button" @click="setPaymentMethod('cash')" :class="paymentMethod === 'cash' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-100'" class="py-2 rounded-xl border text-xs font-semibold cursor-pointer transition">Tunai</button>
                <button type="button" @click="setPaymentMethod('qris')" :class="paymentMethod === 'qris' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-100'" class="py-2 rounded-xl border text-xs font-semibold cursor-pointer transition">QRIS</button>
                <button type="button" @click="setPaymentMethod('transfer')" :class="paymentMethod === 'transfer' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-100'" class="py-2 rounded-xl border text-xs font-semibold cursor-pointer transition">Transfer</button>
            </div>

            {{-- Nominal Bayar & Kembalian --}}
            <div class="space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <label class="text-xs font-semibold text-slate-600">Uang Diterima (F4)</label>
                    <button type="button" @click="paidAmount = grandTotal" class="text-xs font-semibold text-indigo-600 hover:underline cursor-pointer">Uang Pas</button>
                </div>
                <input
                    x-ref="paidInput"
                    type="number"
                    min="0"
                    x-model.number="paidAmount"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white text-right text-lg font-bold tabular-nums focus:outline-none focus:ring-2 focus:ring-indigo-500"
                >

                <div class="flex justify-between text-sm pt-1">
                    <span class="text-slate-600 font-medium">Kembalian</span>
                    <span
                        class="font-bold tabular-nums"
                        :class="paidAmount >= grandTotal ? 'text-emerald-600' : 'text-red-600'"
                        x-text="paidAmount >= grandTotal ? formatRupiah(changeAmount) : 'Kurang ' + formatRupiah(grandTotal - paidAmount)"
                    ></span>
                </div>
            </div>

            <button
                type="button"
                @click="submitCheckout()"
                :disabled="cart.length === 0 || paidAmount < grandTotal || isSubmitting"
                class="w-full py-3.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-sm shadow-sm transition cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
            >
                <span x-show="!isSubmitting">Proses Pembayaran (F8)</span>
                <span x-show="isSubmitting">Menyimpan Transaksi...</span>
            </button>
        </div>
    </aside>

    {{-- Modal Transaksi Berhasil & Cetak Struk --}}
    @if($showSuccessModal && $lastTransactionId)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50">
            <div class="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-sm p-6 text-center space-y-4">
                <div class="w-12 h-12 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center mx-auto">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                </div>

                <div>
                    <h3 class="text-lg font-bold text-slate-800">Pembayaran Berhasil!</h3>
                    <p class="text-xs font-mono text-slate-500 mt-1">{{ $lastInvoiceNumber }}</p>
                </div>

                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                    <p class="text-xs text-slate-500">Kembalian</p>
                    <p class="text-xl font-bold text-emerald-600 tabular-nums">Rp {{ number_format($lastChangeAmount, 0, ',', '.') }}</p>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <a
                        href="{{ route('transactions.receipt', ['transaction' => $lastTransactionId, 'size' => '58mm']) }}"
                        target="_blank"
                        class="py-2.5 px-3 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold transition"
                    >
                        Cetak Struk 58mm
                    </a>
                    <a
                        href="{{ route('transactions.receipt', ['transaction' => $lastTransactionId, 'size' => '80mm']) }}"
                        target="_blank"
                        class="py-2.5 px-3 rounded-xl bg-slate-700 hover:bg-slate-800 text-white text-xs font-semibold transition"
                    >
                        Cetak Struk 80mm
                    </a>
                </div>

                <button
                    type="button"
                    wire:click="closeSuccessModal"
                    class="w-full py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold cursor-pointer"
                >
                    Transaksi Baru (ESC)
                </button>
            </div>
        </div>
    @endif

    <script>
        function posCart(config) {
            return {
                cart: [],
                discount: 0,
                paidAmount: 0,
                paymentMethod: 'cash',
                selectedIndex: null,
                isSubmitting: false,
                checkoutToken: self.crypto?.randomUUID ? self.crypto.randomUUID() : String(Date.now()),
                taxEnabled: config.taxEnabled,
                taxPercentage: config.taxPercentage,

                get totalItems() {
                    return this.cart.reduce((sum, item) => sum + Number(item.quantity || 0), 0);
                },
                get subtotal() {
                    return this.cart.reduce((sum, item) => sum + (Number(item.price) * Number(item.quantity || 0)), 0);
                },
                get validDiscount() {
                    const d = Math.max(0, Number(this.discount || 0));
                    return Math.min(d, this.subtotal);
                },
                get taxAmount() {
                    if (!this.taxEnabled || this.taxPercentage <= 0) return 0;
                    const base = Math.max(0, this.subtotal - this.validDiscount);
                    return Math.round(base * (this.taxPercentage / 100));
                },
                get grandTotal() {
                    return Math.max(0, this.subtotal - this.validDiscount + this.taxAmount);
                },
                get changeAmount() {
                    return Math.max(0, Number(this.paidAmount || 0) - this.grandTotal);
                },
                formatRupiah(value) {
                    return 'Rp ' + Number(value || 0).toLocaleString('id-ID');
                },
                addProduct(product) {
                    if (product.stock <= 0) {
                        window.dispatchEvent(new CustomEvent('notify', { detail: { message: 'Stok produk habis.', type: 'error' } }));
                        return;
                    }
                    const existingIndex = this.cart.findIndex(i => i.id === product.id);
                    if (existingIndex !== -1) {
                        if (this.cart[existingIndex].quantity >= product.stock) {
                            window.dispatchEvent(new CustomEvent('notify', { detail: { message: 'Jumlah melebihi stok tersedia (' + product.stock + ').', type: 'error' } }));
                            return;
                        }
                        this.cart[existingIndex].quantity++;
                        this.selectedIndex = existingIndex;
                    } else {
                        this.cart.push({
                            id: product.id,
                            name: product.name,
                            sku: product.sku,
                            price: Number(product.price),
                            stock: Number(product.stock),
                            quantity: 1,
                        });
                        this.selectedIndex = this.cart.length - 1;
                    }
                    if (this.paymentMethod !== 'cash') {
                        this.paidAmount = this.grandTotal;
                    }
                },
                increment(index) {
                    const item = this.cart[index];
                    if (item.quantity >= item.stock) {
                        window.dispatchEvent(new CustomEvent('notify', { detail: { message: 'Stok maksimal tercapai.', type: 'error' } }));
                        return;
                    }
                    item.quantity++;
                },
                decrement(index) {
                    if (this.cart[index].quantity > 1) {
                        this.cart[index].quantity--;
                    } else {
                        this.removeItem(index);
                    }
                },
                clampQuantity(index) {
                    const item = this.cart[index];
                    if (!item.quantity || item.quantity < 1) item.quantity = 1;
                    if (item.quantity > item.stock) {
                        item.quantity = item.stock;
                        window.dispatchEvent(new CustomEvent('notify', { detail: { message: 'Stok maksimal hanya ' + item.stock, type: 'error' } }));
                    }
                },
                removeItem(index) {
                    this.cart.splice(index, 1);
                    this.selectedIndex = null;
                },
                setPaymentMethod(method) {
                    this.paymentMethod = method;
                    if (method !== 'cash') {
                        this.paidAmount = this.grandTotal;
                    }
                },
                resetCart() {
                    this.cart = [];
                    this.discount = 0;
                    this.paidAmount = 0;
                    this.paymentMethod = 'cash';
                    this.selectedIndex = null;
                    this.isSubmitting = false;
                    this.checkoutToken = self.crypto?.randomUUID ? self.crypto.randomUUID() : String(Date.now());
                },
                async submitCheckout() {
                    if (this.cart.length === 0 || this.paidAmount < this.grandTotal || this.isSubmitting) return;
                    this.isSubmitting = true;
                    const items = this.cart.map(i => ({ product_id: i.id, quantity: Number(i.quantity) }));
                    try {
                        await this.$wire.processCheckout(
                            items,
                            this.validDiscount,
                            Number(this.paidAmount || 0),
                            this.paymentMethod,
                            this.checkoutToken
                        );
                    } finally {
                        this.isSubmitting = false;
                    }
                },
                handleShortcut(e) {
                    const tag = (e.target.tagName || '').toLowerCase();
                    const isTyping = tag === 'input' || tag === 'textarea' || tag === 'select';

                    if (e.key === 'F2') {
                        e.preventDefault();
                        this.$refs.searchInput?.focus();
                    } else if (e.key === 'F3') {
                        e.preventDefault();
                        this.$refs.barcodeInput?.focus();
                    } else if (e.key === 'F4') {
                        e.preventDefault();
                        this.$refs.paidInput?.focus();
                        this.$refs.paidInput?.select();
                    } else if (e.key === 'F8') {
                        e.preventDefault();
                        this.submitCheckout();
                    } else if (e.key === 'Escape') {
                        this.$wire.closeSuccessModal();
                    } else if (e.key === 'Delete' && !isTyping && this.selectedIndex !== null) {
                        e.preventDefault();
                        this.removeItem(this.selectedIndex);
                    }
                }
            };
        }
    </script>
</div>
