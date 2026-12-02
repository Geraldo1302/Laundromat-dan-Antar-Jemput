@props(['label', 'value', 'sub' => null, 'icon' => null, 'tone' => 'sky'])
@php
    $tones = [
        'sky' => 'bg-sky-100 text-sky-600',
        'emerald' => 'bg-emerald-100 text-emerald-600',
        'amber' => 'bg-amber-100 text-amber-600',
        'violet' => 'bg-violet-100 text-violet-600',
    ];
@endphp
<div {{ $attributes->class(['card flex items-start gap-4 p-5']) }}>
    @if ($icon)
        <span class="grid size-11 shrink-0 place-items-center rounded-full {{ $tones[$tone] ?? $tones['sky'] }}">
            <x-icon :name="$icon" class="size-5" />
        </span>
    @endif
    <div class="min-w-0">
        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $label }}</p>
        <p class="mt-1 truncate text-2xl font-extrabold tracking-tight text-slate-800">{{ $value }}</p>
        @if ($sub)<p class="mt-0.5 text-xs text-slate-500">{{ $sub }}</p>@endif
    </div>
</div>
