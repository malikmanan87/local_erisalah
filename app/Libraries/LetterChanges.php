<?php

namespace App\Libraries;

use App\Exceptions\LetterConflict;
use App\Models\AttachmentModel;
use App\Models\LetterHistoryModel;
use CodeIgniter\Database\BaseConnection;
use Throwable;

/**
 * How a letter is changed safely. The incoming and outgoing workflows decide what may change.
 */
abstract class LetterChanges
{
    public function __construct(protected readonly BaseConnection $db)
    {
    }

    /**
     * Locks the letter, checks it, applies the work and raises the version, or changes nothing.
     *
     * @param int|null                                         $version Null when the change does not depend on what the user saw
     * @param list<string>                                     $from Statuses that allow this change
     * @param callable(array<string, mixed>): ?array<string, mixed> $work Returns the columns to set, or null for no change
     */
    protected function change(int $id, ?int $version, array $from, callable $work): void
    {
        $this->transaction(function () use ($id, $version, $from, $work): void {
            $letter = $this->db->query('SELECT * FROM letters WHERE id = ? FOR UPDATE', [$id])->getRowArray();

            if ($letter === null || ($version !== null && (int) $letter['version'] !== $version) || ! in_array($letter['status'], $from, true)) {
                throw new LetterConflict('App.letters.changedMeanwhile');
            }

            $columns = $work($letter);

            if ($columns !== null) {
                $this->db->table('letters')->where('id', $id)->update($columns + [
                    'version' => (int) $letter['version'] + 1, 'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }
        });
    }

    /**
     * @template T
     *
     * @param callable(): T $work
     *
     * @return T
     */
    protected function transaction(callable $work): mixed
    {
        $this->db->transException(true)->transBegin();

        try {
            $result = $work();
            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        return $result;
    }

    /**
     * @param array<string, mixed>  $letter
     * @param array<string, string> $fields
     *
     * @return list<array{field: string, old: string|null, new: string}>
     */
    protected function fieldChanges(array $letter, array $fields): array
    {
        $changes = [];

        foreach ($fields as $name => $value) {
            if ((string) $letter[$name] !== $value) {
                $changes[] = ['field' => $name, 'old' => $letter[$name], 'new' => $value];
            }
        }

        return $changes;
    }

    /**
     * @param array<string, int|string> $file
     * @param array<string, mixed>      $user
     *
     * @return string|null Name of the previous file
     */
    protected function replaceFile(int $letterId, array $file, array $user): ?string
    {
        $current = ['letter_id' => $letterId, 'assignment_update_id' => null, 'replaced_at' => null];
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
    protected function history(array $letter, array $user, string $action, ?string $note = null, array $changes = []): void
    {
        model(LetterHistoryModel::class)->record((int) $letter['id'], $user, $action, $note, $changes);
    }
}
