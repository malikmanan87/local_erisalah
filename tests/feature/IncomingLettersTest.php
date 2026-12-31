<?php

use App\Models\LetterModel;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Test\TestResponse;
use Tests\Support\LetterTestCase;
use Tests\Support\TestLetterFiles;

/**
 * @internal
 */
final class IncomingLettersTest extends LetterTestCase
{
    public function testLetterIsRegisteredWithNumberFileAndAudit(): void
    {
        $result = $this->register(['reference_no' => 'ABC/1']);
        $letter = model(LetterModel::class)->first();

        $result->assertRedirectTo(site_url('incoming-letters/' . $letter['id']));
        $this->assertSame('JTM/IN/' . date('Y') . '/0001', $letter['registration_no']);
        $this->assertSame(['new', 'incoming', (string) $this->department, (string) $this->admin['id']], [$letter['status'], $letter['direction'], (string) $letter['department_id'], (string) $letter['created_by']]);
        $this->seeInDatabase('attachments', ['letter_id' => $letter['id'], 'original_name' => 'letter.pdf', 'sha256' => hash('sha256', self::PDF), 'size' => strlen(self::PDF)]);
        $this->seeInDatabase('audit_logs', ['action' => 'letter_registered', 'subject_id' => $letter['id'], 'user_id' => $this->admin['id']]);
        $this->assertCount(1, $this->storedFiles());
    }

    public function testEachDepartmentHasItsOwnNumbers(): void
    {
        $other = $this->user('department_admin', $this->department('HR'));

        $this->register();
        $this->register();
        $this->register([], $other);

        $numbers = array_column(model(LetterModel::class)->orderBy('id')->findAll(), 'registration_no');
        $year    = date('Y');
        $this->assertSame(["JTM/IN/{$year}/0001", "JTM/IN/{$year}/0002", "HR/IN/{$year}/0001"], $numbers);
    }

    public function testOnlyDepartmentAdminsRegister(): void
    {
        foreach (['department_head', 'officer', 'viewer', 'super_admin'] as $role) {
            $user = $this->user($role, $role === 'super_admin' ? null : $this->department);

            $this->actingAs($user)->get('incoming-letters/create')->assertStatus(403);
            $this->register([], $user)->assertStatus(403);
        }

        $this->seeNumRecords(0, 'letters', []);
        $this->assertSame([], $this->storedFiles());
    }

    public function testInvalidFieldsAreRejected(): void
    {
        $tomorrow = date('Y-m-d', strtotime('+1 day'));
        $changes  = [
            ['reference_no' => ''], ['sender_name' => ''], ['subject' => str_repeat('x', 256)], ['category' => 'nope'],
            ['priority' => 'nope'], ['confidentiality' => 'nope'], ['letter_date' => '2026-02-30'], ['received_date' => $tomorrow],
            ['letter_date' => date('Y-m-d'), 'received_date' => date('Y-m-d', strtotime('-1 day'))],
        ];

        foreach ($changes as $change) {
            $this->register($change)->assertRedirectTo(site_url('incoming-letters/create'));
            $this->assertCount(1, session('errors'), json_encode($change));
        }

        $this->seeNumRecords(0, 'letters', []);
        $this->seeNumRecords(0, 'number_sequences', []);
        $this->assertSame([], $this->storedFiles());
    }

    public function testShortDatesAreNormalised(): void
    {
        $this->register(['letter_date' => '2026-1-5', 'received_date' => '2026-01-10']);
        $this->seeInDatabase('letters', ['letter_date' => '2026-01-05']);
    }

    public function testUnacceptableFilesAreRejected(): void
    {
        $files = [
            'fileRequired' => null,
            'fileNotPdf'   => TestLetterFiles::upload('<?php echo 1;'),
            'fileTooLarge' => TestLetterFiles::upload(self::PDF, size: 20 * 1024 * 1024 + 1),
            'fileFailed'   => TestLetterFiles::upload(self::PDF, error: UPLOAD_ERR_PARTIAL),
        ];

        foreach ($files as $problem => $file) {
            $this->register([], null, $file);
            $this->assertSame(['attachment' => lang('App.letters.' . $problem, [20])], session('errors'));
        }

        $this->register([], null, TestLetterFiles::upload(self::PDF, 'letter.exe'));
        $this->assertSame(['attachment' => lang('App.letters.fileNotPdf')], session('errors'));
        $this->seeNumRecords(0, 'letters', []);
    }

    public function testNothingIsKeptWhenSavingFails(): void
    {
        $this->db->query('ALTER TABLE attachments RENAME TO attachments_away');

        try {
            $this->register();
        } finally {
            $this->db->query('ALTER TABLE attachments_away RENAME TO attachments');
        }

        $this->assertSame(['save' => lang('App.letters.saveFailed')], session('errors'));
        $this->seeNumRecords(0, 'letters', []);
        $this->seeNumRecords(0, 'number_sequences', []);
        $this->assertSame([], $this->storedFiles());
        $this->assertLogContains('error', 'Incoming letter not saved');
    }

    public function testWhoCanSeeNormalAndConfidentialLetters(): void
    {
        $this->register(['subject' => 'Plain subject']);
        $this->register(['subject' => 'Secret subject', 'confidentiality' => 'confidential']);
        [$normal, $secret] = array_column(model(LetterModel::class)->orderBy('id')->findAll(), 'id');
        $other             = $this->department('HR');

        // [user, sees normal, sees confidential]
        $cases = [
            [$this->admin, true, true],
            [$this->user('department_head', $this->department), true, true],
            [$this->user('department_admin', $this->department), true, false],
            [$this->user('officer', $this->department), true, false],
            [$this->user('viewer', $this->department), true, false],
            [$this->user('super_admin'), true, false],
            [$this->user('department_head', $other), false, false],
            [$this->user('department_admin', $other), false, false],
        ];

        foreach ($cases as [$user, $seesNormal, $seesSecret]) {
            foreach (['incoming-letters', '/'] as $page) {
                $body = $this->actingAs($user)->get($page)->response()->getBody();
                $this->assertSame($seesNormal, str_contains($body, 'Plain subject'), $user['role'] . ' normal ' . $page);
                $this->assertSame($seesSecret, str_contains($body, 'Secret subject'), $user['role'] . ' confidential ' . $page);
            }

            foreach ([$normal => $seesNormal, $secret => $seesSecret] as $id => $allowed) {
                $attachment = $this->db->table('attachments')->where('letter_id', $id)->get()->getRowArray()['id'];
                $this->assertSame($allowed, $this->opens($user, "incoming-letters/{$id}"));
                $this->assertSame($allowed, $this->opens($user, "incoming-letters/{$id}/attachments/{$attachment}"));
            }
        }
    }

