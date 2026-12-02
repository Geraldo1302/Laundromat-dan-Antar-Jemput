@extends('layouts.app')

@section('title', 'Verifikasi Kurir')

@section('content')
<h1 class="text-3xl font-extrabold tracking-tight text-slate-800">Verifikasi Pendaftaran Kurir</h1>
<p class="mt-1 text-sm text-slate-500">Periksa data & dokumen pendaftar sesuai SOP, lalu setujui atau tolak.</p>

<div class="mt-5 flex flex-wrap gap-2">
    @foreach ($tabs as $key => $label)
        <a href="{{ route('admin.courier-applications.index', ['tab' => $key]) }}"
           @class(['rounded-full border px-4 py-1.5 text-sm font-semibold transition',
                   'border-sky-500 bg-sky-500 text-white' => $tab === $key,
                   'border-slate-200 bg-white text-slate-600 hover:bg-sky-50' => $tab !== $key])>
            {{ $label }} <span class="ml-1 rounded-full bg-slate-900/10 px-2 py-0.5 text-xs">{{ $counts[$key] }}</span>
        </a>
    @endforeach
</div>

<div class="glass mt-4 overflow-x-auto">
    <table class="table-glass">
        <thead><tr><th>Pendaftar</th><th>Kendaraan</th><th>NIK</th><th>Mendaftar</th><th></th></tr></thead>
        <tbody>
        @forelse ($profiles as $p)
            <tr>
                <td><p class="font-semibold text-slate-800">{{ $p->user->name }}</p><p class="text-xs text-slate-500">{{ $p->user->email }} · {{ $p->user->phone }}</p></td>
                <td>{{ $p->user->vehicle_type }} <span class="font-mono text-xs text-slate-500">{{ $p->user->plate_number }}</span></td>
                <td class="font-mono text-xs">{{ $p->maskedNik() }}</td>
                <td class="whitespace-nowrap text-xs text-slate-500">{{ $p->created_at->translatedFormat('d M Y, H:i') }}</td>
                <td class="text-right"><a href="{{ route('admin.courier-applications.show', $p) }}" class="btn-ghost btn-sm">Periksa</a></td>
            </tr>
        @empty
            <tr><td colspan="5" class="py-8 text-center text-slate-500">Tidak ada pendaftaran di tab ini.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $profiles->links('pagination.washgo') }}
@endsection
