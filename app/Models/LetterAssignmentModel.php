<?php

namespace App\Models;

use CodeIgniter\Model;

class LetterAssignmentModel extends Model
{
    /**
     * What the person who has the work can report. A new assignment starts as "assigned".
     */
    public const REPORT_STATUSES = ['in_progress', 'awaiting_reply', 'completed'];

    protected $table         = 'letter_assignments';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'letter_id', 'parent_id', 'officer_id', 'assigned_by', 'instruction', 'due_date', 'status', 'completed_at',
    ];

    /**
     * A viewer an officer asked for a remark: they do not report progress, so nobody waits for them.
     *
     * @param array<string, mixed> $assignment From forLetter()
     */
    public static function isRemark(array $assignment): bool
    {
        return $assignment['officer_role'] === 'viewer' && $assignment['parent_id'] !== null;
    }

    /**
     * Work that is passed on is due no later than the officer's own part, or today when that day has gone.
     *
     * @param array<string, mixed> $own The officer's assignment
     */
    public static function lastDelegationDay(array $own): string
    {
        return max($own['due_date'], date('Y-m-d'));
    }

    /**
     * Each assignment is followed by those passed on from it; "depth" is 0 for those of the head.
     *
     * @return list<array<string, mixed>>
     */
    public function forLetter(int $letterId): array
    {
        $rows = $this->select('letter_assignments.*, users.name AS officer_name, users.role AS officer_role, giver.name AS assigned_by_name')
            ->join('users', 'users.id = letter_assignments.officer_id')
            ->join('users AS giver', 'giver.id = letter_assignments.assigned_by')
            ->where('letter_id', $letterId)
            ->orderBy('users.name')
            ->findAll();

        return self::branch($rows, 0, 0);
    }

    /**
     * @param list<array<string, mixed>> $rows
     *
     * @return list<array<string, mixed>>
     */
    private static function branch(array $rows, int $parentId, int $depth): array
    {
        $branch = [];

        foreach ($rows as $row) {
            if ((int) $row['parent_id'] === $parentId) {
                array_push($branch, $row + ['depth' => $depth], ...self::branch($rows, (int) $row['id'], $depth + 1));
            }
        }

        return $branch;
    }

    /**
     * A person's unfinished work, nearest due date first.
     *
     * @return list<array<string, mixed>>
     */
    public function openFor(int $officerId, int $limit): array
    {
        return $this->select('letter_assignments.status, letter_assignments.due_date, letters.id, letters.subject, letters.sender_name, letters.priority')
            ->join('letters', 'letters.id = letter_assignments.letter_id')
            ->where('letter_assignments.officer_id', $officerId)
            ->where('letter_assignments.status !=', 'completed')
            ->orderBy('letter_assignments.due_date')
            ->orderBy('letter_assignments.id')
            ->findAll($limit);
    }
}