    public function testAttachmentOfAnotherLetterCannotBeReachedThroughAVisibleOne(): void
    {
        $this->register();
        $this->register(['confidentiality' => 'confidential']);
        [$normal, $secret] = array_column(model(LetterModel::class)->orderBy('id')->findAll(), 'id');
        $attachment        = $this->db->table('attachments')->where('letter_id', $secret)->get()->getRowArray()['id'];

        $this->assertFalse($this->opens($this->user('viewer', $this->department), "incoming-letters/{$normal}/attachments/{$attachment}"));
    }

    public function testViewingAndOpeningAreAudited(): void
    {
        $this->register();
        $viewer     = $this->user('viewer', $this->department);
        $attachment = $this->db->table('attachments')->get()->getRowArray();

        $this->opens($viewer, "incoming-letters/{$attachment['letter_id']}");
        $this->opens($viewer, "incoming-letters/{$attachment['letter_id']}/attachments/{$attachment['id']}");

        $this->seeInDatabase('audit_logs', ['action' => 'letter_viewed', 'user_id' => $viewer['id']]);
        $this->seeInDatabase('audit_logs', ['action' => 'attachment_opened', 'user_id' => $viewer['id']]);
    }

    public function testListIsSearchedFilteredAndEscaped(): void
    {
        $this->register(['subject' => 'Budget <script>alert(1)</script>']);
        $this->register(['subject' => 'Training plan']);

        $body = $this->actingAs($this->admin)->get('incoming-letters', ['q' => 'Budget', 'status' => 'new'])->response()->getBody();
        $this->assertStringContainsString('Budget &lt;script&gt;', $body);
        $this->assertStringNotContainsString('Training plan', $body);

        $this->actingAs($this->admin)->get('incoming-letters', ['status' => 'completed'])->assertSee('No matching letters');
        $this->actingAs($this->admin)->get('incoming-letters', ['q' => ['a'], 'status' => ['b']])->assertStatus(200);
    }

    public function testDashboardCountsRealLetters(): void
    {
        $today = date('Y-m-d');
        $this->register(['letter_date' => $today, 'received_date' => $today, 'subject' => 'Later one']);
        $this->register(['letter_date' => $today, 'received_date' => $today, 'subject' => 'Rush one', 'priority' => 'immediate']);

        $model = model(LetterModel::class);
        $this->assertSame(2, $model->statusTotals($this->admin, $today, $today)['new']);
        $this->assertSame(2, $model->monthlyIncoming($this->admin, (int) date('Y'), (int) date('n'))[date('n') - 1]);
        $this->assertSame(['Rush one', 'Later one'], array_column($model->needingAction($this->admin, 3), 'subject'));
    }

    public function testAdminEditsUntilTheHeadDecides(): void
    {
        [$id, $head, $officer] = $this->reviewSetup();
        $this->update($id, ['subject' => 'Corrected']);
        $this->seeInDatabase('letters', ['id' => $id, 'subject' => 'Corrected', 'status' => 'new', 'edited_in_review' => 0]);

        $this->actingAs($head)->get("incoming-letters/{$id}")->assertStatus(200);
        $this->seeInDatabase('letters', ['id' => $id, 'status' => 'under_review', 'reviewed_by' => $head['id']]);
        $this->update($id, ['subject' => 'Corrected again']);
        $this->seeInDatabase('letters', ['id' => $id, 'subject' => 'Corrected again', 'status' => 'under_review', 'edited_in_review' => 1]);
        $this->actingAs($head)->get("incoming-letters/{$id}")->assertSee('Edited during review');

        $this->distribute($id, $head, [$officer['id']]);
        $this->seeInDatabase('letters', ['id' => $id, 'status' => 'distributed']);
        $this->update($id, ['subject' => 'Too late']);
        $this->assertSame(['locked' => lang('App.letters.locked')], session('errors'));
        $this->cancel($id);
        $this->actingAs($this->admin)->get("incoming-letters/{$id}/edit")->assertRedirectTo(site_url("incoming-letters/{$id}"));
        $this->seeInDatabase('letters', ['id' => $id, 'subject' => 'Corrected again', 'status' => 'distributed']);
    }

    public function testStaleFormsAreRefused(): void
    {
        [$id, $head, $officer] = $this->reviewSetup();
        $this->actingAs($head)->get("incoming-letters/{$id}");
        $seen = $this->version($id);
        $this->update($id, ['subject' => 'Changed meanwhile']);

        $this->distribute($id, $head, [$officer['id']], ['version' => $seen]);
        $this->assertSame(['conflict' => lang('App.letters.changedMeanwhile')], session('errors'));
        $this->update($id, ['subject' => 'Old form', 'version' => $seen]);
        $this->assertSame(['conflict' => lang('App.letters.changedMeanwhile')], session('errors'));

        $this->seeInDatabase('letters', ['id' => $id, 'subject' => 'Changed meanwhile', 'status' => 'under_review']);
        $this->seeNumRecords(0, 'letter_assignments', []);
    }

    public function testReturnedLetterIsCorrectedAndSentBack(): void
    {
        [$id, $head] = $this->reviewSetup();
        $this->actingAs($head)->get("incoming-letters/{$id}");
        $this->act($head, $id, 'return', ['note' => '']);
        $this->assertArrayHasKey('note', session('errors'));
        $this->act($head, $id, 'return', ['note' => 'Wrong sender']);

        $this->seeInDatabase('letters', ['id' => $id, 'status' => 'returned']);
        $this->actingAs($this->admin)->get("incoming-letters/{$id}")->assertSee('Wrong sender');
        $this->update($id, ['sender_name' => 'Right Sender']);
        $this->seeInDatabase('letters', ['id' => $id, 'status' => 'new', 'sender_name' => 'Right Sender', 'reviewed_by' => null]);
        $this->actingAs($head)->get("incoming-letters/{$id}")->assertSee('Right Sender');
    }

    public function testReplacedPdfIsKeptForStaffOnly(): void
    {
        [$id, $head] = $this->reviewSetup();
        $old         = $this->db->table('attachments')->where('letter_id', $id)->get()->getRowArray()['id'];
        $this->update($id, [], TestLetterFiles::upload(self::PDF . '%new', 'better.pdf'));

        $this->seeInDatabase('attachments', ['letter_id' => $id, 'original_name' => 'better.pdf', 'replaced_at' => null]);
        $this->assertCount(2, $this->storedFiles());
        $this->assertTrue($this->opens($head, "incoming-letters/{$id}/attachments/{$old}"));
        $viewer = $this->user('viewer', $this->department);
        $this->assertFalse($this->opens($viewer, "incoming-letters/{$id}/attachments/{$old}"));
        $this->actingAs($viewer)->get("incoming-letters/{$id}")->assertDontSee('letter.pdf');
    }

