<?php
declare(strict_types=1);

namespace Lib;

class Auth
{
    private Db $db;
    private string $secret;
    private int $ttlMinutes;
    private int $refreshTtlDays;

    public function __construct(Db $db, string $secret, int $ttlMinutes, int $refreshTtlDays)
    {
        $this->db = $db;
        $this->secret = $secret;
        $this->ttlMinutes = $ttlMinutes;
        $this->refreshTtlDays = $refreshTtlDays;
    }

    public function login(string $email, string $password): ?array
    {
        $user = $this->db->fetchOne(
            'SELECT * FROM users WHERE email = :email LIMIT 1',
            ['email' => $email]
        );
        if (!$user || $user['status'] !== 'active') {
            return null;
        }
        $company = $this->db->fetchOne('SELECT id, status FROM companies WHERE id = :id', ['id' => $user['company_id']]);
        if (!$company || $company['status'] !== 'active') {
            return null;
        }
        if (!password_verify($password, $user['password_hash'])) {
            return null;
        }
        $accessToken = $this->generateToken((int) $user['id'], (int) $user['company_id']);
        $refreshToken = bin2hex(random_bytes(32));
        $this->storeRefreshToken((int) $user['company_id'], (int) $user['id'], $refreshToken);
        $this->db->execute('UPDATE users SET last_login_at = NOW() WHERE id = :id', ['id' => $user['id']]);
        \audit(
            $this->db,
            (int) $user['company_id'],
            (int) $user['id'],
            'login',
            'user',
            (int) $user['id'],
            null,
            ['ip' => client_ip(), 'user_agent' => user_agent()]
        );
        return [
            'user' => $this->safeUser($user),
            'access_token' => $accessToken,
            'refresh_token' => $refreshToken,
        ];
    }

    public function refresh(string $refreshToken): ?array
    {
        $session = $this->db->fetchOne(
            'SELECT * FROM sessions WHERE refresh_token_hash = :hash AND revoked_at IS NULL AND expires_at > NOW()',
            ['hash' => hash('sha512', $refreshToken)]
        );
        if (!$session) {
            return null;
        }
        $user = $this->db->fetchOne('SELECT * FROM users WHERE id = :id', ['id' => $session['user_id']]);
        if (!$user || $user['status'] !== 'active') {
            return null;
        }
        $company = $this->db->fetchOne('SELECT id, status FROM companies WHERE id = :id', ['id' => $user['company_id']]);
        if (!$company || $company['status'] !== 'active') {
            return null;
        }
        $accessToken = $this->generateToken((int) $user['id'], (int) $user['company_id']);
        return [
            'user' => $this->safeUser($user),
            'access_token' => $accessToken,
        ];
    }

    public function revoke(string $refreshToken): void
    {
        $this->db->execute(
            'UPDATE sessions SET revoked_at = NOW() WHERE refresh_token_hash = :hash',
            ['hash' => hash('sha512', $refreshToken)]
        );
    }

    public function validateAccessToken(?string $token): ?array
    {
        if (!$token) {
            return null;
        }
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }
        [$header, $payload, $signature] = $parts;
        $expected = $this->sign("{$header}.{$payload}");
        if (!hash_equals($expected, $signature)) {
            return null;
        }
        $payloadData = json_decode(base64_decode($payload, true) ?: '', true);
        if (!$payloadData || ($payloadData['exp'] ?? 0) < time()) {
            return null;
        }
        return $payloadData;
    }

    private function generateToken(int $userId, int $companyId): string
    {
        $header = base64_encode(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $payload = base64_encode(json_encode([
            'sub' => $userId,
            'company_id' => $companyId,
            'exp' => time() + ($this->ttlMinutes * 60),
        ]));
        $signature = $this->sign("{$header}.{$payload}");
        return "{$header}.{$payload}.{$signature}";
    }

    private function sign(string $data): string
    {
        return rtrim(strtr(base64_encode(hash_hmac('sha256', $data, $this->secret, true)), '+/', '-_'), '=');
    }

    private function storeRefreshToken(int $companyId, int $userId, string $refreshToken): void
    {
        $this->db->insert(
            'INSERT INTO sessions (company_id, user_id, refresh_token_hash, user_agent, ip, expires_at) 
             VALUES (:company_id, :user_id, :hash, :user_agent, :ip, DATE_ADD(NOW(), INTERVAL :days DAY))',
            [
                'company_id' => $companyId,
                'user_id' => $userId,
                'hash' => hash('sha512', $refreshToken),
                'user_agent' => user_agent(),
                'ip' => client_ip(),
                'days' => $this->refreshTtlDays,
            ]
        );
    }

    private function safeUser(array $user): array
    {
        unset($user['password_hash'], $user['mfa_secret']);
        return $user;
    }
}

