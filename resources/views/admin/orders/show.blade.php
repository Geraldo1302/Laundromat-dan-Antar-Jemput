@extends('layouts.app')

@section('title', $order->order_code)

@section('content')
@php use Illuminate\Support\Facades\Storage; @endphp
<a href="{{ route('admin.orders.index') }}" class="text-sm text-slate-500 hover:text-sky-600">← Semua Transaksi</a>

<div class="mt-3 flex flex-wrap items-center justify-between gap-4">
    <div>
        <p class="text-xs uppercase tracking-wide text-slate-500">Kode pesanan · {{ $order->service_type->label() }}</p>
        <h1 class="font-mono text-3xl font-extrabold tracking-tight text-slate-800">{{ $order->order_code }}</h1>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <x-status-badge :status="$order->status" :type="$order->service_type" class="text-sm" />
        <x-payment-badge :order="$order" class="text-sm" />
    </div>
</div>

@if ($order->pickup_rejection_note && ! $order->pickup_courier_id && $order->status === \App\Enums\OrderStatus::PendingPickup)
    <p class="mt-4 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700">
        <strong>Penjemputan ditolak kurir {{ $order->pickupRejectedBy?->name ?? '' }}</strong>
        ({{ $order->pickup_rejected_at?->translatedFormat('d M Y, H:i') }}): {{ $order->pickup_rejection_note }}.
        <a href="{{ route('admin.assignments.index', ['tab' => 'pickup']) }}" class="font-semibold underline">Tugaskan kurir lain</a>
    </p>
@endif

<div class="mt-6 grid gap-6 lg:grid-cols-5">
    <section class="glass p-6 lg:col-span-2">
        <h2 class="mb-5 font-bold text-slate-800">Timeline</h2>
        <x-order-timeline :order="$order" />
    </section>

    <div class="space-y-6 lg:col-span-3">
        <section class="glass space-y-3 p-6 text-sm">
            <h2 class="font-bold text-slate-800">Rincian</h2>
            <dl class="grid gap-3 sm:grid-cols-2">
                <div><dt class="text-slate-500">Pelanggan</dt><dd class="text-slate-800">{{ $order->customer->name }} · {{ $order->customer->phone }}</dd></div>
                <div><dt class="text-slate-500">Jadwal</dt><dd class="text-slate-800">{{ $order->pickup_schedule->translatedFormat('l, d M Y · H:i') }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-slate-500">Alamat</dt>
                    <dd class="text-slate-800">{{ $order->pickup_address }} @if ($order->mapsUrl())<a href="{{ $order->mapsUrl() }}" target="_blank" rel="noopener" class="text-xs text-sky-600 hover:underline">Lihat di peta</a>@endif</dd></div>
                <div><dt class="text-slate-500">Staff</dt><dd class="text-slate-800">{{ $order->handler?->name ?? '—' }}</dd></div>
                <div><dt class="text-slate-500">Pembayaran</dt><dd class="text-slate-800">{{ $order->payment_method->label() }}@if ($order->payment_bank) ({{ strtoupper($order->payment_bank) }})@endif</dd></div>
            </dl>
            <table class="table-glass mt-2">
                <thead><tr><th>Layanan</th><th>Jumlah</th><th class="text-right">Subtotal</th></tr></thead>
                <tbody>
                @foreach ($order->items as $item)
                    <tr><td>{{ $item->service->name }}</td><td>{{ $item->quantityLabel() }}</td><td class="text-right">@rupiah($item->subtotal)</td></tr>
                @endforeach
                    <tr><td colspan="2" class="text-slate-500">Ongkos kirim</td><td class="text-right">@rupiah($order->delivery_fee)</td></tr>
                </tbody>
                <tfoot><tr><td colspan="2" class="px-4 py-3 text-right font-semibold">Total</td><td class="px-4 py-3 text-right text-lg font-extrabold text-sky-600">@rupiah($order->total_price)</td></tr></tfoot>
            </table>
        </section>

        @if ($order->isDelivery() && ! $order->isLocked())
            <section class="glass space-y-4 p-6 text-sm">
                <h2 class="font-bold text-slate-800">Penugasan kurir</h2>
                <div>
                    <p class="mb-1 text-slate-500">Penjemputan: <strong class="text-slate-800">{{ $order->pickupCourier?->name ?? 'belum ditugaskan' }}</strong></p>
                    @if (in_array($order->status, [\App\Enums\OrderStatus::PendingConfirmation, \App\Enums\OrderStatus::PendingPickup], true))
                        @include('admin.assignments._form', ['order' => $order, 'couriers' => $couriers, 'task' => 'pickup'])
                    @endif
                </div>
                <div>
                    <p class="mb-1 text-slate-500">Pengantaran: <strong class="text-slate-800">{{ $order->deliveryCourier?->name ?? 'belum ditugaskan' }}</strong></p>
                    @include('admin.assignments._form', ['order' => $order, 'couriers' => $couriers, 'task' => 'delivery'])
                </div>
            </section>
        @endif

        @if ($order->payment_proof || $order->payment_rejection_note)
            <section class="glass space-y-3 p-6 text-sm">
                <h2 class="font-bold text-slate-800">Bukti pembayaran</h2>
                @if ($order->payment_rejection_note)<p class="rounded-lg bg-rose-50 p-3 text-xs text-rose-700"><strong>Ditolak:</strong> {{ $order->payment_rejection_note }}</p>@endif
                @if ($order->payment_proof)
                    <a href="{{ $order->paymentProofUrl() }}" target="_blank" rel="noopener"><img src="{{ $order->paymentProofUrl() }}" alt="Bukti {{ $order->order_code }}" class="max-h-64 rounded-lg border border-slate-200"></a>
                @endif
                @if ($order->isWeighed() && ! $order->isPaid() && ! $order->isLocked() && $order->payment_proof)
                    <p class="rounded-lg bg-amber-50 p-3 text-xs text-amber-700">Menunggu verifikasi staff outlet. Konfirmasi pembayaran hanya dilakukan oleh staff.</p>
                @endif
            </section>
        @endif

        @if ($order->deliveryProofUrl())
            <section class="glass space-y-3 p-6 text-sm">
                <h2 class="font-bold text-slate-800">Foto bukti penerimaan (kurir {{ $order->deliveryCourier?->name }})</h2>
                <a href="{{ $order->deliveryProofUrl() }}" target="_blank" rel="noopener"><img src="{{ $order->deliveryProofUrl() }}" alt="Bukti penerimaan {{ $order->order_code }}" loading="lazy" class="max-h-64 rounded-lg border border-slate-200"></a>
            </section>
        @endif

        @if ($order->review)
            <section class="glass p-6 text-sm">
                <h2 class="font-bold text-slate-800">Rating & ulasan pelanggan</h2>
                <p class="mt-2 text-lg text-amber-500">{{ str_repeat('★', $order->review->rating) }}<span class="text-slate-300">{{ str_repeat('★', 5 - $order->review->rating) }}</span></p>
                @if ($order->review->comment)<p class="mt-1 text-slate-700">{{ $order->review->comment }}</p>@endif
            </section>
        @endif

        @can('cancel', $order)
            <form method="POST" action="{{ route('admin.orders.cancel', $order) }}" data-confirm="Batalkan pesanan ini?" data-confirm-ok="Ya, batalkan" data-confirm-tone="danger">@csrf
                <button class="btn-danger">Batalkan Pesanan</button></form>
        @endcan
    </div>
</div>
@endsection
