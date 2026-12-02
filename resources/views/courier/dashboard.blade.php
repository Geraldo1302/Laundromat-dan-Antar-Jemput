@extends('layouts.app')

@section('title', 'Dashboard Kurir')

@section('content')
@php
    use App\Enums\OrderStatus;
    use App\Http\Controllers\Courier\TaskController;
@endphp

<div>
    <h1 class="text-2xl font-extrabold tracking-tight text-slate-800 sm:text-3xl">{{ TaskController::TABS[$tab] }}</h1>
    <p class="mt-1 text-sm text-slate-500">Halo, {{ auth()->user()->name }}. Hanya tugas yang ditugaskan admin kepada Anda yang tampil di sini.</p>
</div>

@php
    $sopProfile = auth()->user()->courierProfile()->first();
    $sopDays = $sopProfile ? (int) now()->startOfDay()->diffInDays($sopProfile->sim_expires_at, false) : null;
@endphp
@if (! $sopProfile)
    <a href="{{ route('courier.sop') }}" class="mt-5 flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 transition hover:bg-amber-100">
        <x-icon name="shield-check" class="mt-0.5 size-5 text-amber-600" />
        <span><strong>Lengkapi data SOP kurir.</strong> Unggah KTP, SIM, STNK, dan kontak darurat agar akun Anda terverifikasi. <u>Buka Profil & SOP</u></span>
    </a>
@elseif ($sopDays < 0)
    <a href="{{ route('courier.sop') }}" class="mt-5 flex items-start gap-3 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800"><x-icon name="alert-triangle" class="mt-0.5 size-5 text-rose-600" /><span><strong>SIM Anda kedaluwarsa.</strong> Tugas tidak dapat dikonfirmasi sebelum data SIM diperbarui. <u>Perbarui sekarang</u></span></a>
@elseif ($sopDays <= 30)
    <a href="{{ route('courier.sop') }}" class="mt-5 flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900"><x-icon name="alert-triangle" class="mt-0.5 size-5 text-amber-600" /><span><strong>SIM berakhir {{ $sopDays }} hari lagi.</strong> Segera perpanjang sesuai SOP. <u>Lihat Profil & SOP</u></span></a>
@endif

<div class="mt-5 grid gap-4 sm:grid-cols-3">
    <x-stat-card label="Jemput menunggu" :value="$counts['pickup']" icon="map-pin" tone="amber" />
    <x-stat-card label="Antar aktif" :value="$counts['delivery']" icon="truck" tone="sky" />
    <x-stat-card label="Pengantaran selesai" :value="$counts['history']" icon="check" tone="emerald" />
</div>

<div class="mt-5 flex flex-wrap gap-2" role="tablist">
    @foreach (TaskController::TABS as $key => $label)
        <a href="{{ route('courier.dashboard', ['tab' => $key]) }}" role="tab"
           @class(['rounded-full border px-4 py-1.5 text-sm font-semibold transition',
                   'border-sky-500 bg-sky-500 text-white' => $tab === $key,
                   'border-slate-200 bg-white text-slate-600 hover:bg-sky-50' => $tab !== $key])>
            {{ $label }} <span class="ml-1 rounded-full bg-slate-900/10 px-2 py-0.5 text-xs">{{ $counts[$key] }}</span>
        </a>
    @endforeach
</div>

