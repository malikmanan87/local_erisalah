<?php

namespace App\Models;

use CodeIgniter\Model;

class LetterRecipientModel extends Model
{
    protected $table         = 'letter_recipients';
    protected $returnType    = 'array';
    protected $allowedFields = ['letter_id', 'department_id', 'external_name'];

    /**
     * @return list<array<string, mixed>> Each with the "name" to show
     */
    public function forLetter(int $letterId): array
    {
        return $this->select('letter_recipients.*, COALESCE(departments.name, letter_recipients.external_name) AS name', false)
            ->join('departments', 'departments.id = letter_recipients.department_id', 'left')
            ->where('letter_id', $letterId)
            ->orderBy('letter_recipients.id')
            ->findAll();
    }

    /**
     * @param array{departments: array<int, string>, external: list<string>} $recipients Department names by id
     */
    public function replaceFor(int $letterId, array $recipients): void
    {
        $this->where('letter_id', $letterId)->delete();

        foreach (array_keys($recipients['departments']) as $departmentId) {
            $this->insert(['letter_id' => $letterId, 'department_id' => $departmentId]);
        }

        foreach ($recipients['external'] as $name) {
            $this->insert(['letter_id' => $letterId, 'external_name' => $name]);
        }
    }
}
