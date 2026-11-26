<?php
declare(strict_types=1);

putenv('APP_ENV=update');
require_once dirname(__DIR__) . '/bootstrap.php';

if (APP_ENV !== 'update') {
    fwrite(STDERR, "Migration refused: update environment is required.\n");
    exit(1);
}

$migration = dirname(__DIR__) . '/database/migrations/20261126_admin_insights.sql';
$sql = file_get_contents($migration);
if ($sql === false) {
    fwrite(STDERR, "Migration file could not be read.\n");
    exit(1);
}

try {
    app_db()->exec($sql);
    fwrite(STDOUT, "Update database migration applied.\n");
} catch (Throwable $exception) {
    error_log('[Aksanti update migration] ' . $exception->getMessage());
    fwrite(STDERR, "Update database migration failed. Check the PostgreSQL error log.\n");
    exit(1);
}
