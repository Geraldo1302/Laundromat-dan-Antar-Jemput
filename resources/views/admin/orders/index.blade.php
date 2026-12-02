@extends('layouts.app')

@section('title', 'Semua Transaksi')

@section('content')
<h1 class="text-3xl font-extrabold tracking-tight text-slate-800">Semua Transaksi</h1>
<p class="mt-1 text-sm text-slate-500">Pantau seluruh pesanan, pembayaran, dan penugasan kurir.</p>

<form method="GET" class="glass mt-6 grid gap-3 p-5 sm:grid-cols-2 lg:grid-cols-6 lg:items-end">
    <div class="lg:col-span-2">
        <label for="q" class="label">Kode / pelanggan</label>
        <input id="q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="50" class="input" placeholder="WSH-… / nama">
    </div>
    <div>
        <label for="status" class="label">Status</label>
        <select id="status" name="status" class="input"><option value="">Semua</option>
            @foreach ($statuses as $s)<option value="{{ $s->value }}" @selected(($filters['status'] ?? null) === $s->value)>{{ $s->label() }}</option>@endforeach</select>
    </div>
    <div>
        <label for="payment" class="label">Pembayaran</label>
        <select id="payment" name="payment" class="input"><option value="">Semua</option>
            @foreach ($payments as $p)<option value="{{ $p->value }}" @selected(($filters['payment'] ?? null) === $p->value)>{{ $p->label() }}</option>@endforeach</select>
    </div>
    <div>
        <label for="type" class="label">Jenis</label>
        <select id="type" name="type" class="input"><option value="">Semua</option>
            @foreach ($types as $t)<option value="{{ $t->value }}" @selected(($filters['type'] ?? null) === $t->value)>{{ $t->short() }}</option>@endforeach</select>
    </div>
    <button class="btn-primary">Terapkan</button>
    <div>
        <label for="from" class="label">Dari</label>
        <input id="from" type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="input">
    </div>
    <div>
        <label for="to" class="label">Sampai</label>
        <input id="to" type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="input">
        @error('to')<p class="error-text">{{ $message }}</p>@enderror
    </div>
</form>

<div class="glass mt-4 overflow-x-auto">
    <table class="table-glass">
        <thead><tr><th>Kode</th><th>Pelanggan</th><th>Jenis</th><th>Status</th><th>Bayar</th><th>Kurir</th><th class="text-right">Total</th><th></th></tr></thead>
        <tbody>
        @forelse ($orders as $order)
            <tr>
                <td class="font-mono font-semibold text-slate-800">{{ $order->order_code }}<p class="font-sans text-xs font-normal text-slate-500">{{ $order->created_at->translatedFormat('d M Y') }}</p></td>
                <td>{{ $order->customer->name }}</td>
                <td>{{ $order->service_type->short() }}</td>
                <td><x-status-badge :status="$order->status" :type="$order->service_type" /></td>
                <td><x-payment-badge :order="$order" /></td>
                <td class="text-xs text-slate-600">
                    @if ($order->isDelivery())J: {{ $order->pickupCourier?->name ?? '—' }}<br>A: {{ $order->deliveryCourier?->name ?? '—' }}@else—@endif
                </td>
                <td class="text-right">@rupiah($order->total_price)</td>
                <td class="text-right"><a href="{{ route('admin.orders.show', $order) }}" class="btn-ghost btn-sm">Detail</a></td>
            </tr>
        @empty
            <tr><td colspan="8" class="py-8 text-center text-slate-500">Tidak ada transaksi.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $orders->links('pagination.washgo') }}
@endsection
