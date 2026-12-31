<?php

namespace App\Libraries;

use App\Enums\Role;
use App\Exceptions\LetterConflict;
use App\Models\AttachmentModel;
use App\Models\LetterAssignmentModel;
use App\Models\LetterHistoryModel;
use App\Models\LetterModel;
use CodeIgniter\Database\BaseConnection;
use Throwable;

/**
 * Every change to an incoming letter after it is registered. Controllers check who may act;
 * this class checks that the letter is still in a state that allows it.
 */
class LetterWorkflow
{
    public function __construct(private readonly BaseConnection $db)
    {
    }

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
            $changes = [];

            foreach ($fields as $name => $value) {
                if ((string) $letter[$name] !== $value) {
                    $changes[] = ['field' => $name, 'old' => $letter[$name], 'new' => $value];
                }
            }

            if ($file !== null) {
                $changes[] = ['field' => 'attachment', 'old' => $this->replaceFile((int) $letter['id'], $file, $user), 'new' => $file['original_name']];
            }

            $returned = $letter['status'] === 'returned';

            if ($changes === [] && ! $returned) {
                return null;
            }

            $this->history($letter, $user, $returned ? 'resubmitted' : 'edited', null, $changes);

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

            return ['status' => 'distributed', 'edited_in_review' => 0];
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
            $this->history($letter, $user, 'edited', null, [
                ['field' => 'confidentiality', 'old' => $letter['confidentiality'], 'new' => 'normal'],
            ]);

            return ['confidentiality' => 'normal'];
        });
    }

    /**
     * Locks the letter, checks it, applies the work and raises the version, or changes nothing.
     *
     * @param list<string>                                     $from Statuses that allow this change
     * @param callable(array<string, mixed>): ?array<string, mixed> $work Returns the columns to set, or null for no change
     */
    private function change(int $id, int $version, array $from, callable $work): void
    {
        $this->db->transException(true)->transBegin();

        try {
            $letter = $this->db->query('SELECT * FROM letters WHERE id = ? FOR UPDATE', [$id])->getRowArray();

            if ($letter === null || (int) $letter['version'] !== $version || ! in_array($letter['status'], $from, true)) {
                throw new LetterConflict('App.letters.changedMeanwhile');
            }

            $columns = $work($letter);

            if ($columns !== null) {
                $this->db->table('letters')->where('id', $id)->update($columns + [
                    'version' => $version + 1, 'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }

            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }
    }

    /**
     * @param array<string, int|string> $file
     * @param array<string, mixed>      $user
     *
     * @return string|null Name of the previous file
     */
    private function replaceFile(int $letterId, array $file, array $user): ?string
    {
        $current = ['letter_id' => $letterId, 'replaced_at' => null];
        $old     = $this->db->table('attachments')->where($current)->get()->getRowArray();
        $now     = date('Y-m-d H:i:s');

        $this->db->table('attachments')->where($current)->update(['replaced_at' => $now]);
        model(AttachmentModel::class)->insert($file + [
            'letter_id' => $letterId, 'uploaded_by' => (int) $user['id'], 'created_at' => $now,
        ]);

        return $old['original_name'] ?? null;
    }

    /**
     * @param array<string, mixed>                                           $letter
     * @param array<string, mixed>                                           $user
     * @param list<array{field: string, old: string|null, new: string|null}> $changes
     */
    private function history(array $letter, array $user, string $action, ?string $note = null, array $changes = []): void
    {
        model(LetterHistoryModel::class)->record((int) $letter['id'], $user, $action, $note, $changes);
    }
}
