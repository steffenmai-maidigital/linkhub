<?php

return [
    'connections' => [
        // SQLite mit mehreren gleichzeitigen Anfragen: WAL erlaubt Lesen während
        // des Schreibens, busy_timeout wartet statt „database is locked“, und
        // IMMEDIATE hält Lesen und Schreiben einer Transaktion zusammen (die
        // Hash-Kette des Audit-Logs braucht das, siehe ActivityLog::save()).
        // SQLite with several simultaneous requests: WAL allows reading while
        // writing, busy_timeout waits instead of "database is locked", and
        // IMMEDIATE keeps reading and writing of a transaction together (the hash
        // chain of the audit log needs this, see ActivityLog::save()).
        'sqlite' => [
            'driver'                  => 'sqlite',
            'url'                     => env('DB_URL'),
            'database'                => env('DB_DATABASE', database_path('database.sqlite')),
            'prefix'                  => '',
            // Keine Werte (Namen, Angaben) in Fehlermeldungen und damit im Anwendungsprotokoll
            // No values (names, details) in error messages and thus in the application log
            'mask_bindings_in_exception_messages' => true,
            'foreign_key_constraints' => env('DB_FOREIGN_KEYS', true),
            'busy_timeout'            => 10000,
            'journal_mode'            => 'wal',
            'synchronous'             => 'normal',
            'transaction_mode'        => 'IMMEDIATE',
        ],
    ],
];
