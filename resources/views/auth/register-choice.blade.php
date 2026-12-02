@extends('layouts.guest')

@section('title', 'Daftar')

@section('content')
<div class="mx-auto max-w-3xl">
    <div class="text-center">
        <h1 class="text-3xl font-extrabold tracking-tight text-slate-800">Daftar sebagai apa?</h1>
        <p class="mt-2 text-sm text-slate-500">Pilih jenis akun. Sudah punya akun? <a href="{{ route('login') }}" class="text-sky-600 hover:underline">Masuk</a></p>
    </div>

    <div class="mt-8 grid gap-5 sm:grid-cols-2">
        <a href="{{ route('register.customer') }}" class="glass-strong group block p-7 transition hover:-translate-y-0.5 hover:shadow-lg">
            <span class="grid size-12 place-items-center rounded-2xl bg-sky-100 text-sky-600"><x-icon name="users" class="size-6" /></span>
            <h2 class="mt-4 text-xl font-bold text-slate-800">Akun Pelanggan</h2>
            <p class="mt-1 text-sm text-slate-600">Pesan laundry antar-jemput atau antar sendiri, bayar online, dan lacak cucian.</p>
            <ul class="mt-3 space-y-1 text-xs text-slate-500"><li>• Gratis & langsung aktif</li><li>• Hanya butuh nama, email, dan nomor HP</li></ul>
            <span class="mt-5 inline-flex items-center gap-1 text-sm font-semibold text-sky-600">Daftar sebagai pelanggan <x-icon name="arrow-right" class="size-4" /></span>
        </a>

        <a href="{{ route('register.courier') }}" class="glass-strong group block p-7 transition hover:-translate-y-0.5 hover:shadow-lg">
            <span class="grid size-12 place-items-center rounded-2xl bg-amber-100 text-amber-600"><x-icon name="truck" class="size-6" /></span>
            <h2 class="mt-4 text-xl font-bold text-slate-800">Akun Kurir</h2>
            <p class="mt-1 text-sm text-slate-600">Jemput dan antar cucian pelanggan sesuai penugasan admin.</p>
            <ul class="mt-3 space-y-1 text-xs text-slate-500"><li>• Sesuai SOP: KTP, SIM, kendaraan & kontak darurat</li><li>• Akun aktif setelah diverifikasi admin</li></ul>
            <span class="mt-5 inline-flex items-center gap-1 text-sm font-semibold text-amber-600">Daftar sebagai kurir <x-icon name="arrow-right" class="size-4" /></span>
        </a>
    </div>
</div>
@endsection
