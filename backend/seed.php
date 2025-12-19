<?php
/**
 * Database Seeder for HR CRM
 * 
 * This script creates:
 * - A demo company
 * - An admin user with full permissions
 * - A regular user with limited permissions
 * - All necessary roles and permissions
 * 
 * Usage: php backend/seed.php
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

echo "🌱 Starting database seeder...\n\n";

try {
    // Step 1: Create permissions
    echo "📋 Creating permissions...\n";
    $permissions = [
        'hrms.employees.read' => 'View employees',
        'hrms.employees.write' => 'Manage employees',
        'hrms.attendance.write' => 'Add attendance',
        'hrms.leaves.manage' => 'Manage leaves',
        'hrms.announcements.manage' => 'Manage announcements',
        'rbac.roles.manage' => 'Manage roles and permissions',
        'rbac.assignments.manage' => 'Assign roles to users',
        'reports.view' => 'View reports',
        'recruitment.jobs.manage' => 'Manage jobs and candidates',
        'consultancy.projects.manage' => 'Manage projects and billing',
        'payroll.manage' => 'Manage payroll runs and items',
        'workflow.manage' => 'Manage workflow rules',
    ];

    foreach ($permissions as $key => $description) {
        $db->execute(
            'INSERT IGNORE INTO permissions (permission_key, description) VALUES (:key, :description)',
            ['key' => $key, 'description' => $description]
        );
    }
    echo "   ✅ " . count($permissions) . " permissions created\n\n";

    // Step 2: Create demo company
    echo "🏢 Creating demo company...\n";
    $companyCheck = $db->fetchOne('SELECT id FROM companies WHERE name = :name', ['name' => 'Demo Company']);
    
    if ($companyCheck) {
        $companyId = (int)$companyCheck['id'];
        echo "   ℹ️  Demo company already exists (ID: $companyId)\n\n";
    } else {
        $companyId = $db->insert(
            'INSERT INTO companies (name, business_type, modules_enabled, status) 
             VALUES (:name, :type, :modules, :status)',
            [
                'name' => 'Demo Company',
                'type' => 'mixed',
                'modules' => json_encode(['hrms', 'recruitment', 'consultancy']),
                'status' => 'active'
            ]
        );
        echo "   ✅ Demo company created (ID: $companyId)\n\n";
    }

    // Step 3: Create Admin role with ALL permissions
    echo "👑 Creating Admin role...\n";
    $adminRoleCheck = $db->fetchOne(
        'SELECT id FROM roles WHERE company_id = :cid AND name = :name',
        ['cid' => $companyId, 'name' => 'Admin']
    );

    if ($adminRoleCheck) {
        $adminRoleId = (int)$adminRoleCheck['id'];
        echo "   ℹ️  Admin role already exists (ID: $adminRoleId)\n";
    } else {
        $adminRoleId = $db->insert(
            'INSERT INTO roles (company_id, name, description) 
             VALUES (:cid, :name, :description)',
            [
                'cid' => $companyId,
                'name' => 'Admin',
                'description' => 'Full system administrator with all permissions'
            ]
        );
        echo "   ✅ Admin role created (ID: $adminRoleId)\n";
    }

    // Assign ALL permissions to Admin role
    foreach (array_keys($permissions) as $permKey) {
        $db->execute(
            'INSERT IGNORE INTO role_permissions (role_id, permission_key) 
             VALUES (:role_id, :perm)',
            ['role_id' => $adminRoleId, 'perm' => $permKey]
        );
    }
    echo "   ✅ All permissions assigned to Admin role\n\n";

    // Step 4: Create Employee role with limited permissions
    echo "👤 Creating Employee role...\n";
    $employeeRoleCheck = $db->fetchOne(
        'SELECT id FROM roles WHERE company_id = :cid AND name = :name',
        ['cid' => $companyId, 'name' => 'Employee']
    );

    if ($employeeRoleCheck) {
        $employeeRoleId = (int)$employeeRoleCheck['id'];
        echo "   ℹ️  Employee role already exists (ID: $employeeRoleId)\n";
    } else {
        $employeeRoleId = $db->insert(
            'INSERT INTO roles (company_id, name, description) 
             VALUES (:cid, :name, :description)',
            [
                'cid' => $companyId,
                'name' => 'Employee',
                'description' => 'Regular employee with limited permissions'
            ]
        );
        echo "   ✅ Employee role created (ID: $employeeRoleId)\n";
    }

    // Assign limited permissions to Employee role
    $employeePerms = [
        'hrms.employees.read',
        'hrms.attendance.write',
        'reports.view'
    ];
    foreach ($employeePerms as $permKey) {
        $db->execute(
            'INSERT IGNORE INTO role_permissions (role_id, permission_key) 
             VALUES (:role_id, :perm)',
            ['role_id' => $employeeRoleId, 'perm' => $permKey]
        );
    }
    echo "   ✅ Limited permissions assigned to Employee role\n\n";

    // Step 5: Create demo admin user
    echo "🔐 Creating demo admin user...\n";
    $adminEmail = 'admin@demo.com';
    $adminPassword = 'admin123';
    $adminPasswordHash = password_hash($adminPassword, PASSWORD_BCRYPT);

    $adminUserCheck = $db->fetchOne(
        'SELECT id FROM users WHERE company_id = :cid AND email = :email',
        ['cid' => $companyId, 'email' => $adminEmail]
    );

    if ($adminUserCheck) {
        $adminUserId = (int)$adminUserCheck['id'];
        echo "   ℹ️  Admin user already exists (ID: $adminUserId)\n";
        // Update password in case it changed
        $db->execute(
            'UPDATE users SET password_hash = :hash WHERE id = :id',
            ['hash' => $adminPasswordHash, 'id' => $adminUserId]
        );
        echo "   ✅ Admin password updated\n";
    } else {
        $adminUserId = $db->insert(
            'INSERT INTO users (company_id, email, password_hash, status) 
             VALUES (:cid, :email, :password_hash, :status)',
            [
                'cid' => $companyId,
                'email' => $adminEmail,
                'password_hash' => $adminPasswordHash,
                'status' => 'active'
            ]
        );
        echo "   ✅ Admin user created (ID: $adminUserId)\n";
    }

    // Assign Admin role to admin user
    $db->execute(
        'INSERT IGNORE INTO user_roles (user_id, role_id) VALUES (:user_id, :role_id)',
        ['user_id' => $adminUserId, 'role_id' => $adminRoleId]
    );
    echo "   ✅ Admin role assigned to admin user\n";
    echo "   📧 Email: $adminEmail\n";
    echo "   🔑 Password: $adminPassword\n\n";

    // Step 6: Create demo regular user
    echo "👥 Creating demo employee user...\n";
    $userEmail = 'user@demo.com';
    $userPassword = 'user123';
    $userPasswordHash = password_hash($userPassword, PASSWORD_BCRYPT);

    $userCheck = $db->fetchOne(
        'SELECT id FROM users WHERE company_id = :cid AND email = :email',
        ['cid' => $companyId, 'email' => $userEmail]
    );

    if ($userCheck) {
        $userId = (int)$userCheck['id'];
        echo "   ℹ️  Employee user already exists (ID: $userId)\n";
        // Update password
        $db->execute(
            'UPDATE users SET password_hash = :hash WHERE id = :id',
            ['hash' => $userPasswordHash, 'id' => $userId]
        );
        echo "   ✅ Employee password updated\n";
    } else {
        $userId = $db->insert(
            'INSERT INTO users (company_id, email, password_hash, status) 
             VALUES (:cid, :email, :password_hash, :status)',
            [
                'cid' => $companyId,
                'email' => $userEmail,
                'password_hash' => $userPasswordHash,
                'status' => 'active'
            ]
        );
        echo "   ✅ Employee user created (ID: $userId)\n";
    }

    // Assign Employee role to regular user
    $db->execute(
        'INSERT IGNORE INTO user_roles (user_id, role_id) VALUES (:user_id, :role_id)',
        ['user_id' => $userId, 'role_id' => $employeeRoleId]
    );
    echo "   ✅ Employee role assigned to user\n";
    echo "   📧 Email: $userEmail\n";
    echo "   🔑 Password: $userPassword\n\n";

    echo "✅ Database seeding completed successfully!\n\n";
    echo "═══════════════════════════════════════════════════════\n";
    echo "🎉 YOU CAN NOW LOGIN WITH:\n";
    echo "═══════════════════════════════════════════════════════\n\n";
    echo "👑 ADMIN ACCOUNT (Full Access):\n";
    echo "   Email: $adminEmail\n";
    echo "   Password: $adminPassword\n\n";
    echo "👤 EMPLOYEE ACCOUNT (Limited Access):\n";
    echo "   Email: $userEmail\n";
    echo "   Password: $userPassword\n\n";
    echo "🚀 Login at: http://localhost/hr/backend/public/login.html\n\n";

} catch (Exception $e) {
    echo "\n❌ ERROR: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
    exit(1);
}

