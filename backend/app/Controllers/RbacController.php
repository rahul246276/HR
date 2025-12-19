<?php
declare(strict_types=1);

namespace App\Controllers;

class RbacController extends BaseController
{
    private function defaultPermissionSet(): array
    {
        return [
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
    }

    private function ensurePermissions(): array
    {
        $perms = $this->defaultPermissionSet();
        foreach ($perms as $key => $description) {
            $this->db->execute(
                'INSERT IGNORE INTO permissions (permission_key, description) VALUES (:key, :description)',
                ['key' => $key, 'description' => $description]
            );
        }
        return $perms;
    }

    public function permissionsIndex(array $req): void
    {
        $user = $this->user();
        if (!$user) return;
        if (!$this->enforceCompany($user, (int) $user['company_id'])) return;
        if (!$this->requirePermission((int) $user['id'], 'rbac.roles.manage')) return;
        $this->ensurePermissions();
        $rows = $this->db->fetchAll('SELECT permission_key, description FROM permissions ORDER BY permission_key');
        json_response(['data' => $rows]);
    }

    public function rolesIndex(array $req): void
    {
        $user = $this->user();
        if (!$user) return;
        if (!$this->enforceCompany($user, (int) $user['company_id'])) return;
        if (!$this->requirePermission((int) $user['id'], 'rbac.roles.manage')) return;
        $roles = $this->db->fetchAll(
            'SELECT id, name, description FROM roles WHERE company_id = :cid ORDER BY name ASC',
            ['cid' => $user['company_id']]
        );
        foreach ($roles as &$role) {
            $perms = $this->db->fetchAll(
                'SELECT permission_key FROM role_permissions WHERE role_id = :rid',
                ['rid' => $role['id']]
            );
            $role['permissions'] = array_column($perms, 'permission_key');
        }
        unset($role);
        json_response(['data' => $roles]);
    }

    public function rolesStore(array $req): void
    {
        $user = $this->user();
        if (!$user) return;
        if (!$this->enforceCompany($user, (int) $user['company_id'])) return;
        if (!$this->requirePermission((int) $user['id'], 'rbac.roles.manage')) return;

        $body = $req['body'] ?? [];
        $id = $this->db->insert(
            'INSERT INTO roles (company_id, name, description) VALUES (:cid, :name, :description)',
            [
                'cid' => $user['company_id'],
                'name' => $body['name'] ?? 'Role',
                'description' => $body['description'] ?? '',
            ]
        );
        audit(
            $this->db,
            (int) $user['company_id'],
            (int) $user['id'],
            'create',
            'role',
            $id,
            null,
            [
                'name' => $body['name'] ?? 'Role',
                'description' => $body['description'] ?? '',
            ]
        );
        json_response(['id' => $id], 201);
    }

    public function rolesPermissionsUpdate(array $req): void
    {
        $user = $this->user();
        if (!$user) return;
        if (!$this->enforceCompany($user, (int) $user['company_id'])) return;
        if (!$this->requirePermission((int) $user['id'], 'rbac.roles.manage')) return;

        $roleId = (int) ($req['params']['id'] ?? 0);
        $role = $this->db->fetchOne('SELECT id, company_id FROM roles WHERE id = :id', ['id' => $roleId]);
        if (!$role || (int) $role['company_id'] !== (int) $user['company_id']) {
            json_response(['error' => 'Role not found'], 404);
            return;
        }
        $body = $req['body'] ?? [];
        $permissions = $body['permissions'] ?? [];
        if (!is_array($permissions) || empty($permissions)) {
            json_response(['error' => 'permissions array required'], 422);
            return;
        }
        $this->ensurePermissions();
        if (!empty($body['replace'])) {
            $this->db->execute('DELETE FROM role_permissions WHERE role_id = :role_id', ['role_id' => $roleId]);
        }
        foreach ($permissions as $perm) {
            $this->db->execute(
                'INSERT IGNORE INTO role_permissions (role_id, permission_key) VALUES (:role_id, :perm)',
                ['role_id' => $roleId, 'perm' => $perm]
            );
        }
        audit(
            $this->db,
            (int) $user['company_id'],
            (int) $user['id'],
            'update',
            'role_permissions',
            $roleId,
            null,
            ['permissions' => $permissions]
        );
        json_response(['status' => 'ok']);
    }

    public function userRolesIndex(array $req): void
    {
        $user = $this->user();
        if (!$user) return;
        if (!$this->enforceCompany($user, (int) $user['company_id'])) return;
        if (!$this->requirePermission((int) $user['id'], 'rbac.assignments.manage')) return;

        $rows = $this->db->fetchAll(
            'SELECT ur.user_id, ur.role_id, r.name, u.email
             FROM user_roles ur 
             JOIN roles r ON r.id = ur.role_id
             JOIN users u ON u.id = ur.user_id
             WHERE r.company_id = :cid
             ORDER BY u.email ASC',
            ['cid' => $user['company_id']]
        );
        json_response(['data' => $rows]);
    }

    public function userRolesStore(array $req): void
    {
        $user = $this->user();
        if (!$user) return;
        if (!$this->enforceCompany($user, (int) $user['company_id'])) return;
        if (!$this->requirePermission((int) $user['id'], 'rbac.assignments.manage')) return;

        $body = $req['body'] ?? [];
        $roleId = (int) ($body['role_id'] ?? 0);
        $targetUserId = (int) ($body['user_id'] ?? 0);
        $role = $this->db->fetchOne('SELECT id, company_id FROM roles WHERE id = :id', ['id' => $roleId]);
        $targetUser = $this->db->fetchOne('SELECT id, company_id FROM users WHERE id = :id', ['id' => $targetUserId]);
        if (!$role || (int) $role['company_id'] !== (int) $user['company_id']) {
            json_response(['error' => 'Role not found'], 404);
            return;
        }
        if (!$targetUser || (int) $targetUser['company_id'] !== (int) $user['company_id']) {
            json_response(['error' => 'User not found'], 404);
            return;
        }
        $this->db->execute(
            'INSERT IGNORE INTO user_roles (user_id, role_id) VALUES (:user_id, :role_id)',
            ['user_id' => $targetUserId, 'role_id' => $roleId]
        );
        audit(
            $this->db,
            (int) $user['company_id'],
            (int) $user['id'],
            'create',
            'user_role',
            $targetUserId,
            null,
            ['role_id' => $roleId]
        );
        json_response(['status' => 'ok']);
    }

    public function mePermissions(array $req): void
    {
        $user = $this->user();
        if (!$user) return;

        // Get all permissions for this user
        $perms = $this->db->fetchAll(
            'SELECT DISTINCT rp.permission_key
             FROM user_roles ur
             JOIN role_permissions rp ON rp.role_id = ur.role_id
             WHERE ur.user_id = :user_id',
            ['user_id' => $user['id']]
        );

        $permissionKeys = array_column($perms, 'permission_key');
        json_response(['permissions' => $permissionKeys]);
    }
}
    {
        $user = $this->user();
        if (!$user) return;
        if (!$this->enforceCompany($user, (int) $user['company_id'])) return;

        $rows = $this->db->fetchAll(
            'SELECT DISTINCT rp.permission_key
             FROM user_roles ur
             JOIN role_permissions rp ON rp.role_id = ur.role_id
             WHERE ur.user_id = :uid',
            ['uid' => $user['id']]
        );
        $perms = array_column($rows, 'permission_key');
        json_response(['data' => $perms]);
    }
}


