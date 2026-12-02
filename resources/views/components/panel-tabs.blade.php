{{-- Bilah tab panel (geser horizontal di HP). Dipakai di dalam <x-panels>. --}}
@props(['tabs'])
<nav class="-mx-4 mt-6 overflow-x-auto px-4 pb-1 sm:mx-0 sm:px-0" aria-label="Panel dashboard">
    <div role="tablist" class="inline-flex min-w-max gap-1 rounded-full border border-slate-100 bg-white p-1 shadow-sm">
        @foreach ($tabs as $key => $tab)
            <a href="#{{ $key }}" role="tab"
               x-bind:aria-selected="panel === '{{ $key }}'"
               x-bind:class="panel === '{{ $key }}' ? 'bg-sky-500 text-white shadow-md shadow-sky-200/70' : 'text-slate-600 hover:bg-sky-50 hover:text-sky-700'"
               class="flex items-center gap-2 whitespace-nowrap rounded-full px-4 py-2 text-sm font-semibold transition focus:outline-none focus-visible:ring-4 focus-visible:ring-sky-200">
                <x-icon :name="$tab['icon']" class="size-4" />
                {{ $tab['label'] }}
                @if (isset($tab['badge']) && $tab['badge'] !== null)
                    <span class="rounded-full bg-amber-400 px-2 py-0.5 text-[11px] font-bold leading-none text-slate-900">{{ $tab['badge'] }}</span>
                @endif
            </a>
        @endforeach
    </div>
</nav>
