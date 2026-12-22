<?php

declare(strict_types=1);

namespace Api\Controllers;

use Api\Response;
use App\Models\AuditLog;
use App\Models\Dashboard;
use App\Models\Designation;
use App\Models\User;

/**
 * User directory, profile and dashboard data for everyone; changes for administrators only.
 * Passwords are changed through the web application, never here.
 */
final class UserApiController extends BaseApiController
{
    private const EDITABLE = ['name', 'email', 'mobile', 'department_id', 'designation_id', 'role'];

    public function handle(?string $action, string $method, array $query, array $body): never
    {
        $viewer = $this->requireAuth();
        $model = new User($this->conn);

        if ($method === 'GET') {
            $this->read($action, $query, $viewer, $model);
        }

        if ($action !== null) {
            Response::error('METHOD_NOT_ALLOWED', 'Use GET for this endpoint.', 405);
        }

        $this->requireRole();

        if ($method === 'POST') {
            $data = array_intersect_key($body, array_flip([...self::EDITABLE, 'password', 'confirm_password']));
            $this->rejectInvalid($model->validate($data));
            $id = (int)$model->create($data);
            (new AuditLog($this->conn))->log('USER_CREATION', null, $id);
            Response::send(['id' => $id], 201);
        }

        $id = $this->id($query);
        $user = $model->find($id)[0] ?? null;

        if ($user === null) {
            Response::error('USER_NOT_FOUND', 'User not found.', 404);
        }

        if ($method === 'PUT' || $method === 'PATCH') {
            $changes = array_intersect_key($body, array_flip(self::EDITABLE));
            $current = array_intersect_key($user, array_flip(self::EDITABLE));
            $this->rejectInvalid($model->validate([...$current, ...$changes], true, $id));
            $model->update($id, $changes);
            Response::send($this->publicUser($model->find($id)[0]));
        }

        if ($method === 'DELETE') {
            if ($id === (int)$viewer['id']) {
                Response::error('OWN_ACCOUNT', 'You cannot delete your own account.', 409);
            }

            if ($model->hasIssuedAssets($id)) {
                Response::error('ASSETS_ISSUED', 'This user must return their assets first.', 409);
            }

            $model->clearApprovedRequests($id);
            $model->softDelete($id);
            Response::send(['id' => $id, 'deleted' => true]);
        }

        Response::error('METHOD_NOT_ALLOWED', 'Unsupported method for users.', 405);
    }

    private function read(?string $action, array $query, array $viewer, User $model): never
    {
        if ($action === 'dashboard-data') {
            Response::send((new Dashboard($this->conn))->data((int)$viewer['id'], (string)$viewer['role']));
        }

        if ($action === 'designations') {
            Response::send((new Designation($this->conn))->getByDepartmentId($this->id($query, 'department_id')));
        }

        if ($action === 'profile') {
            Response::send($this->publicUser($viewer));
        }

        if ($action === 'show' || ($action === null && isset($query['id']))) {
            $user = $model->find($this->id($query))[0] ?? null;

            if ($user === null) {
                Response::error('USER_NOT_FOUND', 'User not found.', 404);
            }

            Response::send($this->publicUser($user));
        }

        if ($action !== null) {
            Response::error('NOT_FOUND', 'User API endpoint not found.', 404);
        }

        $page = max(1, (int)($query['page'] ?? 1));
        $perPage = min(100, max(1, (int)($query['per_page'] ?? 20)));
        $search = (string)($query['search'] ?? '');
        $department = isset($query['department_id']) ? (int)$query['department_id'] : null;
        $designation = isset($query['designation_id']) ? (int)$query['designation_id'] : null;
        $role = isset($query['role']) ? (string)$query['role'] : null;
        $users = $model->paginate($page, $perPage, $search, (string)($query['sort'] ?? 'id'), (string)($query['order'] ?? 'asc'), $department, $designation, $role);

        Response::send(
            array_map($this->publicUser(...), $users),
            200,
            ['page' => $page, 'per_page' => $perPage, 'total' => $model->count($search, $department, $designation, $role)]
        );
    }

    private function rejectInvalid(array $errors): void
    {
        if ($errors !== []) {
            Response::error('VALIDATION_FAILED', 'User validation failed.', 422, $errors);
        }
    }
}
