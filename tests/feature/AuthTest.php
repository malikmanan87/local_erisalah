<?php

use App\Database\Seeds\DemoSeeder;
use App\Libraries\DemoAccounts;
use App\Models\UserModel;
use Tests\Support\FeatureTestCase;

/**
 * @internal
 */
final class AuthTest extends FeatureTestCase
{
    public function testEveryPageNeedsLogin(): void
    {
        foreach (['/', 'incoming-letters', 'outgoing-letters/create', 'password', 'admin/users', 'admin/departments'] as $path) {
            $this->withSession([])->get($path)->assertRedirectTo(site_url('login'));
        }
    }

    public function testLoginWithCorrectPassword(): void
    {
        $user   = $this->user('super_admin');
        $result = $this->submit('login', ['username' => strtoupper($user['username']), 'password' => self::PASSWORD]);

        $result->assertRedirectTo(site_url('/'));
        $this->assertSame((int) $user['id'], session('user_id'));
        $this->seeInDatabase('audit_logs', ['action' => 'login', 'user_id' => $user['id']]);
    }

    public function testLoginFailuresLookTheSame(): void
    {
        $user     = $this->user('super_admin');
        $inactive = $this->user('super_admin', null, ['is_active' => 0]);
        $closed   = $this->user('officer', $this->department('OLD', false));
        $attempts = [
            [$user['username'], 'wrong password'],
            ['nobody', self::PASSWORD],
            [$inactive['username'], self::PASSWORD],
            [$closed['username'], self::PASSWORD],
            ['', ''],
        ];

        foreach ($attempts as [$username, $password]) {
            $this->withSession([])->submit('login', ['username' => $username, 'password' => $password])
                ->assertRedirectTo(site_url('login'));
            $this->assertNull(session('user_id'));
            $this->assertSame(['login' => lang('App.auth.failed')], session('errors'));
        }
    }

    public function testRepeatedLoginAttemptsAreBlocked(): void
    {
        $user = $this->user('super_admin');

        for ($i = 0; $i < 5; $i++) {
            $this->withSession([])->submit('login', ['username' => $user['username'], 'password' => 'wrong password']);
        }

        $this->withSession([])->submit('login', ['username' => $user['username'], 'password' => self::PASSWORD]);

        $this->assertNull(session('user_id'));
        $this->assertSame(['login' => lang('App.auth.tooMany')], session('errors'));
    }

    public function testEmptyIdDoesNotUseUpTheLimitOfTheWholeAddress(): void
    {
        $this->withSession([])->submit('login', ['username' => '', 'password' => '']);

        foreach (range(1, 8) as $i) {
            $this->withSession([])->submit('login', ['username' => 'person' . $i, 'password' => 'wrong password']);
            $this->assertSame(['login' => lang('App.auth.failed')], session('errors'));
        }
    }

    public function testDeactivatedUserLosesAccessAtOnce(): void
    {
        $user = $this->user('super_admin');
        $this->actingAs($user)->get('/')->assertStatus(200);

        model(UserModel::class)->update($user['id'], ['is_active' => 0]);

        $this->actingAs($user)->get('/')->assertRedirectTo(site_url('login'));
    }

    public function testPasswordChangeEndsOtherSessions(): void
    {
        $user = $this->user('super_admin');

        $this->actingAs($user)->submit('password', [
            'current_password' => self::PASSWORD,
            'new_password'     => 'a brand new one',
            'confirm_password' => 'a brand new one',
        ])->assertRedirectTo(site_url('/'));

        // The old session key no longer matches.
        $this->actingAs($user)->get('/')->assertRedirectTo(site_url('login'));
        $this->actingAs(model(UserModel::class)->find($user['id']))->get('/')->assertStatus(200);
    }

    public function testInvalidPasswordChangesAreRejected(): void
    {
        $user = $this->user('super_admin');

        foreach ([['wrong', 'long enough 1', 'long enough 1'], [self::PASSWORD, 'short', 'short'], [self::PASSWORD, 'long enough 1', 'different 123'], [self::PASSWORD, self::PASSWORD, self::PASSWORD]] as [$current, $new, $confirm]) {
            $this->actingAs($user)->submit('password', ['current_password' => $current, 'new_password' => $new, 'confirm_password' => $confirm])
                ->assertRedirectTo(site_url('password'));
        }

        $this->assertSame($user['password_hash'], model(UserModel::class)->find($user['id'])['password_hash']);
    }

    public function testTemporaryPasswordMustBeChangedFirst(): void
    {
        $user = $this->user('super_admin', null, ['must_change_password' => 1]);

        $this->actingAs($user)->get('admin/users')->assertRedirectTo(site_url('password'));
        $this->actingAs($user)->get('password')->assertStatus(200);
    }

    public function testDemoLoginIsOfferedOnlyOnADevelopmentComputer(): void
    {
        $this->seed(DemoSeeder::class);
        $demo = new DemoAccounts();

        $this->assertSame([], $demo->forLogin('production', '127.0.0.1'));
        $this->assertSame([], $demo->forLogin('testing', '127.0.0.1'));
        $this->assertSame([], $demo->forLogin('development', '10.0.20.30'));

        $groups = $demo->forLogin('development', '::1');
        $this->assertSame(['', 'JTM', 'HR'], array_keys($groups));
        $this->assertSame([1, 4, 4], array_values(array_map(count(...), $groups)));

        foreach (array_merge(...array_values($groups)) as $user) {
            $this->assertTrue(password_verify(DemoAccounts::PASSWORD, $user['password_hash']));
        }

        $this->withSession([])->get('login')->assertDontSee('Demo login');
    }

    public function testLogoutEndsTheSession(): void
    {
        $this->actingAs($this->user('super_admin'))->submit('logout')->assertRedirectTo(site_url('login'));
        $this->assertNull(session('user_id'));
    }
}
