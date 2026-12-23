<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * Alphabetisch sortieren, wie es die Oberfläche zeigt. SQLite vergleicht sonst
 * nach Zeichencode: „eRechnung“, „adebar“ und „Ärzteportal“ stünden hinter
 * „Zeiterfassung“. In der englischen Oberfläche zählt der englische Name, wenn
 * es einen gibt — er steht auch auf der Seite.
 *
 * Sort alphabetically, the way the interface shows it. SQLite would otherwise
 * compare by character code: "eRechnung", "adebar" and "Ärzteportal" would end
 * up after "Zeiterfassung". In the English interface the English name counts,
 * if there is one — it is also the one on the page.
 */
trait SortsByName
{
    public function scopeByName(Builder $query): void
    {
        $name = $query->qualifyColumn('name');
        if (app()->getLocale() === 'en' && in_array('name_en', $this->getFillable(), true)) {
            $name = "COALESCE(NULLIF({$query->qualifyColumn('name_en')}, ''), $name)";
        }
        foreach (['Ä' => 'A', 'Ö' => 'O', 'Ü' => 'U', 'ä' => 'a', 'ö' => 'o', 'ü' => 'u', 'ß' => 'ss', 'é' => 'e', 'É' => 'E'] as $from => $to) {
            $name = "REPLACE($name, '$from', '$to')";
        }

        $query->orderByRaw("$name COLLATE NOCASE");
    }
}
