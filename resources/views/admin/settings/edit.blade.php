@extends('layouts.app')

@section('title', 'Pengaturan Sistem')

@section('content')
<div class="mx-auto max-w-2xl">
    <h1 class="text-3xl font-extrabold tracking-tight text-slate-800">Pengaturan Sistem</h1>
    <p class="mt-1 text-sm text-slate-500">Profil outlet, rekening pembayaran, dan aturan jadwal pesanan. Perubahan langsung berlaku di seluruh aplikasi.</p>

    <form method="POST" action="{{ route('admin.settings.update') }}" class="mt-6 space-y-6">
        @csrf @method('PUT')
        @foreach ($groups as $group => $fields)
            <section class="glass space-y-4 p-6">
                <h2 class="font-bold text-slate-800">{{ $group }}</h2>
                @foreach ($fields as $f)
                    <div>
                        <label for="{{ $f['key'] }}" class="label">{{ $f['label'] }}</label>
                        @if ($f['type'] === 'textarea')
                            <textarea id="{{ $f['key'] }}" name="{{ $f['key'] }}" rows="2" class="input" required>{{ old($f['key'], $f['value']) }}</textarea>
                        @else
                            <input id="{{ $f['key'] }}" name="{{ $f['key'] }}" type="{{ $f['type'] === 'number' ? 'number' : 'text' }}" value="{{ old($f['key'], $f['value']) }}" class="input" required>
                        @endif
                        @error($f['key'])<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                @endforeach
            </section>
        @endforeach
        <button class="btn-primary">Simpan Pengaturan</button>
    </form>
</div>
@endsection
