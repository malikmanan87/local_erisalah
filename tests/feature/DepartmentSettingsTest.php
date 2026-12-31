<?php

use CodeIgniter\Test\TestResponse;
use Tests\Support\LetterTestCase;
use Tests\Support\TestLetterFiles;

/**
 * Number formats, next numbers and numbers changed by hand.
 *
 * @internal
 */
final class DepartmentSettingsTest extends LetterTestCase
{
    /**
     * @var array<string, mixed>
     */
    private array $head;

    protected function setUp(): void
    {
        parent::setUp();
        $this->head = $this->user('department_head', $this->department);
    }

    public function testNewLettersFollowTheChosenFormat(): void
    {
        $year = date('Y');
        $old  = $this->incoming();
        $this->save(['incoming_format' => 'UTHM.{DEPT} ({YEAR}) {NO}', 'number_digits' => '3']);
        $this->assertNull(session('errors'));

        $this->assertSame("UTHM.JTM ({$year}) 002", $this->letter($this->incoming())['registration_no']);
        $this->assertSame("JTM/IN/{$year}/0001", $this->letter($old)['registration_no']);
        $this->assertSame("JTM/OUT/{$year}/001", $this->letter($this->approved())['registration_no']);

        // Another department keeps its own settings.
        $hr = $this->user('department_admin', $this->department('HR'));
        $this->assertSame("HR/IN/{$year}/0001", $this->letter($this->incoming($hr))['registration_no']);
        $this->actingAs($hr)->get('settings')->assertDontSee('UTHM');

        $log = $this->db->table('audit_logs')->where('action', 'settings_updated')->get()->getResultArray();
        $this->assertCount(1, $log);
        $this->assertSame(['incoming_format' => ['{DEPT}/IN/{YEAR}/{NO}', 'UTHM.{DEPT} ({YEAR}) {NO}'], 'number_digits' => [4, 3]], json_decode($log[0]['details'], true));
    }

    public function testInvalidSettingsAreRejected(): void
    {
        $this->incoming();

        foreach ([
            [['incoming_format' => ''], 'incoming_format'], [['outgoing_format' => '{DEPT}/{YEAR}'], 'outgoing_format'], [['incoming_format' => '{DEPT}/{NO}'], 'incoming_format'],
            [['outgoing_format' => '{dept}/{NO}'], 'outgoing_format'], [['outgoing_format' => '{DEPT}/in/{YEAR}/{NO}'], 'outgoing_format'], [['reference_format' => 'JTM.100'], 'reference_format'],
            [['number_digits' => '2'], 'number_digits'], [['restart_yearly' => ''], 'restart_yearly'], [['due_days' => '0'], 'due_days'], [['due_days' => '1.5'], 'due_days'],
            [['incoming_next' => '0'], 'incoming_next'], [['incoming_next' => '1000000'], 'incoming_next'], [['incoming_next' => '1'], 'incoming_next'],
        ] as [$changes, $field]) {
            $this->save($changes);
            $this->assertSame([$field], array_keys(session('errors') ?? []), json_encode($changes));
        }

        $this->seeNumRecords(0, 'department_settings', []);
    }

    public function testOnlyTheDepartmentAdminOpensSettings(): void
    {
        foreach (['department_head', 'officer', 'viewer', 'super_admin'] as $role) {
            $user = $this->user($role, $role === 'super_admin' ? null : $this->department);
            $this->actingAs($user)->get('settings')->assertStatus(403);
            $this->actingAs($user)->submit('settings', $this->settings())->assertStatus(403);
            $this->actingAs($user)->get('/')->assertDontSee('href="' . site_url('settings') . '"');
        }

        $this->seeNumRecords(0, 'department_settings', []);
        $this->actingAs($this->admin)->get('settings')->assertSee('Department Settings');
    }

    public function testSeriesContinuesFromTheChosenNumber(): void
    {
        $year = date('Y');
        $this->save(['incoming_next' => '258']);
        $this->assertSame("JTM/IN/{$year}/0258", $this->letter($this->incoming())['registration_no']);

        // The page was opened before that letter was registered.
        $this->save(['due_days' => '10', 'incoming_next' => '258', 'incoming_next_shown' => '258']);
        $this->assertNull(session('errors'));
        $this->assertSame("JTM/IN/{$year}/0259", $this->letter($this->incoming())['registration_no']);

        // Without a yearly restart the series simply goes on.
        $this->save(['restart_yearly' => '0', 'incoming_next' => '260', 'incoming_next_shown' => '260']);
        $letter = $this->letter($this->incoming());
        $this->assertSame(["JTM/IN/{$year}/0260", '0'], [$letter['registration_no'], (string) $letter['number_year']]);

        // Numbers in use are passed over.
        $this->save(['restart_yearly' => '0', 'incoming_next' => '257']);
        $numbers = [$this->letter($this->incoming())['registration_no'], $this->letter($this->incoming())['registration_no']];
        $this->assertSame(["JTM/IN/{$year}/0257", "JTM/IN/{$year}/0261"], $numbers);
    }

