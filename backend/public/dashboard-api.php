<?php
declare(strict_types=1);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

try {
    require_once __DIR__ . '/../bootstrap.php';
    
    $authHeader = get_header('Authorization');
    if (!$authHeader || stripos($authHeader, 'Bearer ') !== 0) {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized - No valid token']);
        exit;
    }
    
    $token = trim(substr($authHeader, 7));
    $payload = $auth->validateAccessToken($token);
    
    if (!$payload) {
        http_response_code(401);
        echo json_encode(['error' => 'Invalid token']);
        exit;
    }
    
    $user = $db->fetchOne('SELECT * FROM users WHERE id = :id', ['id' => $payload['sub']]);
    
    if (!$user || $user['status'] !== 'active') {
        http_response_code(401);
        echo json_encode(['error' => 'User not active']);
        exit;
    }
    
    $companyId = (int)$user['company_id'];
    
    // Get counts
    $employeesCount = $db->fetchOne(
        'SELECT COUNT(*) as count FROM employees WHERE company_id = :cid',
        ['cid' => $companyId]
    )['count'] ?? 0;
    
    $jobsCount = $db->fetchOne(
        'SELECT COUNT(*) as count FROM job_openings WHERE company_id = :cid',
        ['cid' => $companyId]
    )['count'] ?? 0;
    
    $candidatesCount = $db->fetchOne(
        'SELECT COUNT(*) as count FROM candidates WHERE company_id = :cid',
        ['cid' => $companyId]
    )['count'] ?? 0;
    
    $leavesCount = $db->fetchOne(
        'SELECT COUNT(*) as count FROM leaves WHERE company_id = :cid AND status = :status',
        ['cid' => $companyId, 'status' => 'pending']
    )['count'] ?? 0;
    
    // Get recent employees
    $recentEmployees = $db->fetchAll(
        'SELECT id, first_name, last_name, email, department, status 
         FROM employees 
         WHERE company_id = :cid 
         ORDER BY id DESC 
         LIMIT 5',
        ['cid' => $companyId]
    );
    
    http_response_code(200);
    echo json_encode([
        'stats' => [
            'employees' => (int)$employeesCount,
            'jobs' => (int)$jobsCount,
            'candidates' => (int)$candidatesCount,
            'pending_leaves' => (int)$leavesCount
        ],
        'recent_employees' => $recentEmployees
    ]);
    exit;
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
    exit;
}

