<?php

use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * @internal
 */
final class TemplateTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    #[DataProvider('pages')]
    public function testPageRenders(string $path, string $text): void
    {
        $result = $this->get($path);

        $result->assertStatus(200);
        $result->assertSee($text);
    }

    public static function pages(): iterable
    {
        yield 'dashboard' => ['/', 'Selamat datang ke eRisalah'];

        yield 'login' => ['login', 'Log masuk ke akaun anda'];

        yield 'incoming list' => ['incoming-letters', 'Pengirim'];

        yield 'outgoing list' => ['outgoing-letters', 'Penerima'];

        yield 'incoming form' => ['incoming-letters/create', 'Tarikh terima'];

        yield 'outgoing form' => ['outgoing-letters/create', 'Tarikh hantar'];

        yield 'incoming detail' => ['incoming-letters/8', 'CONTOH/M/2026/008'];

        yield 'outgoing detail' => ['outgoing-letters/5', 'CONTOH/K/2026/005'];
    }

    public function testSearchAndStatusFilterTheList(): void
    {
        $result = $this->get('incoming-letters', ['q' => 'permohonan', 'status' => 'completed']);

        $result->assertSee('CONTOH/M/2026/003');
        $result->assertDontSee('CONTOH/M/2026/005');
        $result->assertDontSee('CONTOH/M/2026/004');
    }

    public function testSearchTextIsEscaped(): void
    {
        $body = $this->get('incoming-letters', ['q' => '"><script>alert(1)</script>'])->response()->getBody();

        $this->assertStringNotContainsString('<script>alert(1)', $body);
        $this->assertStringContainsString('Tiada surat yang sepadan', $body);
    }

    public function testNonTextQueryIsIgnored(): void
    {
        $this->get('incoming-letters', ['q' => ['a'], 'status' => ['b']])->assertStatus(200);
    }

    public function testUnknownLetterIsNotFound(): void
    {
        $this->expectException(PageNotFoundException::class);
        $this->get('incoming-letters/999');
    }
}
