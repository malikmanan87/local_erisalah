<?php

namespace App\Libraries;

use App\Enums\Role;
use App\Exceptions\LetterConflict;
use App\Models\AssignmentUpdateModel;
use App\Models\AttachmentModel;
use App\Models\LetterAssignmentModel;
use App\Models\LetterHistoryModel;
use App\Models\LetterModel;
use App\Models\LetterRecipientModel;
use App\Models\UserModel;

/**
 * Every change to an incoming letter after it is registered. Controllers check who may act;
 * this class checks that the letter is still in a state that allows it.
 */
class LetterWorkflow extends LetterChanges
{
    private const OPEN_STATUSES = ['distributed', 'in_progress', 'awaiting_reply'];

    /**
     * The first time a head opens a new letter, its review starts. The version stays the same,
     * so an admin who is correcting the letter at that moment can still save.
     *
     * @param array<string, mixed> $letter
     * @param array<string, mixed> $user
     */
    public function open(array $letter, array $user): bool
    {
        if ($letter['status'] !== 'new' || $user['role'] !== Role::DepartmentHead->value) {
            return false;
        }

        $this->db->table('letters')->where(['id' => $letter['id'], 'status' => 'new'])->update([
            'status' => 'under_review', 'reviewed_by' => $user['id'], 'reviewed_at' => date('Y-m-d H:i:s'),
        ]);

        if ($this->db->affectedRows() === 0) {
            return false;
        }

        model(LetterHistoryModel::class)->record((int) $letter['id'], $user, 'review_started');

        return true;
    }

    /**
     * Saving a returned letter also sends it back to the head.
     *
     * @param array<string, string>          $fields Already validated
     * @param array<string, int|string>|null $file   New PDF from LetterFiles::store()
     * @param array<string, mixed>           $user
     */
    public function update(int $id, int $version, array $fields, ?array $file, array $user): void
    {
        $this->change($id, $version, LetterModel::EDITABLE_STATUSES, function (array $letter) use ($fields, $file, $user): ?array {
            $changes = $this->fieldChanges($letter, $fields);

            if ($file !== null) {
                $changes[] = ['field' => 'attachment', 'old' => $this->replaceFile((int) $letter['id'], $file, $user), 'new' => $file['original_name']];
            }

            $returned = $letter['status'] === 'returned';

            if ($changes === [] && ! $returned) {
                return null;
            }

            $this->history($letter, $user, $returned ? 'resubmitted' : 'edited', null, $changes);

            if ($returned) {
                service('notifications')->settle('letter_returned', (int) $letter['id'], (int) $letter['department_id']);
                service('notifications')->send('review_needed', (int) $letter['id'], [Role::DepartmentHead], $user);
            }

            return $fields + ($returned
                ? ['status' => 'new', 'edited_in_review' => 0, 'reviewed_by' => null, 'reviewed_at' => null]
                : ['edited_in_review' => $letter['status'] === 'under_review' ? 1 : 0]);
        });
    }

    /**
     * @param array<string, mixed> $user
     */
    public function cancel(int $id, int $version, string $reason, array $user): void
    {
        $this->change($id, $version, LetterModel::EDITABLE_STATUSES, function (array $letter) use ($reason, $user): array {
            $this->history($letter, $user, 'cancelled', $reason);
            service('notifications')->settle('review_needed', (int) $letter['id'], (int) $letter['department_id']);
            service('notifications')->settle('letter_returned', (int) $letter['id'], (int) $letter['department_id']);

            return ['status' => 'cancelled', 'cancel_reason' => $reason];
        });
    }

    /**
     * @param array<string, mixed> $user
     */
    public function returnToAdmin(int $id, int $version, string $note, array $user): void
    {
        $this->change($id, $version, ['under_review'], function (array $letter) use ($note, $user): array {
            $this->history($letter, $user, 'returned', $note);
            service('notifications')->settle('review_needed', (int) $letter['id'], (int) $letter['department_id']);
            service('notifications')->send('letter_returned', (int) $letter['id'], [Role::DepartmentAdmin], $user);

            return ['status' => 'returned'];
        });
    }

