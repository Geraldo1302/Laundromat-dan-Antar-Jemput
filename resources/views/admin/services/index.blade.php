@extends('layouts.app')

@section('title', 'Kelola Layanan')

@section('content')
<div class="flex flex-wrap items-end justify-between gap-3">
    <div>
        <h1 class="text-3xl font-extrabold tracking-tight text-slate-800">Layanan & Harga</h1>
        <p class="mt-1 text-sm text-slate-500">Perubahan harga langsung tampil di landing page. Pesanan lama tetap memakai harga saat dipesan.</p>
    </div>
    <a href="{{ route('admin.services.create') }}" class="btn-primary">+ Tambah Layanan</a>
</div>

<div class="glass mt-6 overflow-x-auto">
    <table class="table-glass">
        <thead><tr><th>Layanan</th><th>Satuan</th><th class="text-right">Harga</th><th>Estimasi</th><th>Dipesan</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @forelse ($services as $service)
            <tr>
                <td><p class="font-semibold text-slate-800">{{ $service->name }}</p><p class="max-w-xs truncate text-xs text-slate-500">{{ $service->description }}</p></td>
                <td>{{ $service->unit->label() }}</td>
                <td class="text-right font-semibold">@rupiah($service->price)</td>
                <td>{{ $service->estimated_hours }} jam</td>
                <td>{{ $service->order_items_count }}×</td>
                <td>@if ($service->is_active)<span class="badge border-emerald-200 bg-emerald-50 text-emerald-700">Aktif</span>@else<span class="badge border-slate-100 bg-slate-50 text-slate-500">Nonaktif</span>@endif</td>
                <td class="whitespace-nowrap text-right">
                    <a href="{{ route('admin.services.edit', $service) }}" class="btn-ghost btn-sm">Edit</a>
                    <form method="POST" action="{{ route('admin.services.destroy', $service) }}" class="inline" data-confirm="Hapus / nonaktifkan layanan ini?" data-confirm-ok="Ya, hapus" data-confirm-tone="danger">
                        @csrf @method('DELETE')
                        <button class="btn-danger btn-sm">Hapus</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="py-8 text-center text-slate-500">Belum ada layanan.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $services->links('pagination.washgo') }}
@endsection
