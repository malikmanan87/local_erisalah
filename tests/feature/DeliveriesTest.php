<?php

use App\Models\LetterRecipientModel;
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
