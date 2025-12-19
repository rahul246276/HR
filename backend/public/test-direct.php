<?php
// Direct test to check if API infrastructure works
declare(strict_types=1);

header('Content-Type: application/json');

try {
    // Test 1: Bootstrap
    require_once __DIR__ . '/../bootstrap.php';
    
    $result = ['tests' => []];
    
    // Test 2: Database
    $result['tests'][] = [
        'name' => 'Database Connection',
        'status' => isset($db) ? 'PASS' : 'FAIL',
        'message' => isset($db) ? 'Database object exists' : 'Database object missing'
    ];
    
    // Test 3: Auth
    $result['tests'][] = [
        'name' => 'Auth Library',
        'status' => isset($auth) ? 'PASS' : 'FAIL',
        'message' => isset($auth) ? 'Auth object exists' : 'Auth object missing'
    ];
    
    // Test 4: RBAC
    $result['tests'][] = [
        'name' => 'RBAC Library',
        'status' => isset($rbac) ? 'PASS' : 'FAIL',
        'message' => isset($rbac) ? 'RBAC object exists' : 'RBAC object missing'
    ];
    
    // Test 5: Check Authorization Header
    $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    $result['tests'][] = [
        'name' => 'Authorization Header',
        'status' => !empty($authHeader) ? 'PASS' : 'FAIL',
        'message' => !empty($authHeader) ? 'Header present' : 'Header missing',
        'value' => substr($authHeader, 0, 30) . '...'
    ];
    
    // Test 6: Try to fetch a user
    if (isset($db)) {
        $users = $db->fetchAll('SELECT id, email FROM users LIMIT 1');
        $result['tests'][] = [
            'name' => 'Database Query',
            'status' => !empty($users) ? 'PASS' : 'FAIL',
            'message' => !empty($users) ? 'Can query database' : 'No users found',
            'data' => $users
        ];
    }
    
    // Test 7: Check if HrController exists
    $controllerPath = __DIR__ . '/../app/Controllers/HrController.php';
    $result['tests'][] = [
        'name' => 'HrController File',
        'status' => file_exists($controllerPath) ? 'PASS' : 'FAIL',
        'message' => file_exists($controllerPath) ? 'Controller file exists' : 'Controller file missing'
    ];
    
    // Summary
    $passed = count(array_filter($result['tests'], fn($t) => $t['status'] === 'PASS'));
    $total = count($result['tests']);
    
    $result['summary'] = [
        'passed' => $passed,
        'failed' => $total - $passed,
        'total' => $total,
        'status' => $passed === $total ? 'ALL PASS' : 'SOME FAILED'
    ];
    
    http_response_code(200);
    echo json_encode($result, JSON_PRETTY_PRINT);
    
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Test Failed',
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ], JSON_PRETTY_PRINT);
}

