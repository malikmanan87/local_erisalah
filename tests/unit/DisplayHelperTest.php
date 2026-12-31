<?php

use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class DisplayHelperTest extends CIUnitTestCase
{
    public function testChartAxisHasRoundSteps(): void
    {
        helper('display');

        $this->assertSame([4, 4, 8, 20, 80, 200], array_map(chart_max(...), [0, 4, 5, 9, 66, 101]));
    }

    protected function setUp(): void
    {
        parent::setUp();
        helper('display');
    }

    public function testCalendarWeeksStartOnSunday(): void
    {
        // 1 December 2026 is a Tuesday.
        $weeks = calendar_weeks(new DateTimeImmutable('2026-12-31'));

        $this->assertSame([null, null, 1, 2, 3, 4, 5], $weeks[0]);
        $this->assertSame([27, 28, 29, 30, 31, null, null], $weeks[4]);
    }

    public function testMonthStartingOnSundayHasNoLeadingGap(): void
    {
        // 1 February 2026 is a Sunday and the month fills exactly four weeks.
        $weeks = calendar_weeks(new DateTimeImmutable('2026-02-10'));

        $this->assertCount(4, $weeks);
        $this->assertSame([1, 2, 3, 4, 5, 6, 7], $weeks[0]);
    }
}
