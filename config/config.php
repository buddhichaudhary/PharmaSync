<?php
declare(strict_types=1);

// Change these values to match your XAMPP setup.
return [
    'db' => [
        'host'    => '127.0.0.1',
        'name'    => 'pharmasync',
        'user'    => 'root',
        'pass'    => '',          // XAMPP default: empty password
        'charset' => 'utf8mb4',
    ],
    // URL where the "public" folder is served (no trailing slash).
    // XAMPP: http://localhost/pharmasync/public  ->  '/pharmasync/public'
    'base_url' => '/pharmasync/public',
    // NFR-02: a session expires after 30 minutes of inactivity.
    'session_lifetime' => 1800,
];
