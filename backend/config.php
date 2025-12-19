<?php
declare(strict_types=1);

return [
    'db' => [
        'dsn' => 'mysql:host=127.0.0.1;port=3306;dbname=hr;charset=utf8mb4',
        'user' => 'root',
        'pass' => '',
    ],
    'app_env' => 'local',
    'jwt_secret' => 'change_me_to_a_long_random_value',
    'token_ttl_minutes' => 30,
    'refresh_ttl_days' => 30,
];