    public function testOnlyTheHeadMakesALetterNormalAgain(): void
    {
        [$id, $head] = $this->reviewSetup(['confidentiality' => 'confidential']);
        $this->update($id, ['confidentiality' => 'normal']);
        $this->assertArrayHasKey('confidentiality', session('errors'));
        $this->act($this->admin, $id, 'declassify')->assertStatus(403);
        $this->seeInDatabase('letters', ['id' => $id, 'confidentiality' => 'confidential']);

        $this->act($head, $id, 'declassify');
        $this->seeInDatabase('letters', ['id' => $id, 'confidentiality' => 'normal']);
    }

    public function testCancelledNumberCanBeUsedAgainOnce(): void
    {
        [$id] = $this->reviewSetup();
        $this->cancel($id, '');
        $this->assertArrayHasKey('reason', session('errors'));
        $this->cancel($id);
        $this->seeInDatabase('letters', ['id' => $id, 'status' => 'cancelled', 'cancel_reason' => 'Registered twice']);

        $this->actingAs($this->admin)->get('incoming-letters/create')->assertSee('Use JTM/IN/' . date('Y') . '/0001 again');
        $this->register(['reuse_letter_id' => (string) $id, 'subject' => 'Second life']);
        $this->seeInDatabase('letters', ['subject' => 'Second life', 'registration_no' => 'JTM/IN/' . date('Y') . '/0001', 'replaces_letter_id' => $id]);

        $files = count($this->storedFiles());
        $this->register(['reuse_letter_id' => (string) $id, 'subject' => 'Third']);
        $this->assertSame(['conflict' => lang('App.letters.numberTaken')], session('errors'));
        $this->assertCount($files, $this->storedFiles());

        $this->register(['subject' => 'Automatic']);
        $this->seeInDatabase('letters', ['subject' => 'Automatic', 'registration_no' => 'JTM/IN/' . date('Y') . '/0002']);
    }

    public function testNumbersOfActiveLettersOrOtherDepartmentsCannotBeTaken(): void
    {
        [$id]  = $this->reviewSetup();
        $other = $this->user('department_admin', $this->department('HR'));

        $this->register(['reuse_letter_id' => (string) $id]);
        $this->assertSame(['conflict' => lang('App.letters.numberTaken')], session('errors'));
        $this->cancel($id);
        $this->register(['reuse_letter_id' => (string) $id], $other);
        $this->assertSame(['conflict' => lang('App.letters.numberTaken')], session('errors'));
        $this->seeNumRecords(1, 'letters', []);
    }

    public function testDatabaseRefusesTwoActiveLettersWithOneNumber(): void
    {
        [$id]   = $this->reviewSetup();
        $letter = $this->db->table('letters')->where('id', $id)->get()->getRowArray();
        unset($letter['id'], $letter['active_registration_no']);

        $this->expectException(DatabaseException::class);
        $this->db->table('letters')->insert($letter);
    }

    public function testDistributionRules(): void
    {
        [$id, $head, $officer] = $this->reviewSetup();
        $this->actingAs($head)->get("incoming-letters/{$id}");
        $outsider = $this->user('officer', $this->department('HR'));
        $inactive = $this->user('officer', $this->department, ['is_active' => 0]);
        $viewer   = $this->user('viewer', $this->department);

        foreach ([[], [$outsider['id']], [$inactive['id']], [$viewer['id']], [$officer['id'], $outsider['id']]] as $officers) {
            $this->distribute($id, $head, $officers);
            $this->assertSame(['officers'], array_keys(session('errors')));
        }

        foreach (['', '2020-01-01', '2027-02-30', '2027-2-3'] as $date) {
            $this->distribute($id, $head, [$officer['id']], ['due_date' => $date]);
            $this->assertSame(['due_date'], array_keys(session('errors')));
        }

        $this->distribute($id, $this->admin, [$officer['id']])->assertStatus(403);
        $this->seeNumRecords(0, 'letter_assignments', []);

        $second = $this->user('officer', $this->department);
        $this->distribute($id, $head, [$officer['id'], $second['id']]);
        $this->seeNumRecords(2, 'letter_assignments', ['letter_id' => $id, 'status' => 'assigned']);
        $this->seeInDatabase('audit_logs', ['action' => 'letter_distributed', 'user_id' => $head['id']]);
    }

    public function testRecallOnlyBeforeAnOfficerStarts(): void
    {
        [$id, $head, $officer] = $this->reviewSetup();
        $this->actingAs($head)->get("incoming-letters/{$id}");
        $this->distribute($id, $head, [$officer['id']]);
        $this->act($head, $id, 'recall');
        $this->seeInDatabase('letters', ['id' => $id, 'status' => 'under_review']);
        $this->seeNumRecords(0, 'letter_assignments', []);

        $this->distribute($id, $head, [$officer['id']]);
        $this->db->table('letter_assignments')->update(['status' => 'in_progress'], ['letter_id' => $id]);
        $this->act($head, $id, 'recall');
        $this->assertSame(['conflict' => lang('App.letters.officerStarted')], session('errors'));
        $this->seeInDatabase('letters', ['id' => $id, 'status' => 'distributed']);
    }

    public function testAssignedOfficerSeesConfidentialLetterAndInstruction(): void
    {
        [$id, $head, $officer] = $this->reviewSetup(['confidentiality' => 'confidential']);
        $colleague             = $this->user('officer', $this->department);
        $this->assertFalse($this->opens($officer, "incoming-letters/{$id}"));
        $this->actingAs($head)->get("incoming-letters/{$id}");
        $this->distribute($id, $head, [$officer['id']]);

        $this->actingAs($officer)->get("incoming-letters/{$id}")->assertSee('Please reply');
        $this->assertFalse($this->opens($colleague, "incoming-letters/{$id}"));
        $this->act($head, $id, 'recall');
        $this->assertFalse($this->opens($officer, "incoming-letters/{$id}"));
    }

    public function testInstructionAndHistoryAreHiddenFromOtherReaders(): void
    {
        [$id, $head, $officer] = $this->reviewSetup();
        $this->actingAs($head)->get("incoming-letters/{$id}");
        $this->distribute($id, $head, [$officer['id']]);

        $body = $this->actingAs($this->user('viewer', $this->department))->get("incoming-letters/{$id}")->response()->getBody();
        $this->assertStringNotContainsString('Please reply', $body);
        $this->assertStringNotContainsString('class="history"', $body);
        $this->actingAs($this->admin)->get("incoming-letters/{$id}")->assertSee('Assigned to officers');
    }

    public function testOtherDepartmentsCannotActOnTheLetter(): void
    {
        [$id]  = $this->reviewSetup();
        $other = $this->department('HR');

        foreach (['department_head' => ['return', 'distribute', 'recall', 'declassify'], 'department_admin' => ['cancel']] as $role => $actions) {
            $user = $this->user($role, $other);

            foreach ($actions as $action) {
                try {
                    $this->act($user, $id, $action, ['note' => 'x', 'reason' => 'x', 'officers' => [(string) $this->user('officer', $other)['id']], 'instruction' => 'x', 'due_date' => date('Y-m-d')]);
                    $this->fail("{$action} was allowed");
                } catch (PageNotFoundException) {
                    $this->seeInDatabase('letters', ['id' => $id, 'status' => 'new', 'version' => 1]);
                }
            }
        }
    }

