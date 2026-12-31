<?php

use App\Models\LetterModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Test\TestResponse;
use Tests\Support\LetterTestCase;
use Tests\Support\TestLetterFiles;

/**
 * @internal
 */
final class OutgoingLettersTest extends LetterTestCase
{
    /**
     * @var array<string, mixed>
     */
    private array $officer;

    /**
     * @var array<string, mixed>
     */
    private array $head;

    protected function setUp(): void
    {
        parent::setUp();
        $this->officer = $this->user('officer', $this->department);
        $this->head    = $this->user('department_head', $this->department);
    }

    public function testLetterGoesFromDraftToArchive(): void
    {
        $id = $this->draft();
        $this->assertSame(['draft', null, 'outgoing'], [$this->letter($id)['status'], $this->letter($id)['registration_no'], $this->letter($id)['direction']]);

        $this->step($this->officer, $id, 'submit');
        $this->assertSame('pending_approval', $this->letter($id)['status']);
        $this->step($this->head, $id, 'approve');
        $this->assertSame(['approved', $this->number(1), (string) $this->head['id']], [$this->letter($id)['status'], $this->letter($id)['registration_no'], (string) $this->letter($id)['reviewed_by']]);

        $this->files->next = TestLetterFiles::upload(self::PDF . '%signed', 'signed.pdf');
        $this->step($this->officer, $id, 'sent', ['sent_date' => date('Y-m-d'), 'sent_method' => 'email']);
        $this->seeInDatabase('letters', ['id' => $id, 'status' => 'sent', 'sent_date' => date('Y-m-d'), 'sent_method' => 'email']);
        $this->seeInDatabase('attachments', ['letter_id' => $id, 'original_name' => 'signed.pdf', 'replaced_at' => null]);
        $this->seeNumRecords(2, 'attachments', ['letter_id' => $id]);

        foreach (['submit', 'cancel', 'sent'] as $action) {
            $this->step($this->officer, $id, $action, ['reason' => 'x', 'sent_date' => date('Y-m-d'), 'sent_method' => 'post']);
            $this->assertSame('sent', $this->letter($id)['status']);
        }

        $this->step($this->officer, $id, 'archive');
        $this->assertSame('archived', $this->letter($id)['status']);
        $actions = array_column($this->db->table('letter_history')->where('letter_id', $id)->orderBy('id')->get()->getResultArray(), 'action');
        $this->assertSame(['drafted', 'submitted', 'approved', 'sent', 'archived'], $actions);
    }

    public function testEachRoleOnlyDoesItsOwnPart(): void
    {
        foreach (['department_head', 'viewer', 'super_admin'] as $role) {
            $user = $this->user($role, $role === 'super_admin' ? null : $this->department);
            $this->actingAs($user)->get('outgoing-letters/create')->assertStatus(403);
            $this->files->next = TestLetterFiles::upload(self::PDF);
            $this->actingAs($user)->submit('outgoing-letters', $this->fields())->assertStatus(403);
        }

        $this->seeNumRecords(0, 'letters', []);
        $id = $this->draft();
        $this->step($this->officer, $id, 'submit');

        foreach ([$this->officer, $this->admin, $this->user('viewer', $this->department)] as $user) {
            foreach (['approve', 'return', 'revoke'] as $action) {
                $this->step($user, $id, $action, ['note' => 'x'])->assertStatus(403);
            }
        }

        // Only the person who prepared the letter takes it back.
        $this->assertRefused($this->admin, $id, 'withdraw');
        $this->step($this->head, $id, 'approve');
        $colleague = $this->user('officer', $this->department);
        $this->assertTrue($this->opens($colleague, "outgoing-letters/{$id}"));
        $this->assertRefused($colleague, $id, 'sent', ['sent_date' => date('Y-m-d'), 'sent_method' => 'post']);
        $this->assertFalse($this->opens($colleague, "outgoing-letters/{$id}/edit"));
        $this->assertSame('approved', $this->letter($id)['status']);
    }

    public function testWhoSeesALetter(): void
    {
        $normal       = $this->draft();
        $confidential = $this->draft(['confidentiality' => 'confidential', 'subject' => 'Secret plan']);
        $users        = [
            'drafter' => $this->officer, 'head' => $this->head, 'admin' => $this->admin,
            'officer' => $this->user('officer', $this->department), 'viewer' => $this->user('viewer', $this->department),
            'super'   => $this->user('super_admin'), 'other' => $this->user('department_head', $this->department('HR')),
        ];
        $sees = fn (int $id): array => array_keys(array_filter($users, fn (array $user): bool => $this->opens($user, "outgoing-letters/{$id}")));

        $this->assertSame(['drafter', 'head', 'admin'], $sees($normal));
        $this->assertSame(['drafter', 'head'], $sees($confidential));

        foreach ([$normal, $confidential] as $id) {
            $this->step($this->officer, $id, 'submit');
            $this->step($this->head, $id, 'approve');
        }

        $this->assertSame(['drafter', 'head', 'admin', 'officer', 'viewer', 'super'], $sees($normal));
        $this->assertSame(['drafter', 'head'], $sees($confidential));

        foreach ($users as $name => $user) {
            $body = $this->actingAs($user)->get('outgoing-letters')->response()->getBody();
            $this->assertSame(in_array($name, ['drafter', 'head'], true), str_contains($body, 'Secret plan'), $name);
        }

        // The other type of page does not open it either.
        $this->assertFalse($this->opens($this->head, "incoming-letters/{$normal}"));
    }

