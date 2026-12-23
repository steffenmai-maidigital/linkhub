@extends('layouts.app')
@section('title', __('Struktur'))
@section('content')
{{-- Jede Zeile hat ein Formular in der Knopfzelle; die Felder der anderen Zellen gehören über form="…" dazu, denn
     <form> zwischen <tr> und <td> ist kein gültiges HTML. $old holt nach einem Fehler die Eingaben dieses Formulars zurück.
     Die letzte Zeile jeder Tabelle legt einen Eintrag an, in denselben Spalten.
     Each row has a form in the button cell; the fields of the other cells belong to it via form="…", because <form>
     between <tr> and <td> is not valid HTML. $old brings back the entries of this form after an error.
     The last row of every table creates an entry, in the same columns. --}}
@php($old = fn (string $form, string $field, $value) => old('form') === $form ? old($field) : $value)
<div class="page-head">
    <h1>{{ __('Struktur') }}</h1>
    <p>{{ __('Bereiche und Abteilungen sind die Filter im Portal, Kategorien die Abschnitte darunter. Jede Zeile wird einzeln gespeichert.') }}</p>
</div>

{{-- ================= Bereiche / Areas ================= --}}
<div class="panel">
    <h2>{{ __('Bereiche') }}</h2>
    <p class="hint">{{ __('Erste Filterzeile im Portal. Kleine Zahlen stehen vorn.') }}</p>
    <table class="manage cards">
        <tr><th class="col-order">{{ __('Reihenfolge') }}</th><th class="wide">{{ __('Name') }}</th><th class="wide">{{ __('Name (EN, optional)') }}</th><th class="col-active">{{ __('Aktiv') }}</th><th class="col-link">{{ __('Filter-Link') }}</th><th><span class="sr-only">{{ __('Aktionen') }}</span></th></tr>
        @forelse($areas as $area)
            @php($f = 'area-' . $area->id)
            <tr>
                <td class="col-order" data-label="{{ __('Reihenfolge') }}"><input form="{{ $f }}" type="number" name="sort_order" value="{{ $old($f, 'sort_order', $area->sort_order) }}" min="0" max="65000" aria-label="{{ __('Reihenfolge') }}: {{ $area->name }}"></td>
                <td class="wide" data-label="{{ __('Name') }}"><input form="{{ $f }}" type="text" name="name" value="{{ $old($f, 'name', $area->name) }}" required maxlength="100" aria-label="{{ __('Name') }}: {{ $area->name }}"></td>
                <td class="wide" data-label="{{ __('Name (EN, optional)') }}"><input form="{{ $f }}" type="text" name="name_en" value="{{ $old($f, 'name_en', $area->name_en) }}" maxlength="100" aria-label="{{ __('Name (EN, optional)') }}: {{ $area->name }}"></td>
                <td class="col-active" data-label="{{ __('Aktiv') }}"><label class="choice"><input form="{{ $f }}" type="checkbox" name="active" value="1" @checked($old($f, 'active', $area->active)) aria-label="{{ __('Aktiv') }}: {{ $area->name }}"></label></td>
                <td class="col-link" data-label="{{ __('Filter-Link') }}"><a href="{{ route('home', ['area' => $area->slug]) }}">/?area={{ $area->slug }}</a></td>
                <td class="actions">
                    <form method="post" action="{{ route('structure.update', ['areas', $area->id]) }}" id="{{ $f }}" class="inline-form">
                        @csrf @method('PUT')
                        <input type="hidden" name="form" value="{{ $f }}">
                        <button class="secondary small save" aria-label="{{ __('Speichern') }}: {{ $area->name }}">{{ __('Speichern') }}</button>
                    </form>
                    <form method="post" action="{{ route('structure.destroy', ['areas', $area->id]) }}" class="inline-form"
                          onsubmit="return confirm(@js(__('Bereich „:name“ samt seiner Abteilungen löschen? Applikationen bleiben erhalten.', ['name' => $area->name])))">
                        @csrf @method('DELETE')
                        <button class="quiet small danger" aria-label="{{ __('Löschen') }}: {{ $area->name }}"><x-icon name="trash" /><span>{{ __('Löschen') }}</span></button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="hint">{{ __('Noch keine Bereiche. Beginnen Sie mit den Standorten oder den großen Einheiten der Firma.') }}</td></tr>
        @endforelse
        <tr class="new-row">
            <td class="col-order" data-label="{{ __('Reihenfolge') }}"><input form="new-area" type="number" name="sort_order" value="{{ $old('new-area', 'sort_order', min(65000, ($areas->max('sort_order') ?? 0) + 10)) }}" min="0" max="65000" aria-label="{{ __('Reihenfolge') }}"></td>
            <td class="wide" data-label="{{ __('Neuer Bereich') }}"><input form="new-area" type="text" name="name" value="{{ $old('new-area', 'name', '') }}" required maxlength="100" placeholder="{{ __('Neuer Bereich, z. B. Vertrieb') }}" aria-label="{{ __('Name') }}"></td>
            <td class="wide" data-label="{{ __('Name (EN, optional)') }}"><input form="new-area" type="text" name="name_en" value="{{ $old('new-area', 'name_en', '') }}" maxlength="100" placeholder="Sales" aria-label="{{ __('Name (EN, optional)') }}"></td>
            <td class="spare col-active"></td><td class="spare col-link"></td>
            <td class="actions">
                <form method="post" action="{{ route('structure.store', 'areas') }}" id="new-area" class="inline-form">
                    @csrf
                    <input type="hidden" name="active" value="1">
                    <input type="hidden" name="form" value="new-area">
                    <button class="primary small">{{ __('Anlegen') }}</button>
                </form>
            </td>
        </tr>
    </table>