    public function testLetterFollowsAllOfItsOfficers(): void
    {
        [$id, $head, $first] = $this->reviewSetup();
        $second              = $this->user('officer', $this->department);
        $this->actingAs($head)->get("incoming-letters/{$id}");
        $this->distribute($id, $head, [$first['id'], $second['id']]);

        // [officer, reports, letter becomes]
        $steps = [
            [$first, 'awaiting_reply', 'in_progress'], [$second, 'awaiting_reply', 'awaiting_reply'],
            [$first, 'completed', 'awaiting_reply'], [$second, 'in_progress', 'in_progress'], [$second, 'completed', 'completed'],
        ];

        foreach ($steps as [$officer, $status, $expected]) {
            $this->report($id, $officer, $status);
            $this->seeInDatabase('letters', ['id' => $id, 'status' => $expected]);
        }

        $this->seeNumRecords(5, 'assignment_updates', []);
        $this->report($id, $first, 'in_progress');
        $this->assertSame(['conflict' => lang('App.letters.changedMeanwhile')], session('errors'));
        $this->act($head, $id, 'recall');
        $this->seeInDatabase('letters', ['id' => $id, 'status' => 'completed']);
    }

    public function testFinishedOfficerCannotReportAgainAndOthersCannotReport(): void
    {
        [$id, $head, $officer] = $this->reviewSetup();
        $second                = $this->user('officer', $this->department);
        $colleague             = $this->user('officer', $this->department);
        $this->actingAs($head)->get("incoming-letters/{$id}");
        $this->distribute($id, $head, [$officer['id'], $second['id']]);
        $this->report($id, $officer, 'completed');

        foreach ([$officer, $colleague] as $user) {
            $files = count($this->storedFiles());
            $this->report($id, $user, 'in_progress', file: TestLetterFiles::upload(self::PDF));
            $this->assertSame(['conflict' => lang('App.letters.reportClosed')], session('errors'));
            $this->assertCount($files, $this->storedFiles());
        }

        foreach ([$head, $this->admin] as $user) {
            $this->report($id, $user, 'completed')->assertStatus(403);
        }

        // Viewers may report, but only on a letter that was assigned to them.
        $this->report($id, $this->user('viewer', $this->department), 'completed');
        $this->assertSame(['conflict' => lang('App.letters.reportClosed')], session('errors'));

        $this->seeNumRecords(1, 'assignment_updates', []);
    }

    public function testInvalidReportsAreRejected(): void
    {
        [$id, $head, $officer] = $this->reviewSetup();
        $this->report($id, $officer, 'completed');
        $this->assertSame(['conflict' => lang('App.letters.changedMeanwhile')], session('errors'));
        $this->actingAs($head)->get("incoming-letters/{$id}");
        $this->distribute($id, $head, [$officer['id']]);

        foreach ([['assigned', 'x', null, 'status'], ['archived', 'x', null, 'status'], ['completed', '', null, 'progress_note'], ['completed', 'x', TestLetterFiles::upload('text'), 'attachment']] as [$status, $note, $file, $field]) {
            $this->report($id, $officer, $status, $note, $file);
            $this->assertSame([$field], array_keys(session('errors')));
        }

        $this->seeNumRecords(0, 'assignment_updates', []);
    }

    public function testOfficerDocumentIsOnlyForThoseHandlingTheLetter(): void
    {
        [$id, $head, $officer] = $this->reviewSetup();
        $this->actingAs($head)->get("incoming-letters/{$id}");
        $this->distribute($id, $head, [$officer['id']]);
        $this->report($id, $officer, 'in_progress', 'Draft reply <b>ready</b>', TestLetterFiles::upload(self::PDF . '%reply', 'reply.pdf'));
        $file = $this->db->table('attachments')->where('original_name', 'reply.pdf')->get()->getRowArray();
        $path = "incoming-letters/{$id}/attachments/{$file['id']}";

        foreach ([$head, $this->admin, $officer] as $user) {
            $this->assertTrue($this->opens($user, $path));
            $this->actingAs($user)->get("incoming-letters/{$id}")->assertSee('Draft reply &lt;b&gt;ready');
        }

        foreach ([$this->user('viewer', $this->department), $this->user('officer', $this->department), $this->user('super_admin')] as $user) {
            $this->assertFalse($this->opens($user, $path));
            $body = $this->actingAs($user)->get("incoming-letters/{$id}")->response()->getBody();
            $this->assertStringNotContainsString('Draft reply', $body);
            $this->assertStringNotContainsString('reply.pdf', $body);
        }
    }

    public function testOnlyCompletedLettersAreArchivedByTheAdmin(): void
    {
        [$id, $head, $officer] = $this->reviewSetup();
        $this->act($this->admin, $id, 'archive');
        $this->assertSame(['conflict' => lang('App.letters.changedMeanwhile')], session('errors'));
        $this->actingAs($head)->get("incoming-letters/{$id}");
        $this->distribute($id, $head, [$officer['id']]);
        $this->report($id, $officer, 'completed');
        $this->act($head, $id, 'archive')->assertStatus(403);
        $this->act($this->admin, $id, 'archive');
        $this->seeInDatabase('letters', ['id' => $id, 'status' => 'archived']);
    }

    public function testHeadReopensAFinishedPart(): void
    {
        [$id, $head, $first] = $this->reviewSetup();
        $second              = $this->user('officer', $this->department);
        $this->actingAs($head)->get("incoming-letters/{$id}");
        $this->distribute($id, $head, [$first['id'], $second['id']]);
        $this->report($id, $first, 'completed');
        $this->report($id, $second, 'completed');
        $this->seeInDatabase('letters', ['id' => $id, 'status' => 'completed']);

        $this->reopen($id, $head, $first, 'Reply <b>missing</b>');
        $this->seeInDatabase('letters', ['id' => $id, 'status' => 'in_progress']);
        $this->seeInDatabase('letter_assignments', ['officer_id' => $first['id'], 'status' => 'in_progress', 'completed_at' => null]);
        $this->seeInDatabase('letter_assignments', ['officer_id' => $second['id'], 'status' => 'completed']);
        $this->seeInDatabase('letter_history', ['letter_id' => $id, 'user_id' => $head['id'], 'action' => 'reopened']);
        $this->actingAs($first)->get("incoming-letters/{$id}")->assertSee('Reply &lt;b&gt;missing');
        $this->act($this->admin, $id, 'archive');
        $this->seeInDatabase('letters', ['id' => $id, 'status' => 'in_progress']);

        $this->report($id, $first, 'completed');
        $this->seeInDatabase('letters', ['id' => $id, 'status' => 'completed']);
    }

