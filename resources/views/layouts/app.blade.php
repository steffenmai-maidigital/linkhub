<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'LinkHub') · {{ \App\Models\Setting::get('brand_company_name') ?: 'LinkHub' }}</title>
    @include('partials.head')
</head>
<body>
<a class="skip-link" href="#content">{{ __('Zum Inhalt springen') }}</a>
@if(config('test.enabled'))
    <div class="test-banner">TESTSYSTEM</div>
@endif
@php
    $u = auth()->user();
    $item = fn (string $label, string $icon, string $route, string $group) => [
        'label' => __($label), 'icon' => $icon, 'url' => route($route), 'active' => request()->routeIs($group),
    ];
@endphp
@include('partials.header', [
    'home' => route('home'),
    'primary' => array_filter([
        $item('Portal', 'grid', 'home', 'home'),
        $u?->canEdit() ? $item('Applikationen', 'list', 'applications.index', 'applications.*') : null,
        $u?->canEdit() ? $item('Struktur', 'folder', 'structure.index', 'structure.*') : null,
    ]),
    'manage' => $u?->is_admin ? [
        $item('Benutzer', 'users', 'users.index', 'users.*'),
        $item('Einstellungen', 'settings', 'settings.index', 'settings.*'),
        $item('Audit-Log', 'history', 'audit.index', 'audit.*'),
    ] : [],
    'person' => $u ? ['name' => $u->name, 'detail' => $u->is_admin ? __('Administrator') : ($u->is_manager ? __('Manager') : null)] : null,
    'signIn' => $u ? null : route('login'),
])
<main id="content" class="@yield('main')">
    @if(session('ok'))<div class="flash ok" role="status"><x-icon name="check-circle" /><div>{{ session('ok') }}</div></div>@endif
    @if($errors->any())
        <div class="flash err" role="alert">
            <x-icon name="alert" />
            <div>@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
        </div>
    @endif
    @yield('content')
</main>
@include('partials.footer', ['signedIn' => (bool) $u])
<script>
    // Reste des entfernten Fuchs-Helfers aus dem Browser räumen (lh-fox-…, älter lh-fuchs-…)
    // Clear leftovers of the removed fox helper from the browser (lh-fox-…, older lh-fuchs-…)
    try {
        [localStorage, sessionStorage].forEach(function (store) {
            for (let i = store.length - 1; i >= 0; i--) {
                const key = store.key(i);
                if (key && /^lh-(fox|fuchs)-/.test(key)) store.removeItem(key);
            }
        });
    } catch (e) {}
</script>
</body>
</html>