    /**
     * @param array<int, string>   $officers Names by user id
     * @param array<string, mixed> $user
     */
    public function distribute(int $id, int $version, array $officers, string $instruction, string $dueDate, array $user): void
    {
        $this->change($id, $version, ['under_review'], function (array $letter) use ($officers, $instruction, $dueDate, $user): array {
            foreach (array_keys($officers) as $officerId) {
                model(LetterAssignmentModel::class)->insert([
                    'letter_id'   => $letter['id'],
                    'officer_id'  => $officerId,
                    'assigned_by' => $user['id'],
                    'instruction' => $instruction,
                    'due_date'    => $dueDate,
                    'status'      => 'assigned',
                ]);
            }

            $this->history($letter, $user, 'distributed', $instruction, [
                ['field' => 'officers', 'old' => null, 'new' => implode(', ', $officers)],
                ['field' => 'due_date', 'old' => null, 'new' => $dueDate],
            ]);
            service('notifications')->settle('review_needed', (int) $letter['id'], (int) $letter['department_id']);
            service('notifications')->send('assigned', (int) $letter['id'], array_keys($officers), $user);

            return ['status' => 'distributed', 'edited_in_review' => 0];
        });
    }

    /**
     * An officer passes work on to colleagues. That is a start on their own part, which stays open
     * until the colleagues are done.
     *
     * @param array<int, string>   $people Names by user id, already checked
     * @param array<string, mixed> $user
     */
    public function delegate(int $id, array $people, string $instruction, string $dueDate, array $user): void
    {
        $this->change($id, null, self::OPEN_STATUSES, function (array $letter) use ($people, $instruction, $dueDate, $user): array {
            $own = $this->db->table('letter_assignments')->where(['letter_id' => $letter['id'], 'officer_id' => $user['id']])->get()->getRowArray();

            if ($own === null || $own['status'] === 'completed') {
                throw new LetterConflict('App.letters.reportClosed');
            }

            if ($this->db->table('letter_assignments')->where('letter_id', $letter['id'])->whereIn('officer_id', array_keys($people))->countAllResults() > 0) {
                throw new LetterConflict('App.letters.alreadyAssigned');
            }

            foreach (array_keys($people) as $personId) {
                model(LetterAssignmentModel::class)->insert([
                    'letter_id'   => $letter['id'],
                    'parent_id'   => $own['id'],
                    'officer_id'  => $personId,
                    'assigned_by' => $user['id'],
                    'instruction' => $instruction,
                    'due_date'    => $dueDate,
                    'status'      => 'assigned',
                ]);
            }

            $this->db->table('letter_assignments')->where(['id' => $own['id'], 'status' => 'assigned'])
                ->update(['status' => 'in_progress', 'updated_at' => date('Y-m-d H:i:s')]);
            $this->history($letter, $user, 'delegated', $instruction, [
                ['field' => 'people', 'old' => null, 'new' => implode(', ', $people)],
                ['field' => 'due_date', 'old' => null, 'new' => $dueDate],
            ]);
            service('notifications')->send('assigned', (int) $letter['id'], array_keys($people), $user);

            return ['status' => $this->statusOf((int) $letter['id'])];
        });
    }

    /**
     * Only by the officer who passed the work on, and only before the colleague has started.
     *
     * @param array<string, mixed> $user
     */
    public function withdrawDelegation(int $id, int $assignmentId, array $user): void
    {
        $this->change($id, null, self::OPEN_STATUSES, function (array $letter) use ($assignmentId, $user): array {
            $assignment = $this->db->table('letter_assignments')->select('letter_assignments.*, users.name AS officer_name')
                ->join('users', 'users.id = letter_assignments.officer_id')
                ->join('letter_assignments AS parent', 'parent.id = letter_assignments.parent_id')
                ->where(['letter_assignments.id' => $assignmentId, 'letter_assignments.letter_id' => $letter['id'], 'parent.officer_id' => $user['id']])
                ->get()->getRowArray();

            if ($assignment === null) {
                throw new LetterConflict('App.letters.changedMeanwhile');
            }

            if ($assignment['status'] !== 'assigned') {
                throw new LetterConflict('App.letters.colleagueStarted');
            }

            // A part nobody has started can only have notes about being transferred.
            $this->db->table('assignment_updates')->where('assignment_id', $assignmentId)->delete();
            $this->db->table('letter_assignments')->where('id', $assignmentId)->delete();
            $this->history($letter, $user, 'delegation_withdrawn', null, [['field' => 'people', 'old' => $assignment['officer_name'], 'new' => null]]);
            service('notifications')->withdraw((int) $letter['id'], [$assignment['officer_id']]);

            return ['status' => $this->statusOf((int) $letter['id'])];
        });
    }

