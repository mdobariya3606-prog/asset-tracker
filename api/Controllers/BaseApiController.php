<?php

declare(strict_types=1);

namespace Api\Controllers;

use Api\Response;
use App\Models\User;
use PDO;

/**
 * Shared helpers for API controllers.
 *
 * Resource controllers inherit these helpers for authentication, ID
 * validation, and consistent not-found responses.
 */
abstract class BaseApiController
{
    public function __construct(protected readonly PDO $conn)
    {
    }

    /**
     * Returns the signed-in user, re-read from the database so that a deleted
     * account or a changed role takes effect on the next request.
     */
    protected function requireAuth(): array
    {
        $user = empty($_SESSION['user_id'])
            ? null
            : ((new User($this->conn))->find((int)$_SESSION['user_id'])[0] ?? null);

        if ($user === null || !empty($user['deleted_at'])) {
            Response::error('AUTHENTICATION_REQUIRED', 'Authentication is required.', 401);
        }

        $_SESSION['user_role'] = $user['role'];

        return $user;
    }

    /** Allows only the given roles. Administrators are always allowed. */
    protected function requireRole(string ...$roles): void
    {
        if (!in_array($this->requireAuth()['role'], ['ADMIN', ...$roles], true)) {
            Response::error('FORBIDDEN', 'You do not have permission to do this.', 403);
        }
    }

    /** Removes credentials before a user record leaves the server. */
    protected function publicUser(array $user): array
    {
        unset($user['password'], $user['remember_token']);

        return $user;
    }

    protected function id(array $query, string $key = 'id'): int
    {
        // Resource IDs are read from the query string, for example id=12.
        $id = filter_var($query[$key] ?? null, FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) {
            Response::error('INVALID_ID', 'A valid positive id is required.', 400);
        }
        return $id;
    }

    protected function one(array $data, string $code, string $name): never
    {
        // Models return an empty array when a record does not exist.
        if ($data === []) {
            Response::error($code, $name . ' not found.', 404);
        }
        Response::send($data);
    }
}
