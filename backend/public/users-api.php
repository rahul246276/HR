<?php
declare(strict_types=1);
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

try {
    require_once __DIR__ . '/../bootstrap.php';
    require_once __DIR__ . '/../app/Controllers/UserController.php';
    
    $authHeader = get_header('Authorization');
    if (!$authHeader || stripos($authHeader, 'Bearer ') !== 0) {
        http_response_code(401);
        die(json_encode(['error' => 'Unauthorized - No valid token']));
    }
    
    $token = trim(substr($authHeader, 7));
    $payload = $auth->validateAccessToken($token);
    
    if (!$payload) {
        http_response_code(401);
        die(json_encode(['error' => 'Invalid token']));
    }
    
    $user = $db->fetchOne('SELECT * FROM users WHERE id = :id', ['id' => $payload['sub']]);
    
    if (!$user || $user['status'] !== 'active') {
        http_response_code(401);
        die(json_encode(['error' => 'User not active']));
    }
    
    $controller = new \App\Controllers\UserController($db, $auth, $rbac);
    
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $controller->index(['user' => $user]);
    } else if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        $controller->store(['user' => $user, 'body' => $input]);
    } else if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
        $input = json_decode(file_get_contents('php://input'), true);
        $id = $input['id'] ?? null;
        if ($id) {
            $controller->update(['user' => $user, 'body' => $input, 'params' => ['id' => $id]]);
        }
    } else if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
        // Try to get ID from URL path (e.g., users-api.php/123 or users-api.php?id=123)
        $id = null;
        
        // Method 1: Check PATH_INFO
        if (isset($_SERVER['PATH_INFO']) && preg_match('/\/(\d+)$/', $_SERVER['PATH_INFO'], $matches)) {
            $id = (int)$matches[1];
        }
        // Method 2: Check REQUEST_URI
        else if (isset($_SERVER['REQUEST_URI'])) {
            $uri = $_SERVER['REQUEST_URI'];
            // Extract from path like /users-api.php/123
            if (preg_match('/\/(\d+)(?:\?|$)/', $uri, $matches)) {
                $id = (int)$matches[1];
            }
            // Or from query string ?id=123
            else if (isset($_GET['id'])) {
                $id = (int)$_GET['id'];
            }
        }
        // Method 3: Check query string
        else if (isset($_GET['id'])) {
            $id = (int)$_GET['id'];
        }
        // Method 4: Fallback to request body
        else {
            $input = json_decode(file_get_contents('php://input'), true);
            $id = $input['id'] ?? null;
        }
        
        if ($id) {
            $controller->destroy(['user' => $user, 'params' => ['id' => $id]]);
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'User ID is required']);
        }
    }
    
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}

