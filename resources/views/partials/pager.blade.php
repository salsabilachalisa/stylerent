@if($paginator->hasPages())
    <nav class="flex items-center justify-between gap-3 mt-8 text-sm no-print" aria-label="Halaman">
        @if($paginator->onFirstPage())
            <span class="px-4 py-2 rounded-xl border border-mist-200 text-ink-400">&larr; Sebelumnya</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" class="px-4 py-2 btn-soft">&larr; Sebelumnya</a>
        @endif
        <span class="text-ink-500">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>
        @if($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" class="px-4 py-2 btn-soft">Berikutnya &rarr;</a>
        @else
            <span class="px-4 py-2 rounded-xl border border-mist-200 text-ink-400">Berikutnya &rarr;</span>
        @endif
    </nav>
@endif
