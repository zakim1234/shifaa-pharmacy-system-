<?php
declare(strict_types=1);

/** Database connection page. The settings it uses are in config/config.php. */

$GLOBALS['config'] = require __DIR__ . '/../config/config.php';

/** Opens a new connection. Pass false to connect before the database exists (setup only). */
function db_connect(bool $withDatabase = true): PDO
{
    $c = $GLOBALS['config'];
    $dsn = "mysql:host={$c['db_host']};port={$c['db_port']};charset=utf8mb4" . ($withDatabase ? ";dbname={$c['db_name']}" : '');
    $pdo = new PDO($dsn, $c['db_user'], $c['db_pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec("SET SESSION sql_mode='STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION', time_zone='" . date('P') . "'");
    return $pdo;
}

/** The one connection shared by the whole request. */
function db(): PDO
{
    static $pdo = null;
    return $pdo ??= db_connect();
}
