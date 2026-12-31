<?php

use CodeIgniter\Exceptions\PageNotFoundException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\FeatureTestCase;

/**
 * @internal
 */
final class TemplateTest extends FeatureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->user('super_admin'));
    }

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

        yield 'outgoing list' => ['outgoing-letters', 'Recipient'];

        yield 'outgoing form' => ['outgoing-letters/create', 'Date sent'];

        yield 'outgoing detail' => ['outgoing-letters/5', 'SAMPLE/OUT/2026/005'];
    }

    public function testSearchAndStatusFilterTheList(): void
    {
        $result = $this->get('outgoing-letters', ['q' => 'request', 'status' => 'draft']);

        $result->assertSee('SAMPLE/OUT/2026/005');
        $result->assertDontSee('SAMPLE/OUT/2026/004');
        $result->assertDontSee('SAMPLE/OUT/2026/002');
    }

    public function testSearchTextIsEscaped(): void
    {
        $body = $this->get('outgoing-letters', ['q' => '"><script>alert(1)</script>'])->response()->getBody();

        $this->assertStringNotContainsString('<script>alert(1)', $body);
        $this->assertStringContainsString('No matching letters', $body);
    }

    public function testNonTextQueryIsIgnored(): void
    {
        $this->get('outgoing-letters', ['q' => ['a'], 'status' => ['b']])->assertStatus(200);
    }

    public function testUnknownLetterIsNotFound(): void
    {
        $this->expectException(PageNotFoundException::class);
        $this->get('outgoing-letters/999');
    }
}
