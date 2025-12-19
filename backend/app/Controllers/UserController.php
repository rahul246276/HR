<?php
declare(strict_types=1);

namespace App\Controllers;

use Lib\Validator;

/**
 * User Management Controller
 * Handles user CRUD operations
 */
class UserController extends BaseController
{
    /**
     * Get all users in company
     */
    public function index(array $req): void
    {
        $user = $this->user();
        if (!$user) return;
        if (!$this->enforceCompany($user, (int) $user['company_id'])) return;
        if (!$this->requirePermission((int) $user['id'], 'rbac.assignments.manage')) return;

        $users = $this->db->fetchAll(
            'SELECT id, email, status, last_login_at, created_at 
             FROM users 
             WHERE company_id = :cid 
             ORDER BY id DESC 
             LIMIT 200',
            ['cid' => $user['company_id']]
        );

        json_response(['data' => $users]);
    }

    /**
     * Create new user with password hashing
     */
    public function store(array $req): void
    {
        $user = $this->user();
        if (!$user) return;
        if (!$this->enforceCompany($user, (int) $user['company_id'])) return;
        if (!$this->requirePermission((int) $user['id'], 'rbac.assignments.manage')) return;

        $body = $req['body'] ?? [];

        // Validation
        $validator = Validator::make($body);
        $validator->required('email', 'Email is required')
                  ->email('email', 'Invalid email format')
                  ->required('password', 'Password is required')
                  ->min('password', 6, 'Password must be at least 6 characters');

        if ($validator->fails()) {
            json_response([
                'error' => 'Validation failed',
                'errors' => $validator->errors(),
                'first_error' => $validator->firstError()
            ], 422);
            return;
        }

        // Check for duplicate email in company
        $existing = $this->db->fetchOne(
            'SELECT id FROM users WHERE company_id = :cid AND email = :email',
            ['cid' => $user['company_id'], 'email' => $body['email']]
        );

        if ($existing) {
            json_response([
                'error' => 'Validation failed',
                'errors' => ['email' => ['Email already exists in your company']]
            ], 422);
            return;
        }

        // Hash password properly
        $passwordHash = password_hash($body['password'], PASSWORD_BCRYPT);

        // Insert user
        $userId = $this->db->insert(
            'INSERT INTO users (company_id, email, password_hash, status) 
             VALUES (:cid, :email, :password_hash, :status)',
            [
                'cid' => $user['company_id'],
                'email' => strtolower(trim($body['email'])),
                'password_hash' => $passwordHash,
                'status' => $body['status'] ?? 'active'
            ]
        );

        // Assign roles if provided
        $roleIds = $body['role_ids'] ?? [];
        if (is_array($roleIds) && !empty($roleIds)) {
            foreach ($roleIds as $roleId) {
                // Verify role belongs to same company
                $role = $this->db->fetchOne(
                    'SELECT id FROM roles WHERE id = :role_id AND company_id = :cid',
                    ['role_id' => (int)$roleId, 'cid' => $user['company_id']]
                );
                if ($role) {
                    $this->db->execute(
                        'INSERT IGNORE INTO user_roles (user_id, role_id) VALUES (:user_id, :role_id)',
                        ['user_id' => $userId, 'role_id' => (int)$roleId]
                    );
                }
            }
        }

        // Audit log
        audit(
            $this->db,
            (int) $user['company_id'],
            (int) $user['id'],
            'create',
            'user',
            $userId,
            null,
            [
                'email' => $body['email'],
                'status' => $body['status'] ?? 'active',
                'role_ids' => $roleIds
            ]
        );

        json_response([
            'id' => $userId,
            'message' => 'User created successfully',
            'success' => true
        ], 201);
    }

