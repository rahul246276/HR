<?php
declare(strict_types=1);

namespace App\Controllers;

use Lib\Validator;

class AuthController extends BaseController
{
    public function login(array $req): void
    {
        $body = $req['body'] ?? [];
        
        // Validate input
        $validator = Validator::make($body);
        $validator->required('email', 'Email is required')
                  ->email('email', 'Invalid email format')
                  ->required('password', 'Password is required')
                  ->min('password', 6, 'Password must be at least 6 characters');
        
        if ($validator->fails()) {
            json_response([
                'error' => $validator->firstError(),
                'errors' => $validator->errors()
            ], 422);
            return;
        }
        
        $result = $this->auth->login($body['email'], $body['password']);
        if (!$result) {
            json_response(['error' => 'Invalid credentials'], 401);
            return;
        }
        json_response($result);
    }

    public function refresh(array $req): void
    {
        $body = $req['body'] ?? [];
        
        $validator = Validator::make($body);
        $validator->required('refresh_token', 'Refresh token is required');
        
        if ($validator->fails()) {
            json_response([
                'error' => $validator->firstError(),
                'errors' => $validator->errors()
            ], 422);
            return;
        }
        
        $result = $this->auth->refresh($body['refresh_token']);
        if (!$result) {
            json_response(['error' => 'Invalid refresh token'], 401);
            return;
        }
        json_response($result);
    }

    public function logout(array $req): void
    {
        $body = $req['body'] ?? [];
        if (!empty($body['refresh_token'])) {
            $this->auth->revoke($body['refresh_token']);
        }
        json_response(['status' => 'ok']);
    }
}



