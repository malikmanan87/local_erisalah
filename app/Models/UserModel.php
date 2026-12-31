<?php

namespace App\Models;

use App\Enums\Role;
use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table         = 'users';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'department_id', 'name', 'username', 'email', 'password_hash', 'role',
        'is_active', 'must_change_password', 'locale', 'last_login_at',
    ];
    protected $validationRules = [
        'id'    => 'permit_empty|is_natural_no_zero',
        'name'  => ['label' => 'App.users.name', 'rules' => 'required|max_length[150]'],
        'username' => [
            'label' => 'App.users.username',
            'rules' => 'required|min_length[3]|max_length[50]|regex_match[/\A[a-z0-9._-]+\z/]|is_unique[users.username,id,{id}]',
        ],
        'email' => [
            'label' => 'App.users.email',
            'rules' => 'permit_empty|max_length[190]|valid_email|is_unique[users.email,id,{id}]',
        ],
        'role' => [
            'label' => 'App.users.role',
            'rules' => 'required|in_list[super_admin,department_admin,department_head,officer,viewer]',
        ],
    ];
    protected $validationMessages = [
        'username' => [
            'regex_match' => 'App.users.usernameFormat',
            'is_unique'   => 'App.users.usernameTaken',
        ],
        'email' => ['is_unique' => 'App.users.emailTaken'],
    ];

    /**
     * A user who may use the system: active, in an active department or in none (super admin).
     *
     * @return array<string, mixed>|null
     */
    public function findUsable(string $field, int|string $value): ?array
    {
        return $this->withDepartment()->withActing()
            ->where('users.' . $field, $value)
            ->where('users.is_active', 1)
            ->groupStart()
            ->where('users.department_id', null)
            ->orWhere('departments.is_active', 1)
            ->groupEnd()
            ->first();
    }

    /**
     * @param list<Role> $roles
     *
     * @return list<array<string, mixed>>
     */
    public function activeStaff(int $departmentId, array $roles): array
    {
        return $this->where(['department_id' => $departmentId, 'is_active' => 1])
            ->whereIn('role', array_column($roles, 'value'))
            ->orderBy('name')
            ->findAll();
    }

    /**
     * Also people who no longer use the system, because their letters are still there.
     *
     * @param list<Role> $roles
     *
     * @return array<int, string>
     */
    public function staffNames(int $departmentId, array $roles): array
    {
        return array_column($this->select('id, name')->where('department_id', $departmentId)
            ->whereIn('role', array_column($roles, 'value'))->orderBy('name')->findAll(), 'name', 'id');
    }

    public function withDepartment(): static
    {
        return $this->select('users.*, departments.name AS department_name, departments.code AS department_code')
            ->join('departments', 'departments.id = users.department_id', 'left');
    }

    /**
     * Adds "acting_until", the last day on which this officer acts as head, or null when they do not today.
     */
    public function withActing(): static
    {
        $today = $this->db->escape(date('Y-m-d'));

        return $this->select("(SELECT MAX(a.ends_on) FROM acting_heads a WHERE a.user_id = users.id AND a.department_id = users.department_id
                AND a.ended_at IS NULL AND {$today} BETWEEN a.starts_on AND a.ends_on AND users.role = 'officer') AS acting_until", false);
    }

    /**
     * @param array<string, mixed> $user From withActing()
     */
    public static function isActing(array $user): bool
    {
        return isset($user['acting_until']);
    }

    /**
     * May do what a head does, and see what a head sees.
     *
     * @param array<string, mixed> $user From withActing()
     */
    public static function isHead(array $user): bool
    {
        return $user['role'] === Role::DepartmentHead->value || self::isActing($user);
    }

    /**
     * Stored in the session so that changing the password ends every other session.
     *
     * @param array<string, mixed> $user
     */
    public static function sessionKey(array $user): string
    {
        return hash('sha256', $user['id'] . $user['password_hash']);
    }

    /**
     * Leaves out characters that are easily confused when read aloud or copied.
     */
    public static function temporaryPassword(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
        $password = '';

        for ($i = 0; $i < 14; $i++) {
            $password .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return $password;
    }
}
