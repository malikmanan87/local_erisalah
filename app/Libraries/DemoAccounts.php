<?php

namespace App\Libraries;

use App\Models\UserModel;

/**
 * One-click login for the accounts made by DemoSeeder. The buttons send the normal login form,
 * so there is no second way in that could be left open on a live server.
 */
class DemoAccounts
{
    public const PASSWORD = '123';

    private const USERNAMES = [
        'admin',
        'jtm.admin', 'jtm.head', 'jtm.officer', 'jtm.viewer',
        'hr.admin', 'hr.head', 'hr.officer', 'hr.viewer',
    ];

    /**
     * Empty unless this is a development copy opened on the same computer. Other computers on
     * the network can reach the login page through Apache and must not be handed the accounts.
     *
     * @return array<string, list<array<string, mixed>>> Users by department code, '' for super admins
     */
    public function forLogin(string $environment, string $ip): array
    {
        if ($environment !== 'development' || ! in_array($ip, ['127.0.0.1', '::1'], true)) {
            return [];
        }

        $users  = array_column(model(UserModel::class)->withDepartment()->whereIn('users.username', self::USERNAMES)->where('users.is_active', 1)->findAll(), null, 'username');
        $groups = [];

        foreach (self::USERNAMES as $username) {
            if (isset($users[$username])) {
                $groups[$users[$username]['department_code'] ?? ''][] = $users[$username];
            }
        }

        return $groups;
    }
}
