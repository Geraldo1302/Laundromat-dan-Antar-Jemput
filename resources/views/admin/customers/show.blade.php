@extends('layouts.app')

@section('title', $customer->name)

@section('content')
<a href="{{ route('admin.customers.index') }}" class="text-sm text-slate-500 hover:text-sky-600">← Data Customer</a>
<div class="mt-2 flex flex-wrap items-end justify-between gap-3">
    <div>
        <h1 class="text-3xl font-extrabold tracking-tight text-slate-800">{{ $customer->name }}</h1>
        <p class="text-sm text-slate-500">{{ $customer->email }} · {{ $customer->phone }}
            · @if ($customer->is_active)<span class="text-emerald-600">Aktif</span>@else<span class="text-rose-600">Nonaktif</span>@endif</p>
    </div>
    <a href="{{ route('admin.customers.edit', $customer) }}" class="btn-ghost">Edit / Nonaktifkan</a>
</div>

<div class="mt-5 grid gap-4 sm:grid-cols-3">
    <x-stat-card label="Total pesanan" :value="$ordersCount" icon="file-text" tone="sky" />
    <x-stat-card label="Total pembayaran" :value="'Rp '.number_format($totalSpent, 0, ',', '.')" sub="pesanan lunas" icon="banknote" tone="emerald" />
    <x-stat-card label="Alamat tersimpan" :value="$customer->addresses->count()" icon="map-pin" tone="amber" />
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-5">
    <section class="card p-5 lg:col-span-2">
        <h2 class="font-bold text-slate-800">Alamat</h2>
        <ul class="mt-3 space-y-3 text-sm">
            @forelse ($customer->addresses as $a)
                <li class="rounded-xl border border-slate-100 p-3">
                    <p class="font-semibold text-slate-800">{{ $a->label }} @if ($a->is_default)<span class="badge border-sky-100 bg-sky-50 text-sky-700">Utama</span>@endif</p>
                    <p class="text-slate-600">{{ $a->address }}</p>
                    <a href="{{ $a->mapsUrl() }}" target="_blank" rel="noopener" class="text-xs text-sky-600 hover:underline">Lihat di peta</a>
                </li>
            @empty
                <li class="text-slate-500">Belum ada alamat.</li>
            @endforelse
        </ul>
    </section>

    <section class="card overflow-x-auto p-5 lg:col-span-3">
        <h2 class="font-bold text-slate-800">Pesanan terakhir</h2>
        <table class="table-glass mt-3">
            <thead><tr><th>Kode</th><th>Status</th><th>Rating</th><th class="text-right">Total</th></tr></thead>
            <tbody>
            @forelse ($customer->orders as $o)
                <tr>
                    <td><a href="{{ route('admin.orders.show', $o) }}" class="font-mono font-semibold text-sky-700 hover:underline">{{ $o->order_code }}</a></td>
                    <td><x-status-badge :status="$o->status" :type="$o->service_type" /></td>
                    <td>{{ $o->review ? str_repeat('★', $o->review->rating) : '—' }}</td>
                    <td class="text-right">@rupiah($o->total_price)</td>
                </tr>
            @empty
                <tr><td colspan="4" class="py-6 text-center text-slate-500">Belum ada pesanan.</td></tr>
            @endforelse
            </tbody>
        </table>
    </section>
</div>
@endsection
