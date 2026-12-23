<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\User;
use App\Support\Directory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Testsystem: letzte Produktions-Sicherung in die Test-Datenbank einspielen.
 * Nur aktiv, wenn TEST_MODE=true (docker-compose.test.yml) — im Testsystem
 * ist der Sicherungsordner der Produktion nur lesend unter /prod-backups eingebunden.
 *
 * Aus der Sicherung kommen Datenbank und Firmenlogo. Der App-Schlüssel der
 * Produktion bleibt im ZIP; was mit ihm verschlüsselt ist, kann das Testsystem
 * nicht lesen und setzt es zurück (Zwei-Faktor, Passwort des Servicekontos).
 *
 * Test system: restore the latest production backup into the test database.
 * Only active if TEST_MODE=true (docker-compose.test.yml) — in the test system
 * the production backup folder is mounted read-only under /prod-backups.
 *
 * Database and company logo come from the backup. The production app key stays
 * in the ZIP; whatever is encrypted with it cannot be read by the test system
 * and is reset (two-factor, password of the service account).
 */
class TestSystemController extends Controller
{
    /** Einstellung: Zeitpunkt des Einspielens; schaltet den Demo-Modus ab / Setting: time of the restore; switches demo mode off */
    public const MARKER = 'test_restored_at';

    private const PROD_BACKUPS = '/prod-backups';

    public function restore(Request $request)
    {
        abort_unless(config('test.enabled'), 404);
        abort_unless($request->user()->is_admin, 403);
        $fail = fn (string $message) => back()->withErrors(['restore' => $message]);

        $latest = $this->latestBackup();
        if (! $latest) {
            return $fail(__('Kein Produktions-Backup gefunden. Ist der Ordner ./backups der Produktion eingebunden und existiert dort mindestens eine Sicherung?'));
        }
        $file = basename($latest);

        // Prüfsumme verifizieren, wenn eine .sha256-Datei daneben liegt
        // Verify the checksum if a .sha256 file lies next to it
        $sumFile = $latest.'.sha256';
        if (is_file($sumFile)) {
            $expected = trim((string) strtok((string) file_get_contents($sumFile), ' '));
            if (! hash_equals($expected, hash_file('sha256', $latest))) {
                return $fail(__('Prüfsummen-Fehler: Die Backup-Datei :file ist beschädigt.', ['file' => $file]));
            }
        }

        $zip = new \ZipArchive();
        if ($zip->open($latest, \ZipArchive::RDONLY) !== true) {
            return $fail(__('Backup-Datei :file konnte nicht geöffnet werden.', ['file' => $file]));
        }
        $content = $zip->getFromName('database/linkhub.sqlite');
        if ($content === false) {
            return $fail(__('Im Backup :file wurde keine Datenbank gefunden.', ['file' => $file]));
        }

        // Neben die laufende Datenbank legen, prüfen und erst dann austauschen
        // Put it next to the running database, check it and only then swap it in
        $target = (string) config('database.connections.sqlite.database');
        $new = $target.'.restore';
        if (@file_put_contents($new, $content) !== strlen($content)) {
            File::delete($new);

            return $fail(__('Backup konnte nicht kopiert werden (Rechte im Datenvolume prüfen).'));
        }
        @chmod($new, 0660);
        $version = $this->databaseVersion($new);
        if ($version !== null && version_compare($version, (string) config('version.number'), '>')) {
            File::delete($new);

            return $fail(__('Die Sicherung stammt aus Version :prod, dieses Testsystem hat Version :test. Bitte zuerst das Testsystem aktualisieren.',
                ['prod' => $version, 'test' => config('version.number')]));
        }

        $by = $request->user()->username;
        $oldLogo = Setting::get('brand_logo_path');
        DB::disconnect();
        File::delete([$target.'-wal', $target.'-shm']);
        rename($new, $target);

        // Migrationen anwenden, falls das Testsystem neuer ist als die Produktion
        // Apply migrations in case the test system is newer than production
        \Artisan::call('migrate', ['--force' => true]);
        Setting::set(self::MARKER, now()->toDateTimeString());
        $twoFactor = $this->resetTwoFactor();
        $service = $this->resetServicePassword();
        $this->takeOverLogo($zip, $oldLogo);
        $zip->close();

        // Ohne Verursacher: Dieselbe Kennung gehört in den neuen Daten womöglich jemand anderem
        // Without a causer: in the new data the same id may belong to someone else
        activity('Testsystem')->byAnonymous()
            ->withProperties(['backup' => $file, 'by' => $by, 'two_factor_reset' => $twoFactor, 'service_password_reset' => $service])
            ->log('Produktions-Backup ins Testsystem eingespielt');

        // Die Konten sind jetzt die der Produktion: alle Sitzungen beenden, neu anmelden. Sonst
        // hinge eine Sitzung an einer Kennung, die in der neuen Datenbank jemand anderem gehört.
        // The accounts are now those of production: end all sessions, sign in again. Otherwise a
        // session would hang on an id that belongs to someone else in the new database.
        Auth::guard()->logoutCurrentDevice();
        if (config('session.driver') === 'file') {
            File::delete(File::files((string) config('session.files')));   // ohne .gitkeep / without .gitkeep
        }
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('ok', $this->summary($file, $twoFactor, $service));
    }

