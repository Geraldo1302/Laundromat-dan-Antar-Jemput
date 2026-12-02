@extends('layouts.guest')
@section('title', 'Akses Ditolak')
@section('content')
<div class="glass mx-auto max-w-lg p-10 text-center">
    <p class="text-6xl font-extrabold gradient-text">403</p>
    <h1 class="mt-3 text-xl font-bold text-slate-800">Akses ditolak</h1>
    <p class="mt-1 text-sm text-slate-500">{{ $exception->getMessage() ?: 'Anda tidak berhak membuka halaman ini.' }}</p>
    @if (auth()->check() && ! auth()->user()->isCustomer())
        <a href="{{ route(auth()->user()->role->homeRoute()) }}" class="btn-primary mt-6">Kembali ke dashboard</a>
    @else
        <a href="{{ route('landing') }}" class="btn-primary mt-6">Kembali ke beranda</a>
    @endif
</div>
@endsection
