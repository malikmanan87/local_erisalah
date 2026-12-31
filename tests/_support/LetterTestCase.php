<?php

namespace Tests\Support;

use CodeIgniter\Exceptions\PageNotFoundException;
use Config\Services;

/**
 * A department with an admin, and a temporary folder for its PDFs.
 */
abstract class LetterTestCase extends FeatureTestCase
{
    protected const PDF = "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF\n";

    protected TestLetterFiles $files;
    protected string $folder;
    protected int $department;

    /**
     * @var array<string, mixed>
     */
    protected array $admin;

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
        @unlink($this->folder . date('Y') . '/index.html');
        @rmdir($this->folder . date('Y'));
        @rmdir($this->folder);
        parent::tearDown();
    }

    protected function version(int $id): string
    {
        return (string) $this->db->table('letters')->where('id', $id)->get()->getRowArray()['version'];
    }

    /**
     * @param array<string, mixed> $user
     */
    protected function opens(array $user, string $path): bool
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
    protected function storedFiles(): array
    {
        return glob($this->folder . '*/*.pdf') ?: [];
    }
}
