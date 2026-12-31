<?php

use App\Libraries\NumberFormat;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class NumberFormatTest extends CIUnitTestCase
{
    public function testNumbersAreBuiltFromTheFormat(): void
    {
        $base = NumberFormat::base('{DEPT}/IN/{YEAR}/{NO}', 'JTM', 2026);
        $this->assertSame('JTM/IN/2026/{NO}', $base);
        $this->assertSame('JTM/IN/2026/0007', NumberFormat::fill($base, 7, 4));
        $this->assertSame('JTM/IN/2026/12345', NumberFormat::fill($base, 12345, 4));
        $this->assertSame([2026, 0, 0], [
            NumberFormat::period('{YEAR}-{NO}', true, 2026), NumberFormat::period('{YEAR}-{NO}', false, 2026), NumberFormat::period('A-{NO}', true, 2026),
        ]);
    }

    public function testUnusableFormatsAreFound(): void
    {
        $this->assertNull(NumberFormat::problem('UTHM.{DEPT}.100-1/2 Jld.3 ({NO})', 40));

        foreach ([
            '' => 'formatCharacters', '{DEPT}/{NO}<b>' => 'formatCharacters', '{DAY}/{NO}' => 'formatCharacters', "A/{NO}\n" => 'formatCharacters',
            '{DEPT}/{YEAR}' => 'formatNumber', '{NO}/{NO}' => 'formatNumber', str_repeat('A', 35) . '{NO}' => 'formatLength', '{DEPT}{DEPT}{DEPT}{YEAR}/{NO}' => 'formatLength',
        ] as $format => $problem) {
            $this->assertSame('App.settings.' . $problem, NumberFormat::problem($format, 40), $format);
        }
    }
}
