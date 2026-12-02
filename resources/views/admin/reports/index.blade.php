@extends('layouts.app')

@section('title', 'Laporan Keuangan')

@section('content')
<h1 class="text-3xl font-extrabold tracking-tight text-slate-800">Laporan Transaksi</h1>
<p class="mt-1 text-sm text-slate-500">Filter berdasarkan rentang tanggal pesanan, lalu ekspor atau cetak.</p>

<form method="GET" action="{{ route('admin.reports.index') }}" class="glass mt-6 grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-5 lg:items-end">
    <div>
        <label for="from" class="label">Dari tanggal</label>
        <input id="from" type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="input">
        @error('from')<p class="error-text">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="to" class="label">Sampai tanggal</label>
        <input id="to" type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="input">
        @error('to')<p class="error-text">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="status" class="label">Status</label>
        <select id="status" name="status" class="input">
            <option value="">Semua</option>
            @foreach ($statuses as $s)<option value="{{ $s->value }}" @selected(($filters['status'] ?? null) === $s->value)>{{ $s->label() }}</option>@endforeach
        </select>
    </div>
    <button class="btn-primary">Terapkan</button>
    <div class="flex gap-2">
        <a href="{{ route('admin.reports.export', $filters) }}" class="btn-ghost flex-1">CSV</a>
        <a href="{{ route('admin.reports.print', $filters) }}" target="_blank" rel="noopener" class="btn-ghost flex-1">Cetak</a>
    </div>
</form>

<div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <x-stat-card label="Jumlah order" :value="$totals['orders']" />
    <x-stat-card label="Order lunas" :value="$totals['paid']" />
    <x-stat-card label="Omzet (lunas)" :value="'Rp '.number_format($totals['revenue'], 0, ',', '.')" />
    <x-stat-card label="Belum dibayar" :value="'Rp '.number_format($totals['outstanding'], 0, ',', '.')" sub="piutang" />
</div>

<div class="glass mt-6 overflow-x-auto">
    <table class="table-glass">
        <thead><tr><th>Kode</th><th>Tanggal</th><th>Pelanggan</th><th>Layanan</th><th>Status</th><th>Bayar</th><th class="text-right">Total</th></tr></thead>
        <tbody>
        @forelse ($orders as $order)
            <tr>
                <td class="font-mono font-semibold text-slate-800">{{ $order->order_code }}</td>
                <td class="whitespace-nowrap text-slate-500">{{ $order->created_at->translatedFormat('d M Y') }}</td>
                <td>{{ $order->customer->name }}</td>
                <td class="max-w-xs truncate text-slate-500">{{ $order->items->map(fn ($i) => $i->service->name)->implode(', ') }}</td>
                <td><x-status-badge :status="$order->status" /></td>
                <td><x-payment-badge :order="$order" /></td>
                <td class="text-right font-semibold">@rupiah($order->total_price)</td>
            </tr>
        @empty
            <tr><td colspan="7" class="py-8 text-center text-slate-500">Tidak ada transaksi pada filter ini.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $orders->links('pagination.washgo') }}
@endsection
