@php
    $logoUser = auth()->user();
    $logoHref = $logoUser && ! $logoUser->isCustomer() ? route($logoUser->role->homeRoute()) : route('landing');
@endphp
<a href="{{ $logoHref }}" class="flex items-center gap-2.5 text-xl font-extrabold tracking-tight text-slate-800" aria-label="WashGo — beranda">
    <img src="{{ asset('images/logo.png') }}" alt="" width="36" height="36" class="size-9 shrink-0 rounded-full shadow-md shadow-sky-200">
    <span>Wash<span class="text-sky-500">Go</span></span>
</a>
