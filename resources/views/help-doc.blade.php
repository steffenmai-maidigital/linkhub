@extends('layouts.app')
@section('title', __($title))
@section('content')
    <p class="back"><a href="{{ route('help') }}"><x-icon name="chevron-left" />{{ __('Hilfe') }}</a></p>
    <h1>{{ __($title) }}</h1>
    <div class="panel">
        <p class="hint">{{ __('Weitere Dokumente:') }}
            @foreach($docs as $key => [$label, $file, $adminOnly])
                @continue($key === $doc || ($adminOnly && ! $isAdmin))
                <a href="{{ route('help.doc', $key) }}">{{ __($label) }}</a>{{ ! $loop->last ? ' · ' : '' }}
            @endforeach
        </p>
        <div class="md-body">{!! $html !!}</div>
    </div>
@endsection
