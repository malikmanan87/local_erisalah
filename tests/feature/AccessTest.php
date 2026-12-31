<?php

use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Test\TestResponse;
use Tests\Support\LetterTestCase;

/**
 * Every page and action, for every role. A new route must be added here before the tests pass.
 *
 * @internal
 */
final class AccessTest extends LetterTestCase
{
    private const SECRET = 'Subject nobody else may read';

    /**
     * S super admin, A department admin, H head, O officer, V viewer, - without login.
     * "1" stands for any number and "x" for any text.
     */
    private const ACCESS = [
        'GET login'                              => '-SAHOV',
        'POST login'                             => '-SAHOV',
        'POST language'                          => '-SAHOV',
        'GET logo/x'                             => '-SAHOV',
        'GET /'                                  => 'SAHOV',
        'POST logout'                            => 'SAHOV',
        'GET password'                           => 'SAHOV',
        'POST password'                          => 'SAHOV',
        'GET q/x'                                => 'SAHOV',
        'GET notifications'                      => 'SAHOV',
        'GET notifications/1'                    => 'SAHOV',
        'POST notifications/read'                => 'SAHOV',
        'GET incoming-letters'                   => 'SAHOV',
        'GET incoming-letters/export'            => 'SAHOV',
        'GET incoming-letters/1'                 => 'SAHOV',
        'GET incoming-letters/1/label'           => 'SAHOV',
        'GET incoming-letters/1/attachments/1'   => 'SAHOV',
        'GET incoming-letters/create'            => 'A',
        'POST incoming-letters'                  => 'A',
        'GET incoming-letters/1/edit'            => 'A',
        'POST incoming-letters/1'                => 'A',
        'POST incoming-letters/1/cancel'         => 'A',
        'POST incoming-letters/1/number'         => 'A',
        'POST incoming-letters/1/archive'        => 'A',
        'GET incoming-letters/deliveries'        => 'A',
        'GET incoming-letters/deliveries/1'      => 'A',
        'GET incoming-letters/deliveries/1/attachment' => 'A',
        'POST incoming-letters/deliveries/1/receive'   => 'A',
        'POST incoming-letters/deliveries/1/reject'    => 'A',
        'POST incoming-letters/1/progress'       => 'OV',
        'POST incoming-letters/1/delegate'       => 'O',
        'POST incoming-letters/1/delegate/withdraw' => 'O',
        'POST incoming-letters/1/return'         => 'H',
        'POST incoming-letters/1/distribute'     => 'H',
        'POST incoming-letters/1/recall'         => 'H',
        'POST incoming-letters/1/reopen'         => 'H',
        'POST incoming-letters/1/transfer'       => 'H',
        'POST incoming-letters/1/declassify'     => 'H',
        'GET outgoing-letters'                   => 'SAHOV',
        'GET outgoing-letters/export'            => 'SAHOV',
        'GET outgoing-letters/1'                 => 'SAHOV',
        'GET outgoing-letters/1/label'           => 'SAHOV',
        'GET outgoing-letters/1/attachments/1'   => 'SAHOV',
        'GET outgoing-letters/create'            => 'AO',
        'POST outgoing-letters'                  => 'AO',
        'GET outgoing-letters/1/edit'            => 'AO',
        'POST outgoing-letters/1'                => 'AO',
        'POST outgoing-letters/1/submit'         => 'AO',
        'POST outgoing-letters/1/withdraw'       => 'AO',
        'POST outgoing-letters/1/sent'           => 'AO',
        'POST outgoing-letters/1/archive'        => 'AO',
        'POST outgoing-letters/1/cancel'         => 'AO',
        'POST outgoing-letters/1/number'         => 'AH',
        'POST outgoing-letters/1/approve'        => 'H',
        'POST outgoing-letters/1/return'         => 'H',
        'POST outgoing-letters/1/revoke'         => 'H',
        'GET reports'                            => 'SAH',
        'GET reports/export'                     => 'SAH',
        'GET acting-heads'                       => 'SH',
        'POST acting-heads'                      => 'SH',
        'POST acting-heads/1/stop'               => 'SH',
        'GET settings'                           => 'A',
        'POST settings'                          => 'A',
        'GET admin/settings'                     => 'S',
        'POST admin/settings'                    => 'S',
        'GET admin/departments'                  => 'S',
        'POST admin/departments'                 => 'S',
        'GET admin/departments/create'           => 'S',
        'GET admin/departments/1/edit'           => 'S',
        'POST admin/departments/1'               => 'S',
        'POST admin/departments/1/toggle'        => 'S',
        'GET admin/users'                        => 'SA',
        'POST admin/users'                       => 'SA',
        'GET admin/users/create'                 => 'SA',
        'GET admin/users/1/edit'                 => 'SA',
        'POST admin/users/1'                     => 'SA',
        'POST admin/users/1/toggle'              => 'SA',
        'POST admin/users/1/reset-password'      => 'SA',
    ];

