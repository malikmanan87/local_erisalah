<?php

use App\Models\LetterModel;
use App\Models\LetterRecipientModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Test\TestResponse;
use Tests\Support\LetterTestCase;
use Tests\Support\TestLetterFiles;

/**
 * JTM sends letters to HR.
 *
 * @internal
 */
final class DeliveriesTest extends LetterTestCase
{
    private int $hr;
    private TestResponse $replyResult;

    /**
     * @var array<string, mixed>
     */
    private array $head;

    /**
     * @var array<string, mixed>
     */
    private array $hrAdmin;

    /**
     * @var array<string, mixed>
     */
    private array $hrHead;

    protected function setUp(): void
    {
        parent::setUp();
        $this->head    = $this->user('department_head', $this->department);
        $this->hr      = $this->department('HR');
        $this->hrAdmin = $this->user('department_admin', $this->hr, ['name' => 'Hidden Receiver']);
        $this->hrHead  = $this->user('department_head', $this->hr);
    }

    public function testDepartmentReceivesTheLetterAsItsOwn(): void
    {
        $id = $this->approved(['priority' => 'urgent', 'subject' => 'Yearly plan']);
        $this->assertSame([], model(LetterRecipientModel::class)->pendingFor($this->hr));
        $this->send($id);
        $this->seeInDatabase('letters', ['id' => $id, 'status' => 'sent', 'sent_method' => 'system', 'sent_date' => date('Y-m-d')]);

        $delivery = $this->delivery();
        $path     = "incoming-letters/deliveries/{$delivery['id']}";
        $this->actingAs($this->hrAdmin)->get('/')->assertSee('1 letter is waiting to be received');
        $this->actingAs($this->hrAdmin)->get('incoming-letters/deliveries')->assertSee('Yearly plan');
        $this->actingAs($this->hrAdmin)->get($path)->assertSee('JTM Department');
        $this->assertTrue($this->opens($this->hrAdmin, $path . '/attachment'));

        $this->actingAs($this->hrAdmin)->submit($path . '/receive');
        $letter = $this->db->table('letters')->where(['department_id' => $this->hr, 'direction' => 'incoming'])->get()->getRowArray();
        $this->assertSame(
            ['HR/IN/' . date('Y') . '/0001', 'REF/1', 'JTM Department', 'Yearly plan', 'urgent', 'new', date('Y-m-d'), (string) $this->hrAdmin['id']],
            [$letter['registration_no'], $letter['reference_no'], $letter['sender_name'], $letter['subject'], $letter['priority'], $letter['status'], $letter['received_date'], (string) $letter['created_by']],
        );

        // Each department keeps its own copy of the PDF.
        $files = $this->db->table('attachments')->orderBy('id')->get()->getResultArray();
        $this->assertCount(2, $files);
        $this->assertNotSame($files[0]['stored_name'], $files[1]['stored_name']);
        $this->assertSame($files[0]['sha256'], hash_file('sha256', $this->folder . $files[1]['stored_name']));
        $this->actingAs($this->hrHead)->get("incoming-letters/{$letter['id']}")->assertSee('JTM/OUT/' . date('Y') . '/0001');

        // The sender follows the state, but not who handles the letter.
        $body = $this->senderPage($id);
        $this->assertStringContainsString('Received', $body);
        $this->assertStringNotContainsString('Hidden Receiver', $body);
        $this->db->table('letters')->update(['status' => 'completed'], ['id' => $letter['id']]);
        $this->assertSame('completed', model(LetterRecipientModel::class)->forLetter($id)[0]['delivery']);
        $this->assertFalse($this->opens($this->head, "incoming-letters/{$letter['id']}"));
    }

