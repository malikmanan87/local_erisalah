<?php

use App\Libraries\Backup;
use Config\Backup as BackupConfig;
use Tests\Support\FeatureTestCase;

/**
 * Uses the real mysqldump and mysql programs.
 *
 * @internal
 */
final class BackupTest extends FeatureTestCase
{
    private const PDF = "%PDF-1.4\nsample";

    private string $folder;
    private BackupConfig $config;
    private Backup $backup;
    private int $letter;

    protected function setUp(): void
    {
        parent::setUp();
        $this->folder            = sys_get_temp_dir() . '/erisalah-backup-' . bin2hex(random_bytes(6)) . '/';
        $this->config            = clone config(BackupConfig::class);
        $this->config->directory = $this->folder . 'copies';
        $this->backup            = new Backup($this->db, $this->config, $this->folder . 'uploads/');

        $department = $this->department('JTM');
        $user       = $this->user('department_admin', $department, ['name' => 'Zoë "Admin" \' 日本']);
        $this->db->table('letters')->insert([
            'department_id' => $department, 'direction' => 'incoming', 'registration_no' => 'T/1', 'running_no' => 1, 'number_base' => 'T/{NO}', 'number_year' => 2026, 'reference_no' => 'R', 'letter_date' => '2026-01-05',
            'received_date' => '2026-01-06', 'sender_name' => 'Sender', 'subject' => 'First', 'category' => 'action', 'priority' => 'normal', 'confidentiality' => 'normal', 'status' => 'new', 'created_by' => $user['id'],
        ]);
        $this->letter = (int) $this->db->insertID();
        $this->db->table('attachments')->insert([
            'letter_id' => $this->letter, 'original_name' => 'a.pdf', 'stored_name' => '2026/a.pdf', 'size' => strlen(self::PDF), 'sha256' => hash('sha256', self::PDF), 'uploaded_by' => $user['id'], 'created_at' => '2026-01-06 00:00:00',
        ]);
        mkdir($this->folder . 'uploads/letters/2026', 0700, true);
        file_put_contents($this->folder . 'uploads/letters/2026/a.pdf', self::PDF);
    }

    protected function tearDown(): void
    {
        helper('filesystem');
        delete_files($this->folder, true, false, true);
        @rmdir($this->folder);
        parent::tearDown();
    }

    public function testBackupIsCompleteAndCanBeLoaded(): void
    {
        $name = $this->backup->create();

        $this->assertSame([$name], $this->backup->names());
        $this->assertSame(['letters' => 1, 'attachments' => 1, 'problems' => []], $this->backup->verify($name));
        $this->assertSame([], glob($this->folder . 'copies/database/*.partial'));
        $this->assertSame([], $this->db->query('SHOW DATABASES LIKE ' . $this->db->escape($this->db->getDatabase() . '_backup_check'))->getResultArray());
    }

    public function testDamageIsFound(): void
    {
        $name = $this->backup->create();
        $copy = $this->folder . 'copies/uploads/letters/2026/a.pdf';

        file_put_contents($copy, strrev(self::PDF));
        $this->assertSame(['Damaged file: 2026/a.pdf'], $this->backup->verify($name)['problems']);
        unlink($copy);
        $this->assertSame(['Missing file: 2026/a.pdf'], $this->backup->verify($name)['problems']);
        $this->assertRefused(fn () => $this->backup->restore($name), 'not complete');

        file_put_contents($this->folder . "copies/database/{$name}.sql.gz", 'x', FILE_APPEND);
        $this->assertRefused(fn () => $this->backup->verify($name), 'damaged');
        $this->assertRefused(fn () => $this->backup->restore($name), 'damaged');
        $this->assertRefused(fn () => $this->backup->verify("../database/{$name}"), 'no complete backup');
        $this->assertSame('First', $this->subject());
    }

    public function testRestoreBringsBackDataAndFiles(): void
    {
        $name = $this->backup->create();
        $this->db->table('letters')->update(['subject' => 'Changed'], ['id' => $this->letter]);
        $this->db->query('CREATE TABLE left_over (id INT)');
        unlink($this->folder . 'uploads/letters/2026/a.pdf');
        file_put_contents($this->folder . 'uploads/letters/2026/new.pdf', 'new');
        sleep(1);

        $before = $this->backup->restore($name);

        $this->assertSame('First', $this->subject());
        $this->assertSame('Zoë "Admin" \' 日本', $this->db->table('users')->get()->getRowArray()['name']);
        $this->assertNotContains('left_over', $this->db->listTables());
        $this->assertSame(self::PDF, file_get_contents($this->folder . 'uploads/letters/2026/a.pdf'));
        $this->assertFileExists($this->folder . 'uploads/letters/2026/new.pdf');
        $this->assertSame([$before, $name], $this->backup->names());

        // What was there before the restore can be brought back too.
        sleep(1);
        $this->backup->restore($before);
        $this->assertSame('Changed', $this->subject());
        $this->db->query('DROP TABLE left_over');
    }

    public function testOldCopiesAreRemovedButNeverTheNewest(): void
    {
        $this->config->keep = 2;

        for ($i = 0; $i < 3; $i++) {
            $names[] = $this->backup->create();
            sleep(1);
        }

        $this->assertSame([$names[2], $names[1]], $this->backup->names());
        $this->assertCount(4, glob($this->folder . 'copies/database/*'));
        $this->config->keep = 0;
        $last               = $this->backup->create();
        $this->assertSame([$last], $this->backup->names());
    }

    public function testFailedBackupLeavesNothingBehind(): void
    {
        $this->config->binaries = $this->folder . 'nowhere';
        $this->assertRefused(fn () => $this->backup->create(), 'mysqldump');
        $this->assertSame([], glob($this->folder . 'copies/database/*'));
        $this->assertSame([], $this->backup->names());
    }

    private function subject(): string
    {
        return $this->db->table('letters')->where('id', $this->letter)->get()->getRowArray()['subject'];
    }

    private function assertRefused(callable $work, string $reason): void
    {
        try {
            $work();
        } catch (RuntimeException $e) {
            $this->assertStringContainsString($reason, $e->getMessage());

            return;
        }

        $this->fail("Not refused: {$reason}");
    }
}
