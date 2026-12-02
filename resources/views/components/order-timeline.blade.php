@props(['order', 'detailed' => true])
@php
    use App\Enums\OrderStatus;

    $current = $order->status;
    $byStatus = $order->logs->groupBy(fn ($log) => $log->status->value);
    $flow = OrderStatus::flowFor($order->service_type);
    $type = $order->service_type;
@endphp

@if ($current === OrderStatus::Cancelled)
    <ol class="space-y-4">
        @foreach ($order->logs as $log)
            <li class="flex gap-3">
                <span class="mt-1.5 size-3 shrink-0 rounded-full {{ $log->status === OrderStatus::Cancelled ? 'bg-rose-500' : 'bg-slate-300' }}"></span>
                <div>
                    <p class="text-sm font-semibold text-slate-800">{{ $log->status->labelFor($type) }}</p>
                    <p class="text-xs text-slate-500">{{ $log->created_at->translatedFormat('d M Y, H:i') }}</p>
                    @if ($detailed && $log->description)<p class="mt-0.5 text-sm text-slate-600">{{ $log->description }}</p>@endif
                </div>
            </li>
        @endforeach
    </ol>
@else
    <ol class="relative">
        @foreach ($flow as $step)
            @php
                $reached = $step->position() <= $current->position();
                $isCurrent = $step === $current;
                $isLast = $loop->last;
                $nextReached = ! $isLast && $flow[$loop->index + 1]->position() <= $current->position();
                $stepLogs = $byStatus->get($step->value, collect());
            @endphp
            <li class="relative flex gap-4 {{ $isLast ? '' : 'pb-7' }}">
                @unless ($isLast)
                    <span class="absolute left-[11px] top-6 bottom-0 w-0.5 rounded-full {{ $nextReached ? 'bg-sky-500' : 'bg-slate-200' }}"></span>
                @endunless

                <span class="relative z-10 mt-0.5 grid size-6 shrink-0 place-items-center">
                    @if ($isCurrent)
                        <span class="absolute inline-flex size-6 animate-ping rounded-full bg-sky-400/40 motion-reduce:animate-none"></span>
                        <span class="relative grid size-6 place-items-center rounded-full border-2 border-sky-500 bg-white">
                            <span class="size-2.5 rounded-full bg-sky-500"></span>
                        </span>
                    @elseif ($reached)
                        <span class="grid size-6 place-items-center rounded-full bg-sky-500 text-white"><x-icon name="check" class="size-3.5" stroke-width="3" /></span>
                    @else
                        <span class="size-6 rounded-full border-2 border-slate-200 bg-white"></span>
                    @endif
                </span>

                <div class="min-w-0 flex-1">
                    <p @class(['text-sm font-semibold', 'text-slate-800' => $reached, 'text-slate-400' => ! $reached])>
                        {{ $step->shortLabelFor($type) }}
                        @if ($isCurrent)<span class="ml-1.5 rounded-full bg-sky-100 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-sky-700">Saat ini</span>@endif
                    </p>
                    @if ($stepLogs->isNotEmpty())
                        <p class="text-xs text-slate-500">{{ $stepLogs->first()->created_at->translatedFormat('d M Y, H:i') }}</p>
                        @if ($detailed)
                            @foreach ($stepLogs as $log)
                                @if ($log->description)<p class="mt-0.5 text-sm text-slate-600">{{ $log->description }}</p>@endif
                            @endforeach
                        @endif
                    @elseif (! $reached)
                        <p class="text-xs text-slate-400">Menunggu</p>
                    @endif
                </div>
            </li>
        @endforeach
    </ol>
@endif
