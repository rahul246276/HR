<?php
/**
 * Simple API Router - No mod_rewrite needed!
 * Usage: api.php?route=/auth/login or api.php/auth/login
 */
declare(strict_types=1);

// CORS headers
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../bootstrap.php';

// Get route from query string or PATH_INFO
$route = $_GET['route'] ?? $_SERVER['PATH_INFO'] ?? '/';

// Clean route
$route = trim($route, '/');
$route = '/' . $route;

// Get method
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Create request array
$request = [
    'method' => $method,
    'path' => $route,
    'query' => $_GET ?? [],
    'body' => read_json_body(),
];

try {
    $router = require __DIR__ . '/../routes.php';
    $router->dispatch($request);
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Server error',
        'message' => $e->getMessage(),
        'file' => basename($e->getFile()),
        'line' => $e->getLine()
    ]);
}

