{{-- Notifikasi (toast) modern untuk pesan sukses/gagal + ringkasan kesalahan validasi. --}}
@once
    @if (session('success') || session('error'))
        <div class="pointer-events-none fixed right-4 top-4 z-[80] flex w-[calc(100vw-2rem)] max-w-sm flex-col gap-3 sm:right-6 sm:top-6" aria-live="polite">
            @foreach (['success' => ['emerald', 'check', 'Berhasil'], 'error' => ['rose', 'alert-triangle', 'Terjadi masalah']] as $type => [$tone, $icon, $label])
                @if (session($type))
                    <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 5500)" x-show="show" x-transition:leave="transition duration-300" x-transition:leave-end="opacity-0 translate-x-6"
                         role="{{ $type === 'error' ? 'alert' : 'status' }}"
                         class="wg-toast pointer-events-auto relative overflow-hidden rounded-2xl bg-white p-4 pr-10 shadow-xl shadow-slate-300/40 ring-1 ring-slate-100">
                        <div class="flex items-start gap-3">
                            <span class="grid size-9 shrink-0 place-items-center rounded-full {{ $type === 'error' ? 'bg-rose-100 text-rose-600' : 'bg-emerald-100 text-emerald-600' }}"><x-icon name="{{ $icon }}" class="size-5" /></span>
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-slate-800">{{ $label }}</p>
                                <p class="mt-0.5 text-sm leading-snug text-slate-600">{{ session($type) }}</p>
                            </div>
                        </div>
                        <button type="button" class="absolute right-3 top-3 text-slate-400 hover:text-slate-600" x-on:click="show = false" aria-label="Tutup"><x-icon name="x" class="size-4" /></button>
                        <span class="wg-toast-bar absolute bottom-0 left-0 h-1 {{ $type === 'error' ? 'bg-rose-400' : 'bg-emerald-400' }}"></span>
                    </div>
                @endif
            @endforeach
        </div>
    @endif
@endonce
@if ($errors->any())
    <div role="alert" class="mb-6 rounded-2xl border border-rose-100 bg-rose-50/80 px-4 py-3 text-sm text-rose-800 shadow-sm">
        <p class="flex items-center gap-2 font-semibold"><x-icon name="alert-triangle" class="size-5 text-rose-600" /> Periksa kembali isian Anda ({{ $errors->count() }} kesalahan)</p>
        <ul class="mt-2 list-disc space-y-0.5 pl-9 text-xs">
            @foreach ($errors->unique() as $message)<li>{{ $message }}</li>@endforeach
        </ul>
    </div>
@endif
