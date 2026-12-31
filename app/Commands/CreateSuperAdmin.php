<?php

namespace App\Commands;

use App\Enums\Role;
use App\Models\AuditLogModel;
use App\Models\UserModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Creates the first account on a new installation.
 */
class CreateSuperAdmin extends BaseCommand
{
    protected $group       = 'eRisalah';
    protected $name        = 'admin:create';
    protected $description = 'Creates a super admin and prints a temporary password.';
    protected $usage       = 'admin:create <username> "<name>"';
    protected $arguments   = ['username' => 'Login ID', 'name' => 'Full name'];

    public function run(array $params)
    {
        $model    = model(UserModel::class);
        $password = UserModel::temporaryPassword();
        $id       = $model->insert([
            'username'      => mb_strtolower(trim($params[0] ?? '')),
            'name'          => trim($params[1] ?? ''),
            'role'          => Role::SuperAdmin->value,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ]);

        if ($id === false) {
            foreach ($model->errors() as $error) {
                CLI::error($error);
            }

            return EXIT_USER_INPUT;
        }

        model(AuditLogModel::class)->record('user_created', null, 'user', (int) $id, ['source' => 'cli']);
        CLI::write('Super admin created. Temporary password: ' . $password);

        return EXIT_SUCCESS;
    }
}