    public function testReopeningIsRefusedWhenNotAllowed(): void
    {
        [$id, $head, $officer] = $this->reviewSetup();
        $second                = $this->user('officer', $this->department);
        $this->actingAs($head)->get("incoming-letters/{$id}");
        $this->distribute($id, $head, [$officer['id'], $second['id']]);
        $this->report($id, $officer, 'completed');

        foreach (['', str_repeat('x', 501)] as $reason) {
            $this->reopen($id, $head, $officer, $reason);
            $this->assertSame(['reopen_reason'], array_keys(session('errors')));
        }

        foreach ([$officer, $this->admin, $this->user('viewer', $this->department), $this->user('super_admin')] as $user) {
            $this->reopen($id, $user, $officer)->assertStatus(403);
        }

        // An officer who has not finished, an old page, and an officer who has left.
        $this->reopen($id, $head, $second);
        $this->assertSame(['conflict' => lang('App.letters.changedMeanwhile')], session('errors'));
        $this->reopen($id, $head, $officer, changes: ['version' => '1']);
        $this->assertSame(['conflict' => lang('App.letters.changedMeanwhile')], session('errors'));
        $this->db->table('users')->update(['is_active' => 0], ['id' => $officer['id']]);
        $this->reopen($id, $head, $officer);
        $this->assertSame(['conflict' => lang('App.letters.officerUnavailable')], session('errors'));
        $this->db->table('users')->update(['is_active' => 1], ['id' => $officer['id']]);

        // An archived letter stays closed.
        $this->report($id, $second, 'completed');
        $this->act($this->admin, $id, 'archive');
        $this->reopen($id, $head, $officer);
        $this->assertSame(['conflict' => lang('App.letters.changedMeanwhile')], session('errors'));
        $this->seeInDatabase('letters', ['id' => $id, 'status' => 'archived']);
        $this->seeNumRecords(2, 'assignment_updates', []);
    }

    public function testOfficerPassesWorkOnAndStaysResponsible(): void
    {
        [$id, $head, $officer, $viewer] = $this->delegationSetup(['confidentiality' => 'confidential']);
        $second = $this->user('officer', $this->department);
        $other  = $this->user('viewer', $this->department);

        $this->delegate($id, $officer, [$second['id'], $viewer['id']])->assertRedirectTo(site_url('incoming-letters/' . $id));
        $this->assertSame([], session('errors') ?? []);
        $own = $this->assignmentOf($id, $officer);
        $this->assertSame('in_progress', $own['status']);
        $this->assertSame([$own['id'], 'assigned', $officer['id']], [$this->assignmentOf($id, $viewer)['parent_id'], $this->assignmentOf($id, $viewer)['status'], $this->assignmentOf($id, $viewer)['assigned_by']]);
        $this->assertSame('in_progress', $this->letterStatus($id));

        // The second officer passes part of it on again.
        $this->delegate($id, $second, [$other['id']]);
        $this->assertSame($this->assignmentOf($id, $second)['id'], $this->assignmentOf($id, $other)['parent_id']);

        // Nobody finishes before the officers they assigned. Nobody waits for viewers.
        $this->report($id, $officer, 'completed');
        $this->assertSame(['conflict' => lang('App.letters.colleaguesOpen')], session('errors'));
        $this->report($id, $second, 'completed');
        $this->assertSame('completed', $this->assignmentOf($id, $second)['status']);
        $this->assertSame('in_progress', $this->letterStatus($id));

        // Too late for the viewer the second officer asked, not for the other one.
        $this->report($id, $other, '');
        $this->assertSame(['conflict' => lang('App.letters.reportClosed')], session('errors'));
        $this->report($id, $viewer, '');
        $this->assertSame([], session('errors') ?? []);

        $this->report($id, $officer, 'completed');
        $this->assertSame('completed', $this->letterStatus($id));

        $page = $this->actingAs($head)->get("incoming-letters/{$id}")->getBody();
        $this->assertStringContainsString(esc(lang('App.letters.passedOnBy', [$second['name'], format_date(date('Y-m-d', strtotime('+3 days')))])), $page);
        $this->assertStringContainsString(lang('App.history.delegated'), $page);
        $this->assertStringContainsString(lang('App.letters.remarkNone'), $page);
        $this->assertStringContainsString(lang('App.letters.remarkGiven'), $page);
    }

    public function testViewerGivesRemarksWithoutChangingTheProgress(): void
    {
        [$id, $head, $officer, $viewer] = $this->delegationSetup();
        $this->delegate($id, $officer, [$viewer['id']]);
        $page = $this->actingAs($viewer)->get("incoming-letters/{$id}")->response()->getBody();
        $this->assertStringContainsString('name="progress_note"', $page);
        $this->assertStringContainsString('name="attachment"', $page);
        $this->assertStringNotContainsString('<select name="status"', $page);

        // A status in the request changes nothing, and only the officer decides the state of the letter.
        $this->report($id, $officer, 'awaiting_reply');
        $this->assertSame('awaiting_reply', $this->letterStatus($id));
        foreach (['completed', 'in_progress'] as $status) {
            $this->report($id, $viewer, $status, 'A remark');
            $this->assertSame([], session('errors') ?? []);
            $this->assertSame(['awaiting_reply', 'awaiting_reply'], [$this->letterStatus($id), $this->assignmentOf($id, $officer)['status']]);
        }
        $this->seeNumRecords(2, 'assignment_updates', ['user_id' => $viewer['id'], 'status' => 'remark']);
        $this->report($id, $viewer, '', '');
        $this->assertSame(['progress_note'], array_keys(session('errors')));

        // The head reopens the officer's part; there is nothing to reopen for a viewer.
        $this->report($id, $officer, 'completed');
        $this->assertSame('completed', $this->letterStatus($id));
        $this->report($id, $viewer, '');
        $this->assertArrayHasKey('conflict', session('errors'));
        $this->reopen($id, $head, $viewer);
        $this->assertSame(['conflict' => lang('App.letters.officerUnavailable')], session('errors'));
        $this->reopen($id, $head, $officer);
        $this->report($id, $viewer, '', 'One more');
        $this->assertSame([], session('errors') ?? []);
        $this->assertSame('in_progress', $this->letterStatus($id));
    }

