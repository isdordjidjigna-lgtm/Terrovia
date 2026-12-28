@props(['paginator'])

@if($paginator->hasPages())
    <nav class="flex items-center justify-center gap-1 mt-10" aria-label="Pagination">
        @foreach($paginator->getUrlRange(1, $paginator->lastPage()) as $page => $url)
            @if($page == $paginator->currentPage())
                <span class="px-3 py-1.5 rounded-lg bg-foret text-creme text-sm font-medium">{{ $page }}</span>
            @else
                <a href="{{ $url }}" class="px-3 py-1.5 rounded-lg border border-encre/15 text-sm hover:border-foret hover:text-foret transition-colors">{{ $page }}</a>
            @endif
        @endforeach
    </nav>
@endif