    /**
     * Only possible while no officer has started. Who had the letter stays in the history.
     *
     * @param array<string, mixed> $user
     */
    public function recall(int $id, int $version, array $user): void
    {
        $this->change($id, $version, ['distributed'], function (array $letter) use ($user): array {
            $assignments = $this->db->table('letter_assignments');

            if ((clone $assignments)->where(['letter_id' => $letter['id'], 'status !=' => 'assigned'])->countAllResults() > 0) {
                throw new LetterConflict('App.letters.officerStarted');
            }

            $parts = (clone $assignments)->select('id, officer_id')->where('letter_id', $letter['id'])->get()->getResultArray();
            service('notifications')->withdraw((int) $letter['id'], array_column($parts, 'officer_id'));
            $this->db->table('assignment_updates')->whereIn('assignment_id', array_column($parts, 'id'))->delete();
            $assignments->where('letter_id', $letter['id'])->delete();
            $this->history($letter, $user, 'recalled');

            return ['status' => 'under_review'];
        });
    }

    /**
     * @param array<string, mixed> $user
     */
    public function declassify(int $id, int $version, array $user): void
    {
        $this->change($id, $version, LetterModel::EDITABLE_STATUSES, function (array $letter) use ($user): array {
            // Only the department that sent the letter decides this.
            if (model(LetterRecipientModel::class)->sourceOf((int) $letter['id']) !== null) {
                throw new LetterConflict('App.letters.senderClassified');
            }

            $this->history($letter, $user, 'edited', null, [
                ['field' => 'confidentiality', 'old' => $letter['confidentiality'], 'new' => 'normal'],
            ]);

            return ['confidentiality' => 'normal'];
        });
    }

    /**
     * A person reports on their own assignment. The letter follows from all of them together.
     * Colleagues may report at the same time, so the version is not compared.
     *
     * @param array<string, int|string>|null $file From LetterFiles::store()
     * @param array<string, mixed>           $user
     */
    public function report(int $id, string $status, string $note, ?array $file, array $user): void
    {
        $this->change($id, null, self::OPEN_STATUSES, function (array $letter) use ($status, $note, $file, $user): array {
            $table      = $this->db->table('letter_assignments');
            $assignment = (clone $table)->where(['letter_id' => $letter['id'], 'officer_id' => $user['id']])->get()->getRowArray();

            if ($assignment === null || $assignment['status'] === 'completed') {
                throw new LetterConflict('App.letters.reportClosed');
            }

            if ($status === 'completed' && in_array($assignment['id'], array_column($this->openWork((int) $letter['id']), 'parent_id'), true)) {
                throw new LetterConflict('App.letters.colleaguesOpen');
            }

            $now = date('Y-m-d H:i:s');
            $this->saveUpdate($letter, $assignment, $status, $note, $file, $user);
            (clone $table)->where('id', $assignment['id'])->update([
                'status' => $status, 'completed_at' => $status === 'completed' ? $now : null, 'updated_at' => $now,
            ]);

            // Viewers who were still asked for a remark are too late now.
            if ($status === 'completed') {
                (clone $table)->where(['parent_id' => $assignment['id'], 'status !=' => 'completed'])->update(['status' => 'completed', 'completed_at' => $now, 'updated_at' => $now]);
            }

            $this->history($letter, $user, 'progress', null, [
                ['field' => 'assignment_status', 'old' => $assignment['status'], 'new' => $status],
            ]);

            if ($status === 'completed' && $assignment['parent_id'] !== null) {
                service('notifications')->send('part_completed', (int) $letter['id'], [$this->holderOf((int) $assignment['parent_id'])], $user);
            }

            $letterStatus = $this->statusOf((int) $letter['id']);

            if ($letterStatus === 'completed') {
                service('notifications')->send('letter_completed', (int) $letter['id'], [Role::DepartmentAdmin, Role::DepartmentHead], $user);
            }

            return ['status' => $letterStatus];
        });
    }

