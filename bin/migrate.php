<?php

require __DIR__ . '/../api/db.php';

$db->exec('BEGIN IMMEDIATE');
try {
    $db->exec('CREATE TABLE IF NOT EXISTS schema_migrations (version TEXT PRIMARY KEY NOT NULL)');
    $applied = $db->query('SELECT version FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN);
    $record = $db->prepare('INSERT INTO schema_migrations (version) VALUES (?)');
    $files = glob(__DIR__ . '/../db/migrations/*.sql');
    if (!$files) {
        throw new RuntimeException('Migration files missing');
    }

    foreach ($files as $file) {
        $version = basename($file);
        if (in_array($version, $applied, true)) {
            continue;
        }
        $sql = file_get_contents($file);
        if ($sql === false) {
            throw new RuntimeException("Cannot read $version");
        }

        // Adopt the table created by earlier releases only if its definition matches.
        $existing = $version === '001_orders.sql'
            ? $db->query("SELECT sql FROM sqlite_master WHERE type = 'table' AND name = 'orders'")->fetchColumn()
            : false;
        if ($existing === false) {
            $db->exec($sql);
        } else {
            $normalize = static fn ($ddl) => preg_replace('/\s+/', ' ', rtrim(trim($ddl), ';'));
            if ($normalize($existing) !== $normalize($sql)) {
                throw new RuntimeException('Existing orders schema differs from 001_orders.sql');
            }
        }
        $record->execute([$version]);
    }
    $db->exec('COMMIT');
} catch (Throwable $error) {
    $db->exec('ROLLBACK');
    throw $error;
}
