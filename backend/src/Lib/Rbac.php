<?php
declare(strict_types=1);

namespace Lib;

class Rbac
{
    private Db $db;

    public function __construct(Db $db)
    {
        $this->db = $db;
    }

    public function userHasPermission(int $userId, string $permissionKey): bool
    {
        $row = $this->db->fetchOne(
            'SELECT 1
             FROM user_roles ur
             JOIN role_permissions rp ON rp.role_id = ur.role_id
             JOIN roles r ON r.id = ur.role_id
             JOIN users u ON u.id = ur.user_id
             WHERE ur.user_id = :user_id
               AND rp.permission_key = :perm
               AND r.company_id = u.company_id
               AND u.status = "active"
             LIMIT 1',
            [
                'user_id' => $userId,
                'perm' => $permissionKey,
            ]
        );
        return (bool) $row;
    }
}

