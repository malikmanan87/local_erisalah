<?php

namespace App\Models;

use CodeIgniter\Model;

class NotificationModel extends Model
{
    protected $table         = 'notifications';
    protected $returnType    = 'array';
    protected $allowedFields = ['user_id', 'department_id', 'letter_id', 'type', 'path', 'due_date', 'created_at', 'read_at'];

    /**
     * @param array<string, mixed> $user
     */
    public function ownedBy(array $user): static
    {
        return $this->where(['notifications.user_id' => (int) $user['id'], 'notifications.department_id' => (int) $user['department_id']]);
    }

    /**
     * The subject of a confidential letter is left out: the reader may have lost access since.
     */
    public function withLetter(): static
    {
        return $this->select("notifications.*, letters.registration_no, IF(letters.confidentiality = 'normal', letters.subject, NULL) AS subject", false)
            ->join('letters', 'letters.id = notifications.letter_id');
    }

    /**
     * @param array<string, mixed> $user
     */
    public function countUnread(array $user): int
    {
        return $this->ownedBy($user)->where('read_at', null)->countAllResults();
    }

    /**
     * @param array<string, mixed> $user
     * @param int|null             $letterId Only those about this letter
     */
    public function markRead(array $user, ?int $letterId = null): void
    {
        if ($letterId !== null) {
            $this->where('letter_id', $letterId);
        }

        $this->ownedBy($user)->where('read_at', null)->set('read_at', date('Y-m-d H:i:s'))->update();
    }
}
