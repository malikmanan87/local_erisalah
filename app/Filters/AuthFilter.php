<?php

namespace App\Filters;

use App\Models\UserModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $id   = session('user_id');
        $user = $id === null ? null : model(UserModel::class)->findUsable('id', (int) $id);

        if ($user === null || ! hash_equals(UserModel::sessionKey($user), (string) session('session_key'))) {
            service('currentUser')->set(null);
            session()->remove(['user_id', 'session_key']);

            // A scanned label opens its letter after login.
            if (str_starts_with(uri_string(), 'q/')) {
                session()->set('scanned', uri_string());
            }

            return redirect()->to(site_url('login'));
        }

        service('currentUser')->set($user);

        if ($user['must_change_password'] && ! in_array(uri_string(), ['password', 'logout'], true)) {
            return redirect()->to(site_url('password'));
        }

        // Once a day is enough for reminders about due dates.
        if (session('reminded_on') !== date('Y-m-d')) {
            service('notifications')->remind($user);
            session()->set('reminded_on', date('Y-m-d'));
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Letters and user details must not stay in shared browsers after logout.
        $response->setHeader('Cache-Control', 'no-store');
    }
}
