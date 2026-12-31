<?php

namespace App\Database\Seeds;

use App\Enums\Role;
use App\Libraries\DemoAccounts;
use App\Models\DepartmentModel;
use App\Models\UserModel;
use CodeIgniter\Database\Seeder;
use RuntimeException;

/**
 * Demo accounts for local testing only: "admin", plus one user per role in two
 * made-up departments (jtm.admin, jtm.head, hr.officer and so on). DemoAccounts lists them.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        // The password is public knowledge, so these accounts must never reach a live server.
        if (ENVIRONMENT === 'production') {
            throw new RuntimeException('DemoSeeder must not run in production.');
        }

        $this->addUser('admin', 'Demo Super Admin', Role::SuperAdmin, null);

        $departments = model(DepartmentModel::class);

        foreach (['JTM' => 'Demo Information Technology', 'HR' => 'Demo Human Resources'] as $code => $name) {
            $department = $departments->where('code', $code)->first();
            $id         = (int) ($department['id'] ?? $departments->insert(['code' => $code, 'name' => $name]));

            foreach (['admin' => Role::DepartmentAdmin, 'head' => Role::DepartmentHead, 'officer' => Role::Officer, 'viewer' => Role::Viewer] as $suffix => $role) {
                $this->addUser(strtolower($code) . '.' . $suffix, "Demo {$code} " . ucfirst($suffix), $role, $id);
            }
        }
    }

    private function addUser(string $username, string $name, Role $role, ?int $departmentId): void
    {
        $users = model(UserModel::class);

        if ($users->where('username', $username)->first() !== null) {
            return;
        }

        $users->insert([
            'username'             => $username,
            'name'                 => $name,
            'role'                 => $role->value,
            'department_id'        => $departmentId,
            'password_hash'        => password_hash(DemoAccounts::PASSWORD, PASSWORD_DEFAULT),
            'must_change_password' => 0,
        ]);
    }
}