@if ($tab !== 'history')
    <div class="mt-5 grid gap-4 lg:grid-cols-2">
        @forelse ($orders as $order)
            <article class="card p-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="font-mono text-base font-bold text-slate-800">{{ $order->order_code }}</p>
                        <p class="text-sm text-slate-600">{{ $order->customer->name }}
                            · <a href="tel:{{ $order->customer->phone }}" class="text-sky-600 hover:underline">{{ $order->customer->phone }}</a></p>
                    </div>
                    <x-status-badge :status="$order->status" :type="$order->service_type" />
                </div>

                <dl class="mt-4 space-y-2 text-sm">
                    <div class="flex gap-2"><dt class="w-20 shrink-0 text-slate-500">Tugas</dt>
                        <dd class="font-semibold text-slate-800">{{ $tab === 'pickup' ? 'Jemput cucian' : 'Antar cucian bersih' }}</dd></div>
                    <div class="flex gap-2"><dt class="w-20 shrink-0 text-slate-500">Jadwal</dt><dd class="text-slate-800">{{ $order->pickup_schedule->translatedFormat('D, d M · H:i') }}</dd></div>
                    <div class="flex gap-2"><dt class="w-20 shrink-0 text-slate-500">Alamat</dt>
                        <dd class="text-slate-800">{{ $order->pickup_address }}
                            @if ($order->zoneLabel())<span class="text-xs text-slate-500">({{ $order->zoneLabel() }}{{ $order->distance_km !== null ? ' · '.number_format((float) $order->distance_km, 1, ',', '.').' km' : '' }})</span>@endif
                            @if ($order->mapsUrl())<a href="{{ $order->mapsUrl() }}" target="_blank" rel="noopener" class="ml-1 text-xs font-semibold text-sky-600 hover:underline">Buka di peta →</a>@endif
                        </dd></div>
                    <div class="flex gap-2"><dt class="w-20 shrink-0 text-slate-500">Layanan</dt>
                        <dd class="text-slate-800">@foreach ($order->items as $item){{ $item->service->name }} <span class="text-slate-500">({{ $item->quantityLabel() }})</span>@unless ($loop->last), @endunless @endforeach</dd></div>
                    @if ($order->notes)<div class="flex gap-2"><dt class="w-20 shrink-0 text-slate-500">Catatan</dt><dd class="text-amber-700">{{ $order->notes }}</dd></div>@endif
                    @if ($tab === 'delivery')
                        <div class="flex gap-2"><dt class="w-20 shrink-0 text-slate-500">Tagihan</dt>
                            <dd class="font-bold text-slate-800">@rupiah($order->total_price)
                                <span class="text-xs font-normal text-slate-500">· {{ $order->payment_method->label() }} · {{ $order->payment_status->label() }}</span></dd></div>
                        @if (! $order->isPaid() && $order->payment_method === \App\Enums\PaymentMethod::Cod)
                            <p class="rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-700">COD: terima uang tunai @rupiah($order->total_price) saat menyerahkan cucian.</p>
                        @endif
                    @endif
                </dl>

                <div class="mt-5 border-t border-slate-100 pt-4">
                    @if ($tab === 'pickup')
                        <div x-data="{ reject: {{ $errors->has('reason') && old('_reject_order') === $order->order_code ? 'true' : 'false' }} }" class="space-y-3">
                            <div class="flex flex-wrap items-center gap-2">
                                <form method="POST" action="{{ route('courier.orders.picked-up', $order) }}" data-confirm="Konfirmasi cucian sudah dijemput?" data-confirm-ok="Ya, lanjutkan" data-confirm-tone="primary">@csrf
                                    <button class="btn-primary btn-sm">Konfirmasi Sudah Dijemput</button></form>
                                <button type="button" class="btn-ghost btn-sm border border-rose-200 text-rose-600 hover:bg-rose-50" x-on:click="reject = !reject" x-text="reject ? 'Batal Menolak' : 'Tolak Jemputan'">Tolak Jemputan</button>
                            </div>
                            <form x-show="reject" x-cloak method="POST" action="{{ route('courier.orders.reject-pickup', $order) }}" class="space-y-2.5 rounded-xl border border-rose-200 bg-rose-50/60 p-3.5"
                                  data-confirm="Penjemputan akan dikembalikan ke admin dan tugas ini hilang dari daftar Anda." data-confirm-title="Tolak penjemputan ini?" data-confirm-ok="Ya, tolak" data-confirm-tone="danger">@csrf
                                <input type="hidden" name="_reject_order" value="{{ $order->order_code }}">
                                <label for="reason_{{ $order->id }}" class="label block">Alasan menolak <span class="text-rose-600">*</span></label>
                                <textarea id="reason_{{ $order->id }}" name="reason" rows="2" required minlength="5" maxlength="255" class="input"
                                          placeholder="Contoh: Lokasi terlalu jauh dari posisi saya, kendaraan bermasalah, atau berhalangan">{{ old('_reject_order') === $order->order_code ? old('reason') : '' }}</textarea>
                                @if (old('_reject_order') === $order->order_code)
                                    @error('reason')<p class="error-text text-xs text-rose-600">{{ $message }}</p>@enderror
                                @endif
                                <div class="flex justify-end"><button class="btn btn-sm bg-rose-600 text-white hover:bg-rose-700">Kirim Penolakan</button></div>
                            </form>
                        </div>
                    @elseif ($order->status === OrderStatus::Delivering)
                        <form method="POST" action="{{ route('courier.orders.delivered', $order) }}" enctype="multipart/form-data" class="space-y-3"
                              data-confirm="Pastikan foto bukti penerimaan sudah benar. Pesanan akan ditandai selesai." data-confirm-title="Konfirmasi pakaian diterima?" data-confirm-ok="Ya, selesai" data-confirm-tone="primary">@csrf
                            <x-image-input name="delivery_proof" :id="'delivery_proof_'.$order->id" label="Foto bukti penerimaan oleh pelanggan" :capture="true" :webp="true" :max-mb="4"
                                           hint="Foto pakaian/serah terima ke pelanggan · JPG, PNG, WEBP · maks. 4 MB" />
                            <button class="btn-primary btn-sm">Konfirmasi Pakaian Diterima</button></form>
                    @else
                        <p class="text-xs text-amber-700">Menunggu staff menyerahkan cucian kepada Anda di outlet.</p>
                    @endif
                </div>
            </article>
        @empty
            <div class="card col-span-full p-10 text-center">
                <p class="text-lg font-semibold text-slate-800">Belum ada tugas</p>
                <p class="mt-1 text-sm text-slate-500">Tugas baru akan muncul setelah admin menugaskan Anda.</p>
            </div>
        @endforelse
    </div>