    public function testRejectedLetterGoesBackWithAReason(): void
    {
        $id = $this->approved();
        $this->send($id);
        $path = 'incoming-letters/deliveries/' . $this->delivery()['id'];

        $this->actingAs($this->hrAdmin)->submit($path . '/reject', ['reject_reason' => '']);
        $this->assertSame(['reject_reason'], array_keys(session('errors')));
        $this->actingAs($this->hrAdmin)->submit($path . '/reject', ['reject_reason' => 'Not <b>ours</b>']);
        $this->seeInDatabase('letter_recipients', ['letter_id' => $id, 'status' => 'rejected', 'reject_reason' => 'Not <b>ours</b>']);
        $this->seeInDatabase('audit_logs', ['action' => 'delivery_rejected', 'subject_id' => $id, 'user_id' => $this->hrAdmin['id']]);

        $body = $this->senderPage($id);
        $this->assertStringContainsString('Not &lt;b&gt;ours', $body);
        $this->assertStringNotContainsString('Hidden Receiver', $body);
        $this->actingAs($this->admin)->get('/')->assertSee('1 sent letter was rejected');
        $this->actingAs($this->admin)->get('outgoing-letters')->assertSee('Rejected');

        // Too late to receive it after all.
        $this->actingAs($this->hrAdmin)->submit($path . '/receive');
        $this->assertSame(['conflict' => lang('App.letters.deliveryHandled')], session('errors'));
        $this->seeNumRecords(1, 'letters', []);
        $this->assertCount(1, $this->storedFiles());
    }

    public function testOnlyTheReceivingAdminAnswers(): void
    {
        $id = $this->approved();
        $this->send($id);
        $path = 'incoming-letters/deliveries/' . $this->delivery()['id'];

        foreach ([$this->hrHead, $this->user('officer', $this->hr), $this->user('viewer', $this->hr), $this->user('super_admin')] as $user) {
            foreach (['/receive', '/reject'] as $action) {
                $this->actingAs($user)->submit($path . $action, ['reject_reason' => 'x'])->assertStatus(403);
            }
            $this->actingAs($user)->get($path)->assertStatus(403);
            $this->actingAs($user)->get($path . '/attachment')->assertStatus(403);
        }

        foreach ([$this->admin, $this->user('department_admin', $this->department('FIN'))] as $user) {
            $this->actingAs($user)->submit($path . '/receive');
            $this->assertSame(['conflict' => lang('App.letters.deliveryHandled')], session('errors'));
            $this->assertFalse($this->opens($user, $path . '/attachment'));
        }

        $this->assertSame('pending', $this->db->table('letter_recipients')->get()->getRowArray()['status']);

        // Receiving twice makes one letter.
        $this->actingAs($this->hrAdmin)->submit($path . '/receive');
        $this->actingAs($this->hrAdmin)->submit($path . '/receive');
        $this->seeNumRecords(2, 'letters', []);
    }

    public function testReceiverCannotChangeWhatTheSenderWrote(): void
    {
        $id = $this->approved(['confidentiality' => 'confidential']);
        $this->send($id);
        $this->actingAs($this->hrAdmin)->submit('incoming-letters/deliveries/' . $this->delivery()['id'] . '/receive');
        $letter = $this->db->table('letters')->where('department_id', $this->hr)->get()->getRowArray();

        $this->files->next = TestLetterFiles::upload(self::PDF . '%other');
        $this->actingAs($this->hrAdmin)->get("incoming-letters/{$letter['id']}/edit")->assertSee('readonly');
        $this->actingAs($this->hrAdmin)->submit("incoming-letters/{$letter['id']}", [
            'version'  => $letter['version'], 'reference_no' => 'FAKE', 'letter_date' => '2020-01-01', 'received_date' => date('Y-m-d'), 'sender_name' => 'Somebody', 'subject' => 'Changed',
            'category' => 'action', 'priority' => 'immediate', 'confidentiality' => 'confidential',
        ]);
        $this->files->next = null;
        $this->seeInDatabase('letters', ['id' => $letter['id'], 'reference_no' => 'REF/1', 'sender_name' => 'JTM Department', 'subject' => 'Sample subject', 'letter_date' => $letter['letter_date'], 'category' => 'action', 'priority' => 'immediate']);
        $this->seeNumRecords(1, 'attachments', ['letter_id' => $letter['id']]);

        $this->actingAs($this->hrHead)->get("incoming-letters/{$letter['id']}")->assertDontSee('Change to Normal');
        $this->actingAs($this->hrHead)->submit("incoming-letters/{$letter['id']}/declassify", ['version' => $this->version((int) $letter['id'])]);
        $this->assertSame(['conflict' => lang('App.letters.senderClassified')], session('errors'));
        $this->seeInDatabase('letters', ['id' => $letter['id'], 'confidentiality' => 'confidential']);
    }

