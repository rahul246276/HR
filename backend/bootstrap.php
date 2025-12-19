<?php
declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '1');
date_default_timezone_set('UTC');

require_once __DIR__ . '/src/helpers.php';

spl_autoload_register(function (string $class): void {
    $relative = str_replace('\\', '/', $class) . '.php';
    // Support PSR-4–style mapping for our two roots: Lib\* -> src/, App\* -> app/
    if (str_starts_with($class, 'Lib\\')) {
        $path = __DIR__ . '/src/' . $relative;
        if (file_exists($path)) {
            require_once $path;
        }
        return;
    }
    if (str_starts_with($class, 'App\\')) {
        // drop the "App/" prefix when mapping to app/ directory
        $trimmed = substr($relative, strlen('App/'));
        $path = __DIR__ . '/app/' . $trimmed;
        if (file_exists($path)) {
            require_once $path;
        }
        return;
    }
});

$configPath = __DIR__ . '/config.php';
if (!file_exists($configPath)) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Missing config.php. Copy backend/config.example.php to backend/config.php and set credentials.']);
    exit;
}

$config = require $configPath;
$db = \Lib\Db::fromConfig($config['db']);
$auth = new \Lib\Auth($db, $config['jwt_secret'], (int) $config['token_ttl_minutes'], (int) $config['refresh_ttl_days']);
$rbac = new \Lib\Rbac($db);