    public function testInvalidDraftsAreRejected(): void
    {
        $unready = $this->department('NEW');
        $cases   = [
            [['subject' => ''], 'subject'], [['reference_no' => str_repeat('x', 101)], 'reference_no'], [['letter_date' => '2026-02-30'], 'letter_date'],
            [['category' => 'x'], 'category'], [['confidentiality' => 'x'], 'confidentiality'], [['external_recipients' => " \n "], 'recipients'],
            [['external_recipients' => implode("\n", range(1, 21))], 'recipients'], [['external_recipients' => str_repeat('x', 151)], 'recipients'],
            [['departments' => [(string) $this->department]], 'recipients'], [['departments' => [(string) $unready]], 'recipients'], [['departments' => ['999999']], 'recipients'],
        ];

        foreach ($cases as [$changes, $field]) {
            $this->files->next = TestLetterFiles::upload(self::PDF);
            $this->actingAs($this->officer)->submit('outgoing-letters', $changes + $this->fields());
            $this->assertSame([$field], array_keys(session('errors')), json_encode($changes));
        }

        $this->files->next = TestLetterFiles::upload('text');
        $this->actingAs($this->officer)->submit('outgoing-letters', $this->fields());
        $this->assertSame(['attachment'], array_keys(session('errors')));
        $this->seeNumRecords(0, 'letters', []);
        $this->assertSame([], $this->storedFiles());
    }

    public function testRecipientsMayBeDepartmentsAndOutsiders(): void
    {
        $hr = $this->readyDepartment('HR');
        $id = $this->draft(['departments' => [(string) $hr], 'external_recipients' => "Sample Sdn. Bhd.\r\n\r\n <b>Agency</b> \nSample Sdn. Bhd."]);

        $names = array_column(model(App\Models\LetterRecipientModel::class)->forLetter($id), 'name');
        $this->assertSame(['HR Department', 'Sample Sdn. Bhd.', '<b>Agency</b>'], $names);
        $this->actingAs($this->officer)->get("outgoing-letters/{$id}")->assertSee('&lt;b&gt;Agency');

        $this->edit($id, ['departments' => [], 'external_recipients' => 'Another agency', 'subject' => 'New subject']);
        $history = $this->db->table('letter_history')->where(['letter_id' => $id, 'action' => 'edited'])->get()->getRowArray();
        $this->assertSame([
            ['old' => 'Sample subject', 'new' => 'New subject', 'field' => 'subject'],
            ['old' => 'HR Department, Sample Sdn. Bhd., <b>Agency</b>', 'new' => 'Another agency', 'field' => 'recipients'],
        ], array_map(static fn (array $c): array => ['old' => $c['old'], 'new' => $c['new'], 'field' => $c['field']], json_decode($history['changes'], true)));
        $this->seeNumRecords(1, 'letter_recipients', ['letter_id' => $id]);
    }

    public function testReturnedLetterIsCorrectedAndKeepsItsNumber(): void
    {
        $id = $this->draft();
        $this->step($this->officer, $id, 'submit');
        $this->edit($id, ['subject' => 'Too late']);
        $this->step($this->head, $id, 'return', ['note' => '']);
        $this->assertSame(['note'], array_keys(session('errors')));
        $this->assertSame(['pending_approval', 'Sample subject'], [$this->letter($id)['status'], $this->letter($id)['subject']]);

        $this->step($this->head, $id, 'return', ['note' => 'Fix the date']);
        $this->actingAs($this->officer)->get("outgoing-letters/{$id}")->assertSee('Fix the date');
        $this->edit($id, ['subject' => 'Corrected']);
        $this->assertSame(['returned', 'Corrected'], [$this->letter($id)['status'], $this->letter($id)['subject']]);
        $this->step($this->officer, $id, 'submit');
        $this->step($this->head, $id, 'approve');

        $this->step($this->head, $id, 'revoke', ['note' => 'Wrong recipient']);
        $this->assertSame(['returned', $this->number(1)], [$this->letter($id)['status'], $this->letter($id)['registration_no']]);
        $other = $this->approved();
        $this->assertSame($this->number(2), $this->letter($other)['registration_no']);
        $this->step($this->officer, $id, 'submit');
        $this->step($this->head, $id, 'approve');
        $this->assertSame(['approved', $this->number(1)], [$this->letter($id)['status'], $this->letter($id)['registration_no']]);
    }

