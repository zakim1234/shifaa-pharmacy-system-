<?php
/**
 * Database connection settings.
 * Each value can be overridden with an environment variable of the name shown.
 */
return [
    'db_host' => getenv('SHIFAA_DB_HOST') ?: '127.0.0.1',
    'db_port' => getenv('SHIFAA_DB_PORT') ?: '3306',
    'db_name' => getenv('SHIFAA_DB_NAME') ?: 'shifaa_pharmacy',
    'db_user' => getenv('SHIFAA_DB_USER') ?: 'root',
    'db_pass' => getenv('SHIFAA_DB_PASS') ?: '',

    // Sign a user out after this many minutes without activity.
    'idle_minutes' => 5,
    'remember_days' => 30,
];
