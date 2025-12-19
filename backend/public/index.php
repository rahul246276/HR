<?php
declare(strict_types=1);

// Handle CORS
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Set JSON content type by default
header('Content-Type: application/json');

require_once __DIR__ . '/../bootstrap.php';

// Get the request URI and strip the base path
$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$scriptName = $_SERVER['SCRIPT_NAME'] ?? '';

// Parse the full path from URI
$fullPath = parse_url($requestUri, PHP_URL_PATH) ?? '/';

// Remove script name if present (handles both /index.php/path and /path)
$scriptPath = $scriptName; // e.g., /hr/backend/public/index.php
if (strpos($fullPath, $scriptPath) === 0) {
    // URL is like /hr/backend/public/index.php/auth/login
    $path = substr($fullPath, strlen($scriptPath));
} else {
    // URL is like /hr/backend/public/auth/login (via .htaccess rewrite)
    $basePath = dirname($scriptPath); // e.g., /hr/backend/public
    if ($basePath !== '/' && strpos($fullPath, $basePath) === 0) {
        $path = substr($fullPath, strlen($basePath));
    } else {
        $path = $fullPath;
    }
}

// Ensure path starts with /
if (empty($path) || $path[0] !== '/') {
    $path = '/' . $path;
}

// Remove trailing slash (except for root)
if ($path !== '/' && substr($path, -1) === '/') {
    $path = substr($path, 0, -1);
}

$request = [
    'method' => $_SERVER['REQUEST_METHOD'] ?? 'GET',
    'path' => $path,
    'query' => $_GET ?? [],
    'body' => read_json_body(),
];

try {
    $router = require __DIR__ . '/../routes.php';
    $router->dispatch($request);
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Internal server error', 
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine(),
        'trace' => $e->getTraceAsString()
    ]);
}