    public function testSendingDependsOnTheRecipients(): void
    {
        $mixed = $this->approved(['external_recipients' => 'Outside agency']);
        $this->send($mixed);
        $this->assertSame(['sent_date', 'sent_method'], array_keys(session('errors')));
        $this->send($mixed, ['sent_date' => date('Y-m-d'), 'sent_method' => 'post']);
        $states = array_column(model(LetterRecipientModel::class)->forLetter($mixed), 'delivery', 'name');
        $this->assertSame(['HR Department' => 'pending', 'Outside agency' => null], $states);

        // Nobody would be there to receive it.
        $id = $this->approved();
        $this->db->table('users')->update(['is_active' => 0], ['id' => $this->hrHead['id']]);
        $this->send($id);
        $this->assertSame(['recipients' => lang('App.letters.recipientNotReady', ['HR Department'])], session('errors'));
        $this->seeInDatabase('letters', ['id' => $id, 'status' => 'approved']);
    }

    public function testFailedReceiptLeavesNothingBehind(): void
    {
        $this->send($this->approved());
        $path = 'incoming-letters/deliveries/' . $this->delivery()['id'];

        $this->actingAs($this->hrAdmin)->submit($path . '/receive', ['reuse_letter_id' => '999999']);
        $this->assertSame(['save' => lang('App.letters.numberTaken')], session('errors'));
        $this->assertCount(1, $this->storedFiles());
        $this->seeNumRecords(1, 'letters', []);
        $this->assertCount(1, model(LetterRecipientModel::class)->pendingFor($this->hr));
    }

    public function testBothDepartmentsFollowTheConversation(): void
    {
        $first   = $this->approved(['subject' => 'Staff list']);
        $this->send($first);
        $officer = $this->user('officer', $this->hr);
        $asked   = $this->receive($this->hrAdmin, $this->hr);
        $this->assertNull($this->row($asked)['reply_to_letter_id']);
        $this->distribute($asked, [$officer]);

        $this->assertStringContainsString("outgoing-letters/create?reply_to={$asked}", $this->page($officer, "incoming-letters/{$asked}"));
        $form = $this->page($officer, "outgoing-letters/create?reply_to={$asked}");
        $this->assertStringContainsString('value="Staff&#x20;list"', $form);
        $this->assertMatchesRegularExpression('/value="' . $this->department . '" checked/', $form);

        $reply = $this->reply($officer, $asked, $this->department);
        $this->assertSame((string) $asked, (string) $this->row($reply)['reply_to_letter_id']);
        $this->release($reply, $officer, $this->hrHead);

        // JTM gets the reply linked to the letter it sent first.
        $delivery = model(LetterRecipientModel::class)->pendingFor($this->department)[0];
        $this->assertStringContainsString($this->row($first)['registration_no'], $this->page($this->admin, "incoming-letters/deliveries/{$delivery['id']}"));
        $answer = $this->receive($this->admin, $this->department);
        $this->assertSame((string) $first, (string) $this->row($answer)['reply_to_letter_id']);

        // JTM answers again, and HR gets that linked to its own reply.
        $this->actingAs($this->head)->get("incoming-letters/{$answer}");
        $this->distribute($answer, [$this->user('officer', $this->department)], $this->head);
        $again = $this->reply($this->admin, $answer, $this->hr);
        $this->release($again, $this->admin, $this->head);
        $last = $this->receive($this->hrAdmin, $this->hr);
        $this->assertSame((string) $reply, (string) $this->row($last)['reply_to_letter_id']);

        // Each department sees the conversation through its own letters only.
        $thread = static fn (int $id, array $user): array => array_map(intval(...), array_column(model(LetterModel::class)->thread($id, $user), 'id'));
        foreach ([$first, $answer, $again] as $id) {
            $this->assertSame([$first, $answer, $again], $thread($id, $this->head));
        }
        $this->assertSame([$asked, $reply, $last], $thread($reply, $this->hrHead));
        $this->assertStringContainsString("outgoing-letters/{$again}", $this->page($this->head, "outgoing-letters/{$first}"));
        $this->assertStringContainsString("outgoing-letters/{$reply}", $this->page($this->hrHead, "incoming-letters/{$asked}"));
    }

