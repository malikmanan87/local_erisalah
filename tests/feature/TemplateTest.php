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
        yield 'dashboard' => ['/', 'Welcome to eRisalah'];

        yield 'login' => ['login', 'Log in to your account'];

        yield 'incoming list' => ['incoming-letters', 'Sender'];

        yield 'outgoing list' => ['outgoing-letters', 'Recipient'];

        yield 'incoming form' => ['incoming-letters/create', 'Date received'];

        yield 'outgoing form' => ['outgoing-letters/create', 'Date sent'];

        yield 'incoming detail' => ['incoming-letters/8', 'SAMPLE/IN/2026/008'];

        yield 'outgoing detail' => ['outgoing-letters/5', 'SAMPLE/OUT/2026/005'];
    }

    public function testSearchAndStatusFilterTheList(): void
    {
        $result = $this->get('incoming-letters', ['q' => 'request', 'status' => 'completed']);

        $result->assertSee('SAMPLE/IN/2026/003');
        $result->assertDontSee('SAMPLE/IN/2026/005');
        $result->assertDontSee('SAMPLE/IN/2026/004');
    }

    public function testSearchTextIsEscaped(): void
    {
        $body = $this->get('incoming-letters', ['q' => '"><script>alert(1)</script>'])->response()->getBody();

        $this->assertStringNotContainsString('<script>alert(1)', $body);
        $this->assertStringContainsString('No matching letters', $body);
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
