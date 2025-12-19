<?php
declare(strict_types=1);

// Debug version with detailed logging
error_reporting(E_ALL);
ini_set('display_errors', '1');

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}

$debug = ['steps' => []];

try {
    // Step 1: Bootstrap
    $debug['steps'][] = 'Loading bootstrap...';
    require_once __DIR__ . '/../bootstrap.php';
    $debug['steps'][] = 'Bootstrap loaded';
    $debug['db_exists'] = isset($db);
    $debug['auth_exists'] = isset($auth);
    $debug['rbac_exists'] = isset($rbac);
    
    // Step 2: Check Authorization Header
    $debug['steps'][] = 'Checking authorization header...';
    $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    $debug['auth_header_present'] = !empty($authHeader);
    $debug['auth_header_preview'] = substr($authHeader, 0, 30);
    
    if (!$authHeader || strpos($authHeader, 'Bearer ') !== 0) {
        $debug['error'] = 'No authorization header or wrong format';
        http_response_code(401);
        die(json_encode(['error' => 'Unauthorized', 'debug' => $debug]));
    }
    
    // Step 3: Validate Token
    $debug['steps'][] = 'Validating token...';
    $token = substr($authHeader, 7);
    $debug['token_preview'] = substr($token, 0, 20);
    
    $payload = $auth->validateAccessToken($token);
    $debug['token_valid'] = $payload !== null;
    $debug['payload'] = $payload;
    
    if (!$payload) {
        $debug['error'] = 'Invalid token';
        http_response_code(401);
        die(json_encode(['error' => 'Invalid token', 'debug' => $debug]));
    }
    
    // Step 4: Load User
    $debug['steps'][] = 'Loading user...';
    $user = $db->fetchOne('SELECT * FROM users WHERE id = :id', ['id' => $payload['sub']]);
    $debug['user_found'] = $user !== null;
    $debug['user_id'] = $user['id'] ?? null;
    $debug['user_email'] = $user['email'] ?? null;
    $debug['user_status'] = $user['status'] ?? null;
    
    if (!$user || $user['status'] !== 'active') {
        $debug['error'] = 'User not found or not active';
        http_response_code(401);
        die(json_encode(['error' => 'User not active', 'debug' => $debug]));
    }
    
    // Step 5: Load Controller
    $debug['steps'][] = 'Loading controller...';
    require_once __DIR__ . '/../app/Controllers/HrController.php';
    $controller = new \App\Controllers\HrController($db, $auth, $rbac);
    $debug['controller_loaded'] = true;
    
    // Step 6: Fetch Employees
    $debug['steps'][] = 'Fetching employees...';
    
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // Direct query instead of using controller
        $employees = $db->fetchAll(
            'SELECT id, first_name, last_name, email, job_title, department, status, hire_date 
             FROM employees 
             WHERE company_id = :cid 
             ORDER BY id DESC 
             LIMIT 200',
            ['cid' => $user['company_id']]
        );
        
        $debug['employees_count'] = count($employees);
        $debug['company_id'] = $user['company_id'];
        
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'data' => $employees,
            'debug' => $debug
        ]);
        
    } else if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        $debug['input'] = $input;
        
        $controller->employeesStore(['user' => $user, 'body' => $input]);
    }
    
} catch (\Exception $e) {
    $debug['exception'] = [
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine(),
        'trace' => $e->getTraceAsString()
    ];
    
    http_response_code(500);
    echo json_encode([
        'error' => 'Server error',
        'message' => $e->getMessage(),
        'debug' => $debug
    ]);
}

