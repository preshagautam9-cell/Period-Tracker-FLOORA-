<?php
/**
 * Floora – application configuration.
 *
 * These are the default XAMPP settings. If your MySQL user has a
 * password, change DB_PASS below (or set the FLOORA_DB_* variables).
 */
return [
    'app' => [
        'name'     => 'Floora',
        'timezone' => 'Asia/Kathmandu',
        'debug'    => false,
    ],
    'db' => [
        'host' => getenv('FLOORA_DB_HOST') ?: '127.0.0.1',
        'port' => (int) (getenv('FLOORA_DB_PORT') ?: 3306),
        'name' => getenv('FLOORA_DB_NAME') ?: 'floora_db',
        'user' => getenv('FLOORA_DB_USER') ?: 'root',
        'pass' => getenv('FLOORA_DB_PASS') ?: '',
    ],
];
