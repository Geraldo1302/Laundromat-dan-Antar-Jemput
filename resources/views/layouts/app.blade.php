<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head')
</head>
<body class="bg-slate-50" data-user="{{ auth()->id() }}">
@php
    $user = auth()->user();
    $initial = \Illuminate\Support\Str::of($user->name)->substr(0, 1)->upper();
    $staffTab = request()->query('tab', $user->isAdmin() ? 'pickup' : 'new');

    // Setiap item: route, label, ikon, active (bool), params (opsional),
    // hash (opsional: panel di halaman yang sama), default (panel pembuka), page (sedang di halaman itu?)
    $item = fn (string $route, string $label, string $icon, bool $active, array $extra = []) =>
        array_merge(compact('route', 'label', 'icon', 'active'), $extra);

    $panel = function (string $route, string $pattern, array $defs) use ($item) {
        $onPage = request()->routeIs($pattern);
        $out = [];
        foreach ($defs as $i => [$hash, $label, $icon]) {
            $out[] = $item($route, $label, $icon, false, ['hash' => $hash, 'default' => $i === 0, 'page' => $onPage]);
        }

        return $out;
    };

    // "Pesanan Baru" (konfirmasi pesanan) hanya untuk staff; admin tidak memiliki menu ini.
    $staffLinks = array_values(array_filter([
        $user->isAdmin() ? null : $item('staff.queue', 'Pesanan Baru', 'clipboard-list', request()->routeIs('staff.*') && $staffTab === 'new', ['params' => ['tab' => 'new']]),
        $item('staff.queue', 'Jemput / Terima Cucian', 'map-pin', request()->routeIs('staff.*') && $staffTab === 'pickup', ['params' => ['tab' => 'pickup']]),
        $item('staff.queue', 'Proses Outlet', 'washing-machine', request()->routeIs('staff.*') && $staffTab === 'outlet', ['params' => ['tab' => 'outlet']]),
        $item('staff.queue', 'Serah Terima', 'truck', request()->routeIs('staff.*') && $staffTab === 'delivery', ['params' => ['tab' => 'delivery']]),
    ]));

    $courierTab = request()->query('tab', 'pickup');
    $courierLinks = [
        $item('courier.dashboard', 'Tugas Penjemputan', 'map-pin', request()->routeIs('courier.*') && $courierTab === 'pickup', ['params' => ['tab' => 'pickup']]),
        $item('courier.dashboard', 'Tugas Pengantaran', 'truck', request()->routeIs('courier.*') && $courierTab === 'delivery', ['params' => ['tab' => 'delivery']]),
        $item('courier.dashboard', 'Riwayat Pengantaran', 'clock', request()->routeIs('courier.*') && $courierTab === 'history', ['params' => ['tab' => 'history']]),
        $item('courier.sop', 'Profil & SOP', 'shield-check', request()->routeIs('courier.sop*')),
    ];

    $menu = match (true) {
        $user->isAdmin() => [
            'Ringkasan' => $panel('admin.dashboard', 'admin.dashboard', [
                ['ringkasan', 'Ringkasan', 'layout-dashboard'],
                ['omzet', 'Omzet & Layanan', 'bar-chart'],
                ['terbaru', 'Pesanan Terbaru', 'clipboard-list'],
            ]),
            'Transaksi' => [
                $item('admin.orders.index', 'Semua Transaksi', 'clipboard-list', request()->routeIs('admin.orders.*')),
                $item('admin.assignments.index', 'Penugasan Kurir', 'package', request()->routeIs('admin.assignments.*')),
                $item('admin.reports.index', 'Laporan Pendapatan', 'file-text', request()->routeIs('admin.reports.*')),
            ],
            'Antrean Staff' => $staffLinks,
            'Kelola' => [
                $item('admin.services.index', 'Layanan & Harga', 'tag', request()->routeIs('admin.services.*')),
                $item('admin.customers.index', 'Data Customer', 'users', request()->routeIs('admin.customers.*')),
                $item('admin.courier-applications.index', 'Verifikasi Kurir', 'shield-check', request()->routeIs('admin.courier-applications.*')),
                $item('admin.couriers.index', 'Petugas Kurir', 'truck', request()->routeIs('admin.couriers.*')),
                $item('admin.users.index', 'Akun Admin & Staff', 'shield-check', request()->routeIs('admin.users.*')),
                $item('admin.settings.edit', 'Pengaturan Sistem', 'settings', request()->routeIs('admin.settings.*')),
            ],
        ],
        $user->isStaff() => [
            'Antrean Operasional' => $staffLinks,
        ],
        $user->isCourier() => [
            'Tugas Kurir' => $courierLinks,
        ],
        default => [
            'Dashboard' => $panel('customer.dashboard', 'customer.dashboard', [
                ['ringkasan', 'Ringkasan', 'layout-dashboard'],
                ['aktif', 'Cucian Aktif', 'washing-machine'],
                ['riwayat', 'Riwayat Pesanan', 'clock'],
                ['transaksi', 'Transaksi', 'banknote'],
                ['lacak', 'Lacak Pesanan', 'map-pin'],
            ]),
            'Layanan' => [
                $item('customer.orders.create', 'Pesan Laundry', 'plus', request()->routeIs('customer.orders.create')),
                $item('customer.payments.index', 'Riwayat Pembayaran', 'banknote', request()->routeIs('customer.payments.*')),
                $item('customer.addresses.index', 'Alamat Saya', 'map-pin', request()->routeIs('customer.addresses.*')),
            ],
        ],
    };

    // Angka pemberitahuan per menu (admin, staff, kurir): mis. "Tugas Pengantaran (1)".
    $badges = \App\Support\NavBadges::for($user);
    $totalBadges = array_sum($badges);

    // Semua kunci panel yang ada di halaman ini (untuk menentukan panel default saat hash kosong).
    $pageHashes = collect($menu)->flatten(1)->where('page', true)->pluck('hash')->values()->all();

    $linkBase = 'group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition';
    $linkOn = 'bg-sky-50 font-semibold text-sky-600';
    $linkOff = 'font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-800';
