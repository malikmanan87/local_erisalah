<?php

namespace App\Controllers;

use App\Libraries\DemoAccounts;
use App\Models\AuditLogModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\RedirectResponse;

class Auth extends BaseController
{
    public function login(): RedirectResponse|string
    {
        if (session('user_id') !== null) {
            return redirect()->to(site_url('/'));
        }

        return view('auth/login', [
            'title'        => lang('App.auth.title'),
            'demoAccounts' => (new DemoAccounts())->forLogin(ENVIRONMENT, $this->request->getIPAddress()),
        ]);
    }

    public function attempt(): RedirectResponse
    {
        $username = mb_strtolower($this->postText('username'));
        $password = $this->postText('password', false);
        $ip       = $this->request->getIPAddress();
        $throttle = service('throttler');

        // Separate prefixes, so an empty ID cannot share a bucket with the whole address.
        if (! $throttle->check(md5('login-ip:' . $ip), 30, MINUTE)
            || ! $throttle->check(md5('login-id:' . $ip . ':' . $username), 5, MINUTE)) {
            return $this->failed(lang('App.auth.tooMany'));
        }

        $users = model(UserModel::class);
        $user  = $username === '' ? null : $users->findUsable('username', $username);

        // Always verify a hash, so response time does not reveal which IDs exist.
        $hash  = $user['password_hash'] ?? password_hash('no such user', PASSWORD_DEFAULT);
        $valid = password_verify($password, $hash);

        if ($user === null || ! $valid) {
            model(AuditLogModel::class)->record('login_failed', null, details: ['username' => mb_substr($username, 0, 50)]);

            return $this->failed(lang('App.auth.failed'));
        }

        $changes = ['last_login_at' => date('Y-m-d H:i:s')];

        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            $changes['password_hash'] = $user['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        }

        // A language picked on the login page wins over the one saved earlier.
        if (session('locale_chosen')) {
            $changes['locale'] = session('locale');
        } elseif ($user['locale'] !== null) {
            session()->set('locale', $user['locale']);
        }

        $users->update($user['id'], $changes);
        $this->startSession($user);
        model(AuditLogModel::class)->record('login', $user);

        return redirect()->to(site_url(session('scanned') ?? '/'));
    }

    public function logout(): RedirectResponse
    {
        model(AuditLogModel::class)->record('logout', service('currentUser')->get());
        session()->remove(['user_id', 'session_key']);
        session()->regenerate(true);

        return redirect()->to(site_url('login'))->with('message', lang('App.auth.loggedOut'));
    }

    public function password(): string
    {
        return view('auth/password', [
            'title'  => lang('App.auth.changeTitle'),
            'forced' => (bool) service('currentUser')->get()['must_change_password'],
        ]);
    }

    public function updatePassword(): RedirectResponse
    {
        $user    = service('currentUser')->get();
        $current = $this->postText('current_password', false);
        $new     = $this->postText('new_password', false);
        $errors  = [];

        if (! password_verify($current, $user['password_hash'])) {
            $errors['current_password'] = lang('App.auth.currentIncorrect');
        }

        // bcrypt ignores everything after 72 bytes.
        if (mb_strlen($new) < 10 || strlen($new) > 72) {
            $errors['new_password'] = lang('App.auth.passwordLength');
        } elseif ($new === $current) {
            $errors['new_password'] = lang('App.auth.passwordSame');
        }

        if ($new !== $this->postText('confirm_password', false)) {
            $errors['confirm_password'] = lang('App.auth.passwordMismatch');
        }

        if ($errors !== []) {
            return redirect()->to(site_url('password'))->with('errors', $errors);
        }

        $user['password_hash'] = password_hash($new, PASSWORD_DEFAULT);
        model(UserModel::class)->update($user['id'], [
            'password_hash'        => $user['password_hash'],
            'must_change_password' => 0,
        ]);
        $this->startSession($user);
        model(AuditLogModel::class)->record('password_changed', $user, 'user', (int) $user['id']);

        return redirect()->to(site_url(session('scanned') ?? '/'))->with('message', lang('App.auth.passwordChanged'));
    }

    /**
     * @param array<string, mixed> $user
     */
    private function startSession(array $user): void
    {
        session()->regenerate(true);
        session()->remove(['locale_chosen', 'reminded_on']);
        service('security')->generateHash();
        session()->set(['user_id' => (int) $user['id'], 'session_key' => UserModel::sessionKey($user)]);
    }

    private function failed(string $error): RedirectResponse
    {
        return redirect()->to(site_url('login'))
            ->with('errors', ['login' => $error])
            ->with('username', $this->postText('username'));
    }
}