    /** Version, aus der eine Datenbank stammt; null, wenn unbekannt / Version a database comes from; null if unknown */
    private function databaseVersion(string $path): ?string
    {
        try {
            $rows = (new \PDO('sqlite:'.$path))->query("SELECT value FROM settings WHERE key = 'app_version'");

            return $rows ? ($rows->fetchColumn() ?: null) : null;
        } catch (\Throwable) {
            return null;   // älterer Aufbau der Tabelle / older layout of the table
        }
    }

    /**
     * Zwei-Faktor zurücksetzen, wo das Geheimnis hier nicht lesbar ist: Die
     * Anmeldung endete sonst mit Fehler 500. Gibt die Anzahl der Konten zurück.
     *
     * Reset two-factor where the secret cannot be read here: sign-in would
     * otherwise end with error 500. Returns the number of accounts.
     */
    private function resetTwoFactor(): int
    {
        $ids = User::query()->toBase()->get(['id', 'two_factor_secret', 'two_factor_recovery_codes'])
            ->reject(fn ($row) => $this->readable($row->two_factor_secret) && $this->readable($row->two_factor_recovery_codes))
            ->pluck('id');
        User::whereKey($ids)->update([
            'two_factor_secret' => null, 'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null, 'two_factor_last_step' => null,
        ]);

        return $ids->count();
    }

    private function resetServicePassword(): bool
    {
        if (! Directory::settings()['bind_password_unreadable']) {
            return false;
        }
        // Ausdrücklich leer: Ein LDAP_PASSWORD aus der Umgebung ginge sonst an den Server der Produktion
        // Explicitly empty: an LDAP_PASSWORD from the environment would otherwise go to the production server
        Setting::set('ldap_bind_password', Crypt::encryptString(''));

        return true;
    }

    private function readable(?string $value): bool
    {
        if (blank($value)) {
            return true;
        }
        try {
            Crypt::decryptString($value);

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Firmenlogo der Produktion aus der Sicherung übernehmen; fehlt es dort, gilt
     * wieder das LinkHub-Symbol statt eines Verweises auf eine fehlende Datei
     *
     * Take over the production logo from the backup; if it is missing there, the
     * LinkHub symbol applies again instead of a reference to a missing file
     */
    private function takeOverLogo(\ZipArchive $zip, ?string $old): void
    {
        $path = Setting::get('brand_logo_path');
        if (filled($old) && $old !== $path) {
            File::delete(public_path('uploads/'.basename($old)));
        }
        if (blank($path)) {
            return;
        }
        $name = basename($path);
        $content = preg_match('/\.(png|jpe?g|webp|svg|gif)$/i', $name) ? $zip->getFromName('uploads/'.$name) : false;
        if ($content === false || @file_put_contents(public_path('uploads/'.$name), $content) === false) {
            Setting::set('brand_logo_path', null);
        }
    }

    /** Was danach anders ist, als Meldung auf der Anmeldeseite / What is different afterwards, as a message on the sign-in page */
    private function summary(string $file, int $twoFactor, bool $service): string
    {
        $parts = [__('Produktionsstand „:file“ eingespielt. Alle bisherigen Testdaten wurden ersetzt. Bitte melden Sie sich mit einem Konto der Produktion an.', ['file' => $file])];
        if ($twoFactor > 0) {
            $parts[] = __('Zwei-Faktor-Anmeldung zurückgesetzt (Konten: :n); hier genügt das Passwort, bis der zweite Faktor neu eingerichtet ist.', ['n' => $twoFactor]);
        }
        if ($service) {
            $parts[] = __('Das Passwort des Servicekontos ist hier nicht lesbar und wurde entfernt. Verzeichniskonten kommen erst wieder hinein, wenn es unter Einstellungen → Anmeldung neu eingetragen ist.');
        }
        if (! User::where('auth_source', User::LOCAL)->where('is_admin', true)->where('active', true)->exists()) {
            $parts[] = __('In der Produktion gibt es kein eigenes Administrator-Konto. Der Notzugang legt hier eines an: docker exec linkhub-test php artisan linkhub:admin-password');
        }

        return implode(' ', $parts);
    }

    /**
     * Neueste Backup-Datei aus dem Produktions-Backupordner (inkl. manual/)
     *
     * Newest backup file from the production backup folder (incl. manual/)
     */
    private function latestBackup(): ?string
    {
        if (! is_dir(self::PROD_BACKUPS)) {
            return null;
        }
        $files = [];
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(self::PROD_BACKUPS, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            // Leere Dateien sind belegte Namen: Dort schreibt die Produktion gerade
            // Empty files are claimed names: production is writing there right now
            if ($f->isFile() && $f->getSize() > 0 && str_ends_with($f->getFilename(), '.zip')) {
                $files[$f->getMTime().'-'.$f->getPathname()] = $f->getPathname();
            }
        }
        krsort($files);

        return $files ? reset($files) : null;
    }
}