    /**
     * Enough for every form to get past its own checks.
     */
    private const FORM = [
        'note' => 'x', 'reason' => 'x', 'instruction' => 'x', 'status' => 'completed', 'progress_note' => 'x', 'running_no' => '77', 'number_reason' => 'x',
        'may_jump' => '1', 'reject_reason' => 'x', 'reopen_reason' => 'x', 'transfer_reason' => 'x', 'sent_method' => 'post', 'reference_no' => 'X/1', 'subject' => 'Changed',
        'sender_name' => 'x', 'category' => 'action', 'priority' => 'normal', 'confidentiality' => 'normal', 'external_recipients' => 'x', 'name' => 'Changed',
        'username' => 'changed', 'role' => 'viewer',
    ];

    public function testEveryRouteIsListed(): void
    {
        $routes = service('routes')->loadRoutes();
        $found  = [];

        foreach (['GET', 'POST', 'PUT', 'DELETE', 'PATCH', 'HEAD', 'OPTIONS'] as $method) {
            foreach (array_keys($routes->getRoutes($method)) as $path) {
                if (str_starts_with($path, '__')) {
                    continue;
                }

                foreach (str_contains($path, '(incoming|outgoing)') ? ['incoming', 'outgoing'] : [''] as $direction) {
                    $found[] = $method . ' ' . strtr($path, ['(incoming|outgoing)' => $direction, '([0-9]+)' => '1', '([^/]+)' => 'x', '([0-9a-f]{20})' => 'x']);
                }
            }
        }

        $listed = array_keys(self::ACCESS);
        sort($found);
        sort($listed);
        $this->assertSame($listed, $found);
    }

    public function testVisitorsReachOnlyTheLoginPage(): void
    {
        foreach (self::ACCESS as $route => $allowed) {
            $response = $this->visit(null, $route);

            if (! str_contains($allowed, '-')) {
                $this->assertNotNull($response, $route);
                $this->assertSame(site_url('login'), $response->getRedirectUrl(), $route);
            }
        }
    }

    public function testSuperAdmin(): void
    {
        $this->checkRole('S', $this->user('super_admin'));
    }

    public function testDepartmentAdmin(): void
    {
        $this->checkRole('A', $this->admin);
    }

    public function testHead(): void
    {
        $this->checkRole('H', $this->user('department_head', $this->department));
    }

    public function testOfficer(): void
    {
        $this->checkRole('O', $this->user('officer', $this->department));
    }

    public function testViewer(): void
    {
        $this->checkRole('V', $this->user('viewer', $this->department));
    }

    public function testActingHead(): void
    {
        $officer = $this->user('officer', $this->department);
        $this->act($officer);
        $this->checkRole('OH', $officer);
    }

    public function testOtherDepartmentsCanNeitherReadNorChangeAnything(): void
    {
        $ids   = $this->letters('normal');
        $other = $this->department('FIN');
        $this->assertFalse(in_array($other, [$this->department, $ids['receiver']], true));

        foreach (['department_admin', 'department_head', 'officer', 'viewer', 'acting'] as $role) {
            $user = $this->user($role === 'acting' ? 'officer' : $role, $other);

            if ($role === 'acting') {
                $this->act($user);
            }

            $this->checkUntouched($user, $ids);
        }
    }

    public function testColleaguesCanNeitherReadNorChangeAConfidentialLetter(): void
    {
        $ids = $this->letters('confidential');

        foreach (['department_admin', 'officer', 'viewer', 'super_admin'] as $role) {
            $this->checkUntouched($this->user($role, $role === 'super_admin' ? null : $this->department), array_intersect_key($ids, ['incoming' => 1, 'outgoing' => 1, 'attachment' => 1, 'outgoing_attachment' => 1, 'assignment' => 1]));
        }
    }

