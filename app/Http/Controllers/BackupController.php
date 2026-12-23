<?php

namespace App\Http\Controllers;

use App\Services\BackupService;
use Illuminate\Http\Request;

class BackupController extends Controller
{
    /**
     * "Jetzt sichern": Extra-Backup mit Prüfsumme, unabhängig vom Zeitplan
     *
     * "Jetzt sichern" (back up now): extra backup with checksum, independent of the schedule
     */
    public function backupNow(Request $request, BackupService $backup)
    {
        try {
            $file = $backup->backupNow();
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors(['backup' => __('Das Backup ist fehlgeschlagen. Ist der Ordner backups beschreibbar und genug Platz frei? Die genaue Meldung steht unter Hilfe → Letzte Fehler.')]);
        }

        activity('Backup')->causedBy($request->user())
            ->withProperties(['file' => basename($file), 'manual' => true])
            ->log('Manuelles Backup erstellt');

        return back()->with('ok', __('Backup erstellt:').' '.basename($file));
    }
}
