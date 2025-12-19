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
            'SELECT o.id, o.application_id, o.amount, o.currency, o.start_date, o.status,
                    c.name as candidate_name, c.email as candidate_email,
                    j.title as job_title
             FROM offers o
             LEFT JOIN applications a ON a.id = o.application_id AND a.company_id = o.company_id
             LEFT JOIN candidates c ON c.id = a.candidate_id AND c.company_id = o.company_id
             LEFT JOIN job_openings j ON j.id = a.job_opening_id AND j.company_id = o.company_id
             WHERE o.company_id = :cid 
             ORDER BY o.id DESC 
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
            'INSERT INTO offers (company_id, application_id, amount, currency, start_date, status) 
             VALUES (:cid, :application, :amount, :currency, :start_date, :status)',
            [
                'cid' => $companyId,
                'application' => $input['application_id'] ?? null,
                'amount' => $input['amount'] ?? null,
                'currency' => $input['currency'] ?? 'USD',
                'start_date' => $input['start_date'] ?? null,
                'status' => $input['status'] ?? 'draft'
            ]
        );
        
        audit($db, $companyId, (int)$user['id'], 'create', 'offer', $id, null, $input);
        
        http_response_code(201);
        echo json_encode(['id' => $id, 'message' => 'Offer created']);
        exit;
    }
    
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
