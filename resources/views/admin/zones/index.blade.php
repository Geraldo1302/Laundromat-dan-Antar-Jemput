@extends('layouts.app')

@section('title', 'Zona & Ongkir')

@section('content')
<div class="flex flex-wrap items-end justify-between gap-3">
    <div>
        <h1 class="text-3xl font-extrabold tracking-tight text-slate-800">Zona & Ongkos Kirim</h1>
        <p class="mt-1 text-sm text-slate-500">Pelanggan memilih zona saat memesan; ongkir masuk ke total tagihan.</p>
    </div>
    <a href="{{ route('admin.zones.create') }}" class="btn-primary">+ Tambah Zona</a>
</div>

<div class="glass mt-6 overflow-x-auto">
    <table class="table-glass">
        <thead><tr><th>Zona</th><th>Keterangan</th><th class="text-right">Ongkir</th><th>Dipakai</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @forelse ($zones as $zone)
            <tr>
                <td class="font-semibold text-slate-800">{{ $zone->name }}</td>
                <td class="text-slate-500">{{ $zone->description }}</td>
                <td class="text-right font-semibold">@rupiah($zone->fee)</td>
                <td>{{ $zone->orders_count }}×</td>
                <td>@if ($zone->is_active)<span class="badge border-emerald-200 bg-emerald-50 text-emerald-700">Aktif</span>@else<span class="badge border-slate-100 bg-slate-50 text-slate-500">Nonaktif</span>@endif</td>
                <td class="whitespace-nowrap text-right">
                    <a href="{{ route('admin.zones.edit', $zone) }}" class="btn-ghost btn-sm">Edit</a>
                    <form method="POST" action="{{ route('admin.zones.destroy', $zone) }}" class="inline" data-confirm="Hapus / nonaktifkan zona ini?" data-confirm-ok="Ya, hapus" data-confirm-tone="danger">
                        @csrf @method('DELETE')
                        <button class="btn-danger btn-sm">Hapus</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="py-8 text-center text-slate-500">Belum ada zona.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
