<?php

namespace App\Models;

use CodeIgniter\Model;

class LetterAssignmentModel extends Model
{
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
}
