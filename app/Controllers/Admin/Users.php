<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Enums\Role;
use App\Models\AuditLogModel;
use App\Models\DepartmentModel;
use App\Models\UserModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

class Users extends BaseController
{
    public function index(): string
    {
        $search = $this->queryText('q');
        $users  = model(UserModel::class)->withDepartment();

        if ($search !== '') {
            $users->groupStart()
                ->like('users.name', $search)
                ->orLike('users.username', $search)
                ->orLike('users.email', $search)
                ->orLike('departments.name', $search)
                ->orLike('departments.code', $search)
                ->groupEnd();
        }

        return view('admin/users/index', [
            'title'  => lang('App.users.title'),
            'search' => $search,
            'users'  => $users->orderBy('users.name')->orderBy('users.id')->paginate(20),
            'pager'  => $users->pager,
        ]);
    }

    public function create(): string
    {
        return $this->form(lang('App.users.register'), null);
    }

    public function store(): RedirectResponse
    {
        return $this->save(null);
    }

    public function edit(string $id): string
    {
        return $this->form(lang('App.users.edit'), $this->findOrFail($id));
    }

    public function update(string $id): RedirectResponse
    {
        return $this->save($this->findOrFail($id));
    }

    public function toggle(string $id): RedirectResponse
    {
        $user = $this->findOrFail($id);

        // Also guarantees that at least one super admin always remains.
        if ($this->isSelf($user)) {
            return $this->toList()->with('errors', [lang('App.users.ownDeactivate')]);
        }

        $active = ! $user['is_active'];
        model(UserModel::class)->update($user['id'], ['is_active' => (int) $active]);
        $this->audit($active ? 'user_activated' : 'user_deactivated', (int) $user['id']);

        return $this->toList()->with('message', lang($active ? 'App.common.activated' : 'App.common.deactivated', [$user['name']]));
    }

    public function resetPassword(string $id): RedirectResponse
    {
        $user = $this->findOrFail($id);

        if ($this->isSelf($user)) {
            return redirect()->to(site_url('password'));
        }

        $password = UserModel::temporaryPassword();
        model(UserModel::class)->update($user['id'], [
            'password_hash'        => password_hash($password, PASSWORD_DEFAULT),
            'must_change_password' => 1,
        ]);
        $this->audit('password_reset', (int) $user['id']);

        return $this->toList()->with('temporaryPassword', ['username' => $user['username'], 'password' => $password]);
    }

    /**
     * @param array<string, mixed>|null $user
     */
    private function form(string $title, ?array $user): string
    {
        return view('admin/users/form', [
            'title'       => $title,
            'user'        => $user,
            'isSelf'      => $user !== null && $this->isSelf($user),
            'roles'       => Role::cases(),
            'departments' => model(DepartmentModel::class)->selectable(
                isset($user['department_id']) ? (int) $user['department_id'] : null,
            ),
        ]);
    }

    /**
     * @param array<string, mixed>|null $user
     */
    private function save(?array $user): RedirectResponse
    {
        $model        = model(UserModel::class);
        $role         = $user !== null && $this->isSelf($user) ? $user['role'] : $this->postText('role');
        $departmentId = $role === Role::SuperAdmin->value ? null : (int) $this->postText('department_id');
        $data         = [
            'name'          => $this->postText('name'),
            'username'      => mb_strtolower($this->postText('username')),
            'email'         => mb_strtolower($this->postText('email')) ?: null,
            'role'          => $role,
            'department_id' => $departmentId,
        ];

        $model->validate($data + ['id' => $user['id'] ?? null]);
        $errors = $model->errors();

        if ($departmentId !== null) {
            $currentId = isset($user['department_id']) ? (int) $user['department_id'] : null;
            $allowed   = array_map(intval(...), array_column(model(DepartmentModel::class)->selectable($currentId), 'id'));

            if (! in_array($departmentId, $allowed, true)) {
                $errors['department_id'] = lang('App.users.needsDepartment');
            }
        }

        if ($errors !== []) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        if ($user !== null) {
            $model->update($user['id'], $data + ['id' => $user['id']]);
            $this->audit('user_updated', (int) $user['id'], $data);

            return $this->toList()->with('message', lang('App.common.saved', [$data['name']]));
        }

        $password = UserModel::temporaryPassword();
        $id       = $model->insert($data + ['password_hash' => password_hash($password, PASSWORD_DEFAULT)]);
        $this->audit('user_created', (int) $id, $data);

        return $this->toList()->with('temporaryPassword', ['username' => $data['username'], 'password' => $password]);
    }

    /**
     * @param array<string, mixed> $user
     */
    private function isSelf(array $user): bool
    {
        return (int) $user['id'] === service('currentUser')->id();
    }

    private function toList(): RedirectResponse
    {
        return redirect()->to(site_url('admin/users'));
    }

    /**
     * @return array<string, mixed>
     */
    private function findOrFail(string $id): array
    {
        return model(UserModel::class)->find((int) $id) ?? throw PageNotFoundException::forPageNotFound();
    }

    /**
     * @param array<string, mixed> $details
     */
    private function audit(string $action, int $id, array $details = []): void
    {
        model(AuditLogModel::class)->record($action, service('currentUser')->get(), 'user', $id, $details);
    }
}
