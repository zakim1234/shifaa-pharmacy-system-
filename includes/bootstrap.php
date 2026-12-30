<?php
declare(strict_types=1);

/** Loaded first by every page. */

require __DIR__ . '/core.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/layout.php';
require __DIR__ . '/stock.php';
require __DIR__ . '/notifications.php';
require __DIR__ . '/pictures.php';
require __DIR__ . '/upgrade.php';

if (!is_installed()) {
    redirect('setup.php');
}
upgrade_schema();
$tz = setting('timezone');
if (in_array($tz, DateTimeZone::listIdentifiers(), true)) {
    date_default_timezone_set($tz);
    db()->exec("SET time_zone='" . date('P') . "'");
}
start_session();
