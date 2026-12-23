{{-- Felder eines eigenen Kontos (anlegen und bearbeiten); $p hält die ids der beiden Formulare auf einer Seite auseinander.
     $mine: Dieses Formular kam mit einem Fehler zurück – nur dann gelten seine alten Eingaben, sonst stünden sie im anderen
     Fields of an own account (create and edit); $p keeps the ids of both forms on one page apart.
     $mine: this form came back with an error – only then do its old entries count, otherwise they would show up in the other --}}
@php($p = $user ? 'edit-' : 'new-')
@php($mine = old('form') === $p)
<input type="hidden" name="form" value="{{ $p }}">
<div class="row">
    <div><label for="{{ $p }}username">{{ __('Benutzername') }}</label><input type="text" id="{{ $p }}username" name="username" value="{{ $mine ? old('username') : $user?->username }}" required autocapitalize="none" spellcheck="false" placeholder="vorname.nachname" @invalid('username', $p, $mine)>@fieldError('username', $p, $mine)</div>
    <div><label for="{{ $p }}name">{{ __('Name') }}</label><input type="text" id="{{ $p }}name" name="name" value="{{ $mine ? old('name') : $user?->name }}" required placeholder="{{ __('Vorname Nachname') }}" @invalid('name', $p, $mine)>@fieldError('name', $p, $mine)</div>
    <div><label for="{{ $p }}email">{{ __('E-Mail') }}</label><input type="email" id="{{ $p }}email" name="email" value="{{ $mine ? old('email') : $user?->email }}" placeholder="vorname.nachname@firma.local" @invalid('email', $p, $mine)>@fieldError('email', $p, $mine)</div>
</div>
<label id="{{ $p }}rights-label">{{ __('Rechte') }}</label>
<div class="choice-list" role="group" aria-labelledby="{{ $p }}rights-label">
    <label class="choice"><input type="checkbox" name="is_manager" value="1" @checked($mine ? old('is_manager') : $user?->is_manager)> {{ __('Manager: Applikationen, Bereiche, Abteilungen und Kategorien pflegen') }}</label>
    <label class="choice"><input type="checkbox" name="is_admin" value="1" @checked($mine ? old('is_admin') : $user?->is_admin)> {{ __('Administrator: zusätzlich Benutzer, Einstellungen, Audit-Log und Backup') }}</label>
</div>
