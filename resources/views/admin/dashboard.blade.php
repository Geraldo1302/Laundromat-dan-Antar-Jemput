@extends('layouts.app')

@section('title', 'Dashboard Admin')

@section('content')
@php
    use App\Enums\PaymentStatus;
    use Illuminate\Support\Facades\Storage;

    $tabs = [
        'ringkasan' => ['label' => 'Ringkasan', 'icon' => 'layout-dashboard'],
        'omzet' => ['label' => 'Omzet & Layanan', 'icon' => 'bar-chart'],
        'terbaru' => ['label' => 'Pesanan Terbaru', 'icon' => 'clipboard-list'],
    ];
@endphp

<h1 class="text-2xl font-extrabold tracking-tight text-slate-800 sm:text-3xl">Dashboard Analitik</h1>
<p class="mt-1 text-sm text-slate-500">Ringkasan performa bisnis WashGo.</p>

<x-panels default="ringkasan" :keys="array_keys($tabs)">
    <x-panel-tabs :tabs="$tabs" />

    {{-- PANEL 1 — RINGKASAN --}}
    <x-panel name="ringkasan">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-stat-card label="Total omzet" :value="'Rp '.number_format($summary['revenue'], 0, ',', '.')" sub="dari pesanan lunas" icon="banknote" tone="emerald" />
            <x-stat-card label="Order hari ini" :value="$summary['orders_today']" sub="pesanan masuk" icon="file-text" tone="sky" />
            <x-stat-card label="Cucian aktif" :value="$summary['active_orders']" sub="belum selesai" icon="washing-machine" tone="amber" />
            <x-stat-card label="Pelanggan" :value="$summary['customers']" sub="akun terdaftar" icon="users" tone="violet" />
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <x-stat-card label="Kurir aktif" :value="$summary['couriers']" sub="siap ditugaskan" icon="truck" tone="sky" />
            <x-stat-card label="Belum ada kurir" :value="$summary['unassigned']" sub="menunggu penugasan jemput" icon="package" tone="amber" />
            <x-stat-card label="Rating rata-rata" :value="$summary['reviews'] > 0 ? number_format($summary['avg_rating'], 1, ',', '.').' / 5' : '—'" :sub="$summary['reviews'].' ulasan'" icon="star" tone="emerald" />
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                [route('admin.services.index'), 'Layanan & Harga', 'Atur katalog dan tarif.', 'tag'],
                [route('admin.settings.edit'), 'Ongkir & Lokasi Outlet', 'Tarif per jarak & titik outlet.', 'truck'],
                [route('admin.orders.index'), 'Semua Transaksi', 'Pantau & kelola seluruh pesanan.', 'clipboard-list'],
                [route('admin.assignments.index'), 'Penugasan Kurir', 'Tentukan kurir jemput & antar.', 'package'],
            ] as [$href, $title, $desc, $icon])
                <a href="{{ $href }}" class="card group p-5 transition hover:border-sky-200 hover:shadow-md hover:shadow-sky-100/60">
                    <span class="grid size-11 place-items-center rounded-full bg-sky-100 text-sky-600 transition group-hover:bg-sky-500 group-hover:text-white"><x-icon :name="$icon" class="size-5" /></span>
                    <p class="mt-4 font-bold text-slate-800">{{ $title }}</p>
                    <p class="mt-1 text-sm text-slate-500">{{ $desc }}</p>
                </a>
            @endforeach
        </div>
    </x-panel>

    {{-- PANEL 2 — OMZET & LAYANAN --}}
    <x-panel name="omzet">
        <div class="grid gap-6 lg:grid-cols-5">
            <section class="card p-6 lg:col-span-3">
                <h2 class="font-bold text-slate-800">Omzet 6 bulan terakhir</h2>
                <div class="mt-6 flex h-56 items-end gap-3" role="img" aria-label="Grafik omzet bulanan">
                    @foreach ($monthly as $m)
                        @php $h = max(3, (int) round($m['total'] / $maxMonthly * 100)); @endphp
                        <div class="flex h-full flex-1 flex-col items-center justify-end gap-2" title="{{ $m['label'] }}: Rp {{ number_format($m['total'], 0, ',', '.') }}">
                            <span class="text-[10px] font-semibold text-slate-600">{{ $m['total'] > 0 ? number_format($m['total'] / 1000, 0, ',', '.').'rb' : '0' }}</span>
                            <div class="w-full rounded-t-lg bg-gradient-to-t from-sky-200 to-sky-500" @style(["height: {$h}%"])></div>
                            <span class="text-xs text-slate-500">{{ $m['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="card p-6 lg:col-span-2">
                <h2 class="font-bold text-slate-800">Layanan terlaris</h2>
                @php $maxCount = max(1, (int) $topServices->max('orders_count')); @endphp
                <ol class="mt-4 space-y-4">
                    @forelse ($topServices as $i => $svc)
                        @php $pct = round($svc->orders_count / $maxCount * 100); @endphp
                        <li>
                            <div class="flex items-center justify-between text-sm">
                                <span class="font-medium text-slate-800">{{ $i + 1 }}. {{ $svc->name }}</span>
                                <span class="text-slate-500">{{ $svc->orders_count }}×</span>
                            </div>
                            <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full rounded-full bg-gradient-to-r from-sky-400 to-sky-600" @style(["width: {$pct}%"])></div>
                            </div>
                            <p class="mt-1 text-xs text-slate-500">@rupiah($svc->revenue) pendapatan</p>
                        </li>
                    @empty
                        <li class="text-sm text-slate-500">Belum ada data.</li>
                    @endforelse
                </ol>
            </section>
        </div>
    </x-panel>

    {{-- PANEL 3 — PESANAN TERBARU --}}
    <x-panel name="terbaru">
        <section class="card overflow-x-auto" x-data="{ proofModal: null }">
            <div class="flex items-center justify-between p-6 pb-2">
                <h2 class="font-bold text-slate-800">Pesanan terbaru</h2>
                <a href="{{ route('admin.reports.index') }}" class="text-sm font-semibold text-sky-600 hover:underline">Lihat laporan</a>
            </div>
            <table class="table-glass">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Pelanggan</th>
                        <th>Status</th>
                        <th>Bayar</th>
                        <th>Bukti</th>
                        <th class="text-right">Total</th>
                        <th class="text-right">Verifikasi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentOrders as $order)
                        <tr>
                            <td class="font-mono font-semibold text-slate-800">{{ $order->order_code }}</td>
                            <td>{{ $order->customer->name }}</td>
                            <td><x-status-badge :status="$order->status" /></td>
                            <td>
                                <div class="space-y-1">
                                    <x-payment-badge :order="$order" />
                                    <p class="text-[11px] text-slate-500">
                                        {{ $order->payment_method->label() }}
                                        @if ($order->payment_bank) ({{ strtoupper($order->payment_bank) }}) @endif
                                    </p>
                                </div>
                            </td>
                            <td>
                                @if ($order->payment_proof)
                                    <button type="button"
                                            class="btn-ghost btn-sm"
                                            x-on:click="proofModal = {
                                                code: @js($order->order_code),
                                                customer: @js($order->customer->name),
                                                method: @js($order->payment_method->label() . ($order->payment_bank ? ' ('.strtoupper($order->payment_bank).')' : '')),
                                                url: @js($order->paymentProofUrl())
                                            }">
                                        Lihat Bukti
                                    </button>
                                @else
                                    <span class="text-xs text-slate-400">Belum ada</span>
                                @endif

                                @if ($order->payment_rejection_note)
                                    <p class="mt-1 text-[11px] text-rose-600">Ditolak: {{ $order->payment_rejection_note }}</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-right font-semibold">@rupiah($order->total_price)</td>
                            <td class="whitespace-nowrap text-right">
                                @if ($order->payment_status === PaymentStatus::PendingVerification)
                                    <span class="badge border-amber-200 bg-amber-50 text-amber-700">Menunggu staff</span>
                                @elseif ($order->payment_status === PaymentStatus::Paid)
                                    <span class="badge border-emerald-200 bg-emerald-50 text-emerald-700">Lunas</span>
                                @else
                                    <span class="text-xs text-slate-400">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-10 text-center text-slate-500">Belum ada pesanan.</td></tr>
                    @endforelse
                </tbody>
            </table>

            {{-- Modal Lihat Bukti Pembayaran --}}
            <div x-show="proofModal" x-cloak x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
                <div class="wg-modal-panel card w-full max-w-lg space-y-4 rounded-3xl bg-white p-6 shadow-2xl" x-on:click.outside="proofModal = null">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                        <div>
                            <p class="text-xs text-slate-500">Bukti Pembayaran · <span x-text="proofModal?.customer"></span></p>
                            <h3 class="font-mono text-lg font-extrabold text-slate-800" x-text="proofModal?.code"></h3>
                        </div>
                        <button type="button" class="btn-ghost btn-sm" x-on:click="proofModal = null">Tutup</button>
                    </div>

                    <p class="text-xs text-slate-600">Metode: <strong x-text="proofModal?.method"></strong></p>

                    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-slate-50 p-3">
                        <a :href="proofModal?.url" target="_blank" rel="noopener">
                            <img :src="proofModal?.url" alt="Bukti pembayaran" class="max-h-96 w-full rounded-xl object-contain">
                        </a>
                    </div>
                </div>
            </div>

        </section>
    </x-panel>
</x-panels>
@endsection