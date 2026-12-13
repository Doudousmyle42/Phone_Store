<?php
declare(strict_types=1);

$base = require dirname(__DIR__) . '/config/config.example.php';

return [
    'app' => [
        'env'         => 'test',
        'debug'       => true,
        'base_url'    => '',
        'timezone'    => 'Africa/Libreville',
        'force_https' => false,
    ],
    'db' => [
        'driver'      => 'sqlite',
        'sqlite_path' => ':memory:',
    ],
    'shop' => $base['shop'],
];
