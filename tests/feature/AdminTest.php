<?php

use App\Models\DepartmentModel;
use App\Models\UserModel;
use CodeIgniter\Exceptions\PageNotFoundException;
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

            $this->actingAs($user)->get('admin/users')->assertStatus($role === 'department_admin' ? 200 : 403);
            $this->actingAs($user)->get('admin/departments')->assertStatus(403);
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

    public function testDepartmentAdminRegistersOfficersInOwnDepartmentOnly(): void
    {
        $own   = $this->department('JTM');
        $other = $this->department('HR');
        $admin = $this->user('department_admin', $own);
        $valid = ['name' => 'New Person', 'username' => 'new.person', 'email' => '', 'role' => 'officer'];

        // A forged department is ignored.
        $this->actingAs($admin)->submit('admin/users', $valid + ['department_id' => $other])->assertRedirectTo(site_url('admin/users'));
        $this->seeInDatabase('users', ['username' => 'new.person', 'department_id' => $own, 'role' => 'officer', 'must_change_password' => 1]);
        $this->seeInDatabase('audit_logs', ['action' => 'user_created', 'user_id' => $admin['id']]);

        foreach (['super_admin', 'department_admin', 'department_head', 'king', ''] as $role) {
            $this->actingAs($admin)->submit('admin/users', ['username' => 'someone', 'role' => $role] + $valid);
            $this->assertSame(['role'], array_keys(session('errors')), $role);
        }

        $this->dontSeeInDatabase('users', ['username' => 'someone']);
    }

    public function testDepartmentAdminManagesOnlyOfficersAndViewersOfTheDepartment(): void
    {
        $own     = $this->department('JTM');
        $admin   = $this->user('department_admin', $own);
        $officer = $this->user('officer', $own);

        $this->actingAs($admin)->submit("admin/users/{$officer['id']}/toggle");
        $this->seeInDatabase('users', ['id' => $officer['id'], 'is_active' => 0]);
        $this->actingAs($admin)->submit("admin/users/{$officer['id']}/reset-password");
        $this->assertSame($officer['username'], session('temporaryPassword')['username']);

        // Promotion must not be a way around the role limit.
        $this->actingAs($admin)->submit("admin/users/{$officer['id']}", ['name' => 'X', 'username' => $officer['username'], 'role' => 'department_head']);
        $this->seeInDatabase('users', ['id' => $officer['id'], 'role' => 'officer']);

        $offLimits = [
            $this->user('department_head', $own), $this->user('department_admin', $own), $admin,
            $this->user('officer', $this->department('HR')), $this->user('super_admin'),
        ];

        foreach ($offLimits as $user) {
            foreach (['', '/toggle', '/reset-password'] as $action) {
                try {
                    $this->actingAs($admin)->submit("admin/users/{$user['id']}{$action}", ['name' => 'Taken over', 'username' => 'taken.over', 'role' => 'viewer']);
                    $this->fail("{$user['role']}{$action} was allowed");
                } catch (PageNotFoundException) {
                    $this->assertSame($user, model(UserModel::class)->find($user['id']));
                }
            }
        }
    }

    public function testDepartmentAdminSeesOnlyTheirDepartment(): void
    {
        $own   = $this->department('JTM');
        $admin = $this->user('department_admin', $own);
        $this->user('department_head', $own, ['name' => 'Own Head']);
        $this->user('officer', $this->department('HR'), ['name' => 'Foreign Officer']);
        $this->user('super_admin', null, ['name' => 'Top Admin']);

        // The search has OR conditions, which must not widen the list.
        foreach ([[], ['q' => 'e']] as $query) {
            $body = $this->actingAs($admin)->get('admin/users', $query)->response()->getBody();
            $this->assertStringContainsString('Own Head', $body);
            $this->assertStringNotContainsString('Foreign Officer', $body);
            $this->assertStringNotContainsString('Top Admin', $body);
        }
    }

    public function testNamesAreEscaped(): void
    {
        $this->user('officer', $this->department('JTM'), ['name' => '<script>alert(1)</script>']);

        $body = $this->actingAs($this->user('super_admin'))->get('admin/users')->response()->getBody();

        $this->assertStringNotContainsString('<script>alert(1)', $body);
        $this->assertStringContainsString('&lt;script&gt;alert(1)', $body);
    }
}
