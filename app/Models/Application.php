<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\SortsByName;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Application extends Model
{
    use Auditable, SortsByName;

    protected $fillable = ['name', 'name_en', 'description', 'description_en', 'url', 'manual_url', 'category_id', 'sort_order', 'active'];
    protected $casts = ['active' => 'boolean'];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function areas(): BelongsToMany
    {
        return $this->belongsToMany(Area::class);
    }

    public function departments(): BelongsToMany
    {
        return $this->belongsToMany(Department::class);
    }


    /**
     * Anzeigename passend zur gewählten Sprache (EN-Feld optional)
     *
     * Display name for the chosen language (EN field optional)
     */
    public function displayName(): string
    {
        return app()->getLocale() === 'en' && filled($this->name_en) ? $this->name_en : $this->name;
    }

    /** Beschreibung passend zur gewählten Sprache / Description for the chosen language */
    public function displayDescription(): ?string
    {
        return app()->getLocale() === 'en' && filled($this->description_en) ? $this->description_en : $this->description;
    }

    /**
     * Sichtbarkeits-Zusammenfassung für die Pflege-Liste, z. B. "IT, Produktion / Fertigung"
     *
     * Visibility summary for the maintenance list, e.g. "IT, Produktion / Fertigung"
     */
    public function visibilityLabel(): string
    {
        $parts = [];
        foreach ($this->areas as $area) {
            $parts[] = $area->displayName();
        }
        foreach ($this->departments as $dept) {
            $parts[] = ($dept->area ? $dept->area->displayName().' / ' : '').$dept->displayName();
        }

        return implode(', ', $parts);
    }

    /** Füllwörter, die im Kürzel nicht zählen / Filler words that do not count in the monogram */
    private const FILLER_WORDS = ['und', 'der', 'die', 'das', 'des', 'für', 'von', 'vom', 'zur', 'zum', 'mit', 'im', 'and', 'the', 'of', 'for', 'to', '&', '+'];

    /**
     * Kürzel, die auch auf Kfz-Kennzeichen gesperrt sind („SAP S/4HANA“ wäre sonst „SS“)
     * Monograms that are banned on German number plates too ("SAP S/4HANA" would be "SS")
     */
    private const BANNED_MONOGRAMS = ['SS', 'SA', 'KZ', 'HJ', 'NS'];

    /**
     * Kürzel für das Schild der Kachel: zwei Wörter „ERP-System“ -> „ES“, auch
     * „DokuWiki“ -> „DW“; ein Wort „Intranet“ -> „In“. Es richtet sich immer
     * nach dem deutschen Namen, damit es in jeder Sprache dasselbe bleibt.
     *
     * Monogram for the sign of the tile: two words "ERP-System" -> "ES", also
     * "DokuWiki" -> "DW"; one word "Intranet" -> "In". It always follows the
     * German name so that it stays the same in every language.
     */
    public function monogram(): string
    {
        $words = preg_split('/[^\p{L}\p{N}&+]+|(?<=\p{Ll})(?=\p{Lu})/u', trim($this->name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $meaningful = array_values(array_filter($words, fn ($w) => ! in_array(mb_strtolower($w), self::FILLER_WORDS, true)));

        if (count($meaningful) >= 2) {
            $initials = mb_strtoupper(mb_substr($meaningful[0], 0, 1).mb_substr($meaningful[1], 0, 1));
            if (! in_array($initials, self::BANNED_MONOGRAMS, true)) {
                return $initials;
            }
        }
        $word = $meaningful[0] ?? $words[0] ?? trim($this->name);

        return mb_strtoupper(mb_substr($word, 0, 1)).mb_substr($word, 1, 1);
    }

    /**
     * Farbe des Schilds (1–12, siehe .tone-… in app.css). Sie hängt am Eintrag,
     * nicht am Namen: Wer eine Applikation umbenennt, behält ihr Erkennungszeichen,
     * und nacheinander angelegte Einträge bekommen verschiedene Farben. Jede Runde
     * beginnt fünf Farben weiter, damit sich im Raster nicht Spalten einfärben.
     *
     * Colour of the sign (1–12, see .tone-… in app.css). It belongs to the entry,
     * not to the name: renaming an application keeps its recognisable sign, and
     * entries created one after the other get different colours. Every round starts
     * five colours further on so that no columns of one colour appear in the grid.
     */
    public function tone(): int
    {
        $n = max(1, (int) $this->id) - 1;

        return ($n + intdiv($n, 12) * 5) % 12 + 1;
    }
}
