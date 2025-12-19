<?php
declare(strict_types=1);

namespace App\Controllers;

class RecruitmentController extends BaseController
{
    public function jobsIndex(array $req): void
    {
        $user = $this->user();
        if (!$user) return;
        if (!$this->enforceCompany($user, (int) $user['company_id'])) return;
        if (!$this->requirePermission((int) $user['id'], 'recruitment.jobs.manage')) return;
        if (!$this->modulesEnabled((int) $user['company_id'], 'recruitment')) return;

        // JOIN with clients to get client name
        $jobs = $this->db->fetchAll(
            'SELECT j.id, j.title, j.status, j.client_id, j.location, j.description,
                    c.name as client_name
             FROM job_openings j
             LEFT JOIN clients c ON c.id = j.client_id AND c.company_id = j.company_id
             WHERE j.company_id = :cid 
             ORDER BY j.id DESC
             LIMIT 200',
            ['cid' => $user['company_id']]
        );
        json_response(['data' => $jobs]);
    }

    public function jobsStore(array $req): void
    {
        $user = $this->user();
        if (!$user) return;
        if (!$this->enforceCompany($user, (int) $user['company_id'])) return;
        if (!$this->requirePermission((int) $user['id'], 'recruitment.jobs.manage')) return;
        if (!$this->modulesEnabled((int) $user['company_id'], 'recruitment')) return;

        $body = $req['body'] ?? [];
        $id = $this->db->insert(
            'INSERT INTO job_openings (company_id, client_id, title, location, status) VALUES (:cid, :client_id, :title, :location, "open")',
            [
                'cid' => $user['company_id'],
                'client_id' => $body['client_id'] ?? null,
                'title' => $body['title'] ?? '',
                'location' => $body['location'] ?? '',
            ]
        );
        audit(
            $this->db,
            (int) $user['company_id'],
            (int) $user['id'],
            'create',
            'job_opening',
            $id,
            null,
            [
                'client_id' => $body['client_id'] ?? null,
                'title' => $body['title'] ?? '',
                'location' => $body['location'] ?? '',
            ]
        );
        json_response(['id' => $id], 201);
    }

    public function candidatesIndex(array $req): void
    {
        $user = $this->user();
        if (!$user) return;
        if (!$this->enforceCompany($user, (int) $user['company_id'])) return;
        if (!$this->requirePermission((int) $user['id'], 'recruitment.jobs.manage')) return;
        if (!$this->modulesEnabled((int) $user['company_id'], 'recruitment')) return;

        $rows = $this->db->fetchAll(
            'SELECT id, name, email, phone, source, status FROM candidates WHERE company_id = :cid ORDER BY id DESC LIMIT 200',
            ['cid' => $user['company_id']]
        );
        json_response(['data' => $rows]);
    }

    public function candidatesStore(array $req): void
    {
        $user = $this->user();
        if (!$user) return;
        if (!$this->enforceCompany($user, (int) $user['company_id'])) return;
        if (!$this->requirePermission((int) $user['id'], 'recruitment.jobs.manage')) return;
        if (!$this->modulesEnabled((int) $user['company_id'], 'recruitment')) return;

        $body = $req['body'] ?? [];
        $id = $this->db->insert(
            'INSERT INTO candidates (company_id, name, email, phone, source, tags) VALUES (:cid, :name, :email, :phone, :source, :tags)',
            [
                'cid' => $user['company_id'],
                'name' => $body['name'] ?? '',
                'email' => $body['email'] ?? '',
                'phone' => $body['phone'] ?? '',
                'source' => $body['source'] ?? '',
                'tags' => json_encode($body['tags'] ?? []),
            ]
        );
        audit(
            $this->db,
            (int) $user['company_id'],
            (int) $user['id'],
            'create',
            'candidate',
            $id,
            null,
            [
                'name' => $body['name'] ?? '',
                'email' => $body['email'] ?? '',
                'phone' => $body['phone'] ?? '',
                'source' => $body['source'] ?? '',
                'tags' => $body['tags'] ?? [],
            ]
        );
        json_response(['id' => $id], 201);
    }

    public function applicationsIndex(array $req): void
    {
        $user = $this->user();
        if (!$user) return;
        if (!$this->enforceCompany($user, (int) $user['company_id'])) return;
        if (!$this->requirePermission((int) $user['id'], 'recruitment.jobs.manage')) return;
        if (!$this->modulesEnabled((int) $user['company_id'], 'recruitment')) return;

        // JOIN with jobs and candidates to get names
        $rows = $this->db->fetchAll(
            'SELECT a.id, a.job_opening_id, a.candidate_id, a.stage, a.status, a.applied_at,
                    j.title as job_title,
                    c.name as candidate_name, c.email as candidate_email
             FROM applications a
             LEFT JOIN job_openings j ON j.id = a.job_opening_id AND j.company_id = a.company_id
             LEFT JOIN candidates c ON c.id = a.candidate_id AND c.company_id = a.company_id
             WHERE a.company_id = :cid 
             ORDER BY a.id DESC 
             LIMIT 200',
            ['cid' => $user['company_id']]
        );
        json_response(['data' => $rows]);
    }

