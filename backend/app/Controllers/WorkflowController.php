<?php
declare(strict_types=1);

namespace App\Controllers;

class WorkflowController extends BaseController
{
    public function rulesIndex(array $req): void
    {
        $user = $this->user();
        if (!$user) return;
        if (!$this->enforceCompany($user, (int) $user['company_id'])) return;
        if (!$this->requirePermission((int) $user['id'], 'workflow.manage')) return;

        $rules = $this->db->fetchAll(
            'SELECT id, name, trigger_key, active, priority FROM rules WHERE company_id = :cid ORDER BY priority ASC',
            ['cid' => $user['company_id']]
        );
        json_response(['data' => $rules]);
    }

    public function rulesStore(array $req): void
    {
        $user = $this->user();
        if (!$user) return;
        if (!$this->enforceCompany($user, (int) $user['company_id'])) return;
        if (!$this->requirePermission((int) $user['id'], 'workflow.manage')) return;

        $body = $req['body'] ?? [];
        $id = $this->db->insert(
            'INSERT INTO rules (company_id, name, trigger_key, conditions, actions, priority, active) 
             VALUES (:cid, :name, :trigger_key, :conditions, :actions, :priority, :active)',
            [
                'cid' => $user['company_id'],
                'name' => $body['name'] ?? 'Rule',
                'trigger_key' => $body['trigger_key'] ?? 'custom.event',
                'conditions' => json_encode($body['conditions'] ?? []),
                'actions' => json_encode($body['actions'] ?? []),
                'priority' => $body['priority'] ?? 100,
                'active' => !empty($body['active']) ? 1 : 0,
            ]
        );
        audit(
            $this->db,
            (int) $user['company_id'],
            (int) $user['id'],
            'create',
            'rule',
            $id,
            null,
            [
                'name' => $body['name'] ?? 'Rule',
                'trigger_key' => $body['trigger_key'] ?? 'custom.event',
                'priority' => $body['priority'] ?? 100,
                'active' => !empty($body['active']) ? 1 : 0,
            ]
        );
        json_response(['id' => $id], 201);
    }
}


