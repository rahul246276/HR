<?php
declare(strict_types=1);
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

try {
    require_once __DIR__ . '/../bootstrap.php';
    
    // Get Authorization header using helper function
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
    
    $companyId = (int)$user['company_id'];
    
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $employees = $db->fetchAll(
            'SELECT id, first_name, last_name, email, phone, job_title, department, hire_date, status 
             FROM employees 
             WHERE company_id = :cid 
             ORDER BY id DESC 
             LIMIT 200',
            ['cid' => $companyId]
        );
        
        http_response_code(200);
        echo json_encode(['data' => $employees]);
        exit;
    }
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        
        $id = $db->insert(
            'INSERT INTO employees (company_id, first_name, last_name, email, phone, job_title, department, status, hire_date) 
             VALUES (:cid, :first, :last, :email, :phone, :job, :dept, :status, :hire_date)',
            [
                'cid' => $companyId,
                'first' => $input['first_name'] ?? '',
                'last' => $input['last_name'] ?? '',
                'email' => $input['email'] ?? '',
                'phone' => $input['phone'] ?? null,
                'job' => $input['job_title'] ?? null,
                'dept' => $input['department'] ?? null,
                'status' => $input['status'] ?? 'active',
                'hire_date' => $input['hire_date'] ?? null
            ]
        );
        
        audit(
            $db,
            $companyId,
            (int)$user['id'],
            'create',
            'employee',
            $id,
            null,
            $input
        );
        
        http_response_code(201);
        echo json_encode(['id' => $id, 'message' => 'Employee created']);
        exit;
    }
    
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}

