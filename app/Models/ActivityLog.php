<?php

namespace App\Models;

use Spatie\Activitylog\Models\Activity;

/**
 * Audit-Log mit Hash-Kette (revisionssicher/nachweisbar):
 * record_hash = SHA-256( Hash des Vorgängers + kanonischer Inhalt ).
 * Wird ein Eintrag nachträglich verändert oder entfernt, bricht die Kette
 * ab diesem Punkt — prüfbar über den Button „Hash-Kette prüfen" im Audit-Log.
 *
 * Audit log with hash chain (audit-proof/verifiable):
 * record_hash = SHA-256( hash of the predecessor + canonical content ).
 * If an entry is changed or removed afterwards, the chain breaks
 * from that point — verifiable via the "Hash-Kette prüfen" button in the audit log.
 */
class ActivityLog extends Activity
{
    protected $table = 'activity_log';

    /**
     * So viele Vorgänger kommen beim Prüfen für einen Eintrag infrage: Bis
     * Version 26112001 konnten Einträge, die im selben Augenblick entstanden,
     * denselben Vorgänger bekommen.
     *
     * This many predecessors are considered for an entry when verifying: up to
     * version 26112001, entries created at the same moment could get the same
     * predecessor.
     */
    private const PARALLEL_WINDOW = 25;

    /**
     * Anzeigenamen der Module und Aktionen, die spatie/activitylog englisch
     * speichert. Gespeicherte Werte stehen in der Hash-Kette und werden nie
     * umgeschrieben (Standard 10); die Anzeige übersetzt sie.
     *
     * Display names of the modules and actions that spatie/activitylog stores
     * in English. Stored values are part of the hash chain and are never
     * rewritten (standard 10); the display translates them.
     */
    private const LABELS = [
        'Application' => 'Applikation', 'Area' => 'Bereich', 'Department' => 'Abteilung', 'Category' => 'Kategorie', 'Auth' => 'Anmeldung',
        'created' => 'angelegt', 'updated' => 'geändert', 'deleted' => 'gelöscht',
    ];

    /** Modul oder Aktion in der Sprache der Oberfläche / Module or action in the interface language */
    public static function label(?string $stored): string
    {
        return __(self::LABELS[$stored] ?? (string) $stored);
    }

    /** Feldnamen der Oberfläche für die Einzelheiten eines Eintrags / Interface field names for the details of an entry */
    private const FIELDS = [
        'name' => 'Name', 'name_en' => 'Name (EN)', 'description' => 'Beschreibung', 'description_en' => 'Beschreibung (EN)',
        'url' => 'Link zur Applikation', 'manual_url' => 'Link zur Anleitung', 'category_id' => 'Kategorie', 'area_id' => 'Bereich',
        'areas' => 'Bereiche', 'departments' => 'Abteilungen', 'sort_order' => 'Reihenfolge', 'active' => 'Aktiv', 'slug' => 'Filter-Link',
        'username' => 'Benutzername', 'email' => 'E-Mail', 'is_admin' => 'Administrator', 'is_manager' => 'Manager',
        'password' => 'Passwort', 'mfa_policy' => 'Zwei-Faktor', 'groups' => 'Gruppen', 'file' => 'Datei',
        'brand_company_name' => 'Firmenname', 'brand_header_color' => 'Header-Farbe', 'brand_accent_color' => 'Akzentfarbe',
        'brand_footer_color' => 'Footer-Farbe', 'brand_footer_text' => 'Footer-Text', 'brand_logo_path' => 'Logo',
        'license_company' => 'Firma (Lizenznehmer)', 'license_key' => 'Lizenzschlüssel', 'backup_retention_days' => 'Aufbewahrung der Backups (Tage)',
    ];

    /** Technische Spalten, nur in den Rohdaten / Technical columns, only in the raw data */
    private const TECHNICAL = ['id', 'created_at', 'updated_at'];

    /**
     * Einzelheiten zum Lesen: [[Feld, vorher oder null, nachher], …]. Kennt die
     * beiden Formen, in denen Einträge gespeichert sind („attributes/old“ und
     * „changed“), alles andere erscheint als Feld und Wert.
     *
     * Details for reading: [[field, before or null, after], …]. Knows the two
     * shapes entries are stored in ("attributes/old" and "changed"); anything
     * else appears as field and value.
     */
    public function details(): array
    {
        $all = $this->properties?->toArray() ?? [];
        $new = is_array($all['attributes'] ?? null) ? $all['attributes'] : [];
        $old = is_array($all['old'] ?? null) ? $all['old'] : [];
        $rows = [];

        if ($new !== [] || $old !== []) {
            foreach ($new ?: $old as $field => $value) {
                $rows[$field] = [$new && $old ? ($old[$field] ?? '') : null, $value];
            }
        } else {
            foreach (is_array($all['changed'] ?? null) ? $all['changed'] : $all as $field => $value) {
                $rows[$field] = is_array($value) && array_key_exists('new', $value) ? [$value['old'] ?? '', $value['new']] : [null, $value];
            }
        }

        return collect($rows)->except(self::TECHNICAL)
            ->reject(fn ($row) => $row[0] === null && ($row[1] === null || $row[1] === ''))
            ->map(fn ($row, $field) => [
                __(self::FIELDS[$field] ?? str_replace('_', ' ', (string) $field)),
                $row[0] === null ? null : self::readable(self::named($field, $row[0])),
                self::readable(self::named($field, $row[1])),
            ])->values()->all();
    }