    /**
     * Update user
     */
    public function update(array $req): void
    {
        $user = $this->user();
        if (!$user) return;
        if (!$this->enforceCompany($user, (int) $user['company_id'])) return;
        if (!$this->requirePermission((int) $user['id'], 'rbac.assignments.manage')) return;

        $userId = (int)($req['params']['id'] ?? 0);
        if (!$userId) {
            json_response(['error' => 'Invalid user ID'], 400);
            return;
        }

        // Check user exists in same company
        $targetUser = $this->db->fetchOne(
            'SELECT id, company_id FROM users WHERE id = :id AND company_id = :cid',
            ['id' => $userId, 'cid' => $user['company_id']]
        );

        if (!$targetUser) {
            json_response(['error' => 'User not found'], 404);
            return;
        }

        $body = $req['body'] ?? [];
        $updates = [];
        $bindings = ['id' => $userId, 'cid' => $user['company_id']];

        // Update email if provided
        if (isset($body['email'])) {
            $validator = Validator::make($body);
            $validator->email('email', 'Invalid email format');

            if ($validator->fails()) {
                json_response([
                    'error' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
                return;
            }

            // Check duplicate (excluding current user)
            $existing = $this->db->fetchOne(
                'SELECT id FROM users WHERE company_id = :cid AND email = :email AND id != :id',
                ['cid' => $user['company_id'], 'email' => $body['email'], 'id' => $userId]
            );

            if ($existing) {
                json_response([
                    'error' => 'Validation failed',
                    'errors' => ['email' => ['Email already exists']]
                ], 422);
                return;
            }

            $updates[] = 'email = :email';
            $bindings['email'] = strtolower(trim($body['email']));
        }

        // Update password if provided
        if (isset($body['password']) && !empty($body['password'])) {
            $validator = Validator::make($body);
            $validator->min('password', 6, 'Password must be at least 6 characters');

            if ($validator->fails()) {
                json_response([
                    'error' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
                return;
            }

            $updates[] = 'password_hash = :password_hash';
            $bindings['password_hash'] = password_hash($body['password'], PASSWORD_BCRYPT);
        }

        // Update status if provided
        if (isset($body['status'])) {
            if (!in_array($body['status'], ['active', 'inactive'])) {
                json_response(['error' => 'Invalid status'], 400);
                return;
            }
            $updates[] = 'status = :status';
            $bindings['status'] = $body['status'];
        }

        if (empty($updates)) {
            json_response(['error' => 'No valid fields to update'], 400);
            return;
        }

        $updates[] = 'updated_at = NOW()';

        // Execute update
        $this->db->execute(
            'UPDATE users SET ' . implode(', ', $updates) . ' 
             WHERE id = :id AND company_id = :cid',
            $bindings
        );

        // Audit log
        audit(
            $this->db,
            (int) $user['company_id'],
            (int) $user['id'],
            'update',
            'user',
            $userId,
            null,
            $body
        );

        json_response([
            'success' => true,
            'message' => 'User updated successfully'
        ]);
    }

    /**
     * Delete/deactivate user
     */
    public function destroy(array $req): void
    {
        $user = $this->user();
        if (!$user) return;
        if (!$this->enforceCompany($user, (int) $user['company_id'])) return;
        if (!$this->requirePermission((int) $user['id'], 'rbac.assignments.manage')) return;

        $userId = (int)($req['params']['id'] ?? 0);
        if (!$userId) {
            json_response(['error' => 'Invalid user ID'], 400);
            return;
        }

        // Can't delete yourself
        if ($userId === (int)$user['id']) {
            json_response(['error' => 'Cannot delete your own account'], 400);
            return;
        }

        // Check user exists in same company
        $targetUser = $this->db->fetchOne(
            'SELECT id, company_id FROM users WHERE id = :id AND company_id = :cid',
            ['id' => $userId, 'cid' => $user['company_id']]
        );

        if (!$targetUser) {
            json_response(['error' => 'User not found'], 404);
            return;
        }

        // Soft delete (set to inactive)
        $this->db->execute(
            'UPDATE users SET status = "inactive", updated_at = NOW() 
             WHERE id = :id AND company_id = :cid',
            ['id' => $userId, 'cid' => $user['company_id']]
        );

        // Audit log
        audit(
            $this->db,
            (int) $user['company_id'],
            (int) $user['id'],
            'delete',
            'user',
            $userId,
            $targetUser,
            null
        );

        json_response([
            'success' => true,
            'message' => 'User deleted successfully'
        ]);
    }
}

