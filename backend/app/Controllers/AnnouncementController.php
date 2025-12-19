<?php
declare(strict_types=1);

namespace App\Controllers;

class AnnouncementController extends BaseController
{
    public function index(array $req): void
    {
        $user = $this->user();
        if (!$user) return;
        if (!$this->enforceCompany($user, (int) $user['company_id'])) return;
        if (!$this->requirePermission((int) $user['id'], 'hrms.announcements.manage')) return;

        $rows = $this->db->fetchAll(
            'SELECT id, title, audience, start_date, end_date, created_at FROM announcements 
             WHERE company_id = :cid 
             AND (start_date IS NULL OR start_date <= CURDATE())
             AND (end_date IS NULL OR end_date >= CURDATE())
             ORDER BY start_date DESC, id DESC
             LIMIT 200',
            ['cid' => $user['company_id']]
        );
        json_response(['data' => $rows]);
    }

    public function store(array $req): void
    {
        $user = $this->user();
        if (!$user) return;
        if (!$this->enforceCompany($user, (int) $user['company_id'])) return;
        if (!$this->requirePermission((int) $user['id'], 'hrms.announcements.manage')) return;

        $body = $req['body'] ?? [];
        $id = $this->db->insert(
            'INSERT INTO announcements (company_id, title, body, audience, start_date, end_date, created_by) 
             VALUES (:cid, :title, :body, :audience, :start_date, :end_date, :created_by)',
            [
                'cid' => $user['company_id'],
                'title' => $body['title'] ?? 'Announcement',
                'body' => $body['body'] ?? '',
                'audience' => $body['audience'] ?? 'all',
                'start_date' => $body['start_date'] ?? date('Y-m-d'),
                'end_date' => $body['end_date'] ?? null,
                'created_by' => $user['id'],
            ]
        );
        audit(
            $this->db,
            (int) $user['company_id'],
            (int) $user['id'],
            'create',
            'announcement',
            $id,
            null,
            [
                'title' => $body['title'] ?? 'Announcement',
                'audience' => $body['audience'] ?? 'all',
                'start_date' => $body['start_date'] ?? date('Y-m-d'),
                'end_date' => $body['end_date'] ?? null,
            ]
        );
        json_response(['id' => $id], 201);
    }
}


