<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Enums\Role;
use App\Models\ActingHeadModel;
use App\Models\AuditLogModel;
use App\Models\DepartmentModel;
use App\Models\UserModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * A super admin manages everyone. A department admin sees their own department, but only
 * manages the roles below: whoever controls a head's account could read every confidential letter.
 * For the same reason an officer who acts as head, or soon will, is left to the super admin.
 */
class Users extends BaseController
{
    private const DEPARTMENT_ROLES = [Role::Officer, Role::Viewer];

    /**
     * @var list<int>|null
     */
    private ?array $actingIds = null;

    public function index(): string
    {
        $search = $this->queryText('q');
        $users  = model(UserModel::class)->withDepartment();

        if (! $this->isSuperAdmin()) {
            $users->where('users.department_id', $this->ownDepartmentId());
        }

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
            'users'  => array_map(
                fn (array $user): array => $user + ['can_manage' => $this->canManage($user), 'acts_as_head' => $this->actsAsHead($user)],
                $users->orderBy('users.name')->orderBy('users.id')->paginate(20),
            ),
            'pager'  => $users->pager,
            'showDepartment' => $this->isSuperAdmin(),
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
        service('notifications')->reportUnavailable((int) $user['id'], service('currentUser')->get());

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
            'roles'       => $this->assignableRoles(),
            // A department admin's users always join the admin's own department.
            'departments' => ! $this->isSuperAdmin() ? null : model(DepartmentModel::class)->selectable(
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
        $departmentId = match (true) {
            ! $this->isSuperAdmin()          => $this->ownDepartmentId(),
            $role === Role::SuperAdmin->value => null,
            default                          => (int) $this->postText('department_id'),
        };
        $data         = [
            'name'          => $this->postText('name'),
            'username'      => mb_strtolower($this->postText('username')),
            'email'         => mb_strtolower($this->postText('email')) ?: null,
            'role'          => $role,
            'department_id' => $departmentId,
        ];

        $model->validate($data + ['id' => $user['id'] ?? null]);
        $errors = $model->errors();

        if (! isset($errors['role']) && ! in_array(Role::from($role), $this->assignableRoles(), true)) {
            $errors['role'] = lang('App.users.roleNotAllowed');
        }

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
            service('notifications')->reportUnavailable((int) $user['id'], service('currentUser')->get());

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

    private function isSuperAdmin(): bool
    {
        return service('currentUser')->is(Role::SuperAdmin);
    }

    private function ownDepartmentId(): int
    {
        return (int) service('currentUser')->get()['department_id'];
    }

    /**
     * @return list<Role>
     */
    private function assignableRoles(): array
    {
        return $this->isSuperAdmin() ? Role::cases() : self::DEPARTMENT_ROLES;
    }

    /**
     * @param array<string, mixed> $user
     */
    private function canManage(array $user): bool
    {
        return $this->isSuperAdmin()
            || ((int) $user['department_id'] === $this->ownDepartmentId() && in_array(Role::from($user['role']), self::DEPARTMENT_ROLES, true) && ! $this->actsAsHead($user));
    }

    /**
     * Always false for a super admin, who may manage them.
     *
     * @param array<string, mixed> $user
     */
    private function actsAsHead(array $user): bool
    {
        $this->actingIds ??= $this->isSuperAdmin() ? [] : model(ActingHeadModel::class)->appointedIds($this->ownDepartmentId());

        return in_array((int) $user['id'], $this->actingIds, true);
    }

    private function toList(): RedirectResponse
    {
        return redirect()->to(site_url('admin/users'));
    }

    /**
     * Users the current admin may not manage look the same as users that do not exist.
     *
     * @return array<string, mixed>
     */
    private function findOrFail(string $id): array
    {
        $user = model(UserModel::class)->find((int) $id);

        return $user !== null && $this->canManage($user) ? $user : throw PageNotFoundException::forPageNotFound();
    }

    /**
     * @param array<string, mixed> $details
     */
    private function audit(string $action, int $id, array $details = []): void
    {
        model(AuditLogModel::class)->record($action, service('currentUser')->get(), 'user', $id, $details);
    }
}
