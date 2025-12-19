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
    
    // Check if consultancy module is enabled
    $company = $db->fetchOne('SELECT modules_enabled FROM companies WHERE id = :id', ['id' => $companyId]);
    $modules = $company && !empty($company['modules_enabled']) ? json_decode($company['modules_enabled'], true) : [];
    
    if (!in_array('consultancy', $modules ?? [], true)) {
        http_response_code(403);
        die(json_encode(['error' => 'Consultancy module is not enabled for your company']));
    }
    
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $projects = $db->fetchAll(
            'SELECT id, name, status, model, budget, client_name, start_date, end_date
             FROM projects 
             WHERE company_id = :cid 
             ORDER BY id DESC 
             LIMIT 200',
            ['cid' => $companyId]
        );
        
        http_response_code(200);
        echo json_encode(['data' => $projects]);
        exit;
    }
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        
        // Map project_name to name
        $name = $input['project_name'] ?? $input['name'] ?? '';
        if (empty($name)) {
            http_response_code(400);
            die(json_encode(['error' => 'Project name is required']));
        }
        
        $id = $db->insert(
            'INSERT INTO projects (company_id, name, client_name, model, budget, status, start_date, end_date) 
             VALUES (:cid, :name, :client, :model, :budget, :status, :start_date, :end_date)',
            [
                'cid' => $companyId,
                'name' => $name,
                'client' => $input['client_name'] ?? '',
                'model' => $input['model'] ?? 'hourly',
                'budget' => $input['budget'] ? (float)$input['budget'] : null,
                'status' => $input['status'] ?? 'draft',
                'start_date' => $input['start_date'] ?? null,
                'end_date' => $input['end_date'] ?? null
            ]
        );
        
        audit($db, $companyId, (int)$user['id'], 'create', 'project', $id, null, $input);
        
        http_response_code(201);
        echo json_encode(['id' => $id, 'message' => 'Project created']);
        exit;
    }
    
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}

