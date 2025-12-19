<?php
/**
 * Check what users exist in database
 */
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Database Users Check</title>
    <style>
        body { font-family: Arial; max-width: 800px; margin: 50px auto; padding: 20px; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { border: 1px solid #ddd; padding: 12px; text-align: left; }
        th { background: #4CAF50; color: white; }
        tr:nth-child(even) { background: #f2f2f2; }
        .success { color: green; font-weight: bold; }
        .error { color: red; font-weight: bold; }
        .info { background: #e3f2fd; padding: 15px; border-left: 4px solid #2196F3; margin: 20px 0; }
    </style>
</head>
<body>
    <h1>🔍 Database Users Check</h1>
    
    <?php
    try {
        // Check if users table exists
        $users = $db->fetchAll('SELECT id, company_id, email, status, created_at FROM users ORDER BY id');
        
        if (empty($users)) {
            echo '<div class="error">❌ NO USERS FOUND IN DATABASE!</div>';
            echo '<div class="info">Run this command to create demo users:<br><code>php backend/seed.php</code></div>';
        } else {
            echo '<div class="success">✅ Found ' . count($users) . ' user(s) in database</div>';
            
            echo '<table>';
            echo '<tr><th>ID</th><th>Company ID</th><th>Email</th><th>Status</th><th>Created</th></tr>';
            
            foreach ($users as $user) {
                echo '<tr>';
                echo '<td>' . htmlspecialchars($user['id']) . '</td>';
                echo '<td>' . htmlspecialchars($user['company_id']) . '</td>';
                echo '<td>' . htmlspecialchars($user['email']) . '</td>';
                echo '<td>' . htmlspecialchars($user['status']) . '</td>';
                echo '<td>' . htmlspecialchars($user['created_at']) . '</td>';
                echo '</tr>';
            }
            
            echo '</table>';
            
            // Check passwords
            echo '<h2>🔑 Password Check</h2>';
            foreach ($users as $user) {
                $fullUser = $db->fetchOne('SELECT * FROM users WHERE id = :id', ['id' => $user['id']]);
                $hasPassword = !empty($fullUser['password_hash']);
                $isBcrypt = $hasPassword && (strpos($fullUser['password_hash'], '$2y$') === 0);
                
                echo '<div class="info">';
                echo '<strong>Email:</strong> ' . htmlspecialchars($user['email']) . '<br>';
                echo '<strong>Has Password:</strong> ' . ($hasPassword ? '✅ Yes' : '❌ No') . '<br>';
                echo '<strong>Is Bcrypt:</strong> ' . ($isBcrypt ? '✅ Yes' : '❌ No') . '<br>';
                echo '</div>';
            }
        }
        
        // Check companies
        echo '<h2>🏢 Companies</h2>';
        $companies = $db->fetchAll('SELECT id, name, status FROM companies');
        
        if (empty($companies)) {
            echo '<div class="error">❌ NO COMPANIES FOUND!</div>';
        } else {
            echo '<table>';
            echo '<tr><th>ID</th><th>Name</th><th>Status</th></tr>';
            foreach ($companies as $company) {
                echo '<tr>';
                echo '<td>' . htmlspecialchars($company['id']) . '</td>';
                echo '<td>' . htmlspecialchars($company['name']) . '</td>';
                echo '<td>' . htmlspecialchars($company['status']) . '</td>';
                echo '</tr>';
            }
            echo '</table>';
        }
        
    } catch (Exception $e) {
        echo '<div class="error">❌ ERROR: ' . htmlspecialchars($e->getMessage()) . '</div>';
    }
    ?>
    
    <hr>
    <div class="info">
        <h3>✅ What to do next:</h3>
        <ol>
            <li>If no users found, run: <code>php backend/seed.php</code></li>
            <li>Then test login at: <a href="test-login.html">test-login.html</a></li>
            <li>Or use real login: <a href="login.html">login.html</a></li>
        </ol>
    </div>
</body>
</html>

