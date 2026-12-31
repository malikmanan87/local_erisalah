<?php

use App\Models\LetterRecipientModel;
use App\Models\UserModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use Tests\Support\LetterTestCase;

/**
 * @internal
 */
final class LetterLabelsTest extends LetterTestCase
{
    public function testLabelShowsTheNumberButNotWhatTheLetterIsAbout(): void
    {
        $id   = $this->letter('incoming');
        $body = $this->actingAs($this->admin)->get("incoming-letters/{$id}/label")->response()->getBody();

        $this->assertStringContainsString("JTM/{$id}", $body);
        $this->assertStringContainsString('<path fill="#000"', $body);
        $this->assertStringNotContainsString('Private subject', $body);
        $this->assertStringNotContainsString('Private sender', $body);
        $token = $this->token($id);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{20}$/', $token);

        // A label that is already on paper must keep working.
        $this->actingAs($this->admin)->get("incoming-letters/{$id}/label");
        $this->assertSame($token, $this->token($id));
        $this->actingAs($this->admin)->get("incoming-letters/{$id}")->assertSee('Print QR label');
        $this->actingAs($this->admin)->get("q/{$token}")->assertRedirectTo(site_url("incoming-letters/{$id}"));
    }

    public function testOnlyNumberedLettersTheUserMayOpenHaveALabel(): void
    {
        $secret = $this->letter('incoming', ['confidentiality' => 'confidential']);
        $draft  = $this->letter('outgoing', ['status' => 'draft', 'registration_no' => null]);
        $gone   = $this->letter('incoming', ['status' => 'cancelled']);
        $normal = $this->letter('incoming');

        $this->assertFalse($this->opens($this->user('officer', $this->department), "incoming-letters/{$secret}/label"));
        $this->assertFalse($this->opens($this->admin, "outgoing-letters/{$draft}/label"));
        $this->assertFalse($this->opens($this->admin, "incoming-letters/{$gone}/label"));
        $this->assertFalse($this->opens($this->admin, "outgoing-letters/{$normal}/label"));
        $this->assertFalse($this->opens($this->user('department_admin', $this->department('FIN')), "incoming-letters/{$normal}/label"));
        $this->assertTrue($this->opens($this->user('viewer', $this->department), "incoming-letters/{$normal}/label"));
        $this->actingAs($this->admin)->get("outgoing-letters/{$draft}")->assertDontSee('Print QR label');
        $this->seeNumRecords(1, 'letters', ['public_token !=' => null]);
    }

    public function testScanningDoesNotRevealWhetherALetterExists(): void
    {
        $id = $this->letter('incoming', ['confidentiality' => 'confidential']);
        $this->actingAs($this->admin)->get("incoming-letters/{$id}/label");
        $officer = $this->user('officer', $this->department);

        foreach ([$this->token($id), str_repeat('0', 20)] as $token) {
            $this->actingAs($officer)->get("q/{$token}")->assertRedirectTo(site_url('/'));
            $this->assertSame(['scan' => lang('App.labels.noAccess')], session('errors'));
        }

        $this->expectException(PageNotFoundException::class);
        $this->actingAs($officer)->get('q/not-a-code');
    }

    public function testScannedLetterOpensAfterLogin(): void
    {
        $id   = $this->letter('incoming');
        $user = $this->user('officer', $this->department, ['must_change_password' => 1]);
        $this->actingAs($this->admin)->get("incoming-letters/{$id}/label");
        $path = 'q/' . $this->token($id);

        $this->withSession([])->get($path)->assertRedirectTo(site_url('login'));
        $this->assertSame($path, session('scanned'));
        $this->withSession(['scanned' => $path])->submit('login', ['username' => $user['username'], 'password' => self::PASSWORD])->assertRedirectTo(site_url($path));

        // A temporary password comes first.
        $user = model(UserModel::class)->find($user['id']);
        $this->actingAs($user, ['scanned' => $path])->get($path)->assertRedirectTo(site_url('password'));
        $this->actingAs($user, ['scanned' => $path])->submit('password', ['current_password' => self::PASSWORD, 'new_password' => 'a brand new one', 'confirm_password' => 'a brand new one'])
            ->assertRedirectTo(site_url($path));

        $this->actingAs($this->admin, ['scanned' => $path])->get($path)->assertRedirectTo(site_url("incoming-letters/{$id}"));
        $this->assertNull(session('scanned'));

        // Other pages do not decide where a login leads.
        $this->withSession([])->get('admin/users')->assertRedirectTo(site_url('login'));
        $this->assertNull(session('scanned'));
    }

    public function testReceivingDepartmentOpensItsOwnCopy(): void
    {
        $hr      = $this->department('HR');
        $hrAdmin = $this->user('department_admin', $hr);
        $id      = $this->letter('outgoing', ['status' => 'approved']);
        $this->db->table('letter_recipients')->insert(['letter_id' => $id, 'department_id' => $hr]);
        $recipient = (int) $this->db->insertID();
        $this->actingAs($this->admin)->get("outgoing-letters/{$id}/label");
        $path = 'q/' . $this->token($id);

        $this->actingAs($this->admin)->get($path)->assertRedirectTo(site_url("outgoing-letters/{$id}"));
        $this->actingAs($hrAdmin)->get($path)->assertRedirectTo(site_url('/'));

        $this->db->table('letters')->update(['status' => 'sent'], ['id' => $id]);
        $this->db->table('letter_recipients')->update(['status' => 'pending'], ['id' => $recipient]);
        $this->assertNotNull(model(LetterRecipientModel::class)->findPending($recipient, $hr));
        $this->actingAs($hrAdmin)->get($path)->assertRedirectTo(site_url("incoming-letters/deliveries/{$recipient}"));
        $this->actingAs($this->user('officer', $hr))->get($path)->assertRedirectTo(site_url('/'));
        $this->actingAs($this->user('department_admin', $this->department('FIN')))->get($path)->assertRedirectTo(site_url('/'));

        $copy = $this->letter('incoming', ['department_id' => $hr, 'created_by' => $hrAdmin['id']]);
        $this->db->table('letter_recipients')->update(['status' => 'received', 'incoming_letter_id' => $copy], ['id' => $recipient]);
        $this->actingAs($this->user('officer', $hr))->get($path)->assertRedirectTo(site_url("incoming-letters/{$copy}"));
    }

    /**
     * @param array<string, mixed> $changes
     */
    private function letter(string $direction, array $changes = []): int
    {
        $number = $this->db->table('letters')->countAll() + 1;
        $this->db->table('letters')->insert($changes + [
            'department_id' => $this->department, 'direction' => $direction, 'running_no' => $number, 'number_base' => 'X/{NO}', 'number_year' => 2026, 'reference_no' => 'R', 'letter_date' => '2026-01-05',
            'registration_no' => 'temporary', 'received_date' => $direction === 'incoming' ? '2026-01-06' : null, 'sender_name' => $direction === 'incoming' ? 'Private sender' : null, 'subject' => 'Private subject',
            'category' => 'action', 'priority' => 'normal', 'confidentiality' => 'normal', 'status' => 'new', 'created_by' => $this->admin['id'], 'created_at' => '2026-01-06 00:00:00',
        ]);
        $id = (int) $this->db->insertID();

        if (! array_key_exists('registration_no', $changes)) {
            $this->db->table('letters')->update(['registration_no' => "JTM/{$id}"], ['id' => $id]);
        }

        return $id;
    }

    private function token(int $id): string
    {
        return $this->db->table('letters')->where('id', $id)->get()->getRowArray()['public_token'];
    }
}
