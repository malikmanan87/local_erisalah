<?php

namespace App\Models;

use CodeIgniter\Model;

class LetterAssignmentModel extends Model
{
    /**
     * What an officer can report. A new assignment starts as "assigned".
     */
    public const REPORT_STATUSES = ['in_progress', 'awaiting_reply', 'completed'];

    protected $table         = 'letter_assignments';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'letter_id', 'officer_id', 'assigned_by', 'instruction', 'due_date', 'status', 'completed_at',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function forLetter(int $letterId): array
    {
        return $this->select('letter_assignments.*, users.name AS officer_name')
            ->join('users', 'users.id = letter_assignments.officer_id')
            ->where('letter_id', $letterId)
            ->orderBy('users.name')
            ->findAll();
    }

    /**
     * An officer's unfinished work, nearest due date first.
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
