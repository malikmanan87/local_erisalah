<?php

namespace App\Filters;

use App\Enums\Role;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Use after "auth", for example: 'filter' => ['auth', 'role:super_admin'].
 */
class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $roles = array_map(static fn (string $role): Role => Role::from($role), $arguments ?? []);

        if (service('currentUser')->is(...$roles)) {
            return null;
        }

        return service('response')
            ->setStatusCode(403)
            ->setBody(view('errors/forbidden', ['title' => lang('App.errors.forbiddenTitle')]));
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