    public function testWhoMayReplyAndWhen(): void
    {
        $this->send($this->approved());
        $asked     = $this->receive($this->hrAdmin, $this->hr);
        $officer   = $this->user('officer', $this->hr);
        $colleague = $this->user('officer', $this->hr);
        $refused   = function (array $user) use ($asked): void {
            $this->assertFalse($this->opens($user, "outgoing-letters/create?reply_to={$asked}"));

            try {
                $this->reply($user, $asked, $this->department);
                $this->fail('Reply was allowed');
            } catch (PageNotFoundException) {
                $this->files->next = null;
            }
        };

        // The head has not decided yet.
        $refused($this->hrAdmin);
        $this->distribute($asked, [$officer]);

        foreach ([$colleague, $this->admin, $this->user('officer', $this->department)] as $user) {
            $refused($user);
        }

        $viewer = $this->user('viewer', $this->hr);
        $this->assertStringNotContainsString('reply_to=', $this->page($viewer, "incoming-letters/{$asked}"));
        $this->assertStringNotContainsString('reply_to=', $this->page($this->hrHead, "incoming-letters/{$asked}"));
        $this->actingAs($viewer)->get("outgoing-letters/create?reply_to={$asked}")->assertStatus(403);
        $this->seeNumRecords(2, 'letters', []);

        // A draft reply is not yet for everyone who may read the letter.
        $reply = $this->reply($this->hrAdmin, $asked, $this->department);
        $this->assertStringNotContainsString("outgoing-letters/{$reply}", $this->page($viewer, "incoming-letters/{$asked}"));
        $this->assertStringContainsString("outgoing-letters/{$reply}", $this->page($this->hrHead, "incoming-letters/{$asked}"));

        $this->db->table('letters')->update(['status' => 'archived'], ['id' => $asked]);
        $refused($officer);
    }

    public function testReplyToAConfidentialLetterStaysConfidential(): void
    {
        $this->send($this->approved(['confidentiality' => 'confidential', 'subject' => 'Secret matter']));
        $asked   = $this->receive($this->hrAdmin, $this->hr);
        $officer = $this->user('officer', $this->hr);
        $this->distribute($asked, [$officer]);

        $this->assertNull($this->reply($officer, $asked, $this->department, ['confidentiality' => 'normal']));
        $this->assertSame(['confidentiality' => lang('App.letters.replyConfidential')], session('errors'));
        $this->assertStringContainsString("reply_to={$asked}", $this->replyResult->response()->getHeaderLine('Location'));

        $reply = $this->reply($officer, $asked, $this->department, ['confidentiality' => 'confidential']);
        $this->actingAs($officer)->submit("outgoing-letters/{$reply}", $this->replyFields($this->department) + ['version' => $this->version($reply)]);
        $this->assertSame(['confidentiality' => lang('App.letters.replyConfidential')], session('errors'));
        $this->assertSame('confidential', $this->row($reply)['confidentiality']);
        $this->assertSame([], model(LetterModel::class)->thread($asked, $this->user('viewer', $this->hr)));
    }

    public function testReplyToAnOutsideSender(): void
    {
        $this->files->next = TestLetterFiles::upload(self::PDF);
        $this->actingAs($this->hrAdmin)->submit('incoming-letters', [
            'reference_no' => 'EXT/1', 'letter_date' => date('Y-m-d'), 'received_date' => date('Y-m-d'), 'sender_name' => 'Outside agency', 'subject' => 'Question',
            'category'     => 'action', 'priority' => 'normal', 'confidentiality' => 'normal',
        ]);
        $this->files->next = null;
        $asked             = (int) $this->db->table('letters')->selectMax('id')->get()->getRowArray()['id'];
        $this->distribute($asked, [$this->user('officer', $this->hr)]);

        $this->assertStringContainsString('Outside agency</textarea>', $this->page($this->hrAdmin, "outgoing-letters/create?reply_to={$asked}"));
        $reply = $this->reply($this->hrAdmin, $asked, null, ['external_recipients' => 'Outside agency']);
        $this->assertSame((string) $asked, (string) $this->row($reply)['reply_to_letter_id']);
    }

    /**
     * @param array<string, mixed> $admin
     *
     * @return int The new incoming letter
     */
    private function receive(array $admin, int $department): int
    {
        $delivery = model(LetterRecipientModel::class)->pendingFor($department)[0];
        $this->actingAs($admin)->submit("incoming-letters/deliveries/{$delivery['id']}/receive");

        return (int) $this->db->table('letter_recipients')->where('id', $delivery['id'])->get()->getRowArray()['incoming_letter_id'];
    }