    public function testDepartmentAdminCannotTakeOverAnActingHead(): void
    {
        $officer = $this->user('officer', $this->department, ['name' => 'Omar Officer']);
        $this->assertTrue($this->opens($this->admin, "admin/users/{$officer['id']}/edit"));
        $this->act($officer, '+3 days');
        $before = $this->rows('users');

        foreach (['GET admin/users/1/edit', 'POST admin/users/1', 'POST admin/users/1/toggle', 'POST admin/users/1/reset-password'] as $route) {
            $this->assertNull($this->visit($this->admin, str_replace('/1', '/' . $officer['id'], $route)), $route);
        }

        $this->assertSame($before, $this->rows('users'));
        $this->actingAs($this->admin)->get('admin/users')->assertSee('managed by the Super Admin');
        $this->assertTrue($this->opens($this->user('super_admin'), "admin/users/{$officer['id']}/edit"));

        $this->db->table('acting_heads')->update(['ended_at' => date('Y-m-d H:i:s')], ['user_id' => $officer['id']]);
        $this->assertTrue($this->opens($this->admin, "admin/users/{$officer['id']}/edit"));
    }

    public function testWorkOfAFormerDepartmentIsNotShown(): void
    {
        $this->letters('confidential');
        $officer = $this->db->table('letter_assignments')->select('users.*')->join('users', 'users.id = letter_assignments.officer_id')->get()->getRowArray();
        $this->assertStringContainsString(self::SECRET, $this->actingAs($officer)->get('/')->response()->getBody());

        $this->db->table('users')->update(['department_id' => $this->department('FIN')], ['id' => $officer['id']]);
        $this->assertStringNotContainsString(self::SECRET, $this->actingAs($officer)->get('/')->response()->getBody());
    }

    public function testFormsNeedTheTokenOfTheSession(): void
    {
        $name = $this->admin['name'];

        foreach ([[], [csrf_token() => 'wrong'], [csrf_token() => ['array']]] as $data) {
            $this->actingAs($this->admin)->post('language', $data + ['locale' => 'ms'])->assertRedirect();
            $this->assertNotNull(session('error'));
            $this->assertNull(session('locale'));
        }

        $this->actingAs($this->admin, ['error' => 'refused'])->get('/')->assertSee('The form was not sent');

        // Two tabs with the same token both work.
        $token = service('security')->getHash();
        $this->actingAs($this->admin)->submit('language', ['locale' => 'ms']);
        $this->assertSame($token, service('security')->getHash());
        $this->submit('login', ['username' => $this->admin['username'], 'password' => self::PASSWORD]);
        $this->assertNotSame($token, service('security')->getHash());
        $this->assertSame($name, $this->db->table('users')->where('id', session('user_id'))->get()->getRowArray()['name']);
    }

    public function testPagesCannotBeFramedOrRunForeignScripts(): void
    {
        $response = $this->actingAs($this->admin)->get('/')->response();
        $response->getCSP()->finalize($response);
        $policy = $response->getHeaderLine('Content-Security-Policy');

        $this->assertSame('SAMEORIGIN', $response->getHeaderLine('X-Frame-Options'));
        $this->assertSame('nosniff', $response->getHeaderLine('X-Content-Type-Options'));
        $this->assertStringContainsString("script-src 'self'", $policy);
        $this->assertStringContainsString("frame-ancestors 'self'", $policy);
        $this->assertStringNotContainsString('unsafe-inline', $policy);
        $this->assertStringContainsString('no-store', $response->getHeaderLine('Cache-Control'));
    }

    public function testSessionCookieIsPrivate(): void
    {
        $this->assertFalse(config('Cookie', false)->secure);
        $app          = config('App');
        $url          = $app->baseURL;
        $app->baseURL = 'https://example.test/';

        try {
            $cookie = config('Cookie', false);
            $this->assertTrue($cookie->secure);
            $this->assertTrue($cookie->httponly);
        } finally {
            $app->baseURL = $url;
        }
    }

