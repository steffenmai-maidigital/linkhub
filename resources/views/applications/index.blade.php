@extends('layouts.app')
@section('title', __('Applikationen'))
@section('content')
<div class="page-head">
    <h1>{{ __('Applikationen') }}</h1>
    <a class="btn" href="{{ route('applications.create') }}"><x-icon name="plus" />{{ __('Neu anlegen') }}</a>
    <p>{{ __('Ohne Zuordnung erscheint eine Applikation nur unter „Alle“. Bereiche und Abteilungen legen Sie unter „Struktur“ an.') }}</p>
</div>
<div class="panel">
    <table class="cards app-list">
        <tr><th>{{ __('Name') }}</th><th>{{ __('Kategorie') }}</th><th>{{ __('Sichtbarkeit') }}</th><th class="col-manual">{{ __('Anleitung') }}</th><th><span class="sr-only">{{ __('Aktionen') }}</span></th></tr>
        @forelse($items as $i)
            <tr @if(! $i->active) class="inactive" @endif>
                <td class="lead">
                    <span class="app-name">
                        <span class="mono mini tone-{{ $i->tone() }}" aria-hidden="true">{{ $i->monogram() }}</span>
                        <a href="{{ route('applications.edit', $i) }}">
                            {{ $i->displayName() }}
                        </a>
                        {{-- Nur die Ausnahme fällt auf / only the exception stands out --}}
                        @unless($i->active)<span class="badge open">{{ __('nicht im Portal') }}</span>@endunless
                    </span>
                </td>
                <td data-label="{{ __('Kategorie') }}">{{ $i->category?->displayName() ?? '–' }}</td>
                <td data-label="{{ __('Sichtbarkeit') }}">@if($i->visibilityLabel() !== ''){{ $i->visibilityLabel() }}@else<span class="hint">{{ __('nur „Alle“') }}</span>@endif</td>
                <td class="col-manual" data-label="{{ __('Anleitung') }}">{{ $i->manual_url ? __('ja') : '–' }}</td>
                <td class="actions">
                    <a class="btn secondary small" href="{{ route('applications.edit', $i) }}" aria-label="{{ __('Bearbeiten') }}: {{ $i->displayName() }}">{{ __('Bearbeiten') }}</a>
                    <form method="post" action="{{ route('applications.destroy', $i) }}" class="inline-form"
                          onsubmit="return confirm(@js(__('Applikation „:name“ wirklich löschen?', ['name' => $i->name])))">
                        @csrf @method('DELETE')
                        <button class="quiet small danger" aria-label="{{ __('Löschen') }}: {{ $i->displayName() }}">{{ __('Löschen') }}</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="5">
                <div class="empty">
                    <x-icon name="grid" />
                    <h2>{{ __('Noch keine Applikationen erfasst.') }}</h2>
                    <p>{{ __('Beginnen Sie mit den fünf Programmen, nach denen am häufigsten gefragt wird.') }}</p>
                </div>
            </td></tr>
        @endforelse
    </table>
    {{ $items->links() }}
</div>
@endsection
