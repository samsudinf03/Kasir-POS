<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Kasir POS' }} - {{ \App\Models\StoreSetting::current()->store_name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-slate-100 text-slate-800 antialiased flex flex-col">
    @php
        $store = \App\Models\StoreSetting::current();
        $user = auth()->user();
    @endphp

    <header class="h-14 bg-white border-b border-slate-200 px-4 flex items-center justify-between gap-3 shrink-0">
        <div class="flex items-center gap-3 min-w-0">
            <div class="w-8 h-8 rounded-lg bg-indigo-600 text-white flex items-center justify-center font-bold shrink-0">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
            </div>
            <div class="min-w-0">
                <p class="text-sm font-bold text-slate-800 truncate">{{ $store->store_name }}</p>
                <p class="text-[11px] text-slate-500">Kasir: {{ $user?->name }}</p>
            </div>
        </div>

        <div class="flex items-center gap-2">
            @if($user?->isAdmin())
                <a href="{{ route('dashboard') }}" class="px-3 py-1.5 rounded-lg text-xs font-medium bg-slate-100 text-slate-700 hover:bg-slate-200 transition">
                    Dashboard Admin
                </a>
            @endif
            <a href="{{ route('transactions.index') }}" class="px-3 py-1.5 rounded-lg text-xs font-medium bg-indigo-50 text-indigo-700 hover:bg-indigo-100 transition">
                Riwayat Transaksi
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-medium text-red-600 hover:bg-red-50 transition cursor-pointer">
                    Keluar
                </button>
            </form>
        </div>
    </header>

    <main class="flex-1 flex flex-col min-h-0 overflow-x-hidden">
        {{ $slot }}
    </main>

    {{-- Toast Notification --}}
    <div
        x-data="{
            show: false,
            message: '',
            type: 'success',
            timer: null,
            notify(detail) {
                this.message = detail.message || '';
                this.type = detail.type || 'success';
                this.show = true;
                clearTimeout(this.timer);
                this.timer = setTimeout(() => { this.show = false; }, 3500);
            }
        }"
        @notify.window="notify($event.detail)"
        x-show="show"
        x-transition
        class="fixed bottom-5 left-5 z-50 max-w-sm px-4 py-3 rounded-xl shadow-lg border text-sm font-medium"
        :class="type === 'error' ? 'bg-red-50 border-red-200 text-red-800' : 'bg-emerald-50 border-emerald-200 text-emerald-800'"
        style="display: none;"
    >
        <span x-text="message"></span>
    </div>

    @livewireScripts
</body>
</html>
