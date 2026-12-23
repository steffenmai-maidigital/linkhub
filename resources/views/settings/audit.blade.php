@extends('layouts.app')
@section('title', __('Audit-Log'))
@section('content')
<div class="page-head">
    <h1>{{ __('Audit-Log') }}</h1>
    <form method="post" action="{{ route('audit.verify') }}" class="inline-form">@csrf
        <button class="secondary"><x-icon name="shield" />{{ __('Hash-Kette prüfen') }}</button></form>
    <p>{{ __('Jeder Eintrag ist über eine SHA-256-Hash-Kette mit seinem Vorgänger verknüpft. Nachträgliche Änderungen fallen dadurch auf.') }}</p>
</div>
<div class="panel">
    <table class="cards audit">
        <tr><th>{{ __('Zeit') }}</th><th>{{ __('Benutzer') }}</th><th>{{ __('Modul') }}</th><th>{{ __('Aktion') }}</th><th class="col-details">{{ __('Details') }}</th><th>{{ __('Hash') }}</th></tr>
        @forelse($log as $entry)
            <tr>
                <td class="date" data-label="{{ __('Zeit') }}">{{ $entry->created_at->format('d.m.Y H:i:s') }}</td>
                {{-- gelöschte Konten nicht als „System“ ausgeben / do not show deleted accounts as "System" --}}
                <td data-label="{{ __('Benutzer') }}">{{ $entry->causer?->name ?? ($entry->causer_id ? __('gelöschtes Konto') . ' #' . $entry->causer_id : __('System')) }}</td>
                <td data-label="{{ __('Modul') }}">{{ \App\Models\ActivityLog::label($entry->log_name) }}</td>
                <td data-label="{{ __('Aktion') }}">{{ \App\Models\ActivityLog::label($entry->description) }}</td>
                <td @class(['none' => ! $entry->properties?->isNotEmpty()]) data-label="{{ __('Details') }}">
                    @if($entry->properties?->isNotEmpty())
                        @php($details = $entry->details())
                        {{-- Änderungen je Zeile, neue und gelöschte Einträge als Aufzählung / changes one per line, new and deleted entries as a list --}}
                        <ul @class(['changes', 'plain' => collect($details)->every(fn ($d) => $d[1] === null)])>
                            @foreach($details as [$field, $old, $new])
                                <li>{{ $field }}: @if($old !== null)<del>{{ $old }}</del> → @endif{{ $new }}</li>
                            @endforeach
                        </ul>
                        <details><summary>{{ __('Rohdaten') }}</summary><code>{{ json_encode($entry->properties, JSON_UNESCAPED_UNICODE) }}</code></details>
                    @else – @endif
                </td>
                <td data-label="{{ __('Hash') }}"><code title="{{ $entry->record_hash }}">{{ substr((string) $entry->record_hash, 0, 10) }}…</code></td>
            </tr>
        @empty
            <tr><td colspan="6"><div class="empty"><x-icon name="history" /><h2>{{ __('Noch keine Einträge.') }}</h2></div></td></tr>
        @endforelse
    </table>
    {{ $log->links() }}
</div>
@endsection
