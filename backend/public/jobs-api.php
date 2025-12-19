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
        $jobs = $db->fetchAll(
            'SELECT j.id, j.title, j.status, j.client_id, j.location, j.jd as description, j.salary_range,
                    c.name as client_name
             FROM job_openings j
             LEFT JOIN clients c ON c.id = j.client_id AND c.company_id = j.company_id
             WHERE j.company_id = :cid 
             ORDER BY j.id DESC
             LIMIT 200',
            ['cid' => $companyId]
        );
        
        http_response_code(200);
        echo json_encode(['data' => $jobs]);
        exit;
    }
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (empty($input['title'])) {
            http_response_code(400);
            die(json_encode(['error' => 'Job title is required']));
        }
        
        $id = $db->insert(
            'INSERT INTO job_openings (company_id, client_id, title, location, salary_range, jd, status) 
             VALUES (:cid, :client_id, :title, :location, :salary_range, :jd, "open")',
            [
                'cid' => $companyId,
                'client_id' => $input['client_id'] ?? null,
                'title' => $input['title'] ?? '',
                'location' => $input['location'] ?? '',
                'salary_range' => $input['salary_range'] ?? null,
                'jd' => $input['jd'] ?? $input['description'] ?? null
            ]
        );
        
        audit($db, $companyId, (int)$user['id'], 'create', 'job_opening', $id, null, $input);
        
        http_response_code(201);
        echo json_encode(['id' => $id, 'message' => 'Job created']);
        exit;
    }
    
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
