<?php

namespace App\Models;

use CodeIgniter\Model;

class AssignmentUpdateModel extends Model
{
    protected $table         = 'assignment_updates';
    protected $returnType    = 'array';
    protected $allowedFields = ['assignment_id', 'user_id', 'status', 'note', 'created_at'];

    /**
     * @return array<int, list<array<string, mixed>>> Oldest first, by assignment id, each with its file if any
     */
    public function forLetter(int $letterId): array
    {
        $rows = $this->select('assignment_updates.*, attachments.id AS attachment_id, attachments.original_name, users.name AS author_name, users.role AS author_role')
            ->join('letter_assignments', 'letter_assignments.id = assignment_updates.assignment_id')
            ->join('users', 'users.id = assignment_updates.user_id')
            ->join('attachments', 'attachments.assignment_update_id = assignment_updates.id', 'left')
            ->where('letter_assignments.letter_id', $letterId)
            ->orderBy('assignment_updates.id')
            ->findAll();
        $groups = [];

        foreach ($rows as $row) {
            $groups[(int) $row['assignment_id']][] = $row;
        }

        return $groups;
    }
}