    /**
     * A viewer gives remarks to the officer who asked, for as long as that officer's part is open.
     * The first one completes what was asked; the state of the letter stays with the officers.
     *
     * @param array<string, int|string>|null $file From LetterFiles::store()
     * @param array<string, mixed>           $user
     */
    public function remark(int $id, string $note, ?array $file, array $user): void
    {
        $this->change($id, null, self::OPEN_STATUSES, function (array $letter) use ($note, $file, $user): array {
            $table      = $this->db->table('letter_assignments');
            $assignment = (clone $table)->where(['letter_id' => $letter['id'], 'officer_id' => $user['id']])->get()->getRowArray();
            $asked      = $assignment === null || $assignment['parent_id'] === null ? $assignment : (clone $table)->where('id', $assignment['parent_id'])->get()->getRowArray();

            if ($asked === null || $asked['status'] === 'completed') {
                throw new LetterConflict('App.letters.reportClosed');
            }

            $now = date('Y-m-d H:i:s');
            $this->saveUpdate($letter, $assignment, 'remark', $note, $file, $user);
            (clone $table)->where(['id' => $assignment['id'], 'status !=' => 'completed'])->update(['status' => 'completed', 'completed_at' => $now, 'updated_at' => $now]);
            $this->history($letter, $user, 'remarked');
            service('notifications')->send('remark_added', (int) $letter['id'], [$asked['officer_id']], $user);

            return ['status' => $this->statusOf((int) $letter['id'])];
        });
    }

    /**
     * The head gives someone their finished part back, for example when it was closed by mistake.
     * The officers who passed that work on are responsible for it, so their parts open again too.
     *
     * @param array<string, mixed> $user
     */
    public function reopen(int $id, int $version, int $assignmentId, string $reason, array $user): void
    {
        $this->change($id, $version, LetterModel::REOPENABLE_STATUSES, function (array $letter) use ($assignmentId, $reason, $user): array {
            $table      = $this->db->table('letter_assignments');
            $assignment = (clone $table)->where(['id' => $assignmentId, 'letter_id' => $letter['id'], 'status' => 'completed'])->get()->getRowArray();

            if ($assignment === null) {
                throw new LetterConflict('App.letters.changedMeanwhile');
            }

            $officer = $this->db->table('users')->where([
                'id' => $assignment['officer_id'], 'department_id' => $letter['department_id'], 'is_active' => 1,
                'role' => Role::Officer->value,
            ])->get()->getRowArray();

            // Nobody could finish the letter again.
            if ($officer === null) {
                throw new LetterConflict('App.letters.officerUnavailable');
            }

            $now    = date('Y-m-d H:i:s');
            $people = [];

            do {
                if ($assignment['status'] === 'completed') {
                    $people[] = $assignment['officer_id'];
                    (clone $table)->where('id', $assignment['id'])->update(['status' => 'in_progress', 'completed_at' => null, 'updated_at' => $now]);
                    model(AssignmentUpdateModel::class)->insert([
                        'assignment_id' => $assignment['id'], 'user_id' => $user['id'], 'status' => 'in_progress', 'note' => $reason, 'created_at' => $now,
                    ]);
                }

                $assignment = $assignment['parent_id'] === null ? null : (clone $table)->where('id', $assignment['parent_id'])->get()->getRowArray();
            } while ($assignment !== null);

            service('notifications')->send('part_reopened', (int) $letter['id'], $people, $user);
            $this->history($letter, $user, 'reopened', $reason, [
                ['field' => 'officers', 'old' => null, 'new' => $officer['name']],
                ['field' => 'assignment_status', 'old' => 'completed', 'new' => 'in_progress'],
            ]);

            return ['status' => 'in_progress'];
        });
    }

