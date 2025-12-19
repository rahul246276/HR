<?php
declare(strict_types=1);

namespace App\Controllers;

class ConsultancyController extends BaseController
{
    public function projectsIndex(array $req): void
    {
        $user = $this->user();
        if (!$user) return;
        if (!$this->enforceCompany($user, (int) $user['company_id'])) return;
        if (!$this->requirePermission((int) $user['id'], 'consultancy.projects.manage')) return;
        if (!$this->modulesEnabled((int) $user['company_id'], 'consultancy')) return;

        $projects = $this->db->fetchAll(
            'SELECT id, name, status, model, budget FROM projects WHERE company_id = :cid LIMIT 200',
            ['cid' => $user['company_id']]
        );
        json_response(['data' => $projects]);
    }

    public function projectsStore(array $req): void
    {
        $user = $this->user();
        if (!$user) return;
        if (!$this->enforceCompany($user, (int) $user['company_id'])) return;
        if (!$this->requirePermission((int) $user['id'], 'consultancy.projects.manage')) return;
        if (!$this->modulesEnabled((int) $user['company_id'], 'consultancy')) return;

        $body = $req['body'] ?? [];
        $id = $this->db->insert(
            'INSERT INTO projects (company_id, name, client_name, model, budget, status) VALUES (:cid, :name, :client, :model, :budget, :status)',
            [
                'cid' => $user['company_id'],
                'name' => $body['name'] ?? '',
                'client' => $body['client_name'] ?? '',
                'model' => $body['model'] ?? 'hourly',
                'budget' => $body['budget'] ?? 0,
                'status' => $body['status'] ?? 'draft',
            ]
        );
        audit(
            $this->db,
            (int) $user['company_id'],
            (int) $user['id'],
            'create',
            'project',
            $id,
            null,
            [
                'name' => $body['name'] ?? '',
                'client_name' => $body['client_name'] ?? '',
                'model' => $body['model'] ?? 'hourly',
                'budget' => $body['budget'] ?? 0,
                'status' => $body['status'] ?? 'draft',
            ]
        );
        json_response(['id' => $id], 201);
    }

    public function milestonesIndex(array $req): void
    {
        $user = $this->user();
        if (!$user) return;
        if (!$this->enforceCompany($user, (int) $user['company_id'])) return;
        if (!$this->requirePermission((int) $user['id'], 'consultancy.projects.manage')) return;
        if (!$this->modulesEnabled((int) $user['company_id'], 'consultancy')) return;

        $rows = $this->db->fetchAll(
            'SELECT id, project_id, name, due_date, amount, status FROM milestones WHERE company_id = :cid ORDER BY due_date DESC, id DESC LIMIT 200',
            ['cid' => $user['company_id']]
        );
        json_response(['data' => $rows]);
    }

    public function milestonesStore(array $req): void
    {
        $user = $this->user();
        if (!$user) return;
        if (!$this->enforceCompany($user, (int) $user['company_id'])) return;
        if (!$this->requirePermission((int) $user['id'], 'consultancy.projects.manage')) return;
        if (!$this->modulesEnabled((int) $user['company_id'], 'consultancy')) return;

        $body = $req['body'] ?? [];
        $id = $this->db->insert(
            'INSERT INTO milestones (company_id, project_id, name, due_date, amount, status) 
             VALUES (:cid, :project_id, :name, :due_date, :amount, :status)',
            [
                'cid' => $user['company_id'],
                'project_id' => $body['project_id'] ?? null,
                'name' => $body['name'] ?? '',
                'due_date' => $body['due_date'] ?? null,
                'amount' => $body['amount'] ?? null,
                'status' => $body['status'] ?? '',
            ]
        );
        audit(
            $this->db,
            (int) $user['company_id'],
            (int) $user['id'],
            'create',
            'milestone',
            $id,
            null,
            [
                'project_id' => $body['project_id'] ?? null,
                'name' => $body['name'] ?? '',
                'due_date' => $body['due_date'] ?? null,
                'amount' => $body['amount'] ?? null,
                'status' => $body['status'] ?? '',
            ]
        );
        json_response(['id' => $id], 201);
    }

    public function timesheetsIndex(array $req): void
    {
        $user = $this->user();
        if (!$user) return;
        if (!$this->enforceCompany($user, (int) $user['company_id'])) return;
        if (!$this->requirePermission((int) $user['id'], 'consultancy.projects.manage')) return;
        if (!$this->modulesEnabled((int) $user['company_id'], 'consultancy')) return;

        $rows = $this->db->fetchAll(
            'SELECT id, project_id, user_id, date, hours, status, notes FROM timesheets WHERE company_id = :cid ORDER BY date DESC, id DESC LIMIT 200',
            ['cid' => $user['company_id']]
        );
        json_response(['data' => $rows]);
    }

