<?php

use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class LanguageFilesTest extends CIUnitTestCase
{
    public function testBothLanguagesHaveTheSameKeys(): void
    {
        $en = $this->flatten(require APPPATH . 'Language/en/App.php');
        $ms = $this->flatten(require APPPATH . 'Language/ms/App.php');

        $this->assertSame([], array_diff_key($en, $ms), 'Missing in ms');
        $this->assertSame([], array_diff_key($ms, $en), 'Missing in en');
        $this->assertNotContains('', $en + $ms);
    }

    public function testEveryKeyUsedInTheCodeExists(): void
    {
        $en    = $this->flatten(require APPPATH . 'Language/en/App.php');
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(APPPATH, FilesystemIterator::SKIP_DOTS));

        foreach ($files as $file) {
            // Keys that end in a dot or a variable are completed at run time.
            preg_match_all("/'App\\.([A-Za-z_.]+[A-Za-z_])'/", (string) file_get_contents($file->getPathname()), $matches);

            foreach ($matches[1] as $key) {
                $this->assertArrayHasKey($key, $en, $file->getFilename());
            }
        }
    }

    /**
     * @param array<int|string, mixed> $lines
     *
     * @return array<string, string>
     */
    private function flatten(array $lines, string $prefix = ''): array
    {
        $flat = [];

        foreach ($lines as $key => $line) {
            $flat += is_array($line) ? $this->flatten($line, $prefix . $key . '.') : [$prefix . $key => $line];
        }

        return $flat;
    }
}
