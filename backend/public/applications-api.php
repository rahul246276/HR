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
            'SELECT a.id, a.job_opening_id, a.candidate_id, a.stage, a.status, a.created_at,
                    j.title as job_title,
                    c.name as candidate_name, c.email as candidate_email
             FROM applications a
             LEFT JOIN job_openings j ON j.id = a.job_opening_id AND j.company_id = a.company_id
             LEFT JOIN candidates c ON c.id = a.candidate_id AND c.company_id = a.company_id
             WHERE a.company_id = :cid 
             ORDER BY a.id DESC 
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
        if (empty($input['job_opening_id'])) {
            http_response_code(400);
            die(json_encode(['error' => 'Job opening is required']));
        }
        
        if (empty($input['candidate_id'])) {
            http_response_code(400);
            die(json_encode(['error' => 'Candidate is required']));
        }
        
        $id = $db->insert(
            'INSERT INTO applications (company_id, job_opening_id, candidate_id, stage, status) 
             VALUES (:cid, :job, :candidate, :stage, :status)',
            [
                'cid' => $companyId,
                'job' => (int)$input['job_opening_id'],
                'candidate' => (int)$input['candidate_id'],
                'stage' => $input['stage'] ?? 'applied',
                'status' => $input['status'] ?? 'active'
            ]
        );
        
        audit($db, $companyId, (int)$user['id'], 'create', 'application', $id, null, $input);
        
        http_response_code(201);
        echo json_encode(['id' => $id, 'message' => 'Application created']);
        exit;
    }
    
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
