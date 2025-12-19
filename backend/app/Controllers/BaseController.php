<?php
declare(strict_types=1);

namespace App\Controllers;

use Lib\Auth;
use Lib\Db;
use Lib\Middleware;
use Lib\Rbac;

abstract class BaseController
{
    protected Db $db;
    protected Auth $auth;
    protected Rbac $rbac;

    public function __construct(Db $db, Auth $auth, Rbac $rbac)
    {
        $this->db = $db;
        $this->auth = $auth;
        $this->rbac = $rbac;
    }

    protected function user(): ?array
    {
        return Middleware::requireAuth($this->auth, $this->db);
    }

    protected function enforceCompany(array $user, int $companyId): bool
    {
        return Middleware::enforceCompany($user, $companyId);
    }

    protected function requirePermission(int $userId, string $perm): bool
    {
        return Middleware::requirePermission($this->rbac, $userId, $perm);
    }

    protected function modulesEnabled(int $companyId, string $module): bool
    {
        $row = $this->db->fetchOne('SELECT modules_enabled FROM companies WHERE id = :id', ['id' => $companyId]);
        $modules = $row && !empty($row['modules_enabled']) ? json_decode($row['modules_enabled'], true) : [];
        if (!in_array($module, $modules ?? [], true)) {
            json_response(['error' => 'Module disabled'], 403);
            return false;
        }
        return true;
    }
}


