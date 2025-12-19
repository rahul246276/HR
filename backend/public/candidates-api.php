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
            'SELECT id, name, email, phone, source, created_at 
             FROM candidates 
             WHERE company_id = :cid 
             ORDER BY id DESC 
             LIMIT 200',
            ['cid' => $companyId]
        );
        
        http_response_code(200);
        echo json_encode(['data' => $rows]);
        exit;
    }
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        
        // Combine first_name and last_name if provided, or use name
        $name = '';
        if (!empty($input['first_name']) || !empty($input['last_name'])) {
            $name = trim(($input['first_name'] ?? '') . ' ' . ($input['last_name'] ?? ''));
        } else {
            $name = $input['name'] ?? '';
        }
        
        if (empty($name)) {
            http_response_code(400);
            die(json_encode(['error' => 'Name is required']));
        }
        
        $id = $db->insert(
            'INSERT INTO candidates (company_id, name, email, phone, source, tags) 
             VALUES (:cid, :name, :email, :phone, :source, :tags)',
            [
                'cid' => $companyId,
                'name' => $name,
                'email' => $input['email'] ?? '',
                'phone' => $input['phone'] ?? '',
                'source' => $input['source'] ?? '',
                'tags' => json_encode($input['tags'] ?? [])
            ]
        );
        
        audit($db, $companyId, (int)$user['id'], 'create', 'candidate', $id, null, $input);
        
        http_response_code(201);
        echo json_encode(['id' => $id, 'message' => 'Candidate created']);
        exit;
    }
    
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
