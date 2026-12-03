<?php

declare(strict_types=1);
/**
 * FoundIt database configuration (SQLite).
 *
 * Zero-setup single-file database: on the very first request, Database::pdo()
 * automatically creates the SQLite file, schema tables, and demo seed data.
 * Override the location with the FOUNDIT_DB_PATH environment variable if
 * deploying to a platform with a separate persistent mount path.
 */
$envPath = getenv('FOUNDIT_DB_PATH');

return [
    'driver' => 'sqlite',
    'path'   => ($envPath !== false && $envPath !== '')
        ? $envPath
        : dirname(__DIR__) . '/storage/foundit.sqlite',
];
