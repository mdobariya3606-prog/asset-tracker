<?php

declare(strict_types=1);

namespace Api\Controllers;

use Api\Response;
use App\Controllers\User\LoginController;
use App\Models\AuditLog;

/** JSON sign-in and sign-out, with the same rules and rate limits as the web form. */
final class AuthApiController extends BaseApiController
{
    public function handle(?string $action, string $method, array $query, array $body): never
    {
        if (!in_array($action, ['login', 'logout'], true)) {
            Response::error('NOT_FOUND', 'Auth API endpoint not found.', 404);
        }

        if ($method !== 'POST') {
            Response::error('METHOD_NOT_ALLOWED', "Use POST for auth/{$action}.", 405);
        }

        if ($action === 'logout') {
            $_SESSION = [];
            session_destroy();
            Response::send(['logged_out' => true]);
        }

        $result = (new LoginController($this->conn))->authenticate([
            'email' => (string)($body['email'] ?? ''),
            'password' => (string)($body['password'] ?? ''),
        ]);

        if (!$result['success']) {
            Response::error('INVALID_CREDENTIALS', implode(' ', $result['errors']), 401);
        }

        (new AuditLog($this->conn))->log('LOGIN');
        Response::send($this->publicUser($result['user']));
    }
}