    /**
     * The head hands an unfinished part to another officer, with everything noted and passed on so far.
     *
     * @param array<string, mixed> $user
     */
    public function transfer(int $id, int $version, int $assignmentId, int $officerId, string $dueDate, string $reason, array $user): void
    {
        $this->change($id, $version, self::OPEN_STATUSES, function (array $letter) use ($assignmentId, $officerId, $dueDate, $reason, $user): array {
            $assignments = array_column(model(LetterAssignmentModel::class)->forLetter((int) $letter['id']), null, 'id');
            $part        = $assignments[$assignmentId] ?? null;

            if ($part === null || $part['status'] === 'completed' || LetterAssignmentModel::isRemark($part)) {
                throw new LetterConflict('App.letters.changedMeanwhile');
            }

            $officers  = model(UserModel::class)->activeStaff((int) $letter['department_id'], [Role::Officer]);
            $successor = array_column(LetterAssignmentModel::successors(array_values($assignments), $part, $officers), 'name', 'id')[$officerId] ?? null;

            if ($successor === null || $officerId === (int) $part['officer_id']) {
                throw new LetterConflict('App.letters.alreadyAssigned');
            }

            $table = $this->db->table('letter_assignments');
            $now   = date('Y-m-d H:i:s');
            $held  = array_column($assignments, 'id', 'officer_id')[$officerId] ?? null;

            // Someone who already helped has one part from now on; their notes and helpers move along.
            if ($held !== null) {
                (clone $table)->where('parent_id', $held)->update(['parent_id' => $assignmentId]);
                $this->db->table('assignment_updates')->where('assignment_id', $held)->update(['assignment_id' => $assignmentId]);
                (clone $table)->where('id', $held)->delete();
            }

            (clone $table)->where('id', $assignmentId)->update(['officer_id' => $officerId, 'due_date' => $dueDate, 'updated_at' => $now]);
            $this->saveUpdate($letter, $part, 'transferred', $reason, null, $user);
            $this->history($letter, $user, 'transferred', $reason, [
                ['field' => 'officers', 'old' => $part['officer_name'], 'new' => $successor],
                ...($dueDate === $part['due_date'] ? [] : [['field' => 'due_date', 'old' => $part['due_date'], 'new' => $dueDate]]),
            ]);
            service('notifications')->withdraw((int) $letter['id'], [$part['officer_id']]);
            service('notifications')->settle('holder_unavailable', (int) $letter['id'], (int) $letter['department_id']);
            service('notifications')->send('assigned', (int) $letter['id'], [$officerId], $user);
            service('notifications')->send('transferred_away', (int) $letter['id'], [$part['officer_id']], $user);

            // Nobody has started on a distributed letter, so the head can still take it back.
            return ['status' => $letter['status'] === 'distributed' ? 'distributed' : $this->statusOf((int) $letter['id'])];
        });
    }

    private function holderOf(int $assignmentId): int
    {
        return (int) $this->db->table('letter_assignments')->select('officer_id')->where('id', $assignmentId)->get()->getRowArray()['officer_id'];
    }

    private function statusOf(int $letterId): string
    {
        return self::letterStatus(array_column($this->openWork($letterId), 'status'));
    }

    /**
     * @return list<array<string, mixed>> Unfinished assignments, without viewers who only give remarks
     */
    private function openWork(int $letterId): array
    {
        return array_values(array_filter(
            model(LetterAssignmentModel::class)->forLetter($letterId),
            static fn (array $a): bool => $a['status'] !== 'completed' && ! LetterAssignmentModel::isRemark($a),
        ));
    }

    /**
     * @param array<string, mixed>           $letter
     * @param array<string, mixed>           $assignment
     * @param array<string, int|string>|null $file
     * @param array<string, mixed>           $user
     */
    private function saveUpdate(array $letter, array $assignment, string $status, string $note, ?array $file, array $user): void
    {
        $now      = date('Y-m-d H:i:s');
        $updateId = model(AssignmentUpdateModel::class)->insert([
            'assignment_id' => $assignment['id'], 'user_id' => $user['id'], 'status' => $status, 'note' => $note, 'created_at' => $now,
        ]);

        if ($file !== null) {
            model(AttachmentModel::class)->insert($file + [
                'letter_id' => $letter['id'], 'assignment_update_id' => $updateId, 'uploaded_by' => (int) $user['id'], 'created_at' => $now,
            ]);
        }
    }

    /**
     * @param array<string, mixed> $user
     */
    public function archive(int $id, int $version, array $user): void
    {
        $this->change($id, $version, ['completed'], function (array $letter) use ($user): array {
            $this->history($letter, $user, 'archived');

            return ['status' => 'archived'];
        });
    }

    /**
     * Completed only when every officer is done; awaiting a reply only when nobody else has work left.
     *
     * @param list<string> $assignments Status of each assignment, at least one no longer "assigned"
     */
    public static function letterStatus(array $assignments): string
    {
        $open = array_unique(array_diff($assignments, ['completed']));

        return match (true) {
            $open === []                              => 'completed',
            array_values($open) === ['awaiting_reply'] => 'awaiting_reply',
            default                                   => 'in_progress',
        };
    }
}
