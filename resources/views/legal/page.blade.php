@extends('layouts.app')
@section('title', $title)
@section('content')
    <div class="panel legal-page">
        <h1>{{ $title }}</h1>
        {!! $html !!}
    </div>
    <p class="back"><a href="{{ url('/') }}"><x-icon name="chevron-left" />{{ __('Zur Startseite') }}</a></p>
@endsection
