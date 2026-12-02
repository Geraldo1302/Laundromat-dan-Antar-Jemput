@extends('layouts.app')

@section('title', 'Alamat Saya')

@section('content')
<div class="flex flex-wrap items-end justify-between gap-3">
    <div>
        <h1 class="text-3xl font-extrabold tracking-tight text-slate-800">Alamat Saya</h1>
        <p class="mt-1 text-sm text-slate-500">Alamat dipilih lewat peta agar kurir menemukan lokasi Anda dengan tepat.</p>
    </div>
    <a href="{{ route('customer.addresses.create') }}" class="btn-primary">+ Tambah Alamat</a>
</div>

<div class="mt-6 grid gap-4 md:grid-cols-2">
    @forelse ($addresses as $a)
        <article class="card p-5">
            <div class="flex items-start justify-between gap-3">
                <p class="font-bold text-slate-800">{{ $a->label }}</p>
                @if ($a->is_default)<span class="badge border-sky-100 bg-sky-50 text-sky-700">Utama</span>@endif
            </div>
            <p class="mt-2 text-sm text-slate-600">{{ $a->address }}</p>
            @php $q = $quotes[$a->id]; @endphp
            <p class="mt-2 text-xs text-slate-600"><strong>{{ number_format((float) $q['distance_km'], 1, ',', '.') }} km</strong> dari outlet · {{ $q['zone'] }} · ongkir <strong>@rupiah($q['fee'])</strong>
                @if ($q['extra_km'] > 0)<span class="block font-semibold text-amber-700">Melebihi 12 km: +{{ $q['extra_km'] }} km × @rupiah($tariff['extra_per_km']) = @rupiah($q['extra_fee'])</span>@endif
                @unless ($q['within_range'])<span class="font-semibold text-rose-600">(di luar jangkauan)</span>@endunless</p>
            <p class="mt-1 font-mono text-xs text-slate-400">{{ number_format($a->latitude, 5) }}, {{ number_format($a->longitude, 5) }}</p>
            <div class="mt-4 flex flex-wrap gap-2 border-t border-slate-100 pt-4">
                <a href="{{ route('customer.addresses.edit', $a->id) }}" class="btn-ghost btn-sm">Edit</a>
                <a href="{{ $a->mapsUrl() }}" target="_blank" rel="noopener" class="btn-ghost btn-sm">Lihat peta</a>
                @unless ($a->is_default)
                    <form method="POST" action="{{ route('customer.addresses.default', $a->id) }}">@csrf @method('PATCH')<button class="btn-ghost btn-sm">Jadikan utama</button></form>
                @endunless
                <form method="POST" action="{{ route('customer.addresses.destroy', $a->id) }}" data-confirm="Hapus alamat ini?" data-confirm-ok="Ya, hapus" data-confirm-tone="danger">@csrf @method('DELETE')<button class="btn-danger btn-sm">Hapus</button></form>
            </div>
        </article>
    @empty
        <div class="card col-span-full p-10 text-center">
            <p class="text-lg font-semibold text-slate-800">Belum ada alamat</p>
            <p class="mt-1 text-sm text-slate-500">Tambahkan alamat pertama Anda untuk layanan antar-jemput.</p>
        </div>
    @endforelse
</div>
@endsection
