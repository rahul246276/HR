<?php
declare(strict_types=1);

namespace Lib;

class Middleware
{
    public static function requireAuth(Auth $auth, Db $db): ?array
    {
        $header = get_header('Authorization');
        if (!$header || stripos($header, 'Bearer ') !== 0) {
            json_response(['error' => 'Unauthorized'], 401);
            return null;
        }
        $token = trim(substr($header, 7));
        $payload = $auth->validateAccessToken($token);
        if (!$payload) {
            json_response(['error' => 'Unauthorized'], 401);
            return null;
        }
        $user = $db->fetchOne(
            'SELECT id, email, company_id, status FROM users WHERE id = :id',
            ['id' => $payload['sub']]
        );
        if (!$user || $user['status'] !== 'active') {
            json_response(['error' => 'Unauthorized'], 401);
            return null;
        }
        return $user;
    }

    public static function enforceCompany(array $user, int $companyId): bool
    {
        if ((int) $user['company_id'] !== $companyId) {
            json_response(['error' => 'Tenant mismatch'], 403);
            return false;
        }
        return true;
    }

    public static function requirePermission(Rbac $rbac, int $userId, string $permission): bool
    {
        if (!$rbac->userHasPermission($userId, $permission)) {
            json_response(['error' => 'Forbidden'], 403);
            return false;
        }
        return true;
    }
}

