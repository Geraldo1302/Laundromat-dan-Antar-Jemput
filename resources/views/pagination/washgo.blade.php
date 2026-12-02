@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination" class="mt-6 flex flex-wrap items-center justify-between gap-3 text-sm">
        <p class="text-slate-500">Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }}</p>
        <div class="flex gap-2">
            @if ($paginator->onFirstPage())
                <span class="btn-ghost btn-sm opacity-40">← Sebelumnya</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="btn-ghost btn-sm">← Sebelumnya</a>
            @endif
            <span class="btn-ghost btn-sm pointer-events-none">{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="btn-ghost btn-sm">Berikutnya →</a>
            @else
                <span class="btn-ghost btn-sm opacity-40">Berikutnya →</span>
            @endif
        </div>
    </nav>
@endif
