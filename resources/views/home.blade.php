@extends('layouts.app')
@section('title', __('Portal'))
@section('main', 'portal')
@section('content')
<h1 class="sr-only">{{ __('Portal') }}</h1>
@if($missing)<div class="flash warn" role="status"><x-icon name="info" /><div>{{ $missing }}</div></div>@endif

{{-- Kopf: erst suchen, dann filtern. Die Eingabetaste öffnet den ersten Treffer (Skript unten)
     Head: search first, then filter. The Enter key opens the first hit (script below) --}}
<div class="portal-head">
    <div class="portal-search" role="search">
        <x-icon name="search" />
        <input type="search" id="app-search" placeholder="{{ __('Applikation suchen …') }}" autocomplete="off" autocapitalize="none" spellcheck="false" enterkeyhint="go" aria-label="{{ __('Applikation suchen') }}" aria-describedby="search-status">
    </div>
    <div class="filter-bar" role="navigation" aria-label="{{ __('Bereiche') }}">
        <a href="{{ route('home') }}" class="filter-pill {{ $activeArea ? '' : 'active' }}" @if(! $activeArea) aria-current="page" @endif>{{ __('Alle') }}</a>
        @foreach($areas as $area)
            <a href="{{ route('home', ['area' => $area->slug]) }}"
               class="filter-pill {{ $activeArea?->id === $area->id ? 'active' : '' }}" @if($activeArea?->id === $area->id) aria-current="{{ $activeDept ? 'true' : 'page' }}" @endif>{{ $area->displayName() }}</a>
        @endforeach
    </div>
    @if($activeArea && $activeArea->departments->isNotEmpty())
        <div class="filter-bar sub" role="navigation" aria-label="{{ __('Abteilungen') }}">
            <span class="lead">{{ __('Abteilung') }}</span>
            <a href="{{ route('home', ['area' => $activeArea->slug]) }}"
               class="filter-pill {{ $activeDept ? '' : 'active' }}" @if(! $activeDept) aria-current="page" @endif>{{ __('Alle') }}</a>
            @foreach($activeArea->departments as $dept)
                <a href="{{ route('home', ['area' => $activeArea->slug, 'department' => $dept->slug]) }}"
                   class="filter-pill {{ $activeDept?->id === $dept->id ? 'active' : '' }}" @if($activeDept?->id === $dept->id) aria-current="page" @endif>{{ $dept->displayName() }}</a>
            @endforeach
        </div>
    @endif
    <p class="portal-count">
        <span id="app-count">{{ $total }} {{ $total === 1 ? __('Applikation') : __('Applikationen') }}</span>
        {{-- Trefferzahl der Live-Suche, auch für Vorlesehilfen / hit count of the live search, for screen readers too --}}
        <span id="search-status" role="status" aria-live="polite" data-one="{{ __('1 Treffer') }}" data-many="{{ __(':n Treffer') }}" data-none="{{ __('Keine Treffer') }}"></span>
    </p>
</div>

{{-- Treffer der Suche, bester zuerst; das Skript hängt die Kacheln hierher um und wieder zurück
     Search hits, best one first; the script moves the tiles here and back again --}}
<div class="app-hits" id="app-hits" hidden>
    <div class="app-grid"></div>
    <p class="enter-hint"><kbd>↵</kbd> {{ __('Die Eingabetaste öffnet den markierten Treffer.') }}</p>
</div>

<div id="app-groups">
@forelse($groups as $group)
    <section class="app-group" data-group>
        <h2>{{ $group['category']?->displayName() ?? __('Weitere') }}</h2>
        <div class="app-grid">
            @foreach($group['apps'] as $app)
                {{-- Die ganze Kachel öffnet die Applikation (a.open füllt sie aus), „Anleitung“ liegt darüber
                     The whole tile opens the application (a.open fills it), the guide link sits on top --}}
                <div class="app-tile" data-name="{{ mb_strtolower($app->displayName()) }}"
                     data-search="{{ mb_strtolower($app->name.' '.$app->name_en.' '.$app->description.' '.$app->description_en.' '.($app->category?->name ?? '').' '.($app->category?->name_en ?? '')) }}">
                    <span class="mono tone-{{ $app->tone() }}" aria-hidden="true">{{ $app->monogram() }}</span>
                    <div class="text">
                        <span class="title" role="heading" aria-level="3"><a class="open" href="{{ $app->url }}" target="_blank" rel="noopener" aria-label="{{ __('Öffnen') }}: {{ $app->displayName() }}">{{ $app->displayName() }}</a></span>
                        @if($app->displayDescription())<p class="desc">{{ $app->displayDescription() }}</p>@endif
                    </div>
                    @if($app->manual_url)
                        <a class="manual" href="{{ $app->manual_url }}" target="_blank" rel="noopener" title="{{ __('Anleitung') }}" aria-label="{{ __('Anleitung') }}: {{ $app->displayName() }}"><x-icon name="book" /></a>
                    @endif
                </div>
            @endforeach
        </div>
    </section>
