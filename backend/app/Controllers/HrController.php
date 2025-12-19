<?php
declare(strict_types=1);

namespace App\Controllers;

class HrController extends BaseController
{
    public function employeesIndex(array $req): void
    {
        $user = $this->user();
        if (!$user) {
            return;
        }
        if (!$this->enforceCompany($user, (int) $user['company_id'])) {
            return;
        }
        if (!$this->requirePermission((int) $user['id'], 'hrms.employees.read')) {
            return;
        }
        $employees = $this->db->fetchAll(
            'SELECT id, first_name, last_name, email, job_title, department, status FROM employees WHERE company_id = :cid ORDER BY id DESC LIMIT 200',
            ['cid' => $user['company_id']]
        );
        json_response(['data' => $employees]);
    }

    public function employeesStore(array $req): void
    {
        $user = $this->user();
        if (!$user) {
            return;
        }
        if (!$this->enforceCompany($user, (int) $user['company_id'])) {
            return;
        }
        if (!$this->requirePermission((int) $user['id'], 'hrms.employees.write')) {
            return;
        }
        $body = $req['body'] ?? [];
        $id = $this->db->insert(
            'INSERT INTO employees (company_id, first_name, last_name, email, job_title, department, status, hire_date) 
             VALUES (:cid, :first, :last, :email, :job, :dept, :status, :hire_date)',
            [
                'cid' => $user['company_id'],
                'first' => $body['first_name'] ?? '',
                'last' => $body['last_name'] ?? '',
                'email' => $body['email'] ?? '',
                'job' => $body['job_title'] ?? '',
                'dept' => $body['department'] ?? '',
                'status' => $body['status'] ?? 'active',
                'hire_date' => $body['hire_date'] ?? null,
            ]
        );
        audit(
            $this->db,
            (int) $user['company_id'],
            (int) $user['id'],
            'create',
            'employee',
            $id,
            null,
            [
                'first_name' => $body['first_name'] ?? '',
                'last_name' => $body['last_name'] ?? '',
                'email' => $body['email'] ?? '',
                'job_title' => $body['job_title'] ?? '',
                'department' => $body['department'] ?? '',
                'status' => $body['status'] ?? 'active',
                'hire_date' => $body['hire_date'] ?? null,
            ]
        );
        json_response(['id' => $id], 201);
    }

    public function attendanceIndex(array $req): void
    {
        $user = $this->user();
        if (!$user) {
            return;
        }
        if (!$this->enforceCompany($user, (int) $user['company_id'])) {
            return;
        }
        if (!$this->requirePermission((int) $user['id'], 'hrms.attendance.write')) {
            return;
        }
        // JOIN with employees table to get employee name
        $rows = $this->db->fetchAll(
            'SELECT a.id, a.employee_id, a.date, a.check_in_at, a.check_out_at, a.method, a.notes,
                    CONCAT(e.first_name, " ", e.last_name) as employee_name
             FROM attendance a
             LEFT JOIN employees e ON e.id = a.employee_id AND e.company_id = a.company_id
             WHERE a.company_id = :cid 
             ORDER BY a.date DESC, a.id DESC 
             LIMIT 200',
            ['cid' => $user['company_id']]
        );
        json_response(['data' => $rows]);
    }

