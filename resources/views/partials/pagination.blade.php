@if ($paginator->hasPages())
    <nav class="pager" role="navigation" aria-label="{{ __('Seitennavigation') }}">
        @if (! $paginator->onFirstPage())
            <a class="btn secondary small" href="{{ $paginator->previousPageUrl() }}" rel="prev"><x-icon name="chevron-left" />{{ __('Zurück') }}</a>
        @endif

        @if(method_exists($paginator, 'lastPage'))
            <span class="pager-info">{{ __('Seite :a von :b', ['a' => $paginator->currentPage(), 'b' => $paginator->lastPage()]) }}
                <span class="hint">({{ number_format($paginator->total(), 0, ',', '.') }} {{ __('Einträge') }})</span></span>
        @else
            <span class="pager-info">{{ __('Seite') }} {{ $paginator->currentPage() }}</span>
        @endif

        @if ($paginator->hasMorePages())
            <a class="btn secondary small" href="{{ $paginator->nextPageUrl() }}" rel="next">{{ __('Weiter') }}<x-icon name="chevron-right" /></a>
        @endif
    </nav>
@endif
