@extends('layouts.guest')
@section('title', 'Sesi Berakhir')
@section('content')
<div class="glass mx-auto max-w-lg p-10 text-center">
    <p class="text-6xl font-extrabold gradient-text">419</p>
    <h1 class="mt-3 text-xl font-bold text-slate-800">Sesi halaman berakhir</h1>
    <p class="mt-1 text-sm text-slate-500">Muat ulang halaman lalu coba lagi.</p>
    <a href="{{ url()->previous() }}" class="btn-primary mt-6">Kembali</a>
</div>
@endsection
