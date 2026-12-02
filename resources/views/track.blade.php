@extends('layouts.guest')

@section('title', 'Cek Status Cucian')

@section('content')
<div class="mx-auto max-w-2xl">
    <h1 class="text-3xl font-extrabold tracking-tight text-slate-800">Cek Status Cucian</h1>
    <form method="GET" action="{{ route('track') }}" class="mt-5 flex flex-col gap-3 sm:flex-row">
        <label for="code" class="sr-only">Kode pesanan</label>
        <input id="code" name="code" value="{{ $code }}" required maxlength="30" autocomplete="off"
               placeholder="WSH-20261125-001" class="input font-mono uppercase tracking-wide">
        <button class="btn-primary shrink-0">Lacak</button>
    </form>
    @error('code')<p class="error-text">{{ $message }}</p>@enderror

    @if ($code && ! $order)
        <div class="glass mt-6 p-6 text-center">
            <p class="font-semibold text-slate-800">Pesanan tidak ditemukan</p>
            <p class="mt-1 text-sm text-slate-500">Periksa kembali kode <span class="font-mono text-slate-700">{{ $code }}</span>. Kode terdapat di halaman detail pesanan Anda.</p>
        </div>
    @endif

    @if ($order)
        <div class="glass mt-6 p-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-xs uppercase tracking-wide text-slate-500">Kode pesanan</p>
                    <p class="font-mono text-xl font-bold text-slate-800">{{ $order->order_code }}</p>
                </div>
                <x-status-badge :status="$order->status" class="text-sm" />
            </div>
            <hr class="my-5 border-slate-100">
            <x-order-timeline :order="$order" :detailed="false" />
        </div>
        <p class="mt-4 text-center text-xs text-slate-500">
            Demi privasi, alamat dan rincian tagihan hanya tampil di akun pemilik pesanan.
            <a href="{{ route('login') }}" class="text-sky-600 hover:underline">Masuk untuk detail lengkap</a>
        </p>
    @endif
</div>
@endsection
