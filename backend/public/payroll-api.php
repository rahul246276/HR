<?php
declare(strict_types=1);
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

try {
    require_once __DIR__ . '/../bootstrap.php';
    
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
        $rows = $db->fetchAll(
            'SELECT pi.id, pi.payroll_run_id, pi.employee_id, pi.earnings, pi.deductions, pi.net_amount,
                    CONCAT(e.first_name, " ", e.last_name) as employee_name
             FROM payroll_items pi
             LEFT JOIN employees e ON e.id = pi.employee_id AND e.company_id = pi.company_id
             WHERE pi.company_id = :cid 
             ORDER BY pi.id DESC 
             LIMIT 200',
            ['cid' => $companyId]
        );
        
        http_response_code(200);
        echo json_encode(['data' => $rows]);
        exit;
    }
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        
        $id = $db->insert(
            'INSERT INTO payroll_items (company_id, payroll_run_id, employee_id, earnings, deductions, net_amount) 
             VALUES (:cid, :run_id, :emp_id, :earnings, :deductions, :net)',
            [
                'cid' => $companyId,
                'run_id' => $input['payroll_run_id'] ?? null,
                'emp_id' => $input['employee_id'] ?? null,
                'earnings' => json_encode($input['earnings'] ?? []),
                'deductions' => json_encode($input['deductions'] ?? []),
                'net' => $input['net_amount'] ?? 0
            ]
        );
        
        audit($db, $companyId, (int)$user['id'], 'create', 'payroll_item', $id, null, $input);
        
        http_response_code(201);
        echo json_encode(['id' => $id, 'message' => 'Payroll item created']);
        exit;
    }
    
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