    public function timesheetsStore(array $req): void
    {
        $user = $this->user();
        if (!$user) return;
        if (!$this->enforceCompany($user, (int) $user['company_id'])) return;
        if (!$this->requirePermission((int) $user['id'], 'consultancy.projects.manage')) return;
        if (!$this->modulesEnabled((int) $user['company_id'], 'consultancy')) return;

        $body = $req['body'] ?? [];
        $id = $this->db->insert(
            'INSERT INTO timesheets (company_id, project_id, user_id, date, hours, notes, status)
             VALUES (:cid, :project_id, :user_id, :date, :hours, :notes, :status)',
            [
                'cid' => $user['company_id'],
                'project_id' => $body['project_id'] ?? null,
                'user_id' => $user['id'],
                'date' => $body['date'] ?? date('Y-m-d'),
                'hours' => $body['hours'] ?? 0,
                'notes' => $body['notes'] ?? '',
                'status' => $body['status'] ?? 'submitted',
            ]
        );
        audit(
            $this->db,
            (int) $user['company_id'],
            (int) $user['id'],
            'create',
            'timesheet',
            $id,
            null,
            [
                'project_id' => $body['project_id'] ?? null,
                'date' => $body['date'] ?? date('Y-m-d'),
                'hours' => $body['hours'] ?? 0,
                'status' => $body['status'] ?? 'submitted',
            ]
        );
        json_response(['id' => $id], 201);
    }

    public function invoicesIndex(array $req): void
    {
        $user = $this->user();
        if (!$user) return;
        if (!$this->enforceCompany($user, (int) $user['company_id'])) return;
        if (!$this->requirePermission((int) $user['id'], 'consultancy.projects.manage')) return;
        if (!$this->modulesEnabled((int) $user['company_id'], 'consultancy')) return;

        $rows = $this->db->fetchAll(
            'SELECT id, number, project_id, amount, status, issue_date, due_date FROM invoices WHERE company_id = :cid ORDER BY issue_date DESC, id DESC LIMIT 200',
            ['cid' => $user['company_id']]
        );
        json_response(['data' => $rows]);
    }

    public function invoicesStore(array $req): void
    {
        $user = $this->user();
        if (!$user) return;
        if (!$this->enforceCompany($user, (int) $user['company_id'])) return;
        if (!$this->requirePermission((int) $user['id'], 'consultancy.projects.manage')) return;
        if (!$this->modulesEnabled((int) $user['company_id'], 'consultancy')) return;

        $body = $req['body'] ?? [];
        $id = $this->db->insert(
            'INSERT INTO invoices (company_id, project_id, placement_id, number, issue_date, due_date, amount, tax, status) 
             VALUES (:cid, :project_id, :placement_id, :number, :issue_date, :due_date, :amount, :tax, :status)',
            [
                'cid' => $user['company_id'],
                'project_id' => $body['project_id'] ?? null,
                'placement_id' => $body['placement_id'] ?? null,
                'number' => $body['number'] ?? uniqid('INV-'),
                'issue_date' => $body['issue_date'] ?? date('Y-m-d'),
                'due_date' => $body['due_date'] ?? null,
                'amount' => $body['amount'] ?? 0,
                'tax' => json_encode($body['tax'] ?? []),
                'status' => $body['status'] ?? 'draft',
            ]
        );
        audit(
            $this->db,
            (int) $user['company_id'],
            (int) $user['id'],
            'create',
            'invoice',
            $id,
            null,
            [
                'project_id' => $body['project_id'] ?? null,
                'placement_id' => $body['placement_id'] ?? null,
                'number' => $body['number'] ?? null,
                'amount' => $body['amount'] ?? 0,
                'status' => $body['status'] ?? 'draft',
            ]
        );
        json_response(['id' => $id], 201);
    }

    public function paymentsIndex(array $req): void
    {
        $user = $this->user();
        if (!$user) return;
        if (!$this->enforceCompany($user, (int) $user['company_id'])) return;
        if (!$this->requirePermission((int) $user['id'], 'consultancy.projects.manage')) return;
        if (!$this->modulesEnabled((int) $user['company_id'], 'consultancy')) return;

        $rows = $this->db->fetchAll(
            'SELECT id, invoice_id, amount, method, paid_at, status FROM payments WHERE company_id = :cid ORDER BY paid_at DESC, id DESC LIMIT 200',
            ['cid' => $user['company_id']]
        );
        json_response(['data' => $rows]);
    }

    public function paymentsStore(array $req): void
    {
        $user = $this->user();
        if (!$user) return;
        if (!$this->enforceCompany($user, (int) $user['company_id'])) return;
        if (!$this->requirePermission((int) $user['id'], 'consultancy.projects.manage')) return;
        if (!$this->modulesEnabled((int) $user['company_id'], 'consultancy')) return;

        $body = $req['body'] ?? [];
        $id = $this->db->insert(
            'INSERT INTO payments (company_id, invoice_id, amount, method, paid_at, reference, status) 
             VALUES (:cid, :invoice_id, :amount, :method, :paid_at, :reference, :status)',
            [
                'cid' => $user['company_id'],
                'invoice_id' => $body['invoice_id'] ?? null,
                'amount' => $body['amount'] ?? 0,
                'method' => $body['method'] ?? '',
                'paid_at' => $body['paid_at'] ?? null,
                'reference' => $body['reference'] ?? '',
                'status' => $body['status'] ?? 'recorded',
            ]
        );
        audit(
            $this->db,
            (int) $user['company_id'],
            (int) $user['id'],
            'create',
            'payment',
            $id,
            null,
            [
                'invoice_id' => $body['invoice_id'] ?? null,
                'amount' => $body['amount'] ?? 0,
                'method' => $body['method'] ?? '',
                'status' => $body['status'] ?? 'recorded',
            ]
        );
        json_response(['id' => $id], 201);
    }
}