    public function testViewerWorksOnlyOnAssignedLetters(): void
    {
        [$id, , $officer, $viewer] = $this->delegationSetup(['confidentiality' => 'confidential']);
        $bystander = $this->user('viewer', $this->department);
        $this->assertNull(model(LetterModel::class)->findIncoming($id, $viewer));
        $this->delegate($id, $officer, [$viewer['id']]);

        $page = $this->actingAs($viewer)->get("incoming-letters/{$id}");
        $page->assertStatus(200);
        $page->assertSee('Collect the figures');
        $this->assertStringContainsString("incoming-letters/{$id}/progress", $page->getBody());
        $this->assertStringNotContainsString("incoming-letters/{$id}/delegate", $page->getBody());
        $this->assertStringContainsString(lang('App.letters.myTasks'), $this->actingAs($viewer)->get('/')->getBody());
        $this->assertStringContainsString("incoming-letters/{$id}", $this->actingAs($viewer)->get('incoming-letters?mine=1')->getBody());
        $this->assertStringNotContainsString("incoming-letters/{$id}", $this->actingAs($bystander)->get('incoming-letters')->getBody());

        $this->report($id, $viewer, 'in_progress', 'Figures <b>attached</b>', TestLetterFiles::upload(self::PDF . '%figures', 'figures.pdf'));
        $this->seeInDatabase('assignment_updates', ['user_id' => $viewer['id'], 'note' => 'Figures <b>attached</b>']);
        $file = $this->db->table('attachments')->where('original_name', 'figures.pdf')->get()->getRowArray();
        $this->actingAs($viewer)->get("incoming-letters/{$id}/attachments/{$file['id']}")->assertStatus(200);
        $this->assertStringContainsString('Figures &lt;b&gt;attached&lt;/b&gt;', $this->actingAs($officer)->get("incoming-letters/{$id}")->getBody());

        $this->delegate($id, $viewer, [$bystander['id']])->assertStatus(403);
        $this->act($viewer, $id, 'delegate/withdraw', ['assignment_id' => '1'])->assertStatus(403);
        $this->seeNumRecords(2, 'letter_assignments', []);
    }

    public function testInvalidDelegationsAreRefused(): void
    {
        [$id, $head, $officer, $viewer] = $this->delegationSetup();
        $inactive = $this->user('viewer', $this->department);
        $this->db->table('users')->where('id', $inactive['id'])->update(['is_active' => 0]);
        $outsider = $this->user('viewer', $this->department('HR'));
        $day      = static fn (int $days): string => date('Y-m-d', strtotime("{$days} days"));

        foreach ([[[], [], 'officers'], [[$inactive['id']], [], 'officers'], [[$viewer['id'], $outsider['id']], [], 'officers'], [[$head['id']], [], 'officers'],
            [[$viewer['id']], ['instruction' => ''], 'instruction'], [[$viewer['id']], ['due_date' => $day(-1)], 'due_date'], [[$viewer['id']], ['due_date' => $day(8)], 'due_date']] as [$people, $changes, $field]) {
            $this->delegate($id, $officer, $people, $changes);
            $this->assertSame([$field], array_keys(session('errors')));
        }

        // Someone who has the letter already, the officer included.
        $this->delegate($id, $officer, [$officer['id']]);
        $this->assertSame(['conflict' => lang('App.letters.alreadyAssigned')], session('errors'));
        $this->delegate($id, $head, [$viewer['id']])->assertStatus(403);
        $this->seeNumRecords(1, 'letter_assignments', []);

        // The officer's own day, or today when that day has gone.
        $this->db->table('letter_assignments')->update(['due_date' => $day(-2)]);
        $this->delegate($id, $officer, [$viewer['id']], ['due_date' => $day(1)]);
        $this->assertSame(['due_date' => lang('App.letters.dueDateTooLate')], session('errors'));
        $this->delegate($id, $officer, [$viewer['id']], ['due_date' => $day(0)]);
        $this->seeNumRecords(2, 'letter_assignments', []);

        $this->expectException(PageNotFoundException::class);
        $this->delegate($id, $this->user('officer', $this->department), [$viewer['id']]);
    }

    public function testDelegationIsTakenBackOnlyBeforeTheColleagueStarts(): void
    {
        [$id, $head, $officer, $viewer] = $this->delegationSetup();
        $second = $this->user('officer', $this->department);
        $this->delegate($id, $officer, [$second['id'], $viewer['id']]);
        $withdraw = fn (array $user, array $person) => $this->act($user, $id, 'delegate/withdraw', ['assignment_id' => $this->assignmentOf($id, $person)['id']]);

        // Not a colleague's assignment, nor the one the head gave.
        foreach ([[$second, $viewer], [$officer, $officer]] as [$user, $person]) {
            $withdraw($user, $person);
            $this->assertSame(['conflict' => lang('App.letters.changedMeanwhile')], session('errors'));
        }

        $this->report($id, $viewer, 'in_progress');
        $withdraw($officer, $viewer);
        $this->assertSame(['conflict' => lang('App.letters.colleagueStarted')], session('errors'));

        $withdraw($officer, $second);
        $this->assertNull($this->assignmentOf($id, $second));
        $this->assertSame('in_progress', $this->letterStatus($id));
        $this->assertStringContainsString(lang('App.history.delegation_withdrawn'), $this->actingAs($head)->get("incoming-letters/{$id}")->getBody());

        // Work was passed on, so the head cannot take the letter back unnoticed.
        $this->act($head, $id, 'recall');
        $this->assertArrayHasKey('conflict', session('errors'));
        $this->seeNumRecords(2, 'letter_assignments', []);
    }

    public function testReopeningAPartReopensTheOfficersAbove(): void
    {
        [$id, $head, $officer] = $this->delegationSetup();
        $second = $this->user('officer', $this->department);
        $third  = $this->user('officer', $this->department);
        $this->delegate($id, $officer, [$second['id']]);
        $this->delegate($id, $second, [$third['id']]);

        foreach ([$third, $second, $officer] as $user) {
            $this->report($id, $user, 'completed');
        }

        $this->reopen($id, $head, $second, 'Figures are missing');
        $this->assertSame(['in_progress', 'in_progress', 'completed'], array_map(fn (array $user): string => $this->assignmentOf($id, $user)['status'], [$officer, $second, $third]));
        $this->reopen($id, $head, $third, 'Figures are missing');
        $this->assertSame('in_progress', $this->assignmentOf($id, $third)['status']);
        $this->seeNumRecords(3, 'assignment_updates', ['note' => 'Figures are missing']);
        $this->assertSame('in_progress', $this->letterStatus($id));
    }

