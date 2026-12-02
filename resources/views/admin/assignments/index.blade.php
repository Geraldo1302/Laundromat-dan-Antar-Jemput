@extends('layouts.app')

@section('title', 'Penugasan Kurir')

@section('content')
<h1 class="text-3xl font-extrabold tracking-tight text-slate-800">Penugasan Kurir</h1>
<p class="mt-1 text-sm text-slate-500">Tentukan kurir untuk menjemput cucian dan mengantar cucian bersih. Hanya pesanan antar-jemput yang ditampilkan.</p>

<div class="mt-5 flex gap-2">
    @foreach ($tabs as $key => $label)
        <a href="{{ route('admin.assignments.index', ['tab' => $key]) }}"
           @class(['rounded-full border px-4 py-1.5 text-sm font-semibold transition',
                   'border-sky-500 bg-sky-500 text-white' => $tab === $key,
                   'border-slate-200 bg-white text-slate-600 hover:bg-sky-50' => $tab !== $key,
                   'inline-flex items-center gap-2'])>
            {{ $label }}
            @if (($tabBadges[$key] ?? 0) > 0)
                <span class="wg-badge" aria-label="{{ $tabBadges[$key] }} perlu penugasan">{{ $tabBadges[$key] > 99 ? '99+' : $tabBadges[$key] }}</span>
            @endif
        </a>
    @endforeach
</div>

@if ($couriers->isEmpty())
    <p class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">Belum ada kurir aktif. <a href="{{ route('admin.couriers.create') }}" class="font-semibold underline">Tambah kurir</a> terlebih dahulu.</p>
@endif

<div class="glass mt-4 overflow-x-auto">
    <table class="table-glass">
        <thead><tr><th>Kode</th><th>Pelanggan</th><th>Alamat & jadwal</th><th>Status</th><th>Kurir saat ini</th><th>Tugaskan</th></tr></thead>
        <tbody>
        @forelse ($orders as $order)
            @php $current = $tab === 'pickup' ? $order->pickupCourier : $order->deliveryCourier; @endphp
            <tr>
                <td><a href="{{ route('admin.orders.show', $order) }}" class="font-mono font-semibold text-sky-700 hover:underline">{{ $order->order_code }}</a></td>
                <td>{{ $order->customer->name }}</td>
                <td class="max-w-xs"><p class="truncate">{{ $order->pickup_address }}</p><p class="text-xs text-slate-500">{{ $order->pickup_schedule->translatedFormat('D, d M · H:i') }}</p></td>
                <td><x-status-badge :status="$order->status" :type="$order->service_type" /></td>
                <td>
                    @if ($current){{ $current->name }}@else<span class="text-amber-700">Belum ditugaskan</span>@endif
                    @if ($tab === 'pickup' && ! $current && $order->pickup_rejection_note)
                        <p class="mt-1 max-w-xs rounded-lg bg-rose-50 p-2 text-xs text-rose-700"><strong>Ditolak {{ $order->pickupRejectedBy?->name ?? 'kurir' }}:</strong> {{ $order->pickup_rejection_note }}</p>
                    @endif
                </td>
                <td>@include('admin.assignments._form', ['order' => $order, 'couriers' => $couriers, 'task' => $tab])</td>
            </tr>
        @empty
            <tr><td colspan="6" class="py-8 text-center text-slate-500">Tidak ada pesanan yang perlu penugasan.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
