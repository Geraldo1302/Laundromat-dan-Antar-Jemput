@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
@php
    use App\Enums\OrderStatus;
    use App\Enums\PaymentStatus;

    $steps = count(OrderStatus::flow());
    $progressOf = fn ($order) => (int) round(($order->status->position() + 1) / $steps * 100);

    // Tagihan yang sudah ditimbang tapi belum lunas (dari cucian aktif).
    $unpaid = $activeOrders->filter(fn ($o) => $o->isWeighed() && ! $o->isPaid());
    $unpaidTotal = (int) $unpaid->sum('total_price');

    $historyRows = $history->getCollection();
    $default = request()->has('page') ? 'riwayat' : 'ringkasan';
    $panelKeys = ['ringkasan', 'aktif', 'riwayat', 'transaksi', 'lacak'];
@endphp

<x-panels :default="$default" :keys="$panelKeys">
    {{-- ====================================================== --}}
    {{-- PANEL 1 — RINGKASAN                                    --}}
    {{-- ====================================================== --}}
    <x-panel name="ringkasan">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm text-slate-500">Halo, selamat datang kembali</p>
                <h2 class="text-2xl font-extrabold tracking-tight text-slate-800 sm:text-3xl">{{ auth()->user()->name }}</h2>
            </div>
            <a href="{{ route('customer.orders.create') }}" class="btn-accent">
                Pesan Laundry
            </a>
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <x-stat-card label="Cucian aktif" :value="$activeOrders->count()" sub="sedang berjalan" icon="washing-machine" tone="sky" />
            <x-stat-card label="Total pesanan" :value="$totalOrders" sub="sepanjang waktu" icon="file-text" tone="amber" />
            <x-stat-card label="Total pembayaran" :value="'Rp '.number_format($totalSpent, 0, ',', '.')" sub="pesanan lunas" icon="banknote" tone="emerald" />
        </div>

        @if ($unpaid->isNotEmpty())
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                <p><span class="font-semibold">{{ $unpaid->count() }} tagihan</span> menunggu pembayaran senilai <span class="font-bold">@rupiah($unpaidTotal)</span>.</p>
                <a href="#transaksi" class="btn btn-sm border border-amber-300 bg-white text-amber-800 hover:bg-amber-100">Lihat tagihan</a>
            </div>
        @endif

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                ['aktif', 'Cucian Aktif', 'Pantau progres cucian yang sedang berjalan.', 'washing-machine'],
                ['riwayat', 'Riwayat Pesanan', 'Semua pesanan Anda, dari yang terbaru.', 'clock'],
                ['transaksi', 'Transaksi', 'Tagihan, metode, dan status pembayaran.', 'banknote'],
                ['lacak', 'Lacak Pesanan', 'Timeline lengkap atau cek dengan kode.', 'map-pin'],
            ] as [$key, $title, $desc, $icon])
                <a href="#{{ $key }}" class="card group p-5 transition hover:border-sky-200 hover:shadow-md hover:shadow-sky-100/60">
                    <span class="grid size-11 place-items-center rounded-full bg-sky-100 text-sky-600 transition group-hover:bg-sky-500 group-hover:text-white"><x-icon :name="$icon" class="size-5" /></span>
                    <p class="mt-4 font-bold text-slate-800">{{ $title }}</p>
                    <p class="mt-1 text-sm text-slate-500">{{ $desc }}</p>
                </a>
            @endforeach
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <section class="card p-5">
                <div class="flex items-center justify-between">
                    <h3 class="font-bold text-slate-800">Cucian terbaru</h3>
                    <a href="#aktif" class="text-sm font-semibold text-sky-600 hover:underline">Semua</a>
                </div>
                <ul class="mt-4 space-y-3">
                    @forelse ($activeOrders->take(3) as $order)
                        <li>
                            <a href="{{ route('customer.orders.show', $order) }}" class="block rounded-xl border border-slate-100 p-3 transition hover:border-sky-200 hover:bg-sky-50/40">
                                <div class="flex items-center justify-between gap-3">
                                    <span class="font-mono text-sm font-bold text-slate-800">{{ $order->order_code }}</span>
                                    <x-status-badge :status="$order->status" :type="$order->service_type" />
                                </div>
                                <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-slate-100">
                                    <div class="h-full rounded-full bg-sky-500" @style(["width: {$progressOf($order)}%"])></div>
                                </div>
                            </a>
                        </li>
                    @empty
                        <li class="rounded-xl bg-slate-50 p-5 text-center text-sm text-slate-500">Belum ada cucian aktif.</li>
                    @endforelse
                </ul>
            </section>

            <section class="card p-5">
                <div class="flex items-center justify-between">
                    <h3 class="font-bold text-slate-800">Transaksi terakhir</h3>
                    <a href="#transaksi" class="text-sm font-semibold text-sky-600 hover:underline">Semua</a>
                </div>
                <ul class="mt-4 divide-y divide-slate-100">
                    @forelse ($historyRows->take(4) as $order)
                        <li class="flex items-center justify-between gap-3 py-3">
                            <div class="min-w-0">
                                <a href="{{ route('customer.orders.show', $order) }}" class="font-mono text-sm font-semibold text-sky-600 hover:underline">{{ $order->order_code }}</a>
                                <p class="text-xs text-slate-500">{{ $order->created_at->translatedFormat('d M Y') }}</p>
                            </div>
                            <div class="flex shrink-0 flex-col items-end gap-1">
                                <span class="text-sm font-bold text-slate-800">@rupiah($order->total_price)</span>
                                <x-payment-badge :order="$order" />
                            </div>
                        </li>
                    @empty
                        <li class="py-6 text-center text-sm text-slate-500">Belum ada transaksi.</li>
                    @endforelse
                </ul>
            </section>
        </div>
    </x-panel>

    {{-- ====================================================== --}}
    {{-- PANEL 2 — CUCIAN AKTIF                                 --}}
    {{-- ====================================================== --}}
    <x-panel name="aktif">
        <div>
            <h2 class="text-lg font-bold text-slate-800">Cucian yang sedang berjalan</h2>
            <p class="text-sm text-slate-500">Ketuk kartu untuk melihat rincian lengkap pesanan.</p>
        </div>
        <div class="grid gap-4 lg:grid-cols-2">
            @forelse ($activeOrders as $order)
                @php $progress = $progressOf($order); @endphp
                <a href="{{ route('customer.orders.show', $order) }}" class="card block p-5 transition hover:border-sky-300 hover:shadow-md hover:shadow-sky-100/60">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-mono text-sm font-bold text-slate-800">{{ $order->order_code }}</p>
                            <p class="truncate text-xs text-slate-500">{{ $order->items->map(fn ($i) => $i->service->name)->implode(', ') }}</p>
                        </div>
                        <x-status-badge :status="$order->status" :type="$order->service_type" />
                    </div>
                    <div class="mt-4 h-2 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-valuenow="{{ $progress }}" aria-valuemin="0" aria-valuemax="100">
                        <div class="h-full rounded-full bg-gradient-to-r from-sky-400 to-sky-600" @style(["width: {$progress}%"])></div>
                    </div>
                    <p class="mt-2 text-xs text-slate-500">Tahap {{ $order->status->position() + 1 }} dari {{ $steps }} · {{ $progress }}%</p>
                    <dl class="mt-4 grid grid-cols-2 gap-3 border-t border-slate-100 pt-4 text-xs">
                        <div><dt class="text-slate-500">Jadwal jemput</dt><dd class="mt-0.5 font-semibold text-slate-700">{{ $order->pickup_schedule->translatedFormat('d M, H:i') }}</dd></div>
                        <div class="text-right"><dt class="text-slate-500">Tagihan{{ $order->isWeighed() ? '' : ' (estimasi)' }}</dt><dd class="mt-0.5 font-bold text-slate-800">@rupiah($order->total_price)</dd></div>
                    </dl>
                </a>
            @empty
                <div class="card col-span-full p-10 text-center">
                    <span class="mx-auto grid size-14 place-items-center rounded-full bg-sky-100 text-sky-600"><x-icon name="washing-machine" class="size-7" /></span>
                    <p class="mt-4 font-semibold text-slate-800">Belum ada cucian aktif</p>
                    <p class="mt-1 text-sm text-slate-500">Pesan sekarang dan kami jemput ke rumah Anda.</p>
                    <a href="{{ route('customer.orders.create') }}" class="btn-primary mt-5">Buat pesanan</a>
                </div>
            @endforelse
        </div>
    </x-panel>

    {{-- ====================================================== --}}
    {{-- PANEL 3 — RIWAYAT PESANAN                              --}}
    {{-- ====================================================== --}}
    <x-panel name="riwayat">
        <div>
            <h2 class="text-lg font-bold text-slate-800">Riwayat pesanan</h2>
            <p class="text-sm text-slate-500">Seluruh pesanan Anda, diurutkan dari yang terbaru.</p>
        </div>
        <div class="card overflow-x-auto">
            <table class="table-glass">
                <thead><tr><th>Kode</th><th>Tanggal</th><th>Zona</th><th>Status</th><th class="text-right">Total</th><th></th></tr></thead>
                <tbody>
                    @forelse ($historyRows as $order)
                        <tr>
                            <td><a href="{{ route('customer.orders.show', $order) }}" class="font-mono font-semibold text-sky-600 hover:underline">{{ $order->order_code }}</a></td>
                            <td class="whitespace-nowrap text-slate-500">{{ $order->created_at->translatedFormat('d M Y') }}</td>
                            <td class="text-slate-500">{{ $order->zoneLabel() ?? '—' }}</td>
                            <td><x-status-badge :status="$order->status" :type="$order->service_type" /></td>
                            <td class="whitespace-nowrap text-right font-semibold">@rupiah($order->total_price)</td>
                            <td class="text-right"><a href="{{ route('customer.orders.show', $order) }}" class="btn-ghost btn-sm">Detail</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-10 text-center text-slate-500">Belum ada pesanan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $history->fragment('riwayat')->links('pagination.washgo') }}
    </x-panel>

    {{-- ====================================================== --}}
    {{-- PANEL 4 — TRANSAKSI & PEMBAYARAN                       --}}
    {{-- ====================================================== --}}
    <x-panel name="transaksi">
        <div x-data="{ view: 'transaksi' }">
            <div class="grid gap-4 sm:grid-cols-3">
                <x-stat-card label="Sudah dibayar" :value="'Rp '.number_format($totalSpent, 0, ',', '.')" sub="total pesanan lunas" icon="banknote" tone="emerald" />

                <div role="button" tabindex="0" x-on:click="view = 'tagihan'" x-on:keydown.enter="view = 'tagihan'" class="cursor-pointer rounded-2xl transition hover:ring-2 hover:ring-amber-300">
                    <x-stat-card label="Belum lunas" :value="'Rp '.number_format($unpaidTotal, 0, ',', '.')" :sub="$unpaid->count().' tagihan aktif'" icon="clock" tone="amber" />
                </div>

                <div role="button" tabindex="0" x-on:click="view = 'transaksi'" x-on:keydown.enter="view = 'transaksi'" class="cursor-pointer rounded-2xl transition hover:ring-2 hover:ring-sky-300">
                    <x-stat-card label="Jumlah transaksi" :value="$totalOrders" sub="semua pesanan" icon="file-text" tone="sky" />
                </div>
            </div>

            <div x-show="view === 'transaksi'" class="mt-8 space-y-5">
                <div class="card overflow-x-auto">
                    <table class="table-glass">
                        <thead><tr><th>Kode</th><th>Tanggal</th><th>Metode</th><th>Pembayaran</th><th class="text-right">Total</th><th></th></tr></thead>
                        <tbody>
                            @forelse ($historyRows as $order)
                                <tr>
                                    <td><a href="{{ route('customer.orders.show', $order) }}" class="font-mono font-semibold text-sky-600 hover:underline">{{ $order->order_code }}</a></td>
                                    <td class="whitespace-nowrap text-slate-500">{{ $order->created_at->translatedFormat('d M Y') }}</td>
                                    <td>{{ $order->payment_method->label() }}</td>
                                    <td><x-payment-badge :order="$order" /></td>
                                    <td class="whitespace-nowrap text-right font-semibold">@rupiah($order->total_price)</td>
                                    <td class="text-right">
                                        @can('viewNota', $order)
                                            <a href="{{ route('customer.orders.nota', $order) }}" target="_blank" rel="noopener" class="btn-ghost btn-sm">Nota</a>
                                        @endcan
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="py-10 text-center text-slate-500">Belum ada transaksi.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                {{ $history->fragment('transaksi')->links('pagination.washgo') }}
            </div>

            <div x-show="view === 'tagihan'" x-cloak class="my-8">
                <div class="flex flex-wrap items-center justify-between gap-4 py-3">
                    <div class="space-y-2">
                        <h2 class="text-lg font-bold text-slate-800">Tagihan Perlu Dibayar</h2>
                        <p class="text-sm leading-relaxed text-slate-500">Daftar tagihan aktif yang belum lunas.</p>
                    </div>
                    <button type="button" class="btn-ghost btn-sm" x-on:click="view = 'transaksi'">Kembali ke Transaksi</button>
                </div>

                <div class="mt-6 space-y-4">
                    @forelse ($unpaid as $order)
                        <div class="card flex flex-col justify-between gap-4 p-5 sm:flex-row sm:items-center">
                            <div class="space-y-1.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('customer.orders.show', $order) }}" class="font-mono text-sm font-bold text-slate-800 hover:text-sky-600">
                                        {{ $order->order_code }}
                                    </a>
                                    <x-payment-badge :order="$order" />
                                    @if ($order->payment_status === PaymentStatus::PendingVerification)
                                        <span class="rounded-full bg-sky-100 px-2.5 py-0.5 text-xs font-semibold text-sky-700">
                                            Menunggu konfirmasi admin
                                        </span>
                                    @endif
                                </div>
                                <p class="text-xl font-extrabold text-slate-900">@rupiah($order->total_price)</p>
                                <p class="text-xs text-slate-500">
                                    Metode: {{ $order->payment_method->label() }}
                                    @if ($order->payment_bank) ({{ strtoupper($order->payment_bank) }}) @endif
                                    · {{ $order->created_at->translatedFormat('d M Y') }}
                                </p>
                                @if ($order->payment_rejection_note)
                                    <p class="text-xs text-rose-600">Ditolak admin: {{ $order->payment_rejection_note }}</p>
                                @endif
                            </div>

                            <div>
                                @if ($order->isWeighed())
                                    <a href="{{ route('customer.orders.payment-page', $order) }}" class="btn-primary btn-sm">
                                        {{ $order->payment_proof ? 'Upload Ulang Bukti' : 'Bayar Sekarang' }}
                                    </a>
                                @else
                                    <span class="inline-flex rounded-full bg-amber-50 px-3 py-1.5 text-xs font-medium text-amber-700">
                                        Menunggu penimbangan petugas/admin
                                    </span>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="card p-8 text-center text-sm text-slate-500">
                            Tidak ada tagihan yang perlu dibayar saat ini.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </x-panel>

    {{-- ====================================================== --}}
    {{-- PANEL 5 — LACAK PESANAN                                --}}
    {{-- ====================================================== --}}
    <x-panel name="lacak">
        <section class="card p-5 sm:p-6">
            <h2 class="flex items-center gap-2 font-bold text-slate-800"><x-icon name="search" class="size-5 text-sky-500" /> Cek dengan kode pesanan</h2>
            <form method="GET" action="{{ route('track') }}" class="mt-4 flex flex-col gap-3 sm:flex-row">
                <label for="track-code" class="sr-only">Kode pesanan</label>
                <input id="track-code" name="code" required maxlength="30" autocomplete="off" placeholder="WSH-..." class="input font-mono uppercase tracking-wide">
                <button class="btn-primary shrink-0">Lacak Cucian</button>
            </form>
        </section>

        <section class="card p-5 sm:p-6" x-data="{ sel: @js($activeOrders->first()?->order_code) }">
            <h2 class="font-bold text-slate-800">Timeline cucian aktif</h2>
            @if ($activeOrders->isEmpty())
                <p class="mt-4 rounded-xl bg-slate-50 p-5 text-center text-sm text-slate-500">Tidak ada cucian aktif untuk dilacak.</p>
            @else
                <div class="mt-4 flex flex-wrap gap-2">
                    @foreach ($activeOrders as $order)
                        <button type="button" x-on:click="sel = @js($order->order_code)"
                                x-bind:class="sel === @js($order->order_code) ? 'border-sky-500 bg-sky-50 text-sky-700' : 'border-slate-200 text-slate-600 hover:bg-slate-50'"
                                class="rounded-full border px-4 py-1.5 font-mono text-xs font-semibold transition">{{ $order->order_code }}</button>
                    @endforeach
                </div>
                @foreach ($activeOrders as $order)
                    <div x-cloak x-show="sel === @js($order->order_code)" class="mt-6">
                        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                            <x-status-badge :status="$order->status" :type="$order->service_type" />
                            <a href="{{ route('customer.orders.show', $order) }}" class="text-sm font-semibold text-sky-600 hover:underline">Rincian pesanan</a>
                        </div>
                        <x-order-timeline :order="$order" />
                    </div>
                @endforeach
            @endif
        </section>
    </x-panel>
</x-panels>
@endsection