    public function attendanceStore(array $req): void
    {
        $user = $this->user();
        if (!$user) {
            return;
        }
        if (!$this->enforceCompany($user, (int) $user['company_id'])) {
            return;
        }
        if (!$this->requirePermission((int) $user['id'], 'hrms.attendance.write')) {
            return;
        }
        $body = $req['body'] ?? [];
        $id = $this->db->insert(
            'INSERT INTO attendance (company_id, employee_id, date, check_in_at, check_out_at, method, notes)
             VALUES (:cid, :emp, :date, :check_in, :check_out, :method, :notes)',
            [
                'cid' => $user['company_id'],
                'emp' => $body['employee_id'] ?? null,
                'date' => $body['date'] ?? date('Y-m-d'),
                'check_in' => $body['check_in_at'] ?? null,
                'check_out' => $body['check_out_at'] ?? null,
                'method' => $body['method'] ?? null,
                'notes' => $body['notes'] ?? null,
            ]
        );
        audit(
            $this->db,
            (int) $user['company_id'],
            (int) $user['id'],
            'create',
            'attendance',
            $id,
            null,
            [
                'employee_id' => $body['employee_id'] ?? null,
                'date' => $body['date'] ?? date('Y-m-d'),
                'check_in_at' => $body['check_in_at'] ?? null,
                'check_out_at' => $body['check_out_at'] ?? null,
                'method' => $body['method'] ?? null,
                'notes' => $body['notes'] ?? null,
            ]
        );
        json_response(['id' => $id], 201);
    }

    public function leavesIndex(array $req): void
    {
        $user = $this->user();
        if (!$user) {
            return;
        }
        if (!$this->enforceCompany($user, (int) $user['company_id'])) {
            return;
        }
        if (!$this->requirePermission((int) $user['id'], 'hrms.leaves.manage')) {
            return;
        }
        $rows = $this->db->fetchAll(
            'SELECT id, employee_id, type, start_date, end_date, days, status FROM leaves WHERE company_id = :cid ORDER BY start_date DESC, id DESC LIMIT 200',
            ['cid' => $user['company_id']]
        );
        json_response(['data' => $rows]);
    }

    public function leavesStore(array $req): void
    {
        $user = $this->user();
        if (!$user) {
            return;
        }
        if (!$this->enforceCompany($user, (int) $user['company_id'])) {
            return;
        }
        if (!$this->requirePermission((int) $user['id'], 'hrms.leaves.manage')) {
            return;
        }
        $body = $req['body'] ?? [];
        $id = $this->db->insert(
            'INSERT INTO leaves (company_id, employee_id, type, start_date, end_date, days, status)
             VALUES (:cid, :emp, :type, :start_date, :end_date, :days, :status)',
            [
                'cid' => $user['company_id'],
                'emp' => $body['employee_id'] ?? null,
                'type' => $body['type'] ?? 'annual',
                'start_date' => $body['start_date'] ?? null,
                'end_date' => $body['end_date'] ?? null,
                'days' => $body['days'] ?? null,
                'status' => $body['status'] ?? 'pending',
            ]
        );
        audit(
            $this->db,
            (int) $user['company_id'],
            (int) $user['id'],
            'create',
            'leave',
            $id,
            null,
            [
                'employee_id' => $body['employee_id'] ?? null,
                'type' => $body['type'] ?? 'annual',
                'start_date' => $body['start_date'] ?? null,
                'end_date' => $body['end_date'] ?? null,
                'days' => $body['days'] ?? null,
                'status' => $body['status'] ?? 'pending',
            ]
        );
        json_response(['id' => $id], 201);
    }

    public function orgChart(array $req): void
    {
        $user = $this->user();
        if (!$user) {
            return;
        }
        if (!$this->enforceCompany($user, (int) $user['company_id'])) {
            return;
        }
        if (!$this->requirePermission((int) $user['id'], 'hrms.employees.read')) {
            return;
        }
        $rows = $this->db->fetchAll(
            'SELECT id, first_name, last_name, job_title, department, manager_id FROM employees WHERE company_id = :cid',
            ['cid' => $user['company_id']]
        );
        $byId = [];
        foreach ($rows as &$row) {
            $row['reports'] = [];
            $byId[(int) $row['id']] = &$row;
        }
        $roots = [];
        foreach ($rows as &$row) {
            $mgr = $row['manager_id'] ?? null;
            if ($mgr && isset($byId[(int) $mgr])) {
                $byId[(int) $mgr]['reports'][] = &$row;
            } else {
                $roots[] = &$row;
            }
        }
        unset($row);
        json_response(['data' => array_values($roots)]);
    }
}


