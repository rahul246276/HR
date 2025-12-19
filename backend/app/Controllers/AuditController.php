<?php
declare(strict_types=1);

namespace App\Controllers;

class AuditController extends BaseController
{
    public function index(array $req): void
    {
        $user = $this->user();
        if (!$user) return;
        if (!$this->enforceCompany($user, (int) $user['company_id'])) return;

        $rows = $this->db->fetchAll(
            'SELECT id, action, entity, entity_id, user_id, ip, created_at FROM audits WHERE company_id = :cid ORDER BY id DESC LIMIT 200',
            ['cid' => $user['company_id']]
        );
        json_response(['data' => $rows]);
    }
}


