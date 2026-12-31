<?php

use App\Libraries\LetterFiles;
use App\Models\LetterModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Test\TestResponse;
use Config\Services;
use Tests\Support\FeatureTestCase;
use Tests\Support\TestLetterFiles;

/**
 * @internal
 */
final class IncomingLettersTest extends FeatureTestCase
{
    private const PDF = "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF\n";

    private TestLetterFiles $files;
    private string $folder;
    private int $department;

    /**
     * @var array<string, mixed>
     */
    private array $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->folder     = sys_get_temp_dir() . '/erisalah-test-' . bin2hex(random_bytes(6)) . '/';
        $this->files      = new TestLetterFiles($this->folder);
        $this->department = $this->department('JTM');
        $this->admin      = $this->user('department_admin', $this->department);
        Services::injectMock('letterFiles', $this->files);
    }

    protected function tearDown(): void
    {
        foreach ($this->storedFiles() as $file) {
            unlink($file);
        }
        @rmdir($this->folder . date('Y'));
        @rmdir($this->folder);
        parent::tearDown();
    }

    public function testLetterIsRegisteredWithNumberFileAndAudit(): void
    {
        $result = $this->register(['reference_no' => 'ABC/1']);
        $letter = model(LetterModel::class)->first();

        $result->assertRedirectTo(site_url('incoming-letters/' . $letter['id']));
        $this->assertSame('JTM/IN/' . date('Y') . '/0001', $letter['registration_no']);
        $this->assertSame(['new', 'incoming', (string) $this->department, (string) $this->admin['id']], [$letter['status'], $letter['direction'], (string) $letter['department_id'], (string) $letter['created_by']]);
        $this->seeInDatabase('attachments', ['letter_id' => $letter['id'], 'original_name' => 'letter.pdf', 'sha256' => hash('sha256', self::PDF), 'size' => strlen(self::PDF)]);
        $this->seeInDatabase('audit_logs', ['action' => 'letter_registered', 'subject_id' => $letter['id'], 'user_id' => $this->admin['id']]);
        $this->assertCount(1, $this->storedFiles());
    }

    public function testEachDepartmentHasItsOwnNumbers(): void
    {
        $other = $this->user('department_admin', $this->department('HR'));

        $this->register();
        $this->register();
        $this->register([], $other);

        $numbers = array_column(model(LetterModel::class)->orderBy('id')->findAll(), 'registration_no');
        $year    = date('Y');
        $this->assertSame(["JTM/IN/{$year}/0001", "JTM/IN/{$year}/0002", "HR/IN/{$year}/0001"], $numbers);
    }

    public function testOnlyDepartmentAdminsRegister(): void
    {
        foreach (['department_head', 'officer', 'viewer', 'super_admin'] as $role) {
            $user = $this->user($role, $role === 'super_admin' ? null : $this->department);

            $this->actingAs($user)->get('incoming-letters/create')->assertStatus(403);
            $this->register([], $user)->assertStatus(403);
        }

        $this->seeNumRecords(0, 'letters', []);
        $this->assertSame([], $this->storedFiles());
    }

    public function testInvalidFieldsAreRejected(): void
    {
        $tomorrow = date('Y-m-d', strtotime('+1 day'));
        $changes  = [
            ['reference_no' => ''], ['sender_name' => ''], ['subject' => str_repeat('x', 256)], ['category' => 'nope'],
            ['priority' => 'nope'], ['confidentiality' => 'nope'], ['letter_date' => '2026-02-30'], ['received_date' => $tomorrow],
            ['letter_date' => date('Y-m-d'), 'received_date' => date('Y-m-d', strtotime('-1 day'))],
        ];

        foreach ($changes as $change) {
            $this->register($change)->assertRedirectTo(site_url('incoming-letters/create'));
            $this->assertCount(1, session('errors'), json_encode($change));
        }

        $this->seeNumRecords(0, 'letters', []);
        $this->seeNumRecords(0, 'number_sequences', []);
        $this->assertSame([], $this->storedFiles());
    }

    public function testShortDatesAreNormalised(): void
    {
        $this->register(['letter_date' => '2026-1-5', 'received_date' => '2026-01-10']);
        $this->seeInDatabase('letters', ['letter_date' => '2026-01-05']);
    }

    public function testUnacceptableFilesAreRejected(): void
    {
        $files = [
            'fileRequired' => null,
            'fileNotPdf'   => TestLetterFiles::upload('<?php echo 1;'),
            'fileTooLarge' => TestLetterFiles::upload(self::PDF, size: LetterFiles::MAX_BYTES + 1),
            'fileFailed'   => TestLetterFiles::upload(self::PDF, error: UPLOAD_ERR_PARTIAL),
        ];

        foreach ($files as $problem => $file) {
            $this->register([], null, $file);
            $this->assertSame(['attachment' => lang('App.letters.' . $problem)], session('errors'));
        }

        $this->register([], null, TestLetterFiles::upload(self::PDF, 'letter.exe'));
        $this->assertSame(['attachment' => lang('App.letters.fileNotPdf')], session('errors'));
        $this->seeNumRecords(0, 'letters', []);
    }

    public function testNothingIsKeptWhenSavingFails(): void
    {
        $this->db->query('ALTER TABLE attachments RENAME TO attachments_away');

        try {
            $this->register();
        } finally {
            $this->db->query('ALTER TABLE attachments_away RENAME TO attachments');
        }

        $this->assertSame(['save' => lang('App.letters.saveFailed')], session('errors'));
        $this->seeNumRecords(0, 'letters', []);
        $this->seeNumRecords(0, 'number_sequences', []);
        $this->assertSame([], $this->storedFiles());
        $this->assertLogContains('error', 'Incoming letter not saved');
    }

    public function testWhoCanSeeNormalAndConfidentialLetters(): void
    {
        $this->register(['subject' => 'Plain subject']);
        $this->register(['subject' => 'Secret subject', 'confidentiality' => 'confidential']);
        [$normal, $secret] = array_column(model(LetterModel::class)->orderBy('id')->findAll(), 'id');
        $other             = $this->department('HR');

        // [user, sees normal, sees confidential]
        $cases = [
            [$this->admin, true, true],
            [$this->user('department_head', $this->department), true, true],
            [$this->user('department_admin', $this->department), true, false],
            [$this->user('officer', $this->department), true, false],
            [$this->user('viewer', $this->department), true, false],
            [$this->user('super_admin'), true, false],
            [$this->user('department_head', $other), false, false],
            [$this->user('department_admin', $other), false, false],
        ];

        foreach ($cases as [$user, $seesNormal, $seesSecret]) {
            foreach (['incoming-letters', '/'] as $page) {
                $body = $this->actingAs($user)->get($page)->response()->getBody();
                $this->assertSame($seesNormal, str_contains($body, 'Plain subject'), $user['role'] . ' normal ' . $page);
                $this->assertSame($seesSecret, str_contains($body, 'Secret subject'), $user['role'] . ' confidential ' . $page);
            }

            foreach ([$normal => $seesNormal, $secret => $seesSecret] as $id => $allowed) {
                $attachment = $this->db->table('attachments')->where('letter_id', $id)->get()->getRowArray()['id'];
                $this->assertSame($allowed, $this->opens($user, "incoming-letters/{$id}"));
                $this->assertSame($allowed, $this->opens($user, "incoming-letters/{$id}/attachments/{$attachment}"));
            }
        }
    }

    public function testAttachmentOfAnotherLetterCannotBeReachedThroughAVisibleOne(): void
    {
        $this->register();
        $this->register(['confidentiality' => 'confidential']);
        [$normal, $secret] = array_column(model(LetterModel::class)->orderBy('id')->findAll(), 'id');
        $attachment        = $this->db->table('attachments')->where('letter_id', $secret)->get()->getRowArray()['id'];

        $this->assertFalse($this->opens($this->user('viewer', $this->department), "incoming-letters/{$normal}/attachments/{$attachment}"));
    }

    public function testViewingAndOpeningAreAudited(): void
    {
        $this->register();
        $viewer     = $this->user('viewer', $this->department);
        $attachment = $this->db->table('attachments')->get()->getRowArray();

        $this->opens($viewer, "incoming-letters/{$attachment['letter_id']}");
        $this->opens($viewer, "incoming-letters/{$attachment['letter_id']}/attachments/{$attachment['id']}");

        $this->seeInDatabase('audit_logs', ['action' => 'letter_viewed', 'user_id' => $viewer['id']]);
        $this->seeInDatabase('audit_logs', ['action' => 'attachment_opened', 'user_id' => $viewer['id']]);
    }

    public function testListIsSearchedFilteredAndEscaped(): void
    {
        $this->register(['subject' => 'Budget <script>alert(1)</script>']);
        $this->register(['subject' => 'Training plan']);

        $body = $this->actingAs($this->admin)->get('incoming-letters', ['q' => 'Budget', 'status' => 'new'])->response()->getBody();
        $this->assertStringContainsString('Budget &lt;script&gt;', $body);
        $this->assertStringNotContainsString('Training plan', $body);

        $this->actingAs($this->admin)->get('incoming-letters', ['status' => 'completed'])->assertSee('No matching letters');
        $this->actingAs($this->admin)->get('incoming-letters', ['q' => ['a'], 'status' => ['b']])->assertStatus(200);
    }

    public function testDashboardCountsRealLetters(): void
    {
        $today = date('Y-m-d');
        $this->register(['letter_date' => $today, 'received_date' => $today, 'subject' => 'Later one']);
        $this->register(['letter_date' => $today, 'received_date' => $today, 'subject' => 'Rush one', 'priority' => 'immediate']);

        $model = model(LetterModel::class);
        $this->assertSame(2, $model->statusTotals($this->admin, $today, $today)['new']);
        $this->assertSame(2, $model->monthlyIncoming($this->admin, (int) date('Y'), (int) date('n'))[date('n') - 1]);
        $this->assertSame(['Rush one', 'Later one'], array_column($model->needingAction($this->admin, 3), 'subject'));
    }

    /**
     * @param array<string, string>     $changes
     * @param array<string, mixed>|null $user
     */
    private function register(array $changes = [], ?array $user = null, mixed $file = 'default'): TestResponse
    {
        $this->files->next = $file === 'default' ? TestLetterFiles::upload(self::PDF) : $file;

        return $this->actingAs($user ?? $this->admin)->submit('incoming-letters', $changes + [
            'reference_no'    => 'REF/1',
            'letter_date'     => '2026-01-05',
            'received_date'   => '2026-01-10',
            'sender_name'     => 'Sample Sender',
            'subject'         => 'Sample subject',
            'category'        => 'action',
            'priority'        => 'normal',
            'confidentiality' => 'normal',
        ]);
    }

    /**
     * @param array<string, mixed> $user
     */
    private function opens(array $user, string $path): bool
    {
        try {
            return $this->actingAs($user)->get($path)->response()->getStatusCode() === 200;
        } catch (PageNotFoundException) {
            return false;
        }
    }

    /**
     * @return list<string>
     */
    private function storedFiles(): array
    {
        return glob($this->folder . '*/*') ?: [];
    }
}
