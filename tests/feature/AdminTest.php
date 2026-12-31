<?php

use App\Models\DepartmentModel;
use App\Models\UserModel;
use Tests\Support\FeatureTestCase;

/**
 * @internal
 */
final class AdminTest extends FeatureTestCase
{
    public function testOnlySuperAdminReachesAdministration(): void
    {
        $department = $this->department('JTM');

        foreach (['department_admin', 'department_head', 'officer', 'viewer'] as $role) {
            $user = $this->user($role, $department);

            $this->actingAs($user)->get('admin/users')->assertStatus(403);
            $this->actingAs($user)->submit('admin/departments', ['code' => 'NEW', 'name' => 'New'])->assertStatus(403);
        }

        $this->dontSeeInDatabase('departments', ['code' => 'NEW']);
        $this->actingAs($this->user('super_admin'))->get('admin/users')->assertStatus(200);
    }

    public function testDepartmentIsRegisteredEditedAndToggled(): void
    {
        $admin = $this->user('super_admin');

        $this->actingAs($admin)->submit('admin/departments', ['code' => 'jtm', 'name' => 'Information Technology']);
        $this->seeInDatabase('departments', ['code' => 'JTM', 'is_active' => 1]);
        $id = model(DepartmentModel::class)->where('code', 'JTM')->first()['id'];

        $this->actingAs($admin)->submit("admin/departments/{$id}", ['code' => 'JTM', 'name' => 'Digital']);
        $this->seeInDatabase('departments', ['id' => $id, 'name' => 'Digital']);

        $this->actingAs($admin)->submit("admin/departments/{$id}/toggle");
        $this->seeInDatabase('departments', ['id' => $id, 'is_active' => 0]);
        $this->seeInDatabase('audit_logs', ['action' => 'department_deactivated', 'subject_id' => $id, 'user_id' => $admin['id']]);
    }

    public function testInvalidDepartmentsAreRejected(): void
    {
        $this->department('JTM');
        $admin = $this->user('super_admin');

        foreach ([['JTM', 'Duplicate'], ['A B', 'Space'], ['X', 'Short'], ['OK1', '']] as [$code, $name]) {
            $this->actingAs($admin)->submit('admin/departments', ['code' => $code, 'name' => $name]);
            $this->assertNotEmpty(session('errors'));
        }

        $this->seeNumRecords(1, 'departments', []);
    }

    public function testDepartmentIsReadyOnlyWithAnAdminAndAHead(): void
    {
        $id    = $this->department('JTM');
        $ready = static fn (): bool => model(DepartmentModel::class)->withStaffCounts()[0]['is_ready'];

        $this->assertFalse($ready());
        $this->user('department_admin', $id);
        $this->assertFalse($ready());
        $this->user('department_head', $id);
        $this->assertTrue($ready());
    }

    public function testNewUserGetsAWorkingTemporaryPassword(): void
    {
        $department = $this->department('JTM');

        $this->actingAs($this->user('super_admin'))->submit('admin/users', [
            'name' => 'Officer One', 'username' => 'Officer.One', 'role' => 'officer', 'department_id' => $department,
        ])->assertRedirectTo(site_url('admin/users'));

        $user = model(UserModel::class)->where('username', 'officer.one')->first();
        $this->assertTrue(password_verify(session('temporaryPassword')['password'], $user['password_hash']));
        $this->assertSame(1, (int) $user['must_change_password']);
    }

    public function testInvalidUsersAreRejected(): void
    {
        $active = $this->department('JTM');
        $closed = $this->department('OLD', false);
        $admin  = $this->user('super_admin');
        $valid  = ['name' => 'A', 'username' => 'person', 'email' => '', 'role' => 'officer', 'department_id' => $active];

        foreach ([['department_id' => ''], ['department_id' => $closed], ['department_id' => 999], ['role' => 'king'], ['username' => $admin['username']], ['username' => 'a b'], ['username' => ''], ['email' => 'nope'], ['name' => '']] as $change) {
            $this->actingAs($admin)->submit('admin/users', $change + $valid);
            $this->assertNotEmpty(session('errors'), json_encode($change));
        }

        $this->seeNumRecords(1, 'users', []);
    }

    public function testSuperAdminCannotLockThemselvesOut(): void
    {
        $admin = $this->user('super_admin');

        $this->actingAs($admin)->submit("admin/users/{$admin['id']}/toggle");
        $this->actingAs($admin)->submit("admin/users/{$admin['id']}", ['name' => 'Renamed', 'username' => $admin['username'], 'role' => 'viewer']);

        $this->seeInDatabase('users', ['id' => $admin['id'], 'is_active' => 1, 'role' => 'super_admin', 'name' => 'Renamed']);
    }

    public function testPasswordReset(): void
    {
        $user = $this->user('officer', $this->department('JTM'));

        $this->actingAs($this->user('super_admin'))->submit("admin/users/{$user['id']}/reset-password");

        $fresh = model(UserModel::class)->find($user['id']);
        $this->assertTrue(password_verify(session('temporaryPassword')['password'], $fresh['password_hash']));
        $this->assertSame(1, (int) $fresh['must_change_password']);
    }

    public function testNamesAreEscaped(): void
    {
        $this->user('officer', $this->department('JTM'), ['name' => '<script>alert(1)</script>']);

        $body = $this->actingAs($this->user('super_admin'))->get('admin/users')->response()->getBody();

        $this->assertStringNotContainsString('<script>alert(1)', $body);
        $this->assertStringContainsString('&lt;script&gt;alert(1)', $body);
    }
}
