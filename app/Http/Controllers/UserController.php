<?php

namespace App\Http\Controllers;

use App\Http\Middleware\AuthenticateSession;
use App\Models\User;
use App\Support\Directory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;

/**
 * Benutzerverwaltung (Administratoren): eigene Konten anlegen, Rechte
 * vergeben, Passwörter zurücksetzen, Konten sperren. Verzeichniskonten
 * werden nur angezeigt — ihre Rechte kommen aus den Gruppen.
 *
 * User management (administrators): create own accounts, grant rights,
 * reset passwords, lock accounts. Directory accounts are only
 * displayed — their rights come from the groups.
 */
class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::byName();
        // alter Parameter ?suche= (Lesezeichen) gilt weiter / old parameter ?suche= (bookmarks) still works
        $search = $request->input('search', $request->input('suche'));
        $s = is_string($search) ? trim($search) : '';
        if ($s !== '') {
            $query->where(fn ($q) => $q->where('name', 'like', "%$s%")
                ->orWhere('username', 'like', "%$s%")
                ->orWhere('email', 'like', "%$s%"));
        }

        return view('settings.users', [
            'users'       => $query->get(),
            'search'      => $s,
            'directory'   => Directory::enabled(),
            'credentials' => session('credentials'),
            // alter Parameter ?bearbeiten= gilt weiter / old parameter ?bearbeiten= still works
            'editing'     => ($id = $request->integer('edit', $request->integer('bearbeiten'))) ? User::find($id) : null,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $password = $data['password'] ?: User::initialPassword();

        // Das Startpasswort kennt der Administrator: Die Person ändert es bei der ersten Anmeldung
        // The administrator knows the initial password: the person changes it at the first sign-in
        $user = User::create([
            'username'    => $data['username'],
            'name'        => $data['name'],
            'email'       => $data['email'] ?? null,
            'auth_source' => User::LOCAL,
            'password'    => $password,
            'must_change_password' => true,
            'is_admin'    => $request->boolean('is_admin'),
            'is_manager'  => $request->boolean('is_manager') || $request->boolean('is_admin'),
            'active'      => true,
        ]);
        activity('Benutzer')->causedBy($request->user())->performedOn($user)
            ->withProperties($user->only(['username', 'is_admin', 'is_manager']))->log('Eigenes Konto angelegt');

        return redirect()->route('users.index')
            ->with('ok', __('Konto :name angelegt.', ['name' => $user->name]))
            ->with('credentials', ['username' => $user->username, 'password' => $password]);
    }

    public function update(Request $request, User $user)
    {
        // Verzeichniskonten: Name und Benutzername kommen aus dem Verzeichnis und
        // dürfen Zeichen enthalten, die eigene Konten nicht haben (z. B. Umlaute);
        // hier zählen nur Sperre und Zwei-Faktor-Ausnahme
        // Directory accounts: name and user name come from the directory and may
        // contain characters own accounts do not have (e.g. umlauts); only the
        // lock and the two-factor exception count here
        $keepSession = false;
        $data = $user->isLocal()
            ? $this->validated($request, $user)
            : $request->validate(['mfa_policy' => ['nullable', 'in:required,optional,off']]) + ['mfa_policy' => null];

        if ($user->isLocal()) {
            if ($user->is($request->user()) && ! $request->boolean('is_admin')) {
                return back()->withErrors(['is_admin' => __('Sie können sich die Admin-Rechte nicht selbst entziehen.')]);
            }
            $user->fill([
                'username'   => $data['username'],
                'name'       => $data['name'],
                'email'      => $data['email'] ?? null,
                'is_admin'   => $request->boolean('is_admin'),
                'is_manager' => $request->boolean('is_manager') || $request->boolean('is_admin'),
            ]);
            if ($data['password']) {
                // Eigenes Konto: selbst gewählt, diese Sitzung bleibt. Fremdes Konto:
                // Startpasswort, die Person ändert es bei der nächsten Anmeldung.
                // Andere Sitzungen mit dem alten Passwort enden (AuthenticateSession).
                // Own account: chosen oneself, this session stays. Another account:
                // initial password, the person changes it at the next sign-in.
                // Other sessions with the old password end (AuthenticateSession).
                $keepSession = $user->is($request->user());
                if ($keepSession) {
                    $user->forceFill(['password' => $data['password'], 'must_change_password' => false]);
                } else {
                    $user->setInitialPassword($data['password']);
                }
                RateLimiter::clear(User::signInThrottle($user->username));
            }
        }
        if (! $user->is($request->user())) {
            $user->active = $request->boolean('active');
        }
        $user->mfa_policy = $data['mfa_policy'] ?: null;
        $changes = $this->changes($user);
        $user->save();
        if ($keepSession) {
            AuthenticateSession::keep($request, $user);
        }
        activity('Benutzer')->causedBy($request->user())->performedOn($user)
            ->withProperties(['changed' => $changes])->log('Konto geändert');

        return redirect()->route('users.index')->with('ok', __('Konto gespeichert.'));
    }

    /**
     * Was sich gleich ändert, für das Audit-Log: vor allem, wer welche Rechte
     * bekommt. Vom Passwort steht dort nur, dass es neu ist.
     *
     * What is about to change, for the audit log: above all who gets which
     * rights. About the password it only says that it is new.
     */
    private function changes(User $user): array
    {
        $out = [];
        foreach (array_keys($user->getDirty()) as $key) {
            $out[$key] = $key === 'password' ? 'geändert / changed' : ['old' => $user->getOriginal($key), 'new' => $user->{$key}];
        }

        return $out;
    }

    public function resetPassword(Request $request, User $user)
    {
        abort_unless($user->isLocal(), 403, 'Verzeichniskonten haben hier kein Passwort.');
        // Das eigene Konto nicht: Die Sitzung endete, bevor das neue Passwort zu sehen ist
        // Not one's own account: the session would end before the new password is shown
        if ($user->is($request->user())) {
            return back()->withErrors(['user' => __('Ihr eigenes Passwort ändern Sie unter „Mein Konto“.')]);
        }
        // Neues Startpasswort: bei der nächsten Anmeldung ändern; alle Sitzungen dieses Kontos enden
        // New initial password: change it at the next sign-in; all sessions of this account end
        $password = User::initialPassword();
        $user->setInitialPassword($password)->save();
        RateLimiter::clear(User::signInThrottle($user->username));
        activity('Benutzer')->causedBy($request->user())->performedOn($user)->log('Passwort zurückgesetzt');

        return redirect()->route('users.index')
            ->with('ok', __('Neues Passwort für :name vergeben.', ['name' => $user->name]))
            ->with('credentials', ['username' => $user->username, 'password' => $password]);
    }

    /**
     * Zwei-Faktor zurücksetzen (Handy verloren) — die Person richtet ihn danach neu ein
     *
     * Reset two-factor (phone lost) — the person then sets it up again
     */
    public function resetTwoFactor(Request $request, User $user)
    {
        $user->disableTwoFactor();
        activity('Benutzer')->causedBy($request->user())->performedOn($user)->log('Zwei-Faktor zurückgesetzt');

        return redirect()->route('users.index')->with('ok', __('Zwei-Faktor-Anmeldung für :name zurückgesetzt.', ['name' => $user->name]));
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['user' => __('Das eigene Konto kann nicht gelöscht werden.')]);
        }
        if ($user->is_admin && User::where('is_admin', true)->where('active', true)->count() <= 1) {
            return back()->withErrors(['user' => __('Der letzte Administrator kann nicht gelöscht werden.')]);
        }
        activity('Benutzer')->causedBy($request->user())->withProperties(['username' => $user->username])->log('Konto gelöscht');
        $user->delete();

        return redirect()->route('users.index')->with('ok', __('Konto gelöscht.'));
    }

    private function validated(Request $request, ?User $user = null): array
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'min:2', 'max:100', 'regex:/^[a-z0-9._@\-]+$/',
                Rule::unique('users', 'username')->ignore($user?->id)],
            'name'     => ['required', 'string', 'max:150'],
            'email'    => ['nullable', 'email', 'max:255'],
            'password' => ['nullable', 'string', 'min:8', 'max:200'],
            'mfa_policy' => ['nullable', 'in:required,optional,off'],
        ], [
            'username.regex' => __('Der Benutzername darf nur Kleinbuchstaben, Ziffern, Punkt, Minus, Unterstrich und @ enthalten.'),
        ]);
        $data['username'] = mb_strtolower($data['username']);
        $data['password'] ??= null;
        $data['mfa_policy'] ??= null;

        return $data;
    }
}