    public function testHeadGivesAPartToAnotherOfficer(): void
    {
        [$id, $head, $officer, $viewer] = $this->delegationSetup(['confidentiality' => 'confidential']);
        $new = $this->user('officer', $this->department, ['name' => 'New Officer']);
        $this->delegate($id, $officer, [$viewer['id']]);
        $this->report($id, $officer, 'awaiting_reply', 'Asked the agency');
        $part = $this->assignmentOf($id, $officer);

        $this->transfer($id, $head, $officer, $new)->assertRedirectTo(site_url('incoming-letters/' . $id));
        $this->assertSame([], session('errors') ?? []);
        $this->assertSame([$part['id'], date('Y-m-d', strtotime('+9 days')), 'awaiting_reply'], array_values(array_intersect_key($this->assignmentOf($id, $new), ['id' => 1, 'status' => 1, 'due_date' => 1])));
        $this->assertNull($this->assignmentOf($id, $officer));
        $this->assertSame($part['id'], $this->assignmentOf($id, $viewer)['parent_id']);
        $this->seeInDatabase('notifications', ['user_id' => $new['id'], 'type' => 'assigned']);
        $this->seeNumRecords(0, 'notifications', ['user_id' => $officer['id']]);

        // Only the new officer still has access, and sees what was done before.
        $this->assertFalse($this->opens($officer, "incoming-letters/{$id}"));
        $page = $this->actingAs($new)->get("incoming-letters/{$id}")->getBody();
        $this->assertStringContainsString('Asked the agency', $page);
        $this->assertStringContainsString('On leave', $page);
        $this->assertStringContainsString(esc($officer['name']) . ', ' . lang('App.statuses.awaiting_reply'), $page);
        $this->assertStringContainsString('delegate/withdraw', $page);

        // The viewer now answers to the new officer, who can finish the letter.
        $this->db->table('notifications')->truncate();
        $this->report($id, $viewer, '');
        $this->seeInDatabase('notifications', ['user_id' => $new['id'], 'type' => 'remark_added']);
        $this->report($id, $new, 'completed');
        $this->assertSame('completed', $this->letterStatus($id));
    }

    public function testHelperTakesOverWithOnePart(): void
    {
        [$id, $head, $officer] = $this->delegationSetup();
        $second = $this->user('officer', $this->department);
        $third  = $this->user('officer', $this->department);
        $this->delegate($id, $officer, [$second['id']]);
        $this->delegate($id, $second, [$third['id']]);
        $this->report($id, $second, 'in_progress', 'My earlier note', TestLetterFiles::upload(self::PDF));

        // The one who gave the work already has a part above it.
        $this->transfer($id, $head, $second, $officer, ['transfer_due_date' => date('Y-m-d')]);
        $this->assertSame(['conflict' => lang('App.letters.alreadyAssigned')], session('errors'));

        $this->transfer($id, $head, $officer, $second);
        $this->assertSame([], session('errors') ?? []);
        $this->seeNumRecords(2, 'letter_assignments', []);
        $own = $this->assignmentOf($id, $second);
        $this->assertNull($own['parent_id']);
        $this->assertSame($own['id'], $this->assignmentOf($id, $third)['parent_id']);
        $this->seeInDatabase('assignment_updates', ['assignment_id' => $own['id'], 'note' => 'My earlier note']);
        $this->report($id, $second, 'completed');
        $this->assertSame(['conflict' => lang('App.letters.colleaguesOpen')], session('errors'));
        $this->report($id, $third, 'completed');
        $this->report($id, $second, 'completed');
        $this->assertSame('completed', $this->letterStatus($id));
    }

    public function testTransferIsRefusedWhenNotAllowed(): void
    {
        [$id, $head, $officer, $viewer] = $this->delegationSetup();
        $new    = $this->user('officer', $this->department);
        $second = $this->user('officer', $this->department);
        $today  = date('Y-m-d');

        foreach ([[['transfer_officer' => ''], 'transfer_officer'], [['transfer_reason' => ''], 'transfer_reason'], [['transfer_due_date' => '2026-02-30'], 'transfer_due_date'],
            [['transfer_due_date' => date('Y-m-d', strtotime('-1 day'))], 'transfer_due_date'], [['version' => '0'], 'conflict']] as [$changes, $field]) {
            $this->transfer($id, $head, $officer, $new, $changes);
            $this->assertSame([$field], array_keys(session('errors')));
        }

        foreach ([$officer, $viewer, $this->user('officer', $this->department('HR')), $head] as $person) {
            $this->transfer($id, $head, $officer, $person);
            $this->assertSame(['conflict' => lang('App.letters.alreadyAssigned')], session('errors'));
        }

        foreach ([$this->admin, $officer, $viewer] as $user) {
            $this->transfer($id, $user, $officer, $new)->assertStatus(403);
        }

        // Not later than the part above, and not for viewers who only give remarks.
        $this->delegate($id, $officer, [$second['id'], $viewer['id']]);
        $this->transfer($id, $head, $second, $new);
        $this->assertSame(['transfer_due_date' => lang('App.letters.dueDateAbove')], session('errors'));
        $this->transfer($id, $head, $viewer, $new, ['transfer_due_date' => $today]);
        $this->assertSame(['conflict' => lang('App.letters.changedMeanwhile')], session('errors'));

        // A transferred part can still be taken back by the officer who gave it.
        $this->transfer($id, $head, $second, $new, ['transfer_due_date' => $today]);
        $this->act($officer, $id, 'delegate/withdraw', ['assignment_id' => $this->assignmentOf($id, $new)['id']]);
        $this->assertSame([], session('errors') ?? []);
        $this->assertNull($this->assignmentOf($id, $new));

        $this->report($id, $officer, 'completed');
        $this->transfer($id, $head, $officer, $new);
        $this->assertArrayHasKey('conflict', session('errors'));
    }

    public function testUntouchedLetterCanBeRecalledAfterATransfer(): void
    {
        [$id, $head, $officer] = $this->delegationSetup();
        $new = $this->user('officer', $this->department);
        $this->transfer($id, $head, $officer, $new);
        $this->assertSame('distributed', $this->letterStatus($id));
        $this->act($head, $id, 'recall');
        $this->assertSame([], session('errors') ?? []);
        $this->assertSame('under_review', $this->letterStatus($id));
        $this->seeNumRecords(0, 'assignment_updates', []);
    }

    public function testHeadHearsAboutOfficersWhoCanNoLongerAct(): void
    {
        [$id, $head, $officer, $viewer] = $this->delegationSetup();
        $this->delegate($id, $officer, [$viewer['id']]);
        $this->actingAs($this->admin)->submit("admin/users/{$viewer['id']}/toggle");
        $this->seeNumRecords(0, 'notifications', ['type' => 'holder_unavailable']);
        $this->assertStringNotContainsString(lang('App.letters.holderUnavailable'), $this->actingAs($head)->get("incoming-letters/{$id}")->getBody());

        $this->actingAs($this->admin)->submit("admin/users/{$officer['id']}/toggle");
        $this->seeNumRecords(1, 'notifications', ['type' => 'holder_unavailable', 'user_id' => $head['id'], 'letter_id' => $id]);
        $page = $this->actingAs($head)->get("incoming-letters/{$id}")->getBody();
        $this->assertStringContainsString(lang('App.letters.holderUnavailable'), $page);
        $this->assertStringContainsString(lang('App.letters.noSuccessor'), $page);

        $new = $this->user('officer', $this->department);
        $this->assertStringContainsString("incoming-letters/{$id}/transfer", $this->actingAs($head)->get("incoming-letters/{$id}")->getBody());
        $this->transfer($id, $head, $officer, $new);
        $this->assertStringNotContainsString(lang('App.letters.holderUnavailable'), $this->actingAs($head)->get("incoming-letters/{$id}")->getBody());
    }