    /**
     * Name statt Nummer für Bereich und Kategorie; gibt es den Eintrag nicht mehr, bleibt „#3“
     *
     * Name instead of number for area and category; if the entry no longer exists, "#3" remains
     */
    private static function named(string $field, mixed $value): mixed
    {
        static $names = [];
        $model = ['area_id' => Area::class, 'category_id' => Category::class][$field] ?? null;
        if ($model === null || ! is_numeric($value)) {
            return $value;
        }

        return ($names[$field] ??= $model::pluck('name', 'id')->all())[$value] ?? '#' . $value;
    }

    /** Wert als kurzer Text / Value as short text */
    private static function readable(mixed $value): string
    {
        return match (true) {
            is_bool($value) => $value ? __('ja') : __('nein'),
            $value === null, $value === '', $value === [] => '–',
            $value === 'geändert / changed' => __('geändert'),
            is_array($value) => \Illuminate\Support\Str::limit(
                array_is_list($value) && ! array_filter($value, 'is_array') ? implode(', ', $value) : json_encode($value, JSON_UNESCAPED_UNICODE), 200),
            default => \Illuminate\Support\Str::limit((string) $value, 200),
        };
    }

    protected static function booted(): void
    {
        static::creating(function (self $entry) {
            $prev = static::query()->latest('id')->value('record_hash') ?? 'genesis';
            $entry->record_hash = static::computeHash($prev, $entry);
        });
    }

    /**
     * Neuer Eintrag: Vorgänger lesen und schreiben in einer Transaktion. SQLite
     * lässt nur eine schreibende zu (IMMEDIATE, config/database.php); sonst
     * bekämen gleichzeitige Einträge denselben Vorgänger, und die Prüfung
     * meldete eine Manipulation, die es nicht gab.
     *
     * New entry: reading the predecessor and writing happen in one transaction.
     * SQLite allows only one writer (IMMEDIATE, config/database.php); otherwise
     * simultaneous entries would get the same predecessor and the check would
     * report a manipulation that never happened.
     */
    public function save(array $options = [])
    {
        return $this->exists
            ? parent::save($options)
            : $this->getConnection()->transaction(fn () => parent::save($options));
    }

    public static function computeHash(string $prevHash, self $entry): string
    {
        return hash('sha256', $prevHash.'|'.json_encode([
            'log'         => $entry->log_name,
            'description' => $entry->description,
            'subject'     => [$entry->subject_type, $entry->subject_id],
            'causer'      => [$entry->causer_type, $entry->causer_id],
            'properties'  => $entry->properties,
        ], JSON_UNESCAPED_UNICODE));
    }

    /**
     * Kette prüfen: liefert ['valid' => bool, 'checked' => int, 'parallel' => int,
     * 'first_break' => ?int]. „parallel“ zählt Einträge aus Versionen bis 26112001,
     * die am selben Vorgänger hängen wie ein gleichzeitiger. Inhalt und Vorgänger
     * passen, es ist also nichts verändert.
     *
     * Verify the chain: returns ['valid' => bool, 'checked' => int, 'parallel' => int,
     * 'first_break' => ?int]. "parallel" counts entries from versions up to 26112001
     * that hang on the same predecessor as a simultaneous one. Content and
     * predecessor match, so nothing was changed.
     */
    public static function verifyChain(): array
    {
        $prev = 'genesis';
        $checked = 0;
        $parallel = 0;
        $recent = [];
        $first = true;

        foreach (static::query()->orderBy('id')->cursor() as $entry) {
            if ($first) {
                $prev = $entry->record_hash ?? 'genesis';
                $recent[] = $prev;
                $first = false;
                $checked++;
                continue;
            }
            $expected = static::computeHash($prev, $entry);
            if ($entry->record_hash !== null && $entry->record_hash !== $expected) {
                $sibling = array_filter($recent, fn ($hash) => static::computeHash($hash, $entry) === $entry->record_hash);
                if (! $sibling) {
                    return ['valid' => false, 'checked' => $checked, 'parallel' => $parallel, 'first_break' => $entry->id];
                }
                $parallel++;
            }
            $prev = $entry->record_hash ?? $expected;
            $recent = array_slice([...$recent, $prev], -self::PARALLEL_WINDOW);
            $checked++;
        }

        return ['valid' => true, 'checked' => $checked, 'parallel' => $parallel, 'first_break' => null];
    }
}