    public function testNumberOfACancelledLetterIsUsedAgainOnlyOnce(): void
    {
        $id = $this->approved();
        $this->step($this->head, $id, 'revoke', ['note' => 'Not needed']);
        $this->step($this->officer, $id, 'cancel', ['reason' => 'Not needed']);
        $this->assertSame('cancelled', $this->letter($id)['status']);

        $next = $this->draft();
        $this->step($this->officer, $next, 'submit');
        $this->actingAs($this->head)->get("outgoing-letters/{$next}")->assertSee('Use ' . $this->number(1) . ' again');
        $this->step($this->head, $next, 'approve', ['reuse_letter_id' => (string) $id]);
        $this->assertSame([$this->number(1), (string) $id], [$this->letter($next)['registration_no'], (string) $this->letter($next)['replaces_letter_id']]);

        $third = $this->draft();
        $this->step($this->officer, $third, 'submit');
        $this->step($this->head, $third, 'approve', ['reuse_letter_id' => (string) $id]);
        $this->assertSame(['conflict' => lang('App.letters.numberTaken')], session('errors'));
        $this->step($this->head, $third, 'approve');
        $this->assertSame($this->number(2), $this->letter($third)['registration_no']);
    }

    public function testOldPagesCannotChangeALetter(): void
    {
        $id = $this->draft();
        $this->step($this->officer, $id, 'submit');
        $this->step($this->officer, $id, 'withdraw');
        $this->assertSame('draft', $this->letter($id)['status']);
        $this->step($this->officer, $id, 'submit');

        // The head opened the page before the letter was taken back and sent again.
        $this->step($this->head, $id, 'approve', ['version' => '2']);
        $this->assertSame(['conflict' => lang('App.letters.changedMeanwhile')], session('errors'));
        $this->assertSame(['pending_approval', null], [$this->letter($id)['status'], $this->letter($id)['registration_no']]);
        $this->seeNumRecords(0, 'number_sequences', []);
    }

    public function testDateAndMethodOfSendingAreChecked(): void
    {
        $id    = $this->approved();
        $cases = [
            [date('Y-m-d', strtotime('+1 day')), 'post', 'sent_date'], [date('Y-m-d', strtotime('-1 day')), 'post', 'sent_date'],
            ['', 'post', 'sent_date'], [date('Y-m-d'), 'pigeon', 'sent_method'],
        ];

        foreach ($cases as [$date, $method, $field]) {
            $this->step($this->officer, $id, 'sent', ['sent_date' => $date, 'sent_method' => $method]);
            $this->assertSame([$field], array_keys(session('errors')));
        }

        $this->assertSame('approved', $this->letter($id)['status']);
    }

    public function testReplacedPdfIsOnlyForThoseWhoLookAfterTheLetter(): void
    {
        $id  = $this->draft();
        $old = $this->db->table('attachments')->where('letter_id', $id)->get()->getRowArray();
        $this->edit($id, [], TestLetterFiles::upload(self::PDF . '%2', 'second.pdf'));
        $this->step($this->officer, $id, 'submit');
        $this->step($this->head, $id, 'approve');
        $new    = $this->db->table('attachments')->where(['letter_id' => $id, 'replaced_at' => null])->get()->getRowArray();
        $viewer = $this->user('viewer', $this->department);

        foreach ([$this->officer, $this->head, $this->admin] as $user) {
            $this->assertTrue($this->opens($user, "outgoing-letters/{$id}/attachments/{$old['id']}"));
        }

        $this->assertFalse($this->opens($viewer, "outgoing-letters/{$id}/attachments/{$old['id']}"));
        $this->assertTrue($this->opens($viewer, "outgoing-letters/{$id}/attachments/{$new['id']}"));
        $this->actingAs($viewer)->get("outgoing-letters/{$id}")->assertDontSee('Draft prepared');
    }

    public function testSearchAndFilters(): void
    {
        $this->draft(['subject' => 'Budget request', 'external_recipients' => 'Treasury']);
        $this->approved(['subject' => 'Hall booking', 'external_recipients' => 'City Council']);
        $list = fn (array $query): string => $this->actingAs($this->head)->get('outgoing-letters', $query)->response()->getBody();

        foreach ([['q' => 'treasury'], ['status' => 'draft'], ['q' => 'budget', 'status' => 'draft']] as $query) {
            $this->assertStringContainsString('Budget request', $list($query));
            $this->assertStringNotContainsString('Hall booking', $list($query));
        }

        $this->assertStringContainsString('Hall booking', $list(['q' => $this->number(1)]));
        $this->assertStringContainsString('Hall booking', $list(['q' => ['a'], 'status' => ['b']]));
        $body = $list(['q' => '"><script>alert(1)</script>']);
        $this->assertStringNotContainsString('<script>alert(1)', $body);
        $this->assertStringContainsString('No matching letters', $body);

        $this->draft(['subject' => 'From the admin'], $this->admin);
        $this->actingAs($this->officer)->get('outgoing-letters', ['mine' => '1'])->assertDontSee('From the admin');
    }

