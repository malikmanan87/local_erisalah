<?php

use App\Models\DepartmentSettingModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Test\TestResponse;
use Config\Services;
use Tests\Support\LetterTestCase;
use Tests\Support\TestLetterFiles;
use Tests\Support\TestLogoFile;

/**
 * Settings the super admin keeps for the whole system.
 *
 * @internal
 */
final class SystemSettingsTest extends LetterTestCase
{
    // The smallest valid PNG: one transparent pixel.
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    /**
     * @var array<string, mixed>
     */
    private array $super;

    private TestLogoFile $logos;
    private string $logoFolder;

    protected function setUp(): void
    {
        parent::setUp();
        $this->super      = $this->user('super_admin');
        $this->logoFolder = sys_get_temp_dir() . '/erisalah-logo-' . bin2hex(random_bytes(6)) . '/';
        $this->logos      = new TestLogoFile($this->logoFolder);
        Services::injectMock('logoFile', $this->logos);
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), glob($this->logoFolder . '*') ?: []);
        @rmdir($this->logoFolder);
        parent::tearDown();
    }

    public function testNameAndLanguageAreUsedEverywhere(): void
    {
        $this->withSession([])->get('login')->assertSee('Log in to your account');
        $this->save(['organization_name' => 'Agensi <b>Contoh</b>', 'default_locale' => 'ms']);
        $this->assertNull(session('errors'));

        $body = $this->withSession([])->get('login')->response()->getBody();
        $this->assertStringContainsString('Log masuk ke akaun anda', $body);
        $this->assertStringContainsString('Agensi &lt;b&gt;Contoh', $body);

        // A language the user chose wins.
        $body = $this->actingAs($this->admin, ['locale' => 'en'])->get('/')->response()->getBody();
        $this->assertStringContainsString('Welcome to eRisalah', $body);
        $this->assertStringContainsString('Agensi &lt;b&gt;Contoh', $body);

        $log = $this->db->table('audit_logs')->where('action', 'system_settings_updated')->get()->getResultArray();
        $this->assertCount(1, $log);
        $this->assertEqualsCanonicalizing(['organization_name', 'default_locale'], array_keys(json_decode($log[0]['details'], true)));
    }

    public function testOnlyNewDepartmentsGetTheFormats(): void
    {
        $this->save(['incoming_format' => 'ORG.{DEPT}/{YEAR}/{NO}', 'reference_format' => 'ORG.{DEPT}.100/{NO}', 'number_digits' => '5', 'due_days' => '14']);
        $this->actingAs($this->super)->submit('admin/departments', ['code' => 'NEW', 'name' => 'New department']);
        $id  = (int) $this->db->table('departments')->where('code', 'NEW')->get()->getRowArray()['id'];
        $new = ['incoming_format' => 'ORG.{DEPT}/{YEAR}/{NO}', 'outgoing_format' => '{DEPT}/OUT/{YEAR}/{NO}', 'reference_format' => 'ORG.{DEPT}.100/{NO}', 'number_digits' => 5, 'restart_yearly' => 1, 'due_days' => 14];

        $this->assertSame($new, model(DepartmentSettingModel::class)->forDepartment($id));
        $this->assertSame(DepartmentSettingModel::DEFAULTS, model(DepartmentSettingModel::class)->forDepartment($this->department));

        // Later changes leave registered departments alone, and a refused department leaves nothing behind.
        $this->save(['number_digits' => '3']);
        $this->assertSame($new, model(DepartmentSettingModel::class)->forDepartment($id));
        $this->actingAs($this->super)->submit('admin/departments', ['code' => 'NEW', 'name' => 'Again']);
        $this->assertSame(['code'], array_keys(session('errors')));
        $this->seeNumRecords(1, 'department_settings', []);
    }

    public function testInvalidSettingsAreRejected(): void
    {
        $cases = [
            [['organization_name' => str_repeat('x', 151)], 'organization_name'], [['default_locale' => 'xx'], 'default_locale'],
            [['max_file_mb' => '0'], 'max_file_mb'], [['max_file_mb' => '101'], 'max_file_mb'], [['incoming_format' => '{DEPT}'], 'incoming_format'],
            [['outgoing_format' => '{DEPT}/IN/{YEAR}/{NO}'], 'outgoing_format'], [['number_digits' => '9'], 'number_digits'], [['due_days' => ''], 'due_days'],
        ];

        foreach ($cases as [$changes, $field]) {
            $this->save($changes);
            $this->assertSame([$field], array_keys(session('errors') ?? []), $field);
        }

        $this->seeNumRecords(0, 'system_settings', []);
    }

    public function testOnlyTheSuperAdminOpensThem(): void
    {
        foreach (['department_admin', 'department_head', 'officer', 'viewer'] as $role) {
            $user = $this->user($role, $this->department);
            $this->actingAs($user)->get('admin/settings')->assertStatus(403);
            $this->actingAs($user)->submit('admin/settings', $this->settings())->assertStatus(403);
        }

        $this->seeNumRecords(0, 'system_settings', []);
        $this->actingAs($this->super)->get('admin/settings')->assertSee('Settings for new departments');
    }

    public function testPdfLimitIsApplied(): void
    {
        $this->save(['max_file_mb' => '2']);
        $this->actingAs($this->admin)->get('incoming-letters/create')->assertSee('One PDF, up to 2 MB.');

        foreach ([[2 * 1024 * 1024 + 1, ['attachment' => 'The PDF must not be larger than 2 MB.']], [2 * 1024 * 1024, null]] as [$size, $errors]) {
            $this->files->next = TestLetterFiles::upload(self::PDF, size: $size);
            $this->actingAs($this->admin)->submit('incoming-letters', [
                'reference_no' => 'REF/1', 'letter_date' => '2026-01-05', 'received_date' => '2026-01-10', 'sender_name' => 'Sender', 'subject' => 'Subject',
                'category'     => 'action', 'priority' => 'normal', 'confidentiality' => 'normal',
            ]);
            $this->assertSame($errors, session('errors'));
        }
    }

    public function testLogoIsShownReplacedAndRemoved(): void
    {
        $this->save([], TestLetterFiles::upload(base64_decode(self::PNG, true), 'logo.png'));
        $first = $this->logo();
        $this->withSession([])->get('login')->assertSee('logo/' . $first);
        $response = $this->withSession([])->get('logo/' . $first)->response();
        $this->assertSame([200, 'image/png', 'nosniff'], [$response->getStatusCode(), $response->getHeaderLine('Content-Type'), $response->getHeaderLine('X-Content-Type-Options')]);

        // Saving something else keeps the logo; refused files change nothing.
        $this->save(['organization_name' => 'Kept']);
        $this->assertSame($first, $this->logo());

        foreach (['<svg xmlns="http://www.w3.org/2000/svg"></svg>', '<?php echo 1;', "GIF89a\1\0\1\0" . str_repeat("\0", 20)] as $content) {
            $this->save([], TestLetterFiles::upload($content, 'logo.png'));
            $this->assertSame(['logo' => lang('App.system.logoType')], session('errors'));
        }

        $this->save([], TestLetterFiles::upload(base64_decode(self::PNG, true), 'logo.png', size: 1024 * 1024 + 1));
        $this->assertSame(['logo' => lang('App.system.logoTooLarge')], session('errors'));
        $this->assertSame($first, $this->logo());

        $this->save([], TestLetterFiles::upload(base64_decode(self::PNG, true), 'other.png'));
        $this->assertNotSame($first, $this->logo());
        $this->assertCount(1, glob($this->logoFolder . '*.png'));

        $this->save(['remove_logo' => '1']);
        $this->assertSame('', $this->logo());
        $this->assertCount(0, glob($this->logoFolder . '*.png'));
        $this->expectException(PageNotFoundException::class);
        $this->withSession([])->get('logo/' . $first);
    }

    private function logo(): string
    {
        return $this->db->table('system_settings')->get()->getRowArray()['logo_file'];
    }

    /**
     * @param array<string, string> $changes
     *
     * @return array<string, string>
     */
    private function settings(array $changes = []): array
    {
        return $changes + [
            'organization_name' => '', 'default_locale' => 'en', 'max_file_mb' => '20', 'incoming_format' => '{DEPT}/IN/{YEAR}/{NO}', 'outgoing_format' => '{DEPT}/OUT/{YEAR}/{NO}',
            'reference_format'  => '', 'number_digits' => '4', 'restart_yearly' => '1', 'due_days' => '7',
        ];
    }

    /**
     * @param array<string, string> $changes
     */
    private function save(array $changes, mixed $logo = null): TestResponse
    {
        $this->logos->next = $logo;
        $result            = $this->actingAs($this->super)->submit('admin/settings', $this->settings($changes));
        $this->logos->next = null;

        return $result;
    }
}