</div>

{{-- ================= Abteilungen / Departments ================= --}}
<div class="panel">
    <h2>{{ __('Abteilungen') }}</h2>
    <p class="hint">{{ __('Zweite Filterzeile, sobald ein Bereich gewählt ist. Jede Abteilung gehört zu einem Bereich.') }}</p>
    <table class="manage cards">
        <tr><th class="col-order">{{ __('Reihenfolge') }}</th><th>{{ __('Bereich') }}</th><th class="wide">{{ __('Name') }}</th><th class="wide">{{ __('Name (EN, optional)') }}</th><th class="col-active">{{ __('Aktiv') }}</th><th><span class="sr-only">{{ __('Aktionen') }}</span></th></tr>
        @forelse($areas->flatMap(fn ($a) => $a->departments) as $dept)
            @php($f = 'department-' . $dept->id)
            <tr>
                <td class="col-order" data-label="{{ __('Reihenfolge') }}"><input form="{{ $f }}" type="number" name="sort_order" value="{{ $old($f, 'sort_order', $dept->sort_order) }}" min="0" max="65000" aria-label="{{ __('Reihenfolge') }}: {{ $dept->name }}"></td>
                <td class="wide" data-label="{{ __('Bereich') }}">
                    <select form="{{ $f }}" name="area_id" aria-label="{{ __('Bereich') }}: {{ $dept->name }}">
                        @foreach($areas as $area)
                            <option value="{{ $area->id }}" @selected((int) $old($f, 'area_id', $dept->area_id) === $area->id)>{{ $area->name }}</option>
                        @endforeach
                    </select>
                </td>
                <td class="wide" data-label="{{ __('Name') }}"><input form="{{ $f }}" type="text" name="name" value="{{ $old($f, 'name', $dept->name) }}" required maxlength="100" aria-label="{{ __('Name') }}: {{ $dept->name }}"></td>
                <td class="wide" data-label="{{ __('Name (EN, optional)') }}"><input form="{{ $f }}" type="text" name="name_en" value="{{ $old($f, 'name_en', $dept->name_en) }}" maxlength="100" aria-label="{{ __('Name (EN, optional)') }}: {{ $dept->name }}"></td>
                <td class="col-active" data-label="{{ __('Aktiv') }}"><label class="choice"><input form="{{ $f }}" type="checkbox" name="active" value="1" @checked($old($f, 'active', $dept->active)) aria-label="{{ __('Aktiv') }}: {{ $dept->name }}"></label></td>
                <td class="actions">
                    <form method="post" action="{{ route('structure.update', ['departments', $dept->id]) }}" id="{{ $f }}" class="inline-form">
                        @csrf @method('PUT')
                        <input type="hidden" name="form" value="{{ $f }}">
                        <button class="secondary small save" aria-label="{{ __('Speichern') }}: {{ $dept->name }}">{{ __('Speichern') }}</button>
                    </form>
                    <form method="post" action="{{ route('structure.destroy', ['departments', $dept->id]) }}" class="inline-form"
                          onsubmit="return confirm(@js(__('Abteilung „:name“ löschen? Applikationen bleiben erhalten.', ['name' => $dept->name])))">
                        @csrf @method('DELETE')
                        <button class="quiet small danger" aria-label="{{ __('Löschen') }}: {{ $dept->name }}"><x-icon name="trash" /><span>{{ __('Löschen') }}</span></button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="hint">{{ $areas->isEmpty() ? __('Noch keine Abteilungen. Bitte zuerst einen Bereich anlegen.') : __('Noch keine Abteilungen.') }}</td></tr>
        @endforelse
        @if($areas->isNotEmpty())
            <tr class="new-row">
                <td class="col-order" data-label="{{ __('Reihenfolge') }}"><input form="new-department" type="number" name="sort_order" value="{{ $old('new-department', 'sort_order', 0) }}" min="0" max="65000" aria-label="{{ __('Reihenfolge') }}"></td>
                <td class="wide" data-label="{{ __('Bereich') }}">
                    <select form="new-department" name="area_id" aria-label="{{ __('Bereich') }}">
                        @foreach($areas as $area)
                            <option value="{{ $area->id }}" @selected((int) $old('new-department', 'area_id', 0) === $area->id)>{{ $area->name }}</option>
                        @endforeach
                    </select>
                </td>
                <td class="wide" data-label="{{ __('Neue Abteilung') }}"><input form="new-department" type="text" name="name" value="{{ $old('new-department', 'name', '') }}" required maxlength="100" placeholder="{{ __('Neue Abteilung') }}" aria-label="{{ __('Name') }}"></td>
                <td class="wide" data-label="{{ __('Name (EN, optional)') }}"><input form="new-department" type="text" name="name_en" value="{{ $old('new-department', 'name_en', '') }}" maxlength="100" aria-label="{{ __('Name (EN, optional)') }}"></td>
                <td class="spare"></td>
                <td class="actions">
                    <form method="post" action="{{ route('structure.store', 'departments') }}" id="new-department" class="inline-form">
                        @csrf
                        <input type="hidden" name="active" value="1">
                        <input type="hidden" name="form" value="new-department">
                        <button class="primary small">{{ __('Anlegen') }}</button>
                    </form>
                </td>
            </tr>
        @endif
    </table>
