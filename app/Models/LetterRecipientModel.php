<?php

namespace App\Models;

use CodeIgniter\Model;

class LetterRecipientModel extends Model
{
    protected $table         = 'letter_recipients';
    protected $returnType    = 'array';
    protected $allowedFields = ['letter_id', 'department_id', 'external_name'];

    /**
     * The sender only learns how far the letter has come, not who handles it.
     *
     * @return list<array<string, mixed>> Each with the "name" to show and its "delivery" state
     */
    public function forLetter(int $letterId): array
    {
        $rows = $this->select('letter_recipients.*, COALESCE(departments.name, letter_recipients.external_name) AS name, incoming.status AS incoming_status', false)
            ->join('departments', 'departments.id = letter_recipients.department_id', 'left')
            ->join('letters AS incoming', 'incoming.id = letter_recipients.incoming_letter_id', 'left')
            ->where('letter_recipients.letter_id', $letterId)
            ->orderBy('letter_recipients.id')
            ->findAll();

        return array_map(static fn (array $row): array => $row + [
            'delivery' => in_array($row['incoming_status'], ['completed', 'archived'], true) ? 'completed' : $row['status'],
        ], $rows);
    }

    /**
     * Letters sent to a department that it has not answered yet, oldest first.
     *
     * @return list<array<string, mixed>>
     */
    public function pendingFor(int $departmentId): array
    {
        return $this->pending($departmentId)->orderBy('letter_recipients.id')->findAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findPending(int $id, int $departmentId): ?array
    {
        return $this->pending($departmentId)->find($id);
    }

    public function countPending(int $departmentId): int
    {
        return $this->where(['department_id' => $departmentId, 'status' => 'pending'])->countAllResults();
    }

    /**
     * @return array<string, mixed>|null Null when the incoming letter did not come through eRisalah
     */
    public function sourceOf(int $incomingLetterId): ?array
    {
        return $this->select('departments.name AS department_name, letters.registration_no, letters.department_id')
            ->join('letters', 'letters.id = letter_recipients.letter_id')
            ->join('departments', 'departments.id = letters.department_id')
            ->where('letter_recipients.incoming_letter_id', $incomingLetterId)
            ->first();
    }

    /**
     * A letter that arrives may answer one this department sent earlier.
     *
     * @return array{id: int|string, registration_no: string}|null The department's own earlier letter
     */
    public function answeredLetter(int $arrivingLetterId, int $departmentId): ?array
    {
        return $this->select('original.id, original.registration_no')
            ->join('letters AS reply', 'reply.reply_to_letter_id = letter_recipients.incoming_letter_id')
            ->join('letters AS original', 'original.id = letter_recipients.letter_id')
            ->where(['reply.id' => $arrivingLetterId, 'original.department_id' => $departmentId])
            ->first();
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

    private function pending(int $departmentId): static
    {
        return $this->select('letter_recipients.id, letter_recipients.letter_id, sender.name AS sender_name, letters.registration_no, letters.reference_no,
                letters.letter_date, letters.sent_date, letters.subject, letters.category, letters.priority, letters.confidentiality')
            ->join('letters', 'letters.id = letter_recipients.letter_id')
            ->join('departments AS sender', 'sender.id = letters.department_id')
            ->where(['letter_recipients.department_id' => $departmentId, 'letter_recipients.status' => 'pending']);
    }
}