    /**
     * @param array<string, mixed> $user
     */
    private function checkRole(string $letters, array $user): void
    {
        foreach (self::ACCESS as $route => $allowed) {
            if ($route === 'POST login') {
                continue;
            }

            // Nothing has this number, so nothing is changed.
            $response = $this->visit($user, preg_replace('#/1(?=/|$)#', '/999999', $route));
            $refused  = $response !== null && $response->response()->getStatusCode() === 403;
            $this->assertSame(strpbrk($allowed, $letters) === false, $refused, "{$letters}: {$route}");

            if ($response !== null) {
                $this->assertLessThan(500, $response->response()->getStatusCode(), $route);
            }
        }
    }

    /**
     * @param array<string, mixed>       $user
     * @param array<string, int|string> $ids
     */
    private function checkUntouched(array $user, array $ids): void
    {
        $tables = ['letters', 'letter_assignments', 'assignment_updates', 'letter_recipients', 'letter_history', 'attachments', 'users', 'departments', 'acting_heads', 'notifications', 'number_sequences'];
        $before = array_map($this->rows(...), $tables);
        $tried  = 0;

        foreach (array_keys(self::ACCESS) as $route) {
            $path = match (true) {
                str_contains($route, 'deliveries/1')                                       => isset($ids['delivery']) ? str_replace('/1', "/{$ids['delivery']}", $route) : null,
                str_contains($route, 'incoming-letters/1')                                 => str_replace(['letters/1', 'attachments/1'], ["letters/{$ids['incoming']}", "attachments/{$ids['attachment']}"], $route),
                str_contains($route, 'outgoing-letters/1')                                 => str_replace(['letters/1', 'attachments/1'], ["letters/{$ids['outgoing']}", "attachments/{$ids['outgoing_attachment']}"], $route),
                str_contains($route, 'notifications/1') && isset($ids['notification'])     => "GET notifications/{$ids['notification']}",
                str_contains($route, 'users/1') && isset($ids['user'])                     => str_replace('/1', "/{$ids['user']}", $route),
                str_contains($route, 'acting-heads/1') && isset($ids['appointment'])       => str_replace('/1', "/{$ids['appointment']}", $route),
                str_contains($route, 'departments/1') && isset($ids['receiver'])           => str_replace('/1', "/{$ids['receiver']}", $route),
                in_array($route, ['GET /', 'GET incoming-letters', 'GET outgoing-letters', 'GET notifications', 'GET reports'], true) => $route,
                default                                                                    => null,
            };

            if ($path === null) {
                continue;
            }

            $tried++;
            $response = $this->visit($user, $path, [
                'officers' => [(string) $user['id']], 'officer' => (string) $user['id'], 'transfer_officer' => (string) $user['id'], 'assignment_id' => (string) $ids['assignment'],
                'due_date' => date('Y-m-d'), 'transfer_due_date' => date('Y-m-d'), 'sent_date' => date('Y-m-d'), 'letter_date' => date('Y-m-d'), 'received_date' => date('Y-m-d'), 'version' => '1',
            ] + self::FORM);
            $body = $response?->response()->getBody() ?? '';
            $this->assertStringNotContainsString(self::SECRET, is_string($body) ? $body : '', "{$user['role']}: {$path}");

            if (preg_match('#letters/\d+$|/label|/attachment|/edit#', $path) === 1 && str_starts_with($path, 'GET')) {
                $this->assertNotSame(200, $response?->response()->getStatusCode(), "{$user['role']}: {$path}");
            }
        }

        $this->assertGreaterThan(30, $tried);
        $this->assertSame($before, array_map($this->rows(...), $tables), $user['role']);
    }