    public function applicationsStore(array $req): void
    {
        $user = $this->user();
        if (!$user) return;
        if (!$this->enforceCompany($user, (int) $user['company_id'])) return;
        if (!$this->requirePermission((int) $user['id'], 'recruitment.jobs.manage')) return;
        if (!$this->modulesEnabled((int) $user['company_id'], 'recruitment')) return;

        $body = $req['body'] ?? [];
        $id = $this->db->insert(
            'INSERT INTO applications (company_id, job_opening_id, candidate_id, stage, status) 
             VALUES (:cid, :job, :candidate, :stage, :status)',
            [
                'cid' => $user['company_id'],
                'job' => $body['job_opening_id'] ?? null,
                'candidate' => $body['candidate_id'] ?? null,
                'stage' => $body['stage'] ?? 'applied',
                'status' => $body['status'] ?? 'active',
            ]
        );
        audit(
            $this->db,
            (int) $user['company_id'],
            (int) $user['id'],
            'create',
            'application',
            $id,
            null,
            [
                'job_opening_id' => $body['job_opening_id'] ?? null,
                'candidate_id' => $body['candidate_id'] ?? null,
                'stage' => $body['stage'] ?? 'applied',
                'status' => $body['status'] ?? 'active',
            ]
        );
        json_response(['id' => $id], 201);
    }

    public function interviewsIndex(array $req): void
    {
        $user = $this->user();
        if (!$user) return;
        if (!$this->enforceCompany($user, (int) $user['company_id'])) return;
        if (!$this->requirePermission((int) $user['id'], 'recruitment.jobs.manage')) return;
        if (!$this->modulesEnabled((int) $user['company_id'], 'recruitment')) return;

        // JOIN with applications, candidates, and jobs to get full details
        $rows = $this->db->fetchAll(
            'SELECT i.id, i.application_id, i.scheduled_at, i.mode, i.outcome, i.feedback,
                    c.name as candidate_name, c.email as candidate_email,
                    j.title as job_title,
                    a.stage as application_stage
             FROM interviews i
             LEFT JOIN applications a ON a.id = i.application_id AND a.company_id = i.company_id
             LEFT JOIN candidates c ON c.id = a.candidate_id AND c.company_id = i.company_id
             LEFT JOIN job_openings j ON j.id = a.job_opening_id AND j.company_id = i.company_id
             WHERE i.company_id = :cid 
             ORDER BY i.scheduled_at DESC, i.id DESC 
             LIMIT 200',
            ['cid' => $user['company_id']]
        );
        json_response(['data' => $rows]);
    }

    public function interviewsStore(array $req): void
    {
        $user = $this->user();
        if (!$user) return;
        if (!$this->enforceCompany($user, (int) $user['company_id'])) return;
        if (!$this->requirePermission((int) $user['id'], 'recruitment.jobs.manage')) return;
        if (!$this->modulesEnabled((int) $user['company_id'], 'recruitment')) return;

        $body = $req['body'] ?? [];
        $id = $this->db->insert(
            'INSERT INTO interviews (company_id, application_id, scheduled_at, mode, outcome) 
             VALUES (:cid, :application, :scheduled_at, :mode, :outcome)',
            [
                'cid' => $user['company_id'],
                'application' => $body['application_id'] ?? null,
                'scheduled_at' => $body['scheduled_at'] ?? null,
                'mode' => $body['mode'] ?? '',
                'outcome' => $body['outcome'] ?? '',
            ]
        );
        audit(
            $this->db,
            (int) $user['company_id'],
            (int) $user['id'],
            'create',
            'interview',
            $id,
            null,
            [
                'application_id' => $body['application_id'] ?? null,
                'scheduled_at' => $body['scheduled_at'] ?? null,
                'mode' => $body['mode'] ?? '',
                'outcome' => $body['outcome'] ?? '',
            ]
        );
        json_response(['id' => $id], 201);
    }

    public function offersIndex(array $req): void
    {
        $user = $this->user();
        if (!$user) return;
        if (!$this->enforceCompany($user, (int) $user['company_id'])) return;
        if (!$this->requirePermission((int) $user['id'], 'recruitment.jobs.manage')) return;
        if (!$this->modulesEnabled((int) $user['company_id'], 'recruitment')) return;

        // JOIN with applications, candidates, and jobs to get full details
        $rows = $this->db->fetchAll(
            'SELECT o.id, o.application_id, o.amount, o.currency, o.start_date, o.status,
                    c.name as candidate_name, c.email as candidate_email,
                    j.title as job_title
             FROM offers o
             LEFT JOIN applications a ON a.id = o.application_id AND a.company_id = o.company_id
             LEFT JOIN candidates c ON c.id = a.candidate_id AND c.company_id = o.company_id
             LEFT JOIN job_openings j ON j.id = a.job_opening_id AND j.company_id = o.company_id
             WHERE o.company_id = :cid 
             ORDER BY o.id DESC 
             LIMIT 200',
            ['cid' => $user['company_id']]
        );
        json_response(['data' => $rows]);
    }

    public function offersStore(array $req): void
    {
        $user = $this->user();
        if (!$user) return;
        if (!$this->enforceCompany($user, (int) $user['company_id'])) return;
        if (!$this->requirePermission((int) $user['id'], 'recruitment.jobs.manage')) return;
        if (!$this->modulesEnabled((int) $user['company_id'], 'recruitment')) return;

        $body = $req['body'] ?? [];
        $id = $this->db->insert(
            'INSERT INTO offers (company_id, application_id, amount, currency, start_date, status) 
             VALUES (:cid, :application, :amount, :currency, :start_date, :status)',
            [
                'cid' => $user['company_id'],
                'application' => $body['application_id'] ?? null,
                'amount' => $body['amount'] ?? null,
                'currency' => $body['currency'] ?? 'USD',
                'start_date' => $body['start_date'] ?? null,
                'status' => $body['status'] ?? 'draft',
            ]
        );
        audit(
            $this->db,
            (int) $user['company_id'],
            (int) $user['id'],
            'create',
            'offer',
            $id,
            null,
            [
                'application_id' => $body['application_id'] ?? null,
                'amount' => $body['amount'] ?? null,
                'currency' => $body['currency'] ?? 'USD',
                'start_date' => $body['start_date'] ?? null,
                'status' => $body['status'] ?? 'draft',
            ]
        );
        json_response(['id' => $id], 201);
    }
}