@else
    <section class="card mt-5 overflow-x-auto">
        <h2 class="px-5 pt-5 font-bold text-slate-800">Riwayat pengantaran</h2>
        <table class="table-glass mt-3">
            <thead><tr><th>Kode</th><th>Pelanggan</th><th>Alamat</th><th>Diterima</th><th>Bukti</th><th class="text-right">Total</th></tr></thead>
            <tbody>
            @forelse ($deliveries as $o)
                <tr>
                    <td class="font-mono font-semibold text-slate-800">{{ $o->order_code }}</td>
                    <td>{{ $o->customer->name }}</td>
                    <td class="max-w-xs truncate text-slate-500">{{ $o->pickup_address }}</td>
                    <td class="whitespace-nowrap text-slate-500">{{ $o->delivered_at?->translatedFormat('d M Y, H:i') }}</td>
                    <td>@if ($o->deliveryProofUrl())<a href="{{ $o->deliveryProofUrl() }}" target="_blank" rel="noopener" class="text-xs font-semibold text-sky-600 hover:underline">Lihat foto</a>@else<span class="text-xs text-slate-400">—</span>@endif</td>
                    <td class="text-right">@rupiah($o->total_price)</td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-8 text-center text-slate-500">Belum ada pengantaran selesai.</td></tr>
            @endforelse
            </tbody>
        </table>
        <div class="px-5 pb-4">{{ $deliveries->links('pagination.washgo') }}</div>
    </section>

    <section class="card mt-5 overflow-x-auto">
        <h2 class="px-5 pt-5 font-bold text-slate-800">Penjemputan terakhir</h2>
        <table class="table-glass mt-3">
            <thead><tr><th>Kode</th><th>Pelanggan</th><th>Alamat</th><th>Dijemput</th></tr></thead>
            <tbody>
            @forelse ($pickups as $o)
                <tr>
                    <td class="font-mono font-semibold text-slate-800">{{ $o->order_code }}</td>
                    <td>{{ $o->customer->name }}</td>
                    <td class="max-w-xs truncate text-slate-500">{{ $o->pickup_address }}</td>
                    <td class="whitespace-nowrap text-slate-500">{{ $o->picked_up_at?->translatedFormat('d M Y, H:i') }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="py-8 text-center text-slate-500">Belum ada penjemputan.</td></tr>
            @endforelse
            </tbody>
        </table>
    </section>
@endif
@endsection