@empty
    <div class="empty">
        <h2>{{ __('Keine Applikationen vorhanden') }}</h2>
        @if($filtered)
            <p>{{ __('Für diese Auswahl sind keine Einträge hinterlegt.') }}</p>
            <p><a class="btn" href="{{ route('home') }}">{{ __('Alle Applikationen anzeigen') }}</a></p>
        @elseif(auth()->user()?->canEdit())
            <p>{{ __('Legen Sie die erste Applikation unter „Applikationen“ an.') }}</p>
            <p><a class="btn" href="{{ route('applications.create') }}">{{ __('Neu anlegen') }}</a></p>
        @else
            <p>{{ __('Es sind noch keine Applikationen hinterlegt.') }}</p>
        @endif
    </div>
@endforelse
</div>

<div class="empty" id="no-results" hidden>
    <h2>{{ __('Keine Treffer für') }} <q id="no-results-term"></q></h2>
    <p>{{ __('Versuchen Sie ein anderes Wort, zum Beispiel die Aufgabe statt des Programmnamens: „Urlaub“, „Zeichnung“, „Drucker“.') }}</p>
    @if($activeArea)<p>{{ __('Gesucht wurde nur in dieser Auswahl.') }} <a href="{{ route('home') }}">{{ __('Alle Applikationen anzeigen') }}</a></p>@endif
    <p><button type="button" class="secondary" id="search-clear">{{ __('Suche leeren') }}</button></p>
</div>

<script>
(function () {
    const input = document.getElementById('app-search');
    const groups = document.getElementById('app-groups');
    const hits = document.getElementById('app-hits');
    const grid = hits.querySelector('.app-grid');
    const none = document.getElementById('no-results');
    const count = document.getElementById('app-count');
    const status = document.getElementById('search-status');
    // Heimatplatz jeder Kachel merken: Beim Leeren der Suche kommt sie dorthin zurück
    // Remember the home of every tile: it returns there when the search is cleared
    const tiles = Array.from(groups.querySelectorAll('[data-search]'), (el, i) => ({ el, i, home: el.parentElement }));

    // Rang eines Treffers: Name beginnt so, ein Wort im Namen beginnt so, Name enthält es, sonst Text oder Kategorie
    // Rank of a hit: name starts with it, a word of the name starts with it, name contains it, otherwise text or category
    function rank(tile, words) {
        const name = tile.el.dataset.name;
        if (!words.every((w) => tile.el.dataset.search.includes(w))) return -1;
        if (name.startsWith(words.join(' '))) return 0;
        if (words.every((w) => name.split(/[\s\-/]+/).some((part) => part.startsWith(w)))) return 1;
        return words.some((w) => name.includes(w)) ? 2 : 3;
    }

    function filter() {
        const words = input.value.trim().toLowerCase().split(/\s+/).filter(Boolean);
        const searching = words.length > 0;
        const found = searching ? tiles.map((t) => ({ t, r: rank(t, words) })).filter((f) => f.r >= 0).sort((a, b) => a.r - b.r || a.t.i - b.t.i) : [];
        tiles.forEach((t) => { t.el.classList.remove('best'); t.home.append(t.el); });
        found.forEach((f) => grid.append(f.t.el));
        if (found.length) found[0].t.el.classList.add('best');
        groups.hidden = searching;
        hits.hidden = !found.length;
        none.hidden = !searching || found.length > 0;
        document.getElementById('no-results-term').textContent = input.value.trim();
        count.hidden = searching;
        const d = status.dataset;
        status.textContent = !searching ? '' : found.length === 0 ? d.none : found.length === 1 ? d.one : d.many.replace(':n', found.length);
    }

    input.addEventListener('input', filter);
    input.addEventListener('keydown', (e) => {
        if (e.isComposing) return;
        if (e.key === 'Enter') { const best = grid.querySelector('.best .open'); if (best) { e.preventDefault(); best.click(); } }
        if (e.key === 'Escape' && input.value !== '') { e.preventDefault(); input.value = ''; filter(); }
    });
    document.getElementById('search-clear').addEventListener('click', () => { input.value = ''; filter(); input.focus(); });
    // Zurück-Knopf und Neuladen: Der Browser setzt den Suchtext selbst wieder ein
    // Back button and reload: the browser restores the search text by itself
    window.addEventListener('pageshow', () => { if (input.value !== '') filter(); });
    // Am Rechner gleich lostippen; am Telefon und Tablet spränge sonst die Bildschirmtastatur auf
    // Start typing right away on a computer; on phones and tablets the on-screen keyboard would pop up
    if (tiles.length > 0 && window.matchMedia('(hover: hover) and (pointer: fine)').matches) input.focus({ preventScroll: true });
    // Aktiven Filter am Telefon ins Bild holen (die Leiste rollt dort seitlich)
    // Bring the active filter into view on phones (the bar scrolls sideways there)
    document.querySelectorAll('.filter-bar').forEach((bar) => {
        const active = bar.querySelector('.active');
        if (active && bar.scrollWidth > bar.clientWidth) bar.scrollLeft = active.offsetLeft - 48;
    });
})();
</script>
@endsection
