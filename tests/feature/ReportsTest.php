<?php

use App\Libraries\Spreadsheet;
use App\Models\LetterModel;
use Tests\Support\LetterTestCase;

/**
 * @internal
 */
final class ReportsTest extends LetterTestCase
{
    /**
     * @var array<string, mixed>
     */
    private array $head;

    /**
     * @var array<string, mixed>
     */
    private array $officer;

    /**
     * @var array<string, mixed>
     */
    private array $viewer;

    private int $number = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->head    = $this->user('department_head', $this->department, ['name' => 'Hana Head']);
        $this->officer = $this->user('officer', $this->department, ['name' => 'Omar Officer']);
        $this->viewer  = $this->user('viewer', $this->department, ['name' => 'Vera Viewer']);
    }

    public function testEachFilterNarrowsTheIncomingList(): void
    {
        $late = $this->letter(['subject' => 'Late one', 'status' => 'distributed', 'category' => 'complaint', 'priority' => 'urgent', 'received_date' => '2026-02-01']);
        $this->assign($late, $this->officer, '2026-02-10');
        $done = $this->letter(['subject' => 'Done one', 'status' => 'completed', 'received_date' => '2026-03-01']);
        $this->assign($done, $this->viewer, '2026-03-10', 'completed');

        foreach ([
            ['category' => 'complaint'], ['priority' => 'urgent'], ['from' => '2026-02-01', 'to' => '2026-02-01'], ['to' => '2026-02-28'],
            ['person' => (string) $this->officer['id']], ['overdue' => '1'], ['status' => 'distributed', 'q' => 'one'],
        ] as $query) {
            $this->assertSame(['Late one'], $this->listed($this->head, 'incoming', $query), json_encode($query));
        }

        foreach ([['from' => '2026-02-30'], ['person' => '999999'], ['category' => 'x'], ['from' => ['a'], 'person' => ['b']], ['department' => '1']] as $query) {
            $this->assertCount(2, $this->listed($this->head, 'incoming', $query), json_encode($query));
        }
    }

    public function testEachFilterNarrowsTheOutgoingList(): void
    {
        $this->letter(['subject' => 'First one', 'direction' => 'outgoing', 'status' => 'approved', 'letter_date' => '2026-02-01', 'created_by' => $this->officer['id']]);
        $this->letter(['subject' => 'Other one', 'direction' => 'outgoing', 'status' => 'sent', 'letter_date' => '2026-03-01', 'category' => 'complaint']);

        foreach ([['person' => (string) $this->officer['id']], ['to' => '2026-02-15'], ['category' => 'action'], ['status' => 'approved']] as $query) {
            $this->assertSame(['First one'], $this->listed($this->head, 'outgoing', $query), json_encode($query));
        }

        $this->assertCount(2, $this->listed($this->head, 'outgoing', ['overdue' => '1']));
    }

    public function testOnlyThoseWhoSeeEveryTaskCanAskWhoHasALetter(): void
    {
        $id = $this->letter(['status' => 'distributed']);
        $this->assign($id, $this->officer, '2026-02-10');

        $this->assertStringContainsString('Omar Officer', $this->body($this->admin, 'incoming-letters'));

        foreach ([$this->viewer, $this->user('super_admin')] as $user) {
            $this->assertStringNotContainsString('Omar Officer', $this->body($user, 'incoming-letters'));
            $this->assertStringNotContainsString('Omar Officer', $this->xml($user, 'incoming-letters/export'));
            // Asking anyway changes nothing, so the answer gives nothing away.
            $this->assertCount(1, $this->listed($user, 'incoming', ['person' => (string) $this->viewer['id']]));
        }
    }

    public function testExportHoldsTheFilteredLettersTheUserMayOpen(): void
    {
        $id = $this->letter(['subject' => '=1+1 & <b>', 'status' => 'distributed', 'received_date' => '2026-01-10']);
        $this->assign($id, $this->officer, '2026-02-10');
        $this->letter(['subject' => 'Hidden secret', 'confidentiality' => 'confidential', 'created_by' => $this->head['id']]);
        $this->letter(['subject' => 'Elsewhere', 'department_id' => $this->department('HR')]);

        $xml = $this->xml($this->admin, 'incoming-letters/export');
        $this->assertStringContainsString('=1+1 &amp; &lt;b&gt;', $xml);
        $this->assertStringNotContainsString('<f>', $xml);
        $this->assertStringContainsString('Omar Officer', $xml);
        // 10 January 2026 as Excel counts days.
        $this->assertStringContainsString('<c s="2"><v>46032</v></c>', $xml);
        $this->assertStringNotContainsString('Hidden secret', $xml);
        $this->assertStringNotContainsString('Elsewhere', $xml);
        $this->assertSame(['direction' => 'incoming', 'letters' => 1], $this->audited('letters_exported'));

        $this->assertStringContainsString('Hidden secret', $this->xml($this->head, 'incoming-letters/export'));
        $this->assertStringNotContainsString('=1+1', $this->xml($this->head, 'incoming-letters/export', ['q' => 'secret']));
        $this->assertStringContainsString('Hidden secret', $this->xml($this->head, 'incoming-letters/export', ['q' => 'secret']));
    }

    public function testOutgoingExportKeepsEveryRecipient(): void
    {
        $id = $this->letter(['direction' => 'outgoing', 'status' => 'sent', 'sent_date' => '2026-01-12', 'sent_method' => 'post']);

        for ($i = 0; $i < 20; $i++) {
            $this->db->table('letter_recipients')->insert(['letter_id' => $id, 'external_name' => str_pad("Agency {$i} ", 145, 'x') . 'end' . $i]);
        }

        $xml = $this->xml($this->officer, 'outgoing-letters/export');
        $this->assertStringContainsString('end19', $xml);
        $this->assertStringContainsString('Post', $xml);
        $this->assertStringContainsString($this->admin['name'], $xml);
    }

    public function testNothingToExportGoesBackToTheList(): void
    {
        $this->actingAs($this->admin)->get('incoming-letters/export', ['q' => 'a b'])->assertRedirectTo(site_url('incoming-letters?q=a+b'));
        $this->assertNotNull(session('errors'));
        $this->assertSame(0, $this->db->table('audit_logs')->where('action', 'letters_exported')->countAllResults());
    }

    public function testReportCountsByMonthAndStatus(): void
    {
        $this->letter(['received_date' => '2025-03-05', 'status' => 'completed']);
        $this->letter(['received_date' => '2025-03-06', 'status' => 'cancelled']);
        $this->letter(['received_date' => '2025-12-31', 'status' => 'new', 'confidentiality' => 'confidential', 'created_by' => $this->head['id']]);
        $this->letter(['direction' => 'outgoing', 'letter_date' => '2025-04-01', 'sent_date' => '2025-05-02', 'status' => 'sent']);
        $this->letter(['department_id' => $this->department('HR'), 'received_date' => '2025-03-05']);

        $months = $this->rows($this->xml($this->head, 'reports/export', ['year' => '2025'], 1));
        $this->assertCount(13, $months);
        $this->assertSame([['1', '0'], ['0', '1'], ['1', '0']], [$months[3], $months[5], $months[12]]);
        $this->assertSame(['year' => 2025], $this->audited('report_exported'));

        $statuses = array_map(static fn (array $row): int => (int) $row[0], array_slice($this->rows($this->xml($this->head, 'reports/export', ['year' => '2025'], 2)), 1));
        $this->assertSame([3, 1], [array_sum(array_slice($statuses, 0, count(LetterModel::INCOMING_STATUSES))), array_sum(array_slice($statuses, count(LetterModel::INCOMING_STATUSES)))]);

        // The admin may not open the head's confidential letter, so it is not counted either.
        $this->assertSame(['0', '0'], $this->rows($this->xml($this->admin, 'reports/export', ['year' => '2025'], 1))[12]);

        $body = $this->body($this->head, 'reports', ['year' => '2025']);
        $this->assertStringContainsString('incoming-letters?status=cancelled&from=2025-01-01&to=2025-12-31', html_entity_decode($body));
        $this->assertStringContainsString('<option value="2025" selected>', $body);
        $this->assertStringContainsString('<option value="' . date('Y') . '" selected>', $this->body($this->head, 'reports', ['year' => '1990']));
    }

    public function testReportListsOverdueLettersWithThoseWhoAreLate(): void
    {
        $id = $this->letter(['subject' => 'Still open', 'status' => 'in_progress']);
        $this->assign($id, $this->officer, date('Y-m-d', strtotime('-3 days')));
        $this->assign($id, $this->user('officer', $this->department, ['name' => 'Fast Farah']), date('Y-m-d', strtotime('-3 days')), 'completed');
        $today = $this->letter(['subject' => 'Due today', 'status' => 'distributed']);
        $this->assign($today, $this->officer, date('Y-m-d'));

        $body = $this->body($this->head, 'reports');
        $this->assertStringContainsString('Still open', $body);
        $this->assertStringContainsString('<td class="number">3</td>', $body);
        $this->assertStringContainsString('<td>Omar Officer</td>', $body);
        $this->assertStringNotContainsString('Fast Farah', $body);
        $this->assertStringNotContainsString('Due today', $body);
        $this->assertStringContainsString('Still open', $this->xml($this->head, 'reports/export', [], 3));
    }

    public function testSuperAdminReportsOneDepartmentOrAll(): void
    {
        $other = $this->department('HR');
        $late  = $this->letter(['subject' => 'From JTM', 'status' => 'distributed', 'received_date' => date('Y-01-01')]);
        $this->assign($late, $this->officer, '2026-01-10');
        $this->letter(['subject' => 'From HR', 'department_id' => $other, 'received_date' => date('Y-01-01')]);
        $super = $this->user('super_admin');

        $this->assertSame('2', $this->rows($this->xml($super, 'reports/export', [], 1))[1][0]);
        $this->assertSame('1', $this->rows($this->xml($super, 'reports/export', ['department' => (string) $other], 1))[1][0]);
        $this->assertSame(['From HR'], $this->listed($super, 'incoming', ['department' => (string) $other]));

        $body = $this->body($super, 'reports');
        $this->assertStringContainsString('From JTM', $body);
        $this->assertStringNotContainsString('Omar Officer', $body);
        $this->assertStringNotContainsString('From JTM', $this->body($super, 'reports', ['department' => (string) $other]));
    }

    public function testReportsAreForThoseInCharge(): void
    {
        foreach ([$this->officer, $this->viewer] as $user) {
            $this->assertFalse($this->opensReport($user));
            $this->assertStringNotContainsString('/reports"', $this->body($user, '/'));
        }

        foreach ([$this->admin, $this->head, $this->user('super_admin')] as $user) {
            $this->assertTrue($this->opensReport($user));
        }
    }

    public function testSheetSurvivesUnusualText(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'test');
        file_put_contents($path, Spreadsheet::build(['A/B [x]: ' . str_repeat('y', 40) => ['widths' => [10], 'rows' => [["Bad \x07\xFF text"], [null], [7]]]]));
        $zip = new ZipArchive();
        $zip->open($path);

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $this->assertNotFalse(simplexml_load_string((string) $zip->getFromIndex($i)), (string) $zip->getNameIndex($i));
        }

        $zip->close();
        unlink($path);
    }

    /**
     * @param array<string, mixed> $user
     */
    private function opensReport(array $user): bool
    {
        return str_contains((string) $this->actingAs($user)->get('reports')->response()->getBody(), 'name="year"');
    }

    /**
     * @param array<string, mixed> $user
     * @param array<string, mixed> $query
     */
    private function body(array $user, string $path, array $query = []): string
    {
        return (string) $this->actingAs($user)->get($path, $query)->response()->getBody();
    }

    /**
     * @param array<string, mixed> $user
     * @param array<string, mixed> $query
     *
     * @return list<string> Subjects, newest first
     */
    private function listed(array $user, string $direction, array $query): array
    {
        preg_match_all('~<td class="wide">([^<]* one|From [A-Z]+|Sample subject)</td>~', $this->body($user, "{$direction}-letters", $query), $found);

        return $found[1];
    }

    /**
     * @param array<string, mixed>  $user
     * @param array<string, string> $query
     */
    private function xml(array $user, string $path, array $query = [], int $sheet = 1): string
    {
        $result = $this->actingAs($user)->get($path, $query);
        $this->assertStringContainsString('spreadsheetml', $result->response()->getHeaderLine('Content-Type'));
        $file = tempnam(sys_get_temp_dir(), 'test');
        file_put_contents($file, $result->response()->getBody());
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($file));
        $xml = (string) $zip->getFromName("xl/worksheets/sheet{$sheet}.xml");
        $zip->close();
        unlink($file);
        $this->assertNotFalse(simplexml_load_string($xml));

        return $xml;
    }

    /**
     * @return list<list<string>> The numbers in each row
     */
    private function rows(string $xml): array
    {
        preg_match_all('~<row>(.*?)</row>~s', $xml, $rows);

        return array_map(static function (string $row): array {
            preg_match_all('~<v>(\d+)</v>~', $row, $numbers);

            return $numbers[1];
        }, $rows[1]);
    }

    /**
     * @return array<string, mixed>
     */
    private function audited(string $action): array
    {
        return json_decode($this->db->table('audit_logs')->where('action', $action)->orderBy('id', 'DESC')->get()->getRowArray()['details'], true);
    }

    /**
     * @param array<string, mixed> $changes
     */
    private function letter(array $changes = []): int
    {
        $number = ++$this->number;
        $this->db->table('letters')->insert($changes + [
            'department_id' => $this->department, 'direction' => 'incoming', 'registration_no' => "T/{$number}", 'running_no' => $number, 'number_base' => 'T/{NO}', 'number_year' => 2026,
            'reference_no'  => 'REF/1', 'letter_date' => '2026-01-05', 'received_date' => ($changes['direction'] ?? 'incoming') === 'incoming' ? '2026-01-10' : null, 'sender_name' => 'Sample Sender',
            'subject'       => 'Sample subject', 'category' => 'action', 'priority' => 'normal', 'confidentiality' => 'normal', 'status' => 'new',
            'created_by'    => $this->admin['id'],
        ]);

        return (int) $this->db->insertID();
    }

    /**
     * @param array<string, mixed> $person
     */
    private function assign(int $letterId, array $person, string $due, string $status = 'assigned'): void
    {
        $this->db->table('letter_assignments')->insert([
            'letter_id' => $letterId, 'officer_id' => $person['id'], 'assigned_by' => $this->head['id'], 'instruction' => 'Please reply', 'due_date' => $due, 'status' => $status,
        ]);
    }
}
