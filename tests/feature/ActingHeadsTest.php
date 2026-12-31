<?php

use App\Models\LetterModel;
use App\Models\NotificationModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use Tests\Support\LetterTestCase;
use Tests\Support\TestLetterFiles;

/**
 * @internal
 */
final class ActingHeadsTest extends LetterTestCase
{
    /**
     * @var array<string, mixed>
     */
    private array $head;

    /**
     * @var array<string, mixed>
     */
    private array $officer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->head    = $this->user('department_head', $this->department, ['name' => 'Hana Head']);
        $this->officer = $this->user('officer', $this->department, ['name' => 'Omar Officer']);
    }

    public function testHeadAppointsAnOfficerForSomeDays(): void
    {
        $this->appoint($this->head)->assertRedirectTo(site_url('acting-heads'));
        $this->assertNull(session('errors'));
        $this->seeInDatabase('acting_heads', ['department_id' => $this->department, 'user_id' => $this->officer['id'], 'appointed_by' => $this->head['id'], 'ends_on' => $this->day(5)]);
        $this->seeInDatabase('audit_logs', ['action' => 'acting_head_appointed', 'user_id' => $this->head['id']]);

        $this->assertStringContainsString('Omar Officer', $this->body($this->head, 'acting-heads'));
        $this->assertStringContainsString('You are acting as Head of Department', $this->body($this->officer, '/'));
        $this->assertStringContainsString('Omar Officer is acting as Head of Department', $this->body($this->head, '/'));
        $this->assertStringContainsString('Omar Officer is acting as Head of Department', $this->body($this->admin, '/'));
        $this->assertStringNotContainsString('acting as Head', $this->body($this->user('viewer', $this->department), '/'));
    }

    public function testOnlyTheHeadOrASuperAdminAppoints(): void
    {
        $this->appoint($this->head);
        $this->db->table('acting_heads')->update(['ends_on' => $this->day(1)], ['id >' => 0]);
        $second = $this->user('officer', $this->department);
        $later  = ['officer' => (string) $second['id'], 'starts_on' => $this->day(10), 'ends_on' => $this->day(12)];

        // Someone who acts as head cannot pass that on.
        $this->assertFalse($this->opens($this->officer, 'acting-heads'));

        try {
            $this->appoint($this->officer, $later);
            $this->fail('An acting head could appoint someone.');
        } catch (PageNotFoundException) {
        }

        foreach ([$this->admin, $second] as $user) {
            $this->appoint($user, $later)->assertStatus(403);
        }

        $other = $this->department('HR');
        $this->appoint($this->user('department_head', $other), $later + ['department' => (string) $this->department]);
        $this->assertNotNull(session('errors'));
        $this->seeNumRecords(1, 'acting_heads', []);

        $super = $this->user('super_admin');
        $this->appoint($super, $later + ['department' => (string) $this->department])->assertRedirectTo(site_url("acting-heads?department={$this->department}"));
        $this->seeNumRecords(2, 'acting_heads', ['department_id' => $this->department]);
        $this->assertFalse($this->opens($super, 'acting-heads'));
    }

    public function testInvalidAppointmentsAreRefused(): void
    {
        foreach ([
            ['officer' => ''], ['officer' => (string) $this->admin['id']], ['officer' => (string) $this->user('viewer', $this->department)['id']],
            ['officer' => (string) $this->user('officer', $this->department('HR'))['id']], ['officer' => (string) $this->user('officer', $this->department, ['is_active' => 0])['id']],
            ['starts_on' => $this->day(-1)], ['starts_on' => '2026-02-30'], ['ends_on' => ''], ['ends_on' => $this->day(-1)], ['ends_on' => $this->day(400)], ['starts_on' => $this->day(6)],
        ] as $changes) {
            $this->appoint($this->head, $changes);
            $this->assertNotNull(session('errors'), json_encode($changes));
        }

        $this->seeNumRecords(0, 'acting_heads', []);

        $this->appoint($this->head);
        $second = (string) $this->user('officer', $this->department)['id'];
        $this->appoint($this->head, ['officer' => $second, 'starts_on' => $this->day(5), 'ends_on' => $this->day(8)]);
        $this->assertNotNull(session('errors'));
        $this->appoint($this->head, ['officer' => $second, 'starts_on' => $this->day(6), 'ends_on' => $this->day(8)]);
        $this->assertNull(session('errors'));
        $this->seeNumRecords(2, 'acting_heads', []);
    }

    public function testActingHeadHandlesIncomingLetters(): void
    {
        $id = $this->incoming(['confidentiality' => 'confidential']);
        $this->assertFalse($this->opens($this->officer, "incoming-letters/{$id}"));
        $this->assertFalse($this->opens($this->officer, 'reports'));

        $this->appoint($this->head);
        $this->assertTrue($this->opens($this->officer, "incoming-letters/{$id}"));
        $this->assertTrue($this->opens($this->officer, 'reports'));
        $this->act($this->officer, "incoming-letters/{$id}/distribute", ['officers' => [(string) $this->officer['id']], 'instruction' => 'Mine', 'due_date' => date('Y-m-d')]);
        $this->act($this->officer, "incoming-letters/{$id}/progress", ['status' => 'completed', 'progress_note' => 'Done']);
        $part = $this->db->table('letter_assignments')->get()->getRowArray();
        $this->act($this->officer, "incoming-letters/{$id}/reopen", ['assignment_id' => $part['id'], 'reopen_reason' => 'Too early']);

        // Only what was done as head is marked.
        $acting = array_column($this->db->table('letter_history')->where('letter_id', $id)->get()->getResultArray(), 'acting', 'action');
        $this->assertEquals(['registered' => 0, 'review_started' => 1, 'distributed' => 1, 'progress' => 0, 'reopened' => 1], $acting);
        $body = $this->body($this->head, "incoming-letters/{$id}");
        $this->assertStringContainsString('Omar Officer (Acting Head)', $body);
        $this->assertStringContainsString('Reopened by Omar Officer', html_entity_decode($body));
    }

    public function testActingHeadApprovesTheLettersOfOthersOnly(): void
    {
        $colleague = $this->user('officer', $this->department);
        $own       = $this->pending($this->officer, 'My own letter');
        $theirs    = $this->pending($colleague, 'Letter of a colleague');
        $this->appoint($this->head);

        $this->assertStringContainsString('outgoing-letters?status=pending_approval"', html_entity_decode($this->body($this->officer, '/')));
        $body = $this->body($this->officer, "outgoing-letters/{$own}");
        $this->assertStringNotContainsString("outgoing-letters/{$own}/approve", $body);
        $this->assertStringContainsString('You prepared this letter', $body);

        foreach (['approve' => [], 'return' => ['note' => 'No']] as $action => $data) {
            $this->actingAs($this->officer)->submit("outgoing-letters/{$own}/{$action}", $data + ['version' => $this->version($own)]);
            $this->assertNotNull(session('errors'));
            $this->assertSame('pending_approval', $this->letterStatus($own));
        }

        $this->act($this->officer, "outgoing-letters/{$theirs}/approve");
        $this->assertSame('approved', $this->letterStatus($theirs));
        $this->act($this->head, "outgoing-letters/{$own}/approve");
        $this->actingAs($this->officer)->submit("outgoing-letters/{$own}/revoke", ['note' => 'No', 'version' => $this->version($own)]);
        $this->assertSame('approved', $this->letterStatus($own));
        $this->assertSame(['approved' => 1], model(LetterModel::class)->outgoingWaiting(['acting_until' => $this->day(5)] + $this->officer));
    }

    public function testPowersFollowTheDates(): void
    {
        $id = $this->incoming(['confidentiality' => 'confidential']);
        $this->appoint($this->head, ['starts_on' => $this->day(2)]);
        $this->assertFalse($this->opens($this->officer, "incoming-letters/{$id}"));

        foreach ([[0, 0, true], [-3, 3, true], [-3, -1, false], [1, 3, false]] as [$from, $to, $expected]) {
            $this->db->table('acting_heads')->update(['starts_on' => $this->day($from), 'ends_on' => $this->day($to)], ['id >' => 0]);
            $this->assertSame($expected, $this->opens($this->officer, "incoming-letters/{$id}"), "{$from} {$to}");
        }

        $this->db->table('acting_heads')->update(['starts_on' => $this->day(0), 'ends_on' => $this->day(3)], ['id >' => 0]);

        // The powers belong to an officer of this department.
        foreach ([['role' => 'viewer'], ['department_id' => $this->department('HR')]] as $change) {
            $this->db->table('users')->update($change, ['id' => $this->officer['id']]);
            $this->assertFalse($this->opens($this->officer, "incoming-letters/{$id}"));
            $this->db->table('users')->update(['role' => 'officer', 'department_id' => $this->department], ['id' => $this->officer['id']]);
        }

        $this->assertTrue($this->opens($this->officer, "incoming-letters/{$id}"));
    }

    public function testStoppingEndsThePowersAtOnce(): void
    {
        $this->appoint($this->head);
        $appointment = $this->db->table('acting_heads')->get()->getRowArray()['id'];
        $id          = $this->incoming(['confidentiality' => 'confidential']);
        $this->assertSame([1, 1], [$this->unread($this->officer), $this->unread($this->head)]);

        try {
            $this->actingAs($this->user('department_head', $this->department('HR')))->submit("acting-heads/{$appointment}/stop");
            $this->fail('Another department could end the appointment.');
        } catch (PageNotFoundException) {
        }

        $this->actingAs($this->head)->submit("acting-heads/{$appointment}/stop");
        $this->assertFalse($this->opens($this->officer, "incoming-letters/{$id}"));
        $this->assertSame([0, 1], [$this->unread($this->officer), $this->unread($this->head)]);
        $this->seeInDatabase('acting_heads', ['id' => $appointment, 'ended_by' => $this->head['id']]);
        $this->assertStringContainsString('Ended early', $this->body($this->head, 'acting-heads'));

        // The days are free again.
        $this->appoint($this->head);
        $this->assertNull(session('errors'));
    }

    private function day(int $days): string
    {
        return date('Y-m-d', strtotime("{$days} days"));
    }

    /**
     * @param array<string, mixed>  $user
     * @param array<string, string> $changes
     */
    private function appoint(array $user, array $changes = []): \CodeIgniter\Test\TestResponse
    {
        return $this->actingAs($user)->submit('acting-heads', $changes + ['officer' => (string) $this->officer['id'], 'starts_on' => date('Y-m-d'), 'ends_on' => $this->day(5)]);
    }

    /**
     * @param array<string, mixed> $user
     */
    private function body(array $user, string $path): string
    {
        return (string) $this->actingAs($user)->get($path)->response()->getBody();
    }

    /**
     * @param array<string, mixed> $user
     */
    private function unread(array $user): int
    {
        return model(NotificationModel::class)->countUnread($user);
    }

    private function letterStatus(int $id): string
    {
        return $this->db->table('letters')->where('id', $id)->get()->getRowArray()['status'];
    }

    /**
     * @param array<string, mixed> $user
     * @param array<string, mixed> $data
     */
    private function act(array $user, string $path, array $data = []): void
    {
        $id = (int) (preg_match('~-letters/(\d+)~', $path, $m) === 1 ? $m[1] : 0);
        $this->actingAs($user)->submit($path, $data + ['version' => $id === 0 ? '' : $this->version($id)]);
        $this->assertNull(session('errors'), $path . json_encode(session('errors')));
    }

    /**
     * @param array<string, string> $changes
     */
    private function incoming(array $changes = []): int
    {
        return $this->create($this->admin, 'incoming-letters', $changes + ['received_date' => '2026-01-10', 'sender_name' => 'Sample Sender']);
    }

    /**
     * @param array<string, mixed> $user
     */
    private function pending(array $user, string $subject): int
    {
        $id = $this->create($user, 'outgoing-letters', ['subject' => $subject, 'external_recipients' => 'Agency']);
        $this->act($user, "outgoing-letters/{$id}/submit");

        return $id;
    }

    /**
     * @param array<string, mixed>  $user
     * @param array<string, string> $fields
     */
    private function create(array $user, string $path, array $fields): int
    {
        $this->files->next = TestLetterFiles::upload(self::PDF);
        $this->act($user, $path, $fields + [
            'reference_no' => 'REF/1', 'letter_date' => '2026-01-05', 'subject' => 'Sample subject', 'category' => 'action', 'priority' => 'normal', 'confidentiality' => 'normal',
        ]);
        $this->files->next = null;

        return (int) $this->db->table('letters')->selectMax('id')->get()->getRowArray()['id'];
    }
}