    /**
     * An incoming letter with an officer, and an outgoing letter on its way to HR, both with a PDF.
     *
     * @return array<string, int>
     */
    private function letters(string $confidentiality): array
    {
        $hr      = $this->department('HR');
        $officer = $this->user('officer', $this->department);
        $head    = $this->user('department_head', $this->department);
        $now     = date('Y-m-d H:i:s');
        $row     = [
            'department_id' => $this->department, 'running_no' => 1, 'number_base' => 'X/{NO}', 'number_year' => (int) date('Y'), 'reference_no' => 'R', 'letter_date' => '2026-01-05', 'subject' => self::SECRET,
            'category'      => 'action', 'priority' => 'normal', 'confidentiality' => $confidentiality, 'created_by' => $this->admin['id'], 'created_at' => $now, 'version' => 1,
        ];
        $add = function (string $table, array $values): int {
            $this->db->table($table)->insert($values);

            return (int) $this->db->insertID();
        };
        @mkdir($this->folder . date('Y'), 0700, true);
        file_put_contents($this->folder . date('Y') . '/a.pdf', self::PDF);
        file_put_contents($this->folder . date('Y') . '/b.pdf', self::PDF);
        $file = ['original_name' => 'a.pdf', 'stored_name' => date('Y') . '/a.pdf', 'size' => 9, 'sha256' => str_repeat('a', 64), 'uploaded_by' => $this->admin['id'], 'created_at' => $now];

        $ids             = ['receiver' => $hr, 'user' => (int) $officer['id']];
        $ids['incoming'] = $add('letters', $row + ['direction' => 'incoming', 'registration_no' => 'X/1', 'received_date' => '2026-01-06', 'sender_name' => 'Sender', 'status' => 'distributed']);
        $ids['outgoing'] = $add('letters', $row + ['direction' => 'outgoing', 'registration_no' => 'X/2', 'status' => 'sent', 'sent_date' => '2026-01-06', 'sent_method' => 'system', 'reviewed_by' => $head['id'], 'reviewed_at' => $now]);
        $ids['attachment']          = $add('attachments', $file + ['letter_id' => $ids['incoming']]);
        $ids['outgoing_attachment'] = $add('attachments', ['letter_id' => $ids['outgoing'], 'stored_name' => date('Y') . '/b.pdf'] + $file);
        $ids['assignment']          = $add('letter_assignments', ['letter_id' => $ids['incoming'], 'officer_id' => $officer['id'], 'assigned_by' => $head['id'], 'instruction' => self::SECRET, 'due_date' => date('Y-m-d'), 'status' => 'assigned', 'created_at' => $now]);
        $ids['delivery']            = $add('letter_recipients', ['letter_id' => $ids['outgoing'], 'department_id' => $hr, 'status' => 'pending']);
        $ids['notification']        = $add('notifications', ['user_id' => $officer['id'], 'department_id' => $this->department, 'letter_id' => $ids['incoming'], 'type' => 'assigned', 'path' => 'incoming-letters/' . $ids['incoming'], 'created_at' => $now]);
        $ids['appointment']         = $this->act($officer);

        // The right people do get in, so a refusal below means something.
        foreach ([[$this->admin, "incoming-letters/{$ids['incoming']}"], [$officer, "incoming-letters/{$ids['incoming']}/attachments/{$ids['attachment']}"], [$head, "outgoing-letters/{$ids['outgoing']}/attachments/{$ids['outgoing_attachment']}"], [$this->user('department_admin', $hr), "incoming-letters/deliveries/{$ids['delivery']}"]] as [$user, $path]) {
            $this->assertTrue($this->opens($user, $path), $path);
        }

        return $ids;
    }

    /**
     * @param array<string, mixed> $officer
     */
    private function act(array $officer, string $from = 'today'): int
    {
        $this->db->table('acting_heads')->insert([
            'department_id' => $officer['department_id'], 'user_id' => $officer['id'], 'starts_on' => date('Y-m-d', strtotime($from)), 'ends_on' => date('Y-m-d', strtotime('+9 days')),
            'appointed_by'  => $officer['id'], 'created_at' => date('Y-m-d H:i:s'),
        ]);

        return (int) $this->db->insertID();
    }

    /**
     * @return list<array<string, mixed>> Without the time of the last visit
     */
    private function rows(string $table): array
    {
        return array_map(static fn (array $row): array => array_diff_key($row, ['last_login_at' => 1, 'locale' => 1]), $this->db->table($table)->orderBy(1, '', false)->get()->getResultArray());
    }

    /**
     * @param array<string, mixed>|null $user
     * @param array<string, mixed>      $data
     *
     * @return TestResponse|null Null when the page does not exist for this user
     */
    private function visit(?array $user, string $route, array $data = []): ?TestResponse
    {
        [$method, $path] = explode(' ', str_replace('q/x', 'q/' . str_repeat('0', 20), $route), 2);

        if ($user === null) {
            $this->withSession([]);
        } else {
            $this->actingAs($user);
        }

        try {
            return $method === 'GET' ? $this->get($path) : $this->submit($path, $data);
        } catch (PageNotFoundException) {
            return null;
        }
    }
}
