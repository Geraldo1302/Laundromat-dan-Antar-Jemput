<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head')
</head>
<body class="bg-white" data-user="{{ auth()->id() ?? 'guest' }}" @if (request()->routeIs('landing')) data-motion="landing" @endif>
@php
    $authUser = auth()->user();
    $nav = [
        ['Beranda', route('landing'), request()->routeIs('landing')],
        ['Layanan & Harga', route('landing').'#layanan', false],
        ['Cara Kerja', route('landing').'#cara-kerja', false],
        ['Cek Status', route('landing').'#cek-status', request()->routeIs('track')],
    ];
    // Admin/staff/kurir yang login tidak memakai navigasi beranda publik.
    if ($authUser && ! $authUser->isCustomer()) {
        $nav = [];
    }
@endphp

<a href="#konten" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-[60] focus:rounded-full focus:bg-sky-500 focus:px-4 focus:py-2 focus:text-white">Lewati ke konten</a>

{{-- ============ NAVBAR STICKY ============ --}}
<header class="sticky top-0 z-50 border-b border-slate-100 bg-white/90 backdrop-blur-md" x-data="{ open: false }" x-on:keydown.escape.window="open = false">
    <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:h-[72px]">
        @include('partials.logo')

        <nav class="hidden items-center gap-1 lg:flex" aria-label="Navigasi utama">
            @foreach ($nav as [$label, $href, $active])
                <a href="{{ $href }}" @class([
                    'rounded-full px-4 py-2 text-sm font-medium transition',
                    'bg-sky-50 text-sky-600' => $active,
                    'text-slate-600 hover:bg-slate-50 hover:text-sky-600' => ! $active,
                ])>{{ $label }}</a>
            @endforeach
        </nav>

        <div class="hidden items-center gap-2 lg:flex">
            @auth
                {{-- Tombol Dashboard di halaman awal hanya untuk pelanggan; admin/staff/kurir masuk lewat panel masing-masing. --}}
                @if ($authUser->isCustomer())
                    <a href="{{ route('customer.dashboard') }}" class="btn-primary btn-sm !px-5 !py-2.5 !text-sm">
                        <x-icon name="layout-dashboard" class="size-4" /> Dashboard
                    </a>
                @else
                    <form method="POST" action="{{ route('logout') }}">@csrf
                        <button class="btn-ghost !py-2 text-sm">Keluar</button>
                    </form>
                @endif
            @else
                <a href="{{ route('login') }}" class="btn-ghost !py-2 text-sm">Masuk</a>
                <a href="{{ route('register') }}" class="btn-primary !py-2 text-sm">Daftar</a>
            @endauth
        </div>

        <button type="button" class="grid size-10 place-items-center rounded-full border border-slate-200 text-slate-600 transition hover:bg-slate-50 lg:hidden"
                x-on:click="open = ! open" x-bind:aria-expanded="open" aria-controls="menu-mobile" aria-label="Buka menu">
            <x-icon name="menu" class="size-5" x-show="! open" />
            <x-icon name="x" class="size-5" x-cloak x-show="open" />
        </button>
    </div>

    {{-- Menu mobile / tablet --}}
    <div id="menu-mobile" x-cloak x-show="open"
         x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 translate-y-0" x-transition:leave-end="opacity-0 -translate-y-2"
         class="border-t border-slate-100 bg-white px-4 pb-5 pt-3 shadow-lg shadow-slate-200/50 lg:hidden">
        <nav class="flex flex-col gap-1" aria-label="Navigasi mobile">
            @foreach ($nav as [$label, $href, $active])
                <a href="{{ $href }}" x-on:click="open = false" @class([
                    'rounded-2xl px-4 py-3 text-sm font-medium',
                    'bg-sky-50 text-sky-600' => $active,
                    'text-slate-700 hover:bg-slate-50' => ! $active,
                ])>{{ $label }}</a>
            @endforeach
        </nav>
        <div class="mt-4 grid gap-2 sm:grid-cols-2">
            @auth
                @if ($authUser->isCustomer())
                    <a href="{{ route('customer.dashboard') }}" class="btn-primary w-full sm:col-span-2">Dashboard</a>
                @else
                    <form method="POST" action="{{ route('logout') }}" class="sm:col-span-2">@csrf
                        <button class="btn-ghost w-full">Keluar</button>
                    </form>
                @endif
            @else
                <a href="{{ route('login') }}" class="btn-ghost w-full">Masuk</a>
                <a href="{{ route('register') }}" class="btn-primary w-full">Daftar</a>
            @endauth
        </div>
    </div>
