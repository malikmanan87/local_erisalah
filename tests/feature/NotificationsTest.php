<?php

use App\Models\NotificationModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use Tests\Support\LetterTestCase;
use Tests\Support\TestLetterFiles;

/**
 * @internal
 */
final class NotificationsTest extends LetterTestCase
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
        $this->head    = $this->user('department_head', $this->department);
        $this->officer = $this->user('officer', $this->department);
    }

    public function testIncomingLetterTellsWhoeverIsNext(): void
    {
        $viewer = $this->user('viewer', $this->department);
        $id     = $this->incoming();
        $this->assertSame(['review_needed'], $this->unread($this->head));
        $this->assertSame([], $this->unread($this->admin));

        // Opening the letter counts as reading.
        $this->actingAs($this->head)->get("incoming-letters/{$id}");
        $this->assertSame([], $this->unread($this->head));

        $this->act($this->head, "incoming-letters/{$id}/return", ['note' => 'Wrong date']);
        $this->assertSame(['letter_returned'], $this->unread($this->admin));
        $this->act($this->admin, "incoming-letters/{$id}", $this->incomingFields());
        $this->assertSame(['review_needed'], $this->unread($this->head));
        $this->assertSame([], $this->unread($this->admin));

        $this->distribute($id, $this->officer);
        $this->assertSame(['assigned'], $this->unread($this->officer));
        $this->act($this->officer, "incoming-letters/{$id}/delegate", ['officers' => [(string) $viewer['id']], 'instruction' => 'Help', 'due_date' => date('Y-m-d')]);
        $this->assertSame(['assigned'], $this->unread($viewer));

        $this->act($viewer, "incoming-letters/{$id}/progress", ['progress_note' => 'My remark']);
        $this->assertContains('remark_added', $this->unread($this->officer));
        $second = $this->user('officer', $this->department);
        $this->act($this->officer, "incoming-letters/{$id}/delegate", ['officers' => [(string) $second['id']], 'instruction' => 'Help', 'due_date' => date('Y-m-d')]);
        $this->act($second, "incoming-letters/{$id}/progress", ['status' => 'completed', 'progress_note' => 'Done']);
        $this->assertContains('part_completed', $this->unread($this->officer));
        $this->assertSame([], $this->unread($this->admin));
        $this->act($this->officer, "incoming-letters/{$id}/progress", ['status' => 'completed', 'progress_note' => 'Done']);
        $this->assertSame([['letter_completed'], ['letter_completed']], [$this->unread($this->admin), $this->unread($this->head)]);

        $this->db->table('notifications')->truncate();
        $assignment = $this->db->table('letter_assignments')->where('officer_id', $second['id'])->get()->getRowArray()['id'];
        $this->act($this->head, "incoming-letters/{$id}/reopen", ['assignment_id' => $assignment, 'reopen_reason' => 'More']);
        $this->assertSame([['part_reopened'], ['part_reopened']], [$this->unread($second), $this->unread($this->officer)]);
    }

    public function testConfidentialLettersAreOnlyAnnouncedToThoseWhoMayOpenThem(): void
    {
        $second = $this->user('department_admin', $this->department);
        $id     = $this->incoming(['confidentiality' => 'confidential', 'subject' => 'Secret matter']);
        $this->actingAs($this->head)->get("incoming-letters/{$id}");
        $this->act($this->head, "incoming-letters/{$id}/return", ['note' => 'Wrong date']);
        $this->assertSame([['letter_returned'], []], [$this->unread($this->admin), $this->unread($second)]);

        $body = $this->actingAs($this->admin)->get('notifications')->response()->getBody();
        $this->assertStringContainsString(lang('App.notifications.types.letter_returned'), $body);
        $this->assertStringNotContainsString('Secret matter', $body);
    }

    public function testTakenBackWorkLeavesNoNotification(): void
    {
        $id = $this->incoming();
        $this->distribute($id, $this->officer);
        $this->act($this->head, "incoming-letters/{$id}/recall");
        $this->seeNumRecords(0, 'notifications', ['user_id' => $this->officer['id']]);
    }

    public function testOutgoingLetterDeliveryAndReply(): void
    {
        $hr      = $this->department('HR');
        $hrAdmin = $this->user('department_admin', $hr);
        $other   = $this->user('department_admin', $hr);
        $hrHead  = $this->user('department_head', $hr);
        $id      = $this->outgoing($this->officer, $hr);

        $this->act($this->officer, "outgoing-letters/{$id}/submit");
        $this->assertSame(['approval_needed'], $this->unread($this->head));
        $this->act($this->officer, "outgoing-letters/{$id}/withdraw");
        $this->assertSame([], $this->unread($this->head));
        $this->act($this->officer, "outgoing-letters/{$id}/submit");
        $this->act($this->head, "outgoing-letters/{$id}/return", ['note' => 'Fix it']);
        $this->assertSame([['outgoing_returned'], []], [$this->unread($this->officer), $this->unread($this->head)]);
        $this->act($this->officer, "outgoing-letters/{$id}/submit");
        $this->act($this->head, "outgoing-letters/{$id}/approve");
        $this->assertContains('approved', $this->unread($this->officer));
        $this->assertSame([], $this->unread($this->head));

        $this->act($this->officer, "outgoing-letters/{$id}/sent");
        $this->assertSame([['delivery_waiting'], ['delivery_waiting']], [$this->unread($hrAdmin), $this->unread($other)]);
        $row = $this->db->table('notifications')->where('user_id', $hrAdmin['id'])->get()->getRowArray();
        $this->actingAs($hrAdmin)->get("notifications/{$row['id']}")->assertRedirectTo(site_url($row['path']));
        $this->actingAs($hrAdmin)->get($row['path'])->assertStatus(200);

        // One admin has handled it, so the other no longer has to.
        $this->act($hrAdmin, $row['path'] . '/receive');
        $this->assertSame([[], [], ['review_needed']], [$this->unread($hrAdmin), $this->unread($other), $this->unread($hrHead)]);

        $asked = (int) $this->db->table('letters')->selectMax('id')->get()->getRowArray()['id'];
        $this->actingAs($hrHead)->get("incoming-letters/{$asked}");
        $this->act($hrHead, "incoming-letters/{$asked}/distribute", ['officers' => [(string) $this->user('officer', $hr)['id']], 'instruction' => 'Reply', 'due_date' => date('Y-m-d')]);
        $reply = $this->outgoing($hrAdmin, $this->department, ['reply_to' => (string) $asked]);
        foreach (['submit' => $hrAdmin, 'approve' => $hrHead, 'sent' => $hrAdmin] as $action => $user) {
            $this->act($user, "outgoing-letters/{$reply}/{$action}");
        }
        $this->db->table('notifications')->where('user_id', $this->officer['id'])->delete();
        $delivery = $this->db->table('letter_recipients')->where('letter_id', $reply)->get()->getRowArray()['id'];
        $this->act($this->admin, "incoming-letters/deliveries/{$delivery}/receive");
        $this->assertSame(['reply_received'], $this->unread($this->officer));
    }

    public function testRejectedDeliveryIsReported(): void
    {
        $hr      = $this->department('HR');
        $hrAdmin = $this->user('department_admin', $hr);
        $this->user('department_head', $hr);
        $id = $this->outgoing($this->officer, $hr);
        foreach (['submit' => $this->officer, 'approve' => $this->head, 'sent' => $this->officer] as $action => $user) {
            $this->act($user, "outgoing-letters/{$id}/{$action}");
        }
        $delivery = $this->db->table('letter_recipients')->get()->getRowArray()['id'];
        $this->act($hrAdmin, "incoming-letters/deliveries/{$delivery}/reject", ['reject_reason' => 'Not ours']);
        $this->assertContains('delivery_rejected', $this->unread($this->officer));
        $this->assertSame(['delivery_rejected'], $this->unread($this->admin));
        $this->assertSame([], $this->unread($hrAdmin));
    }

    public function testRemindersFollowTheDueDateAndAreMadeOnce(): void
    {
        $id = $this->incoming();
        $this->distribute($id, $this->officer);
        $this->db->table('notifications')->truncate();
        $day    = static fn (int $days): string => date('Y-m-d', strtotime("{$days} days"));
        $change = fn (array $columns) => $this->db->table('letter_assignments')->where('letter_id', $id)->update($columns);

        // Assigned today: that was announced already.
        $change(['due_date' => $day(1)]);
        $this->actingAs($this->officer)->get('/');
        $this->assertSame([], $this->unread($this->officer));

        $change(['created_at' => $day(-5) . ' 09:00:00']);
        foreach ([4 => null, 3 => 'due_soon', 2 => 'due_soon', 1 => 'due_now', 0 => 'due_now', -1 => 'overdue'] as $days => $type) {
            $this->db->table('notifications')->truncate();
            $change(['due_date' => $day($days)]);
            $this->actingAs($this->officer)->get('/');
            $this->actingAs($this->officer)->get('/');
            $this->assertSame($type === null ? [] : [$type], $this->unread($this->officer), "{$days} days");
        }

        $this->actingAs($this->head)->get('/');
        $this->actingAs($this->head)->get('/');
        $this->assertSame(['letter_overdue'], $this->unread($this->head));

        $this->db->table('notifications')->truncate();
        $change(['status' => 'completed']);
        $this->actingAs($this->officer)->get('/');
        $this->actingAs($this->head)->get('/');
        $this->seeNumRecords(0, 'notifications', []);

        // An earlier check today is not repeated.
        $change(['status' => 'assigned']);
        $this->actingAs($this->officer, ['reminded_on' => date('Y-m-d')])->get('/');
        $this->seeNumRecords(0, 'notifications', []);
    }

    public function testListIsPrivateAndCanBeCleared(): void
    {
        $this->incoming(['subject' => 'First <b>one</b>']);
        $this->incoming();
        $page = $this->actingAs($this->head)->get('notifications')->response()->getBody();
        $this->assertStringContainsString('First &lt;b&gt;one', $page);
        $this->assertStringContainsString(lang('App.notifications.bell', [2]), html_entity_decode($page));

        $row = $this->db->table('notifications')->get()->getRowArray();
        $this->assertFalse($this->opens($this->officer, 'notifications/' . $row['id']));
        $this->actingAs($this->officer)->submit('notifications/read');
        $this->assertCount(2, $this->unread($this->head));

        // After a move to another department the old letters are out of sight.
        $this->db->table('users')->where('id', $this->head['id'])->update(['department_id' => $this->department('HR')]);
        $this->assertStringNotContainsString('First', $this->actingAs($this->head)->get('notifications')->response()->getBody());
        $this->db->table('users')->where('id', $this->head['id'])->update(['department_id' => $this->department]);

        $this->actingAs($this->head)->submit('notifications/read')->assertRedirectTo(site_url('notifications'));
        $this->assertSame([], $this->unread($this->head));
        $this->actingAs($this->user('super_admin'))->get('notifications')->assertSee('You have no notifications.');
        $this->expectException(PageNotFoundException::class);
        $this->actingAs($this->officer)->get('notifications/' . $row['id']);
    }

    /**
     * @param array<string, mixed> $user
     *
     * @return list<string> Types, oldest first
     */
    private function unread(array $user): array
    {
        return array_column(model(NotificationModel::class)->ownedBy($user)->where('read_at', null)->orderBy('id')->findAll(), 'type');
    }

    /**
     * @param array<string, mixed> $user
     * @param array<string, mixed> $data
     */
    private function act(array $user, string $path, array $data = []): void
    {
        $id = (int) (preg_match('~^(?:incoming|outgoing)-letters/(\d+)~', $path, $m) === 1 ? $m[1] : 0);
        $this->actingAs($user)->submit($path, $data + ['version' => $id === 0 ? '' : $this->version($id)]);
        $this->assertNull(session('errors'), $path . json_encode(session('errors')));
    }

    /**
     * @param array<string, mixed> $officer
     */
    private function distribute(int $id, array $officer): void
    {
        $this->actingAs($this->head)->get("incoming-letters/{$id}");
        $this->act($this->head, "incoming-letters/{$id}/distribute", ['officers' => [(string) $officer['id']], 'instruction' => 'Please reply', 'due_date' => date('Y-m-d')]);
    }

    /**
     * @param array<string, string> $changes
     *
     * @return array<string, string>
     */
    private function incomingFields(array $changes = []): array
    {
        return $changes + [
            'reference_no' => 'REF/1', 'letter_date' => '2026-01-05', 'received_date' => '2026-01-10', 'sender_name' => 'Sample Sender',
            'subject'      => 'Sample subject', 'category' => 'action', 'priority' => 'normal', 'confidentiality' => 'normal',
        ];
    }

    /**
     * @param array<string, string> $changes
     */
    private function incoming(array $changes = []): int
    {
        return $this->create($this->admin, 'incoming-letters', $this->incomingFields($changes));
    }

    /**
     * @param array<string, mixed>  $user
     * @param array<string, string> $changes
     */
    private function outgoing(array $user, int $department, array $changes = []): int
    {
        return $this->create($user, 'outgoing-letters', $changes + [
            'reference_no' => 'REF/1', 'letter_date' => date('Y-m-d'), 'subject' => 'Sample subject', 'category' => 'information',
            'priority'     => 'normal', 'confidentiality' => 'normal', 'departments' => [(string) $department],
        ]);
    }

    /**
     * @param array<string, mixed> $user
     * @param array<string, mixed> $fields
     */
    private function create(array $user, string $path, array $fields): int
    {
        $this->files->next = TestLetterFiles::upload(self::PDF);
        $this->act($user, $path, $fields);
        $this->files->next = null;

        return (int) $this->db->table('letters')->selectMax('id')->get()->getRowArray()['id'];
    }
}
