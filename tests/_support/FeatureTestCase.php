<?php

namespace Tests\Support;

use App\Models\DepartmentModel;
use App\Models\UserModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use CodeIgniter\Test\TestResponse;
use Config\Services;

/**
 * Request tests against the real MySQL test database.
 */
abstract class FeatureTestCase extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected const PASSWORD = 'correct horse 1';

    protected $namespace = 'App';

    protected function setUp(): void
    {
        parent::setUp();
        // The shared throttler would otherwise carry its count into the next test.
        Services::resetSingle('throttler');
        Services::resetSingle('systemSettings');
    }

    protected function department(string $code, bool $active = true): int
    {
        return (int) model(DepartmentModel::class)->insert([
            'code' => $code, 'name' => $code . ' Department', 'is_active' => (int) $active,
        ]);
    }

    /**
     * @param array<string, mixed> $overrides
     *
     * @return array<string, mixed>
     */
    protected function user(string $role, ?int $departmentId = null, array $overrides = []): array
    {
        $id = model(UserModel::class)->insert($overrides + [
            'name'                 => 'Test ' . $role,
            'username'             => $role . '.' . bin2hex(random_bytes(4)),
            'role'                 => $role,
            'department_id'        => $departmentId,
            'password_hash'        => password_hash(self::PASSWORD, PASSWORD_BCRYPT, ['cost' => 4]),
            'must_change_password' => 0,
        ]);

        return model(UserModel::class)->find($id);
    }

    /**
     * @param array<string, mixed> $user
     * @param array<string, mixed> $session
     */
    protected function actingAs(array $user, array $session = []): static
    {
        // Otherwise a view would still see what the page before it was given.
        Services::resetSingle('renderer');

        return $this->withSession($session + [
            'user_id' => (int) $user['id'], 'session_key' => UserModel::sessionKey($user),
        ]);
    }

    /**
     * Sends a form the way a browser does, with a valid CSRF token.
     *
     * @param array<string, mixed> $data
     */
    protected function submit(string $path, array $data = []): TestResponse
    {
        $security = service('security');
        $_COOKIE[config('Security')->cookieName] = $security->getHash();

        return $this->post($path, $data + [csrf_token() => $security->getHash()]);
    }
}
