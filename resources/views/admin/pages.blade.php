@if($items->hasPages() || $items->currentPage() > 1)
    <nav aria-label="Paginering" class="flex flex-wrap gap-4 items-center mt-8">
        @if($items->previousPageUrl())<a href="{{ $items->previousPageUrl() }}" class="button secondary">Vorige</a>@endif
        <span>Pagina {{ $items->currentPage() }} van {{ $items->lastPage() }}</span>
        @if($items->nextPageUrl())<a href="{{ $items->nextPageUrl() }}" class="button secondary">Volgende</a>@endif
    </nav>
@endif