    public function testReferenceNumbersAreSuggested(): void
    {
        $this->actingAs($this->admin)->get('outgoing-letters/create')->assertDontSee('suggested_reference');
        $this->save(['reference_format' => 'JTM.100-1/{NO}', 'reference_next' => '2']);
        $this->actingAs($this->admin)->get('outgoing-letters/create')->assertSee('JTM.100-1/2');

        // Two people opened the form at the same time and both kept the suggestion.
        $kept = ['reference_no' => 'JTM.100-1/2', 'suggested_reference' => 'JTM.100-1/2'];
        $this->assertSame('JTM.100-1/2', $this->letter($this->draft($kept))['reference_no']);
        $this->assertSame('JTM.100-1/3', $this->letter($this->draft($kept))['reference_no']);

        // A number that was typed is kept, and is not suggested again.
        $this->assertSame('JTM.100-1/4', $this->letter($this->draft(['reference_no' => 'JTM.100-1/4', 'suggested_reference' => 'JTM.100-1/5']))['reference_no']);
        $this->actingAs($this->admin)->get('outgoing-letters/create')->assertSee('JTM.100-1/5');
    }

    public function testIncomingNumberIsChangedUntilTheHeadDecides(): void
    {
        $year = date('Y');
        $this->incoming();
        $id = $this->incoming();

        foreach ([[['running_no' => '0'], 'running_no'], [['running_no' => '1e3'], 'running_no'], [['number_reason' => ''], 'number_reason'], [['running_no' => '1'], 'running_no'], [['running_no' => '4'], 'may_jump']] as [$data, $field]) {
            $this->renumber($this->admin, $id, $data);
            $this->assertSame([$field], array_keys(session('errors') ?? []), json_encode($data));
        }

        $this->assertSame("JTM/IN/{$year}/0002", $this->letter($id)['registration_no']);
        $this->renumber($this->admin, $id, ['running_no' => '2570', 'may_jump' => '1']);
        $this->seeInDatabase('letters', ['id' => $id, 'registration_no' => "JTM/IN/{$year}/2570", 'running_no' => 2570]);
        $history = $this->db->table('letter_history')->where(['letter_id' => $id, 'action' => 'renumbered'])->get()->getRowArray();
        $this->assertSame('Old register', $history['note']);
        $this->assertEquals([['field' => 'registration_no', 'old' => "JTM/IN/{$year}/0002", 'new' => "JTM/IN/{$year}/2570"]], json_decode($history['changes'], true));

        // Putting a mistake right also puts the automatic numbers right.
        $this->renumber($this->admin, $id, ['running_no' => '257']);
        $this->assertSame("JTM/IN/{$year}/0258", $this->letter($this->incoming())['registration_no']);

        $this->actingAs($this->head)->get("incoming-letters/{$id}")->assertDontSee('Change number');
        $this->renumber($this->head, $id, ['running_no' => '300'])->assertStatus(403);
        $this->renumber($this->admin, $id, ['running_no' => '259', 'version' => '1']);
        $this->assertSame(['conflict'], array_keys(session('errors')));
        $this->renumber($this->admin, $id, ['running_no' => '259']);
        $this->seeInDatabase('letters', ['id' => $id, 'running_no' => 259, 'status' => 'under_review', 'edited_in_review' => 1]);

        $this->db->table('letters')->update(['status' => 'distributed'], ['id' => $id]);
        $this->renumber($this->admin, $id, ['running_no' => '260']);
        $this->assertSame(['conflict'], array_keys(session('errors')));
        $this->seeInDatabase('letters', ['id' => $id, 'running_no' => 259]);
        $this->actingAs($this->admin)->get("incoming-letters/{$id}")->assertDontSee('Change number');
    }

    public function testOutgoingNumberIsChangedBetweenApprovalAndSending(): void
    {
        $draft = $this->draft();
        $this->renumber($this->admin, $draft, ['running_no' => '5', 'may_jump' => '1'], 'outgoing');
        $this->assertSame(['conflict'], array_keys(session('errors')));

        $id = $this->approved();
        $this->renumber($this->user('officer', $this->department), $id, ['running_no' => '2'], 'outgoing')->assertStatus(403);
        $this->renumber($this->head, $id, ['running_no' => '2'], 'outgoing');
        $this->assertSame('JTM/OUT/' . date('Y') . '/0002', $this->letter($id)['registration_no']);
        $this->renumber($this->admin, $id, ['running_no' => '3'], 'outgoing');
        $this->assertSame('JTM/OUT/' . date('Y') . '/0003', $this->letter($id)['registration_no']);

        $this->actingAs($this->admin)->submit("outgoing-letters/{$id}/sent", ['version' => $this->version($id), 'sent_date' => date('Y-m-d'), 'sent_method' => 'post']);
        $this->renumber($this->head, $id, ['running_no' => '4'], 'outgoing');
        $this->assertSame(['conflict'], array_keys(session('errors')));

        // Letters of another department do not exist for this admin.
        $this->expectException(CodeIgniter\Exceptions\PageNotFoundException::class);
        $this->renumber($this->user('department_admin', $this->department('HR')), $id, ['running_no' => '4'], 'outgoing');
    }

