{{-- Dialog konfirmasi modern (menggantikan confirm() bawaan browser). Dipicu oleh <form data-confirm="..."> --}}
@once
<div data-lenis-prevent x-data x-show="$store.confirm.open" x-cloak class="fixed inset-0 z-[95] grid place-items-center p-4" role="alertdialog" aria-modal="true" aria-labelledby="wg-confirm-title" aria-describedby="wg-confirm-msg"
     x-on:keydown.escape.window="$store.confirm.cancel()">
    <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" x-show="$store.confirm.open" x-transition.opacity x-on:click="$store.confirm.cancel()"></div>
    <div class="wg-modal-panel relative w-full max-w-sm rounded-3xl bg-white p-6 text-center shadow-2xl ring-1 ring-slate-100" x-show="$store.confirm.open" x-transition:leave="transition duration-150" x-transition:leave-end="opacity-0 scale-95">
        <div class="mx-auto grid size-14 place-items-center rounded-full" x-bind:class="$store.confirm.tone === 'danger' ? 'bg-rose-100 text-rose-600' : 'bg-sky-100 text-sky-600'">
            <span x-show="$store.confirm.tone === 'danger'"><x-icon name="alert-triangle" class="size-7" /></span>
            <span x-show="$store.confirm.tone !== 'danger'" x-cloak><x-icon name="check" class="size-7" /></span>
        </div>
        <h3 id="wg-confirm-title" class="mt-4 text-lg font-bold text-slate-800" x-text="$store.confirm.title"></h3>
        <p id="wg-confirm-msg" class="mt-1.5 text-sm leading-relaxed text-slate-500" x-text="$store.confirm.message"></p>
        <div class="mt-6 grid grid-cols-2 gap-3">
            <button type="button" x-ref="cancelBtn" class="rounded-full border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50" x-on:click="$store.confirm.cancel()">Batal</button>
            <button type="button" class="rounded-full px-4 py-2.5 text-sm font-semibold text-white shadow-md transition active:scale-95"
                    x-bind:class="$store.confirm.tone === 'danger' ? 'bg-rose-500 shadow-rose-200 hover:bg-rose-600' : 'bg-sky-500 shadow-sky-200 hover:bg-sky-600'"
                    x-on:click="$store.confirm.accept()" x-text="$store.confirm.okText"></button>
        </div>
    </div>
</div>
@endonce