    /**
     * @param list<array<string, mixed>> $officers
     * @param array<string, mixed>|null  $head
     */
    private function distribute(int $id, array $officers, ?array $head = null): void
    {
        $head ??= $this->hrHead;
        $this->actingAs($head)->get("incoming-letters/{$id}");
        $this->actingAs($head)->submit("incoming-letters/{$id}/distribute", [
            'version' => $this->version($id), 'officers' => array_map(strval(...), array_column($officers, 'id')), 'instruction' => 'Please reply', 'due_date' => date('Y-m-d'),
        ]);
        $this->assertSame('distributed', $this->row($id)['status']);
    }

    /**
     * @param array<string, mixed>  $user
     * @param array<string, string> $changes
     */
    private function reply(array $user, int $letter, ?int $department, array $changes = []): ?int
    {
        $this->files->next = TestLetterFiles::upload(self::PDF);
        $count             = $this->db->table('letters')->countAll();
        $this->replyResult = $this->actingAs($user)->submit('outgoing-letters', $changes + $this->replyFields($department) + ['reply_to' => (string) $letter]);
        $this->files->next = null;

        return $this->db->table('letters')->countAll() === $count ? null : (int) $this->db->table('letters')->selectMax('id')->get()->getRowArray()['id'];
    }

    /**
     * @return array<string, mixed>
     */
    private function replyFields(?int $department): array
    {
        return [
            'reference_no' => 'REPLY/1', 'letter_date' => date('Y-m-d'), 'subject' => 'Our answer', 'category' => 'information', 'priority' => 'normal',
            'confidentiality' => 'normal', 'departments' => $department === null ? [] : [(string) $department],
        ];
    }

    /**
     * @param array<string, mixed> $author
     * @param array<string, mixed> $head
     */
    private function release(int $id, array $author, array $head): void
    {
        foreach (['submit' => $author, 'approve' => $head, 'sent' => $author] as $action => $user) {
            $this->actingAs($user)->submit("outgoing-letters/{$id}/{$action}", ['version' => $this->version($id)]);
        }
        $this->assertSame('sent', $this->row($id)['status']);
    }

    /**
     * @return array<string, mixed>
     */
    private function row(int $id): array
    {
        return $this->db->table('letters')->where('id', $id)->get()->getRowArray();
    }

    /**
     * @param array<string, mixed> $user
     */
    private function page(array $user, string $path): string
    {
        // The test client does not read a query string from the path.
        parse_str((string) parse_url($path, PHP_URL_QUERY), $query);

        return $this->actingAs($user)->get($path, $query)->response()->getBody();
    }

    /**
     * @param array<string, mixed> $changes
     */
    private function approved(array $changes = []): int
    {
        $this->files->next = TestLetterFiles::upload(self::PDF);
        $this->actingAs($this->admin)->submit('outgoing-letters', $changes + [
            'reference_no' => 'REF/1', 'letter_date' => date('Y-m-d'), 'subject' => 'Sample subject', 'category' => 'information',
            'priority'     => 'normal', 'confidentiality' => 'normal', 'departments' => [(string) $this->hr],
        ]);
        $this->files->next = null;
        $id                = (int) $this->db->table('letters')->selectMax('id')->get()->getRowArray()['id'];

        foreach (['submit' => $this->admin, 'approve' => $this->head] as $action => $user) {
            $this->actingAs($user)->submit("outgoing-letters/{$id}/{$action}", ['version' => $this->version($id)]);
        }

        return $id;
    }

    /**
     * @param array<string, string> $data
     */
    private function send(int $id, array $data = []): TestResponse
    {
        return $this->actingAs($this->admin)->submit("outgoing-letters/{$id}/sent", $data + ['version' => $this->version($id)]);
    }

    /**
     * @return array<string, mixed>
     */
    private function delivery(): array
    {
        return model(LetterRecipientModel::class)->pendingFor($this->hr)[0];
    }

    private function senderPage(int $id): string
    {
        return $this->actingAs($this->head)->get("outgoing-letters/{$id}")->response()->getBody();
    }
}
