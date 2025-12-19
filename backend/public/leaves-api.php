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
            'SELECT l.id, l.employee_id, l.type, l.start_date, l.end_date, l.days, l.status,
                    CONCAT(e.first_name, " ", e.last_name) as employee_name
             FROM leaves l
             LEFT JOIN employees e ON e.id = l.employee_id AND e.company_id = l.company_id
             WHERE l.company_id = :cid 
             ORDER BY l.start_date DESC, l.id DESC 
             LIMIT 200',
            ['cid' => $companyId]
        );
        
        http_response_code(200);
        echo json_encode(['data' => $rows]);
        exit;
    }
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        
        // Get employee_id from user email (find employee by email)
        $employee = null;
        if (!empty($input['employee_id'])) {
            $employee = $db->fetchOne(
                'SELECT id FROM employees WHERE id = :id AND company_id = :cid',
                ['id' => (int)$input['employee_id'], 'cid' => $companyId]
            );
        } else {
            // Find employee by user email
            $employee = $db->fetchOne(
                'SELECT id FROM employees WHERE email = :email AND company_id = :cid LIMIT 1',
                ['email' => $user['email'], 'cid' => $companyId]
            );
        }
        
        if (!$employee) {
            http_response_code(400);
            die(json_encode(['error' => 'Employee not found. Please create employee record first.']));
        }
        
        $employeeId = (int)$employee['id'];
        
        // Calculate days from start_date and end_date
        $days = null;
        if (!empty($input['start_date']) && !empty($input['end_date'])) {
            $start = new DateTime($input['start_date']);
            $end = new DateTime($input['end_date']);
            $diff = $start->diff($end);
            $days = (float)($diff->days + 1); // Include both start and end date
        }
        
        // Map leave_type to type
        $type = $input['leave_type'] ?? $input['type'] ?? 'annual';
        
        $id = $db->insert(
            'INSERT INTO leaves (company_id, employee_id, type, start_date, end_date, days, status)
             VALUES (:cid, :emp, :type, :start_date, :end_date, :days, :status)',
            [
                'cid' => $companyId,
                'emp' => $employeeId,
                'type' => $type,
                'start_date' => $input['start_date'] ?? null,
                'end_date' => $input['end_date'] ?? null,
                'days' => $days,
                'status' => $input['status'] ?? 'pending'
            ]
        );
        
        audit($db, $companyId, (int)$user['id'], 'create', 'leave', $id, null, $input);
        
        http_response_code(201);
        echo json_encode(['id' => $id, 'message' => 'Leave request created']);
        exit;
    }
    
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
