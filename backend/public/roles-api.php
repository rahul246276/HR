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
        $roles = $db->fetchAll(
            'SELECT id, name as role_name, description, created_at
             FROM roles 
             WHERE company_id = :cid 
             ORDER BY name ASC',
            ['cid' => $companyId]
        );
        
        // Add permissions for each role
        foreach ($roles as &$role) {
            $perms = $db->fetchAll(
                'SELECT permission_key FROM role_permissions WHERE role_id = :rid',
                ['rid' => $role['id']]
            );
            $role['permissions'] = array_column($perms, 'permission_key');
        }
        unset($role);
        
        http_response_code(200);
        echo json_encode(['data' => $roles]);
        exit;
    }
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        
        // Map role_name to name
        $name = $input['role_name'] ?? $input['name'] ?? '';
        if (empty($name)) {
            http_response_code(400);
            die(json_encode(['error' => 'Role name is required']));
        }
        
        $id = $db->insert(
            'INSERT INTO roles (company_id, name, description) 
             VALUES (:cid, :name, :description)',
            [
                'cid' => $companyId,
                'name' => $name,
                'description' => $input['description'] ?? ''
            ]
        );
        
        // Assign permissions if provided
        if (!empty($input['permission_keys']) && is_array($input['permission_keys'])) {
            foreach ($input['permission_keys'] as $permKey) {
                $db->execute(
                    'INSERT IGNORE INTO role_permissions (role_id, permission_key) 
                     VALUES (:rid, :perm)',
                    ['rid' => $id, 'perm' => $permKey]
                );
            }
        }
        
        audit($db, $companyId, (int)$user['id'], 'create', 'role', $id, null, $input);
        
        http_response_code(201);
        echo json_encode(['id' => $id, 'message' => 'Role created']);
        exit;
    }
    
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}

