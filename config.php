<?php

return [
    'db' => [
        'host' => getenv('DB_HOST') ?: '127.0.0.1',
        'port' => getenv('DB_PORT') ?: '3306',
        'database' => getenv('DB_DATABASE') ?: 'qianse_furniture',
        'username' => getenv('DB_USERNAME') ?: 'qianse_user',
        'password' => getenv('DB_PASSWORD') ?: 'change_this_password',
        'charset' => 'utf8mb4',
    ],
    'admin' => [
        'password' => getenv('ADMIN_PASSWORD') ?: 'change-admin-password',
    ],
];