@endphp

<div class="min-h-screen lg:flex"
     x-data="{
        sidebar: false,
        hash: window.location.hash,
        pageHashes: @js($pageHashes),
        isHash(h, isDefault) {
            const cur = this.hash.replace('#', '');
            return cur === h || (isDefault && ! this.pageHashes.includes(cur));
        },
     }"
     x-on:hashchange.window="hash = window.location.hash"
     x-on:keydown.escape.window="sidebar = false">

    {{-- Overlay (mobile) --}}
    <div x-cloak x-show="sidebar" x-transition.opacity class="fixed inset-0 z-40 bg-slate-900/40 backdrop-blur-sm lg:hidden" x-on:click="sidebar = false" aria-hidden="true"></div>

    {{-- ============ SIDEBAR ============ --}}
    <aside id="sidebar" aria-label="Menu dashboard"
           class="fixed inset-y-0 left-0 z-50 flex w-72 max-w-[85vw] flex-col border-r border-slate-100 bg-white transition-transform duration-200 ease-out lg:sticky lg:top-0 lg:z-auto lg:h-screen lg:w-64 lg:max-w-none lg:shrink-0 lg:translate-x-0"
           x-bind:class="sidebar ? 'translate-x-0 shadow-2xl' : '-translate-x-full'">
        <div class="flex h-16 items-center justify-between border-b border-slate-100 px-5">
            @include('partials.logo')
            <button type="button" class="grid size-9 place-items-center rounded-full text-slate-500 hover:bg-slate-100 lg:hidden" x-on:click="sidebar = false" aria-label="Tutup menu">
                <x-icon name="x" class="size-5" />
            </button>
        </div>

        <nav data-lenis-prevent class="flex-1 space-y-6 overflow-y-auto px-3 py-5">
            @foreach ($menu as $group => $items)
                <div>
                    <p class="mb-2 px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ $group }}</p>
                    <ul class="space-y-1">
                        @foreach ($items as $it)
                            @php
                                $hasHash = isset($it['hash']);
                                $href = route($it['route'], $it['params'] ?? []).($hasHash ? '#'.$it['hash'] : '');
                            @endphp
                            <li>
                                <a href="{{ $href }}" x-on:click="sidebar = false"
                                   @if ($it['active']) aria-current="page" @endif
                                   @if ($hasHash && $it['page'])
                                       x-bind:class="isHash(@js($it['hash']), @js($it['default'])) ? @js($linkOn) : @js($linkOff)"
                                   @endif
                                   @class([$linkBase, $linkOn => $it['active'], $linkOff => ! $it['active'] && ! ($hasHash && $it['page'])])>
                                    <x-icon :name="$it['icon']" class="size-5 opacity-80" />
                                    {{ $it['label'] }}
                                    @php $badge = $badges[$it['route'].(isset($it['params']['tab']) ? ':'.$it['params']['tab'] : '')] ?? 0; @endphp
                                    @if ($badge > 0)
                                        <span class="wg-badge ml-auto" aria-label="{{ $badge }} pemberitahuan">{{ $badge > 99 ? '99+' : $badge }}</span>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach

            <div>
                <p class="mb-2 px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400">Akun</p>
                <ul class="space-y-1">
                    <li>
                        <a href="{{ route('profile.edit') }}" @class([
                            'group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition',
                            'bg-sky-50 font-semibold text-sky-600' => request()->routeIs('profile.*'),
                            'font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-800' => ! request()->routeIs('profile.*'),
                        ])>
                            <x-icon name="user" :class="request()->routeIs('profile.*') ? 'size-5 text-sky-500' : 'size-5 text-slate-400 group-hover:text-sky-500'" />
                            Profil Saya
                        </a>
                    </li>
                    {{-- Tautan kembali ke beranda (landing page) hanya untuk pelanggan; admin/staff/kurir tetap di panelnya. --}}
                    @if ($user->isCustomer())
                        <li>
                            <a href="{{ route('landing') }}" class="group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-slate-600 transition hover:bg-slate-50 hover:text-slate-800">
                                <x-icon name="home" class="size-5 text-slate-400 group-hover:text-sky-500" /> Ke Beranda
                            </a>
                        </li>
                    @endif
                </ul>
            </div>
        </nav>

        <div class="border-t border-slate-100 p-3">
            <div class="flex items-center gap-3 rounded-2xl bg-slate-50 p-3">
                <span class="grid size-10 shrink-0 place-items-center rounded-full bg-sky-100 text-sm font-bold text-sky-700">{{ $initial }}</span>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold text-slate-800">{{ $user->name }}</p>
                    <p class="truncate text-xs text-slate-500">{{ $user->role->label() }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="grid size-9 place-items-center rounded-full text-slate-500 transition hover:bg-white hover:text-rose-600" aria-label="Keluar" title="Keluar">
                        <x-icon name="log-out" class="size-5" />
                    </button>
                </form>
            </div>
        </div>
    </aside>

    {{-- ============ KONTEN ============ --}}
    <div class="flex min-w-0 flex-1 flex-col">
        <header class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-slate-100 bg-white/90 px-4 backdrop-blur-md sm:px-6 lg:px-8">
            <button type="button" class="relative grid size-10 place-items-center rounded-full border border-slate-200 text-slate-600 hover:bg-slate-50 lg:hidden"
                    x-on:click="sidebar = true" aria-controls="sidebar" aria-label="Buka menu">
                <x-icon name="menu" class="size-5" />
                @if ($totalBadges > 0)<span class="wg-badge absolute -right-1 -top-1 scale-90">{{ $totalBadges > 99 ? '99+' : $totalBadges }}</span>@endif
            </button>
            <p class="min-w-0 flex-1 truncate text-sm font-semibold text-slate-800 sm:text-base">@yield('title', 'WashGo')</p>
            @php
                $unreadCount = $user->unreadNotifications()->count();
                $latestAlerts = $user->notifications()->latest()->limit(6)->get();
            @endphp
            <div class="relative" x-data="{ open: false }" x-on:keydown.escape.window="open = false">
                <button type="button" class="relative grid size-10 place-items-center rounded-full border border-slate-200 text-slate-600 hover:bg-slate-50"
                        x-on:click="open = !open" aria-label="Notifikasi ({{ $unreadCount }} belum dibaca)" aria-haspopup="true" x-bind:aria-expanded="open">
                    <x-icon name="bell" class="size-5" />
                    @if ($unreadCount > 0)<span class="absolute -right-0.5 -top-0.5 grid min-w-5 place-items-center rounded-full bg-rose-500 px-1 text-[10px] font-bold text-white">{{ $unreadCount > 9 ? '9+' : $unreadCount }}</span>@endif
                </button>
                <div x-show="open" x-cloak x-on:click.outside="open = false" class="absolute right-0 z-40 mt-2 w-80 max-w-[85vw] overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-xl">
                    <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                        <p class="text-sm font-bold text-slate-800">Notifikasi</p>
                        @if ($unreadCount > 0)
                            <form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button class="text-xs font-semibold text-sky-600 hover:underline">Tandai semua dibaca</button></form>
                        @endif
                    </div>
                    <ul data-lenis-prevent class="max-h-80 divide-y divide-slate-100 overflow-y-auto">
                        @forelse ($latestAlerts as $alert)
                            <li>
                                <a href="{{ route('notifications.read', $alert->id) }}" @class(['block px-4 py-3 text-xs hover:bg-slate-50', 'bg-sky-50/60' => $alert->read_at === null])>
                                    <p class="font-semibold text-slate-800">{{ $alert->data['title'] ?? 'Notifikasi' }}</p>
                                    <p class="mt-0.5 text-slate-600">{{ $alert->data['message'] ?? '' }}</p>
                                    <p class="mt-1 text-[11px] text-slate-400">{{ $alert->created_at->diffForHumans() }}</p>
                                </a>
                            </li>
                        @empty
                            <li class="px-4 py-6 text-center text-xs text-slate-500">Belum ada notifikasi.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
            <span class="badge hidden border-sky-100 bg-sky-50 text-sky-700 sm:inline-flex">{{ $user->role->label() }}</span>
            <a href="{{ route('profile.edit') }}" class="grid size-9 place-items-center rounded-full bg-sky-100 text-sm font-bold text-sky-700 lg:hidden" aria-label="Profil">{{ $initial }}</a>
        </header>

        <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
            <div class="wg-enter mx-auto w-full max-w-6xl">
                @include('partials.flash')
                @yield('content')
            </div>
        </main>
    </div>
</div>
@include('partials.welcome')
@include('partials.confirm-modal')
@stack('scripts')
</body>
</html>