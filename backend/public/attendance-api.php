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
            'SELECT a.id, a.employee_id, a.date, a.check_in_at, a.check_out_at, a.method, a.notes,
                    CONCAT(e.first_name, " ", e.last_name) as employee_name
             FROM attendance a
             LEFT JOIN employees e ON e.id = a.employee_id AND e.company_id = a.company_id
             WHERE a.company_id = :cid 
             ORDER BY a.date DESC, a.id DESC 
             LIMIT 200',
            ['cid' => $companyId]
        );
        
        http_response_code(200);
        echo json_encode(['data' => $rows]);
        exit;
    }
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        
        // Validate required fields
        if (empty($input['employee_id'])) {
            http_response_code(400);
            die(json_encode(['error' => 'Employee is required']));
        }
        
        if (empty($input['date'])) {
            http_response_code(400);
            die(json_encode(['error' => 'Date is required']));
        }
        
        if (empty($input['check_in_at'])) {
            http_response_code(400);
            die(json_encode(['error' => 'Check-in time is required']));
        }
        
        // Combine date and time for check_in_at and check_out_at
        $checkIn = $input['check_in_at'];
        if (!strpos($checkIn, ' ')) {
            $checkIn = $input['date'] . ' ' . $checkIn . ':00';
        }
        
        $checkOut = null;
        if (!empty($input['check_out_at'])) {
            $checkOut = $input['check_out_at'];
            if (!strpos($checkOut, ' ')) {
                $checkOut = $input['date'] . ' ' . $checkOut . ':00';
            }
        }
        
        $id = $db->insert(
            'INSERT INTO attendance (company_id, employee_id, date, check_in_at, check_out_at, method, notes)
             VALUES (:cid, :emp, :date, :check_in, :check_out, :method, :notes)',
            [
                'cid' => $companyId,
                'emp' => (int)$input['employee_id'],
                'date' => $input['date'],
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'method' => $input['method'] ?? 'web',
                'notes' => $input['notes'] ?? null
            ]
        );
        
        audit(
            $db,
            $companyId,
            (int)$user['id'],
            'create',
            'attendance',
            $id,
            null,
            $input
        );
        
        http_response_code(201);
        echo json_encode(['id' => $id, 'message' => 'Attendance recorded']);
        exit;
    }
    
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}

