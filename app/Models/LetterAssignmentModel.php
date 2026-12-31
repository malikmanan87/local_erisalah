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
        $rows = $this->select('letter_assignments.*, users.name AS officer_name, users.role AS officer_role, users.is_active AS officer_active, users.department_id AS officer_department_id,
                giver.name AS assigned_by_name, parent.officer_id AS parent_officer_id')
            ->join('users', 'users.id = letter_assignments.officer_id')
            ->join('users AS giver', 'giver.id = letter_assignments.assigned_by')
            ->join('letter_assignments AS parent', 'parent.id = letter_assignments.parent_id', 'left')
            ->where('letter_assignments.letter_id', $letterId)
            ->orderBy('users.name')
            ->findAll();

        return self::branch($rows, 0, 0);
    }

    /**
     * Who can take over a part: officers without the letter, and those who already help with this very part.
     *
     * @param list<array<string, mixed>> $assignments From forLetter()
     * @param array<string, mixed>       $part        One of them
     * @param list<array<string, mixed>> $officers    Active officers of the department
     *
     * @return list<array<string, mixed>>
     */
    public static function successors(array $assignments, array $part, array $officers): array
    {
        $beneath = [(int) $part['id'] => true];
        $others  = [];

        // Every part comes after the one it was passed on from.
        foreach ($assignments as $assignment) {
            if (isset($beneath[(int) $assignment['parent_id']])) {
                $beneath[(int) $assignment['id']] = true;
            } else {
                $others[] = (int) $assignment['officer_id'];
            }
        }

        return array_values(array_filter($officers, static fn (array $officer): bool => ! in_array((int) $officer['id'], $others, true)));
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
     * A person's unfinished work, nearest due date first. Letters of a department they have left are not theirs any more.
     *
     * @param array<string, mixed> $user
     *
     * @return list<array<string, mixed>>
     */
    public function openFor(array $user, int $limit): array
    {
        return $this->select('letter_assignments.status, letter_assignments.due_date, letters.id, letters.subject, letters.sender_name, letters.priority')
            ->join('letters', 'letters.id = letter_assignments.letter_id')
            ->where(['letter_assignments.officer_id' => (int) $user['id'], 'letters.department_id' => (int) $user['department_id']])
            ->where('letter_assignments.status !=', 'completed')
            ->orderBy('letter_assignments.due_date')
            ->orderBy('letter_assignments.id')
            ->findAll($limit);
    }
}
