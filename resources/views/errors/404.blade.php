@extends('layouts.guest')
@section('title', 'Tidak Ditemukan')
@section('content')
<div class="glass mx-auto max-w-lg p-10 text-center">
    <p class="text-6xl font-extrabold gradient-text">404</p>
    <h1 class="mt-3 text-xl font-bold text-slate-800">Halaman tidak ditemukan</h1>
    @if (auth()->check() && ! auth()->user()->isCustomer())
        <a href="{{ route(auth()->user()->role->homeRoute()) }}" class="btn-primary mt-6">Kembali ke dashboard</a>
    @else
        <a href="{{ route('landing') }}" class="btn-primary mt-6">Kembali ke beranda</a>
    @endif
</div>
@endsection
