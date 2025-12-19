<?php
declare(strict_types=1);

namespace App\Controllers;

class CompanyController extends BaseController
{
    public function store(array $req): void
    {
        $user = $this->user();
        if (!$user) {
            return;
        }
        if (!$this->requirePermission((int) $user['id'], 'platform.companies.create')) {
            return;
        }
        $body = $req['body'] ?? [];
        $id = $this->db->insert(
            'INSERT INTO companies (name, business_type, modules_enabled, status) VALUES (:name, :type, :modules, "active")',
            [
                'name' => $body['name'] ?? 'New Company',
                'type' => $body['business_type'] ?? 'mixed',
                'modules' => json_encode($body['modules_enabled'] ?? ['hrms']),
            ]
        );
        audit(
            $this->db,
            (int) $user['company_id'],
            (int) $user['id'],
            'create',
            'company',
            $id,
            null,
            [
                'name' => $body['name'] ?? 'New Company',
                'business_type' => $body['business_type'] ?? 'mixed',
                'modules_enabled' => $body['modules_enabled'] ?? ['hrms'],
            ]
        );
        json_response(['id' => $id], 201);
    }
}