</div>

{{-- ================= Kategorien / Categories ================= --}}
<div class="panel">
    <h2>{{ __('Kategorien') }}</h2>
    <p class="hint">{{ __('Abschnitte des Portals. Applikationen ohne Kategorie stehen am Ende unter „Weitere“.') }}</p>
    <table class="manage cards">
        <tr><th class="col-order">{{ __('Reihenfolge') }}</th><th class="wide">{{ __('Name') }}</th><th class="wide">{{ __('Name (EN, optional)') }}</th><th class="col-count">{{ __('Applikationen') }}</th><th><span class="sr-only">{{ __('Aktionen') }}</span></th></tr>
        @forelse($categories as $cat)
            @php($f = 'category-' . $cat->id)
            <tr>
                <td class="col-order" data-label="{{ __('Reihenfolge') }}"><input form="{{ $f }}" type="number" name="sort_order" value="{{ $old($f, 'sort_order', $cat->sort_order) }}" min="0" max="65000" aria-label="{{ __('Reihenfolge') }}: {{ $cat->name }}"></td>
                <td class="wide" data-label="{{ __('Name') }}">
                    <input form="{{ $f }}" type="text" name="name" value="{{ $old($f, 'name', $cat->name) }}" required maxlength="100" aria-label="{{ __('Name') }}: {{ $cat->name }}" @invalid('name', $f . '-', old('form') === $f)>
                    @fieldError('name', $f . '-', old('form') === $f)
                </td>
                <td class="wide" data-label="{{ __('Name (EN, optional)') }}"><input form="{{ $f }}" type="text" name="name_en" value="{{ $old($f, 'name_en', $cat->name_en) }}" maxlength="100" aria-label="{{ __('Name (EN, optional)') }}: {{ $cat->name }}"></td>
                <td class="col-count" data-label="{{ __('Applikationen') }}">{{ $cat->applications_count }}</td>
                <td class="actions">
                    <form method="post" action="{{ route('structure.update', ['categories', $cat->id]) }}" id="{{ $f }}" class="inline-form">
                        @csrf @method('PUT')
                        <input type="hidden" name="form" value="{{ $f }}">
                        <button class="secondary small save" aria-label="{{ __('Speichern') }}: {{ $cat->name }}">{{ __('Speichern') }}</button>
                    </form>
                    <form method="post" action="{{ route('structure.destroy', ['categories', $cat->id]) }}" class="inline-form"
                          onsubmit="return confirm(@js(__('Kategorie „:name“ löschen? Die Applikationen bleiben erhalten.', ['name' => $cat->name])))">
                        @csrf @method('DELETE')
                        <button class="quiet small danger" aria-label="{{ __('Löschen') }}: {{ $cat->name }}"><x-icon name="trash" /><span>{{ __('Löschen') }}</span></button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="hint">{{ __('Noch keine Kategorien. Drei bis sechs reichen, zum Beispiel Kommunikation, Organisation, Technik.') }}</td></tr>
        @endforelse
        <tr class="new-row">
            <td class="col-order" data-label="{{ __('Reihenfolge') }}"><input form="new-category" type="number" name="sort_order" value="{{ $old('new-category', 'sort_order', min(65000, ($categories->max('sort_order') ?? 0) + 10)) }}" min="0" max="65000" aria-label="{{ __('Reihenfolge') }}"></td>
            <td class="wide" data-label="{{ __('Neue Kategorie') }}">
                <input form="new-category" type="text" name="name" value="{{ $old('new-category', 'name', '') }}" required maxlength="100" placeholder="{{ __('Neue Kategorie, z. B. Vertrieb') }}" aria-label="{{ __('Name') }}" @invalid('name', 'new-category-', old('form') === 'new-category')>
                @fieldError('name', 'new-category-', old('form') === 'new-category')
            </td>
            <td class="wide" data-label="{{ __('Name (EN, optional)') }}"><input form="new-category" type="text" name="name_en" value="{{ $old('new-category', 'name_en', '') }}" maxlength="100" placeholder="Sales" aria-label="{{ __('Name (EN, optional)') }}"></td>
            <td class="spare"></td>
            <td class="actions">
                <form method="post" action="{{ route('structure.store', 'categories') }}" id="new-category" class="inline-form">
                    @csrf
                    <input type="hidden" name="form" value="new-category">
                    <button class="primary small">{{ __('Anlegen') }}</button>
                </form>
            </td>
        </tr>
    </table>
</div>
<script>
    // „Speichern“ wird erst kräftig, wenn in der Zeile etwas geändert ist
    // "Save" only stands out once something in the row has changed
    document.querySelectorAll('table.manage tr').forEach((row) => {
        const button = row.querySelector('button.save');
        if (button) row.addEventListener('input', () => { button.classList.replace('secondary', 'primary'); });
    });
</script>
@endsection
