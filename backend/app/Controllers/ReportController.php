<?php
declare(strict_types=1);

namespace App\Controllers;

class ReportController extends BaseController
{
    public function summary(array $req): void
    {
        $user = $this->user();
        if (!$user) return;
        if (!$this->enforceCompany($user, (int) $user['company_id'])) return;
        if (!$this->requirePermission((int) $user['id'], 'reports.view')) return;

        $cid = (int) $user['company_id'];
        $summary = [
            'employees' => (int) ($this->db->fetchOne('SELECT COUNT(*) c FROM employees WHERE company_id = :cid', ['cid' => $cid])['c'] ?? 0),
            'jobs' => (int) ($this->db->fetchOne('SELECT COUNT(*) c FROM job_openings WHERE company_id = :cid', ['cid' => $cid])['c'] ?? 0),
            'candidates' => (int) ($this->db->fetchOne('SELECT COUNT(*) c FROM candidates WHERE company_id = :cid', ['cid' => $cid])['c'] ?? 0),
            'projects' => (int) ($this->db->fetchOne('SELECT COUNT(*) c FROM projects WHERE company_id = :cid', ['cid' => $cid])['c'] ?? 0),
            'invoices_due' => (float) ($this->db->fetchOne('SELECT SUM(amount) total FROM invoices WHERE company_id = :cid AND status IN ("sent","overdue")', ['cid' => $cid])['total'] ?? 0),
            'timesheet_hours' => (float) ($this->db->fetchOne('SELECT SUM(hours) total FROM timesheets WHERE company_id = :cid AND date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)', ['cid' => $cid])['total'] ?? 0),
        ];
        json_response(['data' => $summary]);
    }
}