    public function testCancelledNumbersCanBeUsedAgainInAnyFormat(): void
    {
        $this->save(['incoming_format' => '{YEAR}-{NO}']);
        $number    = date('Y') . '-0001';
        $cancelled = $this->incoming();
        $this->actingAs($this->admin)->submit("incoming-letters/{$cancelled}/cancel", ['version' => $this->version($cancelled), 'reason' => 'Twice']);

        // Only by choosing the cancelled letter, so that both records stay linked.
        $other = $this->incoming();
        $this->renumber($this->admin, $other, ['running_no' => '1']);
        $this->assertSame(['running_no'], array_keys(session('errors')));

        $this->actingAs($this->admin)->get('incoming-letters/create')->assertSee($number);
        $new = $this->incoming(null, ['reuse_letter_id' => (string) $cancelled]);
        $this->seeInDatabase('letters', ['id' => $new, 'registration_no' => $number, 'running_no' => 1, 'number_base' => date('Y') . '-{NO}', 'replaces_letter_id' => $cancelled]);

        $this->renumber($this->admin, $new, ['running_no' => '3']);
        $this->seeInDatabase('letters', ['id' => $new, 'registration_no' => date('Y') . '-0003', 'replaces_letter_id' => null]);
        $this->actingAs($this->admin)->get('incoming-letters/create')->assertSee($number);
    }

    public function testDueDateIsSuggested(): void
    {
        $this->user('officer', $this->department);
        $id = $this->incoming();
        $this->actingAs($this->head)->get("incoming-letters/{$id}")->assertSee('name="due_date" value="' . date('Y-m-d', strtotime('+7 days')));
        $this->save(['due_days' => '14']);
        $this->actingAs($this->head)->get("incoming-letters/{$id}")->assertSee('name="due_date" value="' . date('Y-m-d', strtotime('+14 days')));
    }

    /**
     * @param array<string, string> $changes
     *
     * @return array<string, string>
     */
    private function settings(array $changes = []): array
    {
        return $changes + [
            'incoming_format' => '{DEPT}/IN/{YEAR}/{NO}', 'outgoing_format' => '{DEPT}/OUT/{YEAR}/{NO}', 'reference_format' => '', 'number_digits' => '4', 'restart_yearly' => '1', 'due_days' => '7',
            'incoming_next'   => '7', 'incoming_next_shown' => '7', 'outgoing_next' => '7', 'outgoing_next_shown' => '7', 'reference_next' => '7', 'reference_next_shown' => '7',
        ];
    }

    /**
     * @param array<string, string> $changes
     */
    private function save(array $changes): void
    {
        $this->actingAs($this->admin)->submit('settings', $this->settings($changes));
    }

    /**
     * @param array<string, mixed>  $user
     * @param array<string, string> $data
     */
    private function renumber(array $user, int $id, array $data, string $direction = 'incoming'): TestResponse
    {
        return $this->actingAs($user)->submit("{$direction}-letters/{$id}/number", $data + ['version' => $this->version($id), 'running_no' => '3', 'number_reason' => 'Old register']);
    }

    /**
     * @param array<string, mixed>|null $user
     * @param array<string, string>     $changes
     */
    private function incoming(?array $user = null, array $changes = []): int
    {
        return $this->create('incoming-letters', $user ?? $this->admin, $changes + ['received_date' => date('Y-m-d'), 'sender_name' => 'Sample Sender']);
    }

    /**
     * @param array<string, string> $changes
     */
    private function draft(array $changes = []): int
    {
        return $this->create('outgoing-letters', $this->admin, $changes + ['external_recipients' => 'Outside agency']);
    }

    private function approved(): int
    {
        $id = $this->draft();

        foreach (['submit' => $this->admin, 'approve' => $this->head] as $action => $user) {
            $this->actingAs($user)->submit("outgoing-letters/{$id}/{$action}", ['version' => $this->version($id)]);
        }

        return $id;
    }

    /**
     * @param array<string, mixed>  $user
     * @param array<string, string> $fields
     */
    private function create(string $path, array $user, array $fields): int
    {
        $this->files->next = TestLetterFiles::upload(self::PDF);
        $this->actingAs($user)->submit($path, $fields + [
            'reference_no' => 'REF/1', 'letter_date' => date('Y-m-d'), 'subject' => 'Sample subject', 'category' => 'action', 'priority' => 'normal', 'confidentiality' => 'normal',
        ]);
        $this->files->next = null;

        return (int) $this->db->table('letters')->selectMax('id')->get()->getRowArray()['id'];
    }

    /**
     * @return array<string, mixed>
     */
    private function letter(int $id): array
    {
        return $this->db->table('letters')->where('id', $id)->get()->getRowArray();
    }
}