</header>

<main id="konten" class="wg-enter">
    @hasSection('full')
        @if (session('success') || session('error'))
            <div class="mx-auto max-w-7xl px-4 pt-6 sm:px-6">@include('partials.flash')</div>
        @endif
        @yield('full')
    @else
        <div class="bg-slate-50/70">
            <div class="mx-auto min-h-[60vh] max-w-7xl px-4 py-10 sm:px-6">
                @include('partials.flash')
                @yield('content')
            </div>
        </div>
    @endif
</main>

{{-- ============ FOOTER ============ --}}
<footer class="border-t border-slate-100 bg-white">
    <div class="mx-auto grid max-w-7xl gap-10 px-4 py-12 sm:px-6 md:grid-cols-2 lg:grid-cols-4">
        <div class="lg:pr-6">
            @include('partials.logo')
            <p class="mt-4 text-sm leading-relaxed text-slate-500">Laundry kiloan &amp; satuan dengan antar-jemput, penimbangan digital, dan pelacakan status real-time.</p>
        </div>

        <div>
            <h3 class="text-sm font-bold text-slate-800">Jam Operasional</h3>
            <ul class="mt-4 space-y-3 text-sm text-slate-600">
                <li class="flex gap-2.5"><x-icon name="clock" class="mt-0.5 size-4 text-sky-500" /> Setiap hari, {{ \App\Models\Setting::read('business_hours') }}</li>
                <li class="flex gap-2.5"><x-icon name="phone" class="mt-0.5 size-4 text-sky-500" /> {{ \App\Models\Setting::read('business_phone') }}</li>
            </ul>
        </div>

        <div>
            <h3 class="text-sm font-bold text-slate-800">Area Layanan</h3>
            <ul class="mt-4 space-y-3 text-sm text-slate-600">
                <li class="flex gap-2.5"><x-icon name="map-pin" class="mt-0.5 size-4 text-sky-500" /> {{ \App\Models\Setting::read('business_area') }}</li>
                <li class="flex gap-2.5"><x-icon name="truck" class="mt-0.5 size-4 text-sky-500" /> Antar-jemput sesuai zona</li>
                <li class="flex gap-2.5"><x-icon name="home" class="mt-0.5 size-4 text-sky-500" /> {{ \App\Models\Setting::read('business_address') }}</li>
            </ul>
        </div>

        <div>
            <h3 class="text-sm font-bold text-slate-800">Tautan Cepat</h3>
            <ul class="mt-4 space-y-2.5 text-sm">
                <li><a href="{{ route('landing') }}#layanan" class="text-slate-600 hover:text-sky-600">Layanan &amp; Harga</a></li>
                <li><a href="{{ route('landing') }}#cara-kerja" class="text-slate-600 hover:text-sky-600">Cara Kerja</a></li>
                <li><a href="{{ route('landing') }}#cek-status" class="text-slate-600 hover:text-sky-600">Cek Status Cucian</a></li>
                @guest
                    <li><a href="{{ route('login') }}" class="text-slate-600 hover:text-sky-600">Masuk</a></li>
                    <li><a href="{{ route('register') }}" class="text-slate-600 hover:text-sky-600">Daftar</a></li>
                @endguest
                <li><a href="{{ route('spa') }}" class="text-slate-600 hover:text-sky-600">Versi SPA</a></li>
            </ul>
        </div>
    </div>
    <div class="border-t border-slate-100">
        <p class="mx-auto max-w-7xl px-4 py-5 text-center text-xs text-slate-400 sm:px-6 sm:text-left">© {{ now()->year }} WashGo. Hak cipta dilindungi.</p>
    </div>
</footer>
@stack('scripts')
@include('partials.confirm-modal')
</body>
</html>
