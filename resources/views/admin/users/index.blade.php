@extends('layouts.app')

@section('title', $copy['title'])

@section('content')
<div class="flex flex-wrap items-end justify-between gap-3">
    <div>
        <h1 class="text-3xl font-extrabold tracking-tight text-slate-800">{{ $copy['title'] }}</h1>
        <p class="mt-1 text-sm text-slate-500">{{ $copy['subtitle'] }}</p>
    </div>
    <a href="{{ route($prefix.'.create') }}" class="btn-primary">{{ $copy['add'] }}</a>
</div>

<form method="GET" class="mt-6 flex flex-wrap gap-3">
    <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama / email / HP…" maxlength="100" class="input max-w-xs" aria-label="Cari">
    @if (count($roles) > 1)
        <select name="role" class="input max-w-[11rem]" aria-label="Filter role">
            <option value="">Semua role</option>
            @foreach ($roles as $role)<option value="{{ $role->value }}" @selected(request('role') === $role->value)>{{ $role->label() }}</option>@endforeach
        </select>
    @endif
    <button class="btn-ghost">Filter</button>
</form>

<div class="glass mt-4 overflow-x-auto">
    <table class="table-glass">
        <thead><tr>
            <th>Nama</th><th>Kontak</th>
            @if ($isCourierGroup)<th>Kendaraan</th><th>Verifikasi SOP</th><th>SIM s/d</th><th>Tugas jemput / antar</th>@else<th>Role</th><th>Pesanan</th>@endif
            <th>Status</th><th></th>
        </tr></thead>
        <tbody>
        @forelse ($users as $user)
            <tr>
                <td class="font-semibold text-slate-800">{{ $user->name }}@if ($user->id === auth()->id()) <span class="text-xs text-sky-600">(Anda)</span>@endif</td>
                <td><p>{{ $user->email }}</p><p class="text-xs text-slate-500">{{ $user->phone }}</p></td>
                @if ($isCourierGroup)
                    <td>{{ $user->vehicle_type ?: '—' }} <span class="font-mono text-xs text-slate-500">{{ $user->plate_number }}</span></td>
                    @php $cp = $user->courierProfile; @endphp
                    <td>
                        @if ($cp)
                            <span @class(['badge', 'border-amber-200 bg-amber-50 text-amber-700' => $cp->status === 'pending', 'border-emerald-200 bg-emerald-50 text-emerald-700' => $cp->status === 'approved', 'border-rose-200 bg-rose-50 text-rose-700' => $cp->status === 'rejected'])>{{ $cp->statusLabel() }}</span>
                        @else
                            <span class="badge border-slate-200 bg-slate-50 text-slate-600">Belum lengkap</span>
                        @endif
                    </td>
                    <td>
                        @if ($cp)
                            <span @class(['text-rose-600 font-semibold' => $cp->sim_expires_at->isPast()])>{{ $cp->sim_expires_at->translatedFormat('d M Y') }}</span>
                        @else — @endif
                    </td>
                    <td>{{ $user->pickup_tasks_count }} / {{ $user->delivery_tasks_count }}</td>
                @else
                    <td><span class="badge border-slate-100 bg-slate-50 text-slate-700">{{ $user->role->label() }}</span></td>
                    <td>{{ $user->orders_count }}</td>
                @endif
                <td>@if ($user->is_active)<span class="badge border-emerald-200 bg-emerald-50 text-emerald-700">Aktif</span>@else<span class="badge border-rose-200 bg-rose-50 text-rose-700">Nonaktif</span>@endif</td>
                <td class="whitespace-nowrap text-right">
                    @if ($isCustomerGroup || $isCourierGroup)<a href="{{ route($prefix.'.show', $user) }}" class="btn-ghost btn-sm">Detail</a>@endif
                    @can('modify', $user)
                        <a href="{{ route($prefix.'.edit', $user) }}" class="btn-ghost btn-sm">Edit</a>
                        <form method="POST" action="{{ route($prefix.'.destroy', $user) }}" class="inline" data-confirm="Hapus akun ini?" data-confirm-ok="Ya, hapus" data-confirm-tone="danger">
                            @csrf @method('DELETE')
                            <button class="btn-danger btn-sm">Hapus</button>
                        </form>
                    @endcan
                </td>
            </tr>
        @empty
            <tr><td colspan="8" class="py-8 text-center text-slate-500">Belum ada data.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $users->links('pagination.washgo') }}
@endsection
