<?php

namespace App\Models;

use CodeIgniter\Model;

class LetterHistoryModel extends Model
{
    /**
     * What only a head does with a letter, except for changing the number, which an admin does too.
     */
    private const HEAD_ACTIONS = [
        'review_started', 'returned', 'distributed', 'recalled', 'reopened', 'transferred', 'declassified',
        'approved', 'sent_back', 'approval_revoked', 'renumbered',
    ];

    protected $table         = 'letter_history';
    protected $returnType    = 'array';
    protected $allowedFields = ['letter_id', 'user_id', 'action', 'acting', 'note', 'changes', 'created_at'];

    /**
     * Shown on the letter page. The audit log gets the same action without the letter's contents.
     *
     * @param array<string, mixed>                                         $user
     * @param list<array{field: string, old: string|null, new: string|null}> $changes
     */
    public function record(int $letterId, array $user, string $action, ?string $note = null, array $changes = []): void
    {
        // An acting head also has work of their own as an officer.
        $acting = UserModel::isActing($user) && in_array($action, self::HEAD_ACTIONS, true);

        $this->insert([
            'letter_id'  => $letterId,
            'user_id'    => (int) $user['id'],
            'action'     => $action,
            'acting'     => (int) $acting,
            'note'       => $note,
            'changes'    => $changes === [] ? null : json_encode($changes, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        model(AuditLogModel::class)->record('letter_' . $action, $user, 'letter', $letterId, $acting ? ['acting' => true] : []);
    }

    /**
     * @return list<array<string, mixed>> Newest first
     */
    public function forLetter(int $letterId): array
    {
        $rows = $this->select('letter_history.*, users.name AS user_name')
            ->join('users', 'users.id = letter_history.user_id')
            ->where('letter_id', $letterId)
            ->orderBy('letter_history.id', 'DESC')
            ->findAll();

        foreach ($rows as &$row) {
            $row['changes'] = $row['changes'] === null ? [] : json_decode($row['changes'], true);
        }

        return $rows;
    }
}
