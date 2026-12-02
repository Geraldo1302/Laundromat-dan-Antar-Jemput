{{-- Animasi sambutan setelah login/daftar (flash "welcome"). Tutup otomatis, atau klik/ESC. --}}
@if (session('welcome') && auth()->check())
    @php
        $welcomeUser = auth()->user();
        $first = \Illuminate\Support\Str::of($welcomeUser->name)->explode(' ')->first();
        $welcomeText = match (true) {
            $welcomeUser->isAdmin() => 'Pantau transaksi dan kelola outlet dari satu tempat.',
            $welcomeUser->isStaff() => 'Semangat memproses cucian hari ini!',
            $welcomeUser->isCourier() => 'Hati-hati di jalan, cucian pelanggan menunggu.',
            default => 'Siap cucian bersih tanpa repot.',
        };
    @endphp
    <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 3800)" x-show="show" x-cloak
         x-transition:leave="transition duration-500 ease-in" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         x-on:click="show = false" x-on:keydown.escape.window="show = false"
         class="fixed inset-0 z-[90] grid cursor-pointer place-items-center bg-white/75 p-6 backdrop-blur-md" role="status" aria-live="polite">
        <div class="wg-welcome-card relative w-full max-w-sm overflow-hidden rounded-[2rem] bg-white p-8 text-center shadow-2xl shadow-sky-200/60 ring-1 ring-sky-100">
            <div class="pointer-events-none absolute inset-x-0 bottom-0 h-40" aria-hidden="true">
                <span class="wg-bubble size-6" style="left: 12%; animation-delay: 0s"></span>
                <span class="wg-bubble size-4" style="left: 28%; animation-delay: .8s"></span>
                <span class="wg-bubble size-8" style="left: 52%; animation-delay: 1.4s"></span>
                <span class="wg-bubble size-5" style="left: 74%; animation-delay: .4s"></span>
                <span class="wg-bubble size-3" style="left: 88%; animation-delay: 1.9s"></span>
            </div>
            <div class="wg-welcome-icon relative mx-auto grid size-20 place-items-center rounded-full bg-sky-500 text-white shadow-lg shadow-sky-300/60">
                <span class="wg-welcome-drum"><x-icon name="washing-machine" class="size-10" /></span>
            </div>
            <p class="relative mt-5 text-sm font-medium text-sky-600">Selamat datang di WashGo,</p>
            <h2 class="relative mt-1 text-3xl font-extrabold tracking-tight text-slate-800">{{ $first }}! 👋</h2>
            <p class="relative mt-2 text-sm text-slate-500">{{ $welcomeText }}</p>
            <p class="relative mt-5 text-[11px] text-slate-400">Ketuk di mana saja untuk menutup</p>
        </div>
    </div>
@endif
