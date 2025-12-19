<?php
declare(strict_types=1);

use Lib\Db;

function read_json_body(): array
{
    $raw = file_get_contents('php://input');
    if (!$raw) {
        return [];
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function json_response($data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
}

function get_header(string $key): ?string
{
    $headers = getallheaders();
    foreach ($headers as $name => $value) {
        if (strcasecmp($name, $key) === 0) {
            return $value;
        }
    }
    return null;
}

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
}

function user_agent(): string
{
    return $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
}

function audit(
    Db $db,
    int $companyId,
    ?int $userId,
    string $action,
    string $entity,
    ?int $entityId = null,
    $before = null,
    $after = null
): void {
    $db->insert(
        'INSERT INTO audits (company_id, user_id, action, entity, entity_id, before_state, after_state, ip, user_agent)
         VALUES (:company_id, :user_id, :action, :entity, :entity_id, :before_state, :after_state, :ip, :user_agent)',
        [
            'company_id' => $companyId,
            'user_id' => $userId,
            'action' => $action,
            'entity' => $entity,
            'entity_id' => $entityId,
            'before_state' => $before !== null ? json_encode($before) : null,
            'after_state' => $after !== null ? json_encode($after) : null,
            'ip' => client_ip(),
            'user_agent' => user_agent(),
        ]
    );
}