    public function testOfficerSeesOwnTasksAndOverdueMark(): void
    {
        [$id, $head, $officer] = $this->reviewSetup(['subject' => 'Assigned letter']);
        $this->register(['subject' => 'Somebody else']);
        $this->actingAs($head)->get("incoming-letters/{$id}");
        $this->distribute($id, $head, [$officer['id']]);

        $body = $this->actingAs($officer)->get('incoming-letters', ['mine' => '1'])->response()->getBody();
        $this->assertStringContainsString('Assigned letter', $body);
        $this->assertStringNotContainsString('Somebody else', $body);
        $this->assertStringNotContainsString('Overdue</span>', $body);

        $this->db->table('letter_assignments')->update(['due_date' => '2026-01-02'], ['letter_id' => $id]);
        $this->actingAs($officer)->get('/')->assertSee('Overdue');
        $this->assertStringContainsString('Overdue</span>', $this->actingAs($head)->get('incoming-letters')->response()->getBody());
        $this->report($id, $officer, 'completed');
        $this->assertStringNotContainsString('Overdue</span>', $this->actingAs($head)->get('incoming-letters')->response()->getBody());
        $this->actingAs($officer)->get('/')->assertSee('No letters are waiting for action.');
    }

    /**
     * @param array<string, mixed> $user
     */
    private function report(int $id, array $user, string $status, string $note = 'Work done', mixed $file = null): TestResponse
    {
        $this->files->next = $file;

        return $this->act($user, $id, 'progress', ['status' => $status, 'progress_note' => $note]);
    }

    /**
     * @param array<string, mixed>  $user
     * @param array<string, mixed>  $officer
     * @param array<string, string> $changes
     */
    private function reopen(int $id, array $user, array $officer, string $reason = 'Closed by mistake', array $changes = []): TestResponse
    {
        $assignment = $this->db->table('letter_assignments')->where(['letter_id' => $id, 'officer_id' => $officer['id']])->get()->getRowArray();

        return $this->act($user, $id, 'reopen', $changes + ['assignment_id' => $assignment['id'], 'reopen_reason' => $reason]);
    }

    /**
     * @param array<string, string> $changes
     *
     * @return array{int, array<string, mixed>, array<string, mixed>, array<string, mixed>} Letter id, head, officer who has the letter and viewer
     */
    private function delegationSetup(array $changes = []): array
    {
        [$id, $head, $officer] = $this->reviewSetup($changes);
        $this->actingAs($head)->get("incoming-letters/{$id}");
        $this->distribute($id, $head, [$officer['id']]);

        return [$id, $head, $officer, $this->user('viewer', $this->department)];
    }

    /**
     * @param array<string, mixed>  $user
     * @param list<int|string>      $people
     * @param array<string, string> $changes
     */
    private function delegate(int $id, array $user, array $people, array $changes = []): TestResponse
    {
        return $this->act($user, $id, 'delegate', $changes + [
            'officers' => array_map(strval(...), $people), 'instruction' => 'Collect the figures', 'due_date' => date('Y-m-d', strtotime('+3 days')),
        ]);
    }

    /**
     * @param array<string, mixed>  $user
     * @param array<string, mixed>  $from
     * @param array<string, mixed>  $to
     * @param array<string, string> $changes
     */
    private function transfer(int $id, array $user, array $from, array $to, array $changes = []): TestResponse
    {
        return $this->act($user, $id, 'transfer', $changes + [
            'assignment_id'     => (string) $this->assignmentOf($id, $from)['id'], 'transfer_officer' => (string) $to['id'],
            'transfer_due_date' => date('Y-m-d', strtotime('+9 days')), 'transfer_reason' => 'On leave',
        ]);
    }

    /**
     * @param array<string, mixed> $user
     *
     * @return array<string, mixed>|null
     */
    private function assignmentOf(int $id, array $user): ?array
    {
        return $this->db->table('letter_assignments')->where(['letter_id' => $id, 'officer_id' => $user['id']])->get()->getRowArray();
    }

    private function letterStatus(int $id): string
    {
        return $this->db->table('letters')->where('id', $id)->get()->getRowArray()['status'];
    }

    /**
     * @param array<string, string> $changes
     *
     * @return array{int, array<string, mixed>, array<string, mixed>} Letter id, head and officer
     */
    private function reviewSetup(array $changes = []): array
    {
        $this->register($changes);

        return [
            (int) model(LetterModel::class)->orderBy('id', 'DESC')->first()['id'],
            $this->user('department_head', $this->department),
            $this->user('officer', $this->department),
        ];
    }

    /**
     * @param array<string, mixed> $user
     * @param array<string, mixed> $data
     */
    private function act(array $user, int $id, string $action, array $data = []): TestResponse
    {
        return $this->actingAs($user)->submit("incoming-letters/{$id}/{$action}", $data + ['version' => $this->version($id)]);
    }

    private function cancel(int $id, string $reason = 'Registered twice'): void
    {
        $this->act($this->admin, $id, 'cancel', ['reason' => $reason]);
    }

    /**
     * @param array<string, mixed>   $user
     * @param list<int|string>       $officers
     * @param array<string, string>  $changes
     */
    private function distribute(int $id, array $user, array $officers, array $changes = []): TestResponse
    {
        return $this->act($user, $id, 'distribute', $changes + [
            'officers' => array_map(strval(...), $officers), 'instruction' => 'Please reply', 'due_date' => date('Y-m-d', strtotime('+7 days')),
        ]);
    }

    /**
     * @param array<string, string> $changes
     */
    private function update(int $id, array $changes, mixed $file = null): TestResponse
    {
        $letter            = $this->db->table('letters')->where('id', $id)->get()->getRowArray();
        $this->files->next = $file;
        $fields            = array_intersect_key($letter, array_flip(['reference_no', 'letter_date', 'received_date', 'sender_name', 'subject', 'category', 'priority', 'confidentiality', 'version']));

        return $this->actingAs($this->admin)->submit("incoming-letters/{$id}", $changes + $fields);
    }

    /**
     * @param array<string, string>     $changes
     * @param array<string, mixed>|null $user
     */
    private function register(array $changes = [], ?array $user = null, mixed $file = 'default'): TestResponse
    {
        $this->files->next = $file === 'default' ? TestLetterFiles::upload(self::PDF) : $file;

        return $this->actingAs($user ?? $this->admin)->submit('incoming-letters', $changes + [
            'reference_no'    => 'REF/1',
            'letter_date'     => '2026-01-05',
            'received_date'   => '2026-01-10',
            'sender_name'     => 'Sample Sender',
            'subject'         => 'Sample subject',
            'category'        => 'action',
            'priority'        => 'normal',
            'confidentiality' => 'normal',
        ]);
    }
}
