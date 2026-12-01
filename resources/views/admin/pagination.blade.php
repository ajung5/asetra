<div class="border-t p-5 flex flex-wrap justify-between items-center gap-3">
    <span class="text-sm text-slate-500">{{ $records->firstItem() ?? 0 }}–{{ $records->lastItem() ?? 0 }} dari
        {{ $records->total() }}</span>
    <nav aria-label="Paginasi tabel" class="flex flex-wrap gap-2 items-center">
        @if ($records->onFirstPage())
        <span class="btn text-slate-400" aria-disabled="true">Prev</span>@else<a class="btn"
                href="{{ $records->previousPageUrl() }}" rel="prev">Prev</a>
        @endif
        @php($first = max(1, min($records->currentPage() - 2, $records->lastPage() - 4)))
        @php($last = min($records->lastPage(), $first + 4))
        @if ($first > 1)<a class="btn"
                href="{{ $records->url(1) }}">1</a>
            @if ($first > 2)
                <span>…</span>
            @endif
        @endif
        @foreach (range($first, $last) as $page)
            @if ($page === $records->currentPage())
            <span class="btn primary" aria-current="page">{{ $page }}</span>@else<a class="btn"
                    href="{{ $records->url($page) }}">{{ $page }}</a>
            @endif
        @endforeach
        @if ($last < $records->lastPage())
            @if ($last + 1 < $records->lastPage())
                <span>…</span>
            @endif <a class="btn"
                href="{{ $records->url($records->lastPage()) }}">{{ $records->lastPage() }}</a>
        @endif
        @if ($records->hasMorePages())
        <a class="btn" href="{{ $records->nextPageUrl() }}" rel="next">Next</a>@else<span
                class="btn text-slate-400" aria-disabled="true">Next</span>
        @endif
    </nav>
</div>
