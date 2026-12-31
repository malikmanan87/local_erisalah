<?php

namespace App\Libraries;

use App\Enums\Role;
use App\Exceptions\LetterConflict;
use App\Models\AuditLogModel;
use App\Models\LetterModel;
use App\Models\LetterRecipientModel;

/**
 * What a department does with a letter another department sent it.
 */
class DeliveryWorkflow extends LetterChanges
{
    /**
     * The receiving department gets its own record, number and copy of the PDF.
     *
     * @param array<string, mixed>      $delivery From LetterRecipientModel::findPending()
     * @param array<string, int|string> $file     The department's own copy
     * @param array<string, mixed>      $user
     * @param int|null                  $reuseId  Cancelled letter whose number is used again
     *
     * @return array{id: int, registration_no: string}
     */
    public function receive(array $delivery, array $file, array $user, ?int $reuseId): array
    {
        return $this->transaction(function () use ($delivery, $file, $user, $reuseId): array {
            $this->lock((int) $delivery['id']);

            $answered = model(LetterRecipientModel::class)->answeredLetter((int) $delivery['letter_id'], (int) $user['department_id']);
            $letter   = model(LetterModel::class)->registerIncoming([
                'reference_no'    => $delivery['reference_no'],
                'letter_date'     => $delivery['letter_date'],
                'received_date'   => date('Y-m-d'),
                'sender_name'     => $delivery['sender_name'],
                'subject'         => $delivery['subject'],
                'category'        => $delivery['category'],
                'priority'        => $delivery['priority'],
                'confidentiality' => $delivery['confidentiality'],
                'reply_to_letter_id' => $answered['id'] ?? null,
            ], $file, $user, $reuseId, 'received');

            $this->close((int) $delivery['id'], $user, ['status' => 'received', 'incoming_letter_id' => $letter['id']]);
            service('notifications')->settle('delivery_waiting', (int) $delivery['letter_id'], (int) $user['department_id']);

            if ($answered !== null) {
                $author = $this->db->table('letters')->select('created_by')->where('id', $answered['id'])->get()->getRowArray()['created_by'];
                service('notifications')->send('reply_received', $letter['id'], [$author], $user);
            }

            return $letter;
        });
    }

    /**
     * @param array<string, mixed> $delivery
     * @param array<string, mixed> $user
     */
    public function reject(array $delivery, string $reason, array $user): void
    {
        $this->transaction(function () use ($delivery, $reason, $user): void {
            $this->lock((int) $delivery['id']);
            $this->close((int) $delivery['id'], $user, ['status' => 'rejected', 'reject_reason' => $reason]);
            model(AuditLogModel::class)->record('delivery_rejected', $user, 'letter', (int) $delivery['letter_id']);
            service('notifications')->settle('delivery_waiting', (int) $delivery['letter_id'], (int) $user['department_id']);
            $author = $this->db->table('letters')->select('created_by')->where('id', $delivery['letter_id'])->get()->getRowArray()['created_by'];
            service('notifications')->send('delivery_rejected', (int) $delivery['letter_id'], [$author, Role::DepartmentAdmin], $user);
        });
    }

    /**
     * Two admins may answer at the same moment; only the first counts.
     */
    private function lock(int $id): void
    {
        $row = $this->db->query('SELECT status FROM letter_recipients WHERE id = ? FOR UPDATE', [$id])->getRowArray();

        if ($row === null || $row['status'] !== 'pending') {
            throw new LetterConflict('App.letters.deliveryHandled');
        }
    }

    /**
     * @param array<string, mixed>      $user
     * @param array<string, int|string> $columns
     */
    private function close(int $id, array $user, array $columns): void
    {
        $this->db->table('letter_recipients')->where('id', $id)
            ->update($columns + ['handled_by' => (int) $user['id'], 'handled_at' => date('Y-m-d H:i:s')]);
    }
}
