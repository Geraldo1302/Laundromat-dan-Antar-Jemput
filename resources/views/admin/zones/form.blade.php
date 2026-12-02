@extends('layouts.app')

@section('title', $zone->exists ? 'Edit Zona' : 'Tambah Zona')

@section('content')
<div class="mx-auto max-w-xl">
    <a href="{{ route('admin.zones.index') }}" class="text-sm text-slate-500 hover:text-sky-600">← Kembali</a>
    <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-800">{{ $zone->exists ? 'Edit Zona' : 'Tambah Zona' }}</h1>

    <form method="POST" action="{{ $zone->exists ? route('admin.zones.update', $zone) : route('admin.zones.store') }}" class="glass mt-6 space-y-4 p-6">
        @csrf
        @if ($zone->exists) @method('PUT') @endif
        <x-field name="name" label="Nama zona" :value="$zone->name" required maxlength="100" />
        <x-field name="description" label="Keterangan wilayah" :value="$zone->description" maxlength="255" />
        <x-field name="fee" label="Ongkos kirim (Rp)" type="number" :value="$zone->fee" required min="0" step="500" />
        <label class="flex items-center gap-2 text-sm text-slate-700">
            <input type="checkbox" name="is_active" value="1" class="size-4 accent-sky-500" @checked(old('is_active', $zone->is_active))> Aktif
        </label>
        <button class="btn-primary">Simpan</button>
    </form>
</div>
@endsection