    public function testDashboardShowsWhatWaits(): void
    {
        $this->actingAs($this->head)->get('/')->assertDontSee('waiting for your approval');
        $id = $this->draft();
        $this->step($this->officer, $id, 'submit');
        $this->actingAs($this->head)->get('/')->assertSee('1 letter is waiting for your approval');
        $this->step($this->head, $id, 'approve');
        $this->actingAs($this->officer)->get('/')->assertSee('1 approved letter is ready to send');
        $this->actingAs($this->user('officer', $this->department))->get('/')->assertDontSee('ready to send');
        $this->actingAs($this->user('super_admin'))->get('/')->assertStatus(200);

        $this->step($this->officer, $id, 'sent', ['sent_date' => date('Y-m-d'), 'sent_method' => 'post']);
        $months = model(LetterModel::class)->monthlyOutgoing($this->officer, (int) date('Y'), 12);
        $this->assertSame(1, $months[(int) date('n') - 1]);
        $this->assertSame(1, array_sum($months));
    }

    public function testFormsAndPagesOpen(): void
    {
        $this->readyDepartment('HR');
        $id = $this->draft();
        $this->actingAs($this->officer)->get('outgoing-letters/create')->assertSee('HR Department');
        $this->actingAs($this->officer)->get("outgoing-letters/{$id}/edit")->assertSee('Sample Recipient');
        $this->assertFalse($this->opens($this->officer, 'outgoing-letters/999999'));
    }

    /**
     * @param array<string, mixed> $changes
     *
     * @return array<string, mixed>
     */
    private function fields(array $changes = []): array
    {
        return $changes + [
            'reference_no'        => 'REF/1',
            'letter_date'         => date('Y-m-d'),
            'subject'             => 'Sample subject',
            'category'            => 'information',
            'priority'            => 'normal',
            'confidentiality'     => 'normal',
            'external_recipients' => 'Sample Recipient',
        ];
    }

    /**
     * @param array<string, mixed>      $changes
     * @param array<string, mixed>|null $user
     */
    private function draft(array $changes = [], ?array $user = null): int
    {
        $this->files->next = TestLetterFiles::upload(self::PDF);
        $this->actingAs($user ?? $this->officer)->submit('outgoing-letters', $this->fields($changes));
        $this->files->next = null;
        $this->assertNull(session('errors'), json_encode(session('errors')));

        return (int) $this->db->table('letters')->selectMax('id')->get()->getRowArray()['id'];
    }

    /**
     * @param array<string, mixed> $changes
     */
    private function approved(array $changes = []): int
    {
        $id = $this->draft($changes);
        $this->step($this->officer, $id, 'submit');
        $this->step($this->head, $id, 'approve');

        return $id;
    }

    /**
     * @param array<string, mixed> $changes
     */
    private function edit(int $id, array $changes, mixed $file = null): TestResponse
    {
        $this->files->next = $file;
        $result            = $this->actingAs($this->officer)->submit("outgoing-letters/{$id}", $this->fields($changes) + ['version' => $this->version($id)]);
        $this->files->next = null;

        return $result;
    }

    /**
     * @param array<string, mixed>  $user
     * @param array<string, string> $data
     */
    private function step(array $user, int $id, string $action, array $data = []): TestResponse
    {
        $result            = $this->actingAs($user)->submit("outgoing-letters/{$id}/{$action}", $data + ['version' => $this->version($id)]);
        $this->files->next = null;

        return $result;
    }

    /**
     * @param array<string, mixed>  $user
     * @param array<string, string> $data
     */
    private function assertRefused(array $user, int $id, string $action, array $data = []): void
    {
        try {
            $this->step($user, $id, $action, $data);
            $this->fail("{$action} was allowed");
        } catch (PageNotFoundException) {
            $this->addToAssertionCount(1);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function letter(int $id): array
    {
        return $this->db->table('letters')->where('id', $id)->get()->getRowArray();
    }

    private function number(int $number): string
    {
        return sprintf('JTM/OUT/%s/%04d', date('Y'), $number);
    }

    private function readyDepartment(string $code): int
    {
        $id = $this->department($code);
        $this->user('department_admin', $id);
        $this->user('department_head', $id);

        return $id;
    }
}
