<?php
declare(strict_types=1);

namespace App\Controllers;

class PayrollController extends BaseController
{
    public function runsIndex(array $req): void
    {
        $user = $this->user();
        if (!$user) return;
        if (!$this->enforceCompany($user, (int) $user['company_id'])) return;
        if (!$this->requirePermission((int) $user['id'], 'payroll.manage')) return;

        $rows = $this->db->fetchAll(
            'SELECT id, period_start, period_end, status, processed_at FROM payroll_runs WHERE company_id = :cid ORDER BY id DESC LIMIT 100',
            ['cid' => $user['company_id']]
        );
        json_response(['data' => $rows]);
    }

    public function runsStore(array $req): void
    {
        $user = $this->user();
        if (!$user) return;
        if (!$this->enforceCompany($user, (int) $user['company_id'])) return;
        if (!$this->requirePermission((int) $user['id'], 'payroll.manage')) return;

        $body = $req['body'] ?? [];
        $id = $this->db->insert(
            'INSERT INTO payroll_runs (company_id, period_start, period_end, status) VALUES (:cid, :start, :end, :status)',
            [
                'cid' => $user['company_id'],
                'start' => $body['period_start'] ?? null,
                'end' => $body['period_end'] ?? null,
                'status' => $body['status'] ?? 'draft',
            ]
        );
        audit(
            $this->db,
            (int) $user['company_id'],
            (int) $user['id'],
            'create',
            'payroll_run',
            $id,
            null,
            [
                'period_start' => $body['period_start'] ?? null,
                'period_end' => $body['period_end'] ?? null,
                'status' => $body['status'] ?? 'draft',
            ]
        );
        json_response(['id' => $id], 201);
    }

    public function itemsIndex(array $req): void
    {
        $user = $this->user();
        if (!$user) return;
        if (!$this->enforceCompany($user, (int) $user['company_id'])) return;
        if (!$this->requirePermission((int) $user['id'], 'payroll.manage')) return;

        // JOIN with employees to get employee name
        $rows = $this->db->fetchAll(
            'SELECT pi.id, pi.payroll_run_id, pi.employee_id, pi.earnings, pi.deductions, pi.net_amount,
                    CONCAT(e.first_name, " ", e.last_name) as employee_name
             FROM payroll_items pi
             LEFT JOIN employees e ON e.id = pi.employee_id AND e.company_id = pi.company_id
             WHERE pi.company_id = :cid 
             ORDER BY pi.id DESC 
             LIMIT 200',
            ['cid' => $user['company_id']]
        );
        json_response(['data' => $rows]);
    }

    public function itemsStore(array $req): void
    {
        $user = $this->user();
        if (!$user) return;
        if (!$this->enforceCompany($user, (int) $user['company_id'])) return;
        if (!$this->requirePermission((int) $user['id'], 'payroll.manage')) return;

        $body = $req['body'] ?? [];
        $id = $this->db->insert(
            'INSERT INTO payroll_items (company_id, payroll_run_id, employee_id, earnings, deductions, net_amount) 
             VALUES (:cid, :run_id, :emp_id, :earnings, :deductions, :net)',
            [
                'cid' => $user['company_id'],
                'run_id' => $body['payroll_run_id'] ?? null,
                'emp_id' => $body['employee_id'] ?? null,
                'earnings' => json_encode($body['earnings'] ?? []),
                'deductions' => json_encode($body['deductions'] ?? []),
                'net' => $body['net_amount'] ?? 0,
            ]
        );
        audit(
            $this->db,
            (int) $user['company_id'],
            (int) $user['id'],
            'create',
            'payroll_item',
            $id,
            null,
            [
                'payroll_run_id' => $body['payroll_run_id'] ?? null,
                'employee_id' => $body['employee_id'] ?? null,
                'net_amount' => $body['net_amount'] ?? 0,
            ]
        );
        json_response(['id' => $id], 201);
    }
}


