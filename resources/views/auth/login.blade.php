@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
<div class="mx-auto max-w-md">
    <div class="glass-strong p-8">
        <h1 class="text-2xl font-extrabold text-slate-800">Masuk ke WashGo</h1>
        <p class="mt-1 text-sm text-slate-500">Belum punya akun? <a href="{{ route('register') }}" class="text-sky-600 hover:underline">Daftar (pelanggan / kurir)</a></p>

        <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4">
            @csrf
            <x-field name="email" label="Email" type="email" required autofocus autocomplete="username" />
            <x-field name="password" label="Password" type="password" required autocomplete="current-password" />
            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" name="remember" value="1" class="size-4 rounded border-slate-300 bg-white accent-sky-500"> Ingat saya
            </label>
            <button class="btn-primary w-full">Masuk</button>
        </form>
    </div>

    @if (app()->environment('local'))
        <div class="glass mt-4 p-4 text-xs text-slate-500">
        </div>
    @endif
</div>
@endsection
