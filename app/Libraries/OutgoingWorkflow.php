<?php

namespace App\Libraries;

use App\Enums\Role;
use App\Models\AttachmentModel;
use App\Models\LetterModel;
use App\Models\LetterRecipientModel;

/**
 * Every change to an outgoing letter. Controllers check who may act; this class checks that
 * the letter is still in a state that allows it.
 */
class OutgoingWorkflow extends LetterChanges
{
    /**
     * @param array<string, string>                                          $fields     Already validated
     * @param array{departments: array<int, string>, external: list<string>} $recipients
     * @param array<string, int|string>                                      $file       From LetterFiles::store()
     * @param array<string, mixed>                                           $user
     * @param bool                                                           $automaticReference The user kept the suggested reference number
     *
     * @param int|null                                                       $replyTo Incoming letter this one answers
     *
     * @return int The new letter's id
     */
    public function draft(array $fields, array $recipients, array $file, array $user, bool $automaticReference = false, ?int $replyTo = null): int
    {
        return $this->transaction(function () use ($fields, $recipients, $file, $user, $automaticReference, $replyTo): int {
            if ($automaticReference) {
                // Someone else may have taken the suggested number since the form was opened.
                $fields['reference_no'] = service('letterNumbers')->next((int) $user['department_id'], 'reference')['text'];
            }

            $now = date('Y-m-d H:i:s');
            $this->db->table('letters')->insert($fields + [
                'department_id' => (int) $user['department_id'],
                'direction'     => 'outgoing',
                'reply_to_letter_id' => $replyTo,
                'status'        => 'draft',
                'created_by'    => (int) $user['id'],
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
            $id = (int) $this->db->insertID();

            model(LetterRecipientModel::class)->replaceFor($id, $recipients);
            model(AttachmentModel::class)->insert($file + ['letter_id' => $id, 'uploaded_by' => (int) $user['id'], 'created_at' => $now]);
            $this->history(['id' => $id], $user, 'drafted');

            return $id;
        });
    }

    /**
     * @param array<string, string>                                          $fields     Already validated
     * @param array{departments: array<int, string>, external: list<string>} $recipients
     * @param array<string, int|string>|null                                 $file       New PDF, or null to keep the current one
     * @param array<string, mixed>                                           $user
     */
    public function update(int $id, int $version, array $fields, array $recipients, ?array $file, array $user): void
    {
        $this->change($id, $version, LetterModel::OUTGOING_EDITABLE, function (array $letter) use ($fields, $recipients, $file, $user): ?array {
            $changes = $this->fieldChanges($letter, $fields);
            $model   = model(LetterRecipientModel::class);
            $old     = implode(', ', array_column($model->forLetter((int) $letter['id']), 'name'));
            $new     = implode(', ', [...array_values($recipients['departments']), ...$recipients['external']]);

            if ($old !== $new) {
                $model->replaceFor((int) $letter['id'], $recipients);
                $changes[] = ['field' => 'recipients', 'old' => $old, 'new' => $new];
            }

            if ($file !== null) {
                $changes[] = ['field' => 'attachment', 'old' => $this->replaceFile((int) $letter['id'], $file, $user), 'new' => $file['original_name']];
            }

            if ($changes === []) {
                return null;
            }

            $this->history($letter, $user, 'edited', null, $changes);

            return $fields;
        });
    }

    /**
     * @param array<string, mixed> $user
     */
    public function submit(int $id, int $version, array $user): void
    {
        $this->step($id, $version, LetterModel::OUTGOING_EDITABLE, 'pending_approval', 'submitted', null, $user);
    }

    /**
     * @param array<string, mixed> $user
     */
    public function withdraw(int $id, int $version, array $user): void
    {
        $this->step($id, $version, ['pending_approval'], 'draft', 'withdrawn', null, $user);
    }

    /**
     * @param array<string, mixed> $user
     */
    public function sendBack(int $id, int $version, string $note, array $user): void
    {
        $this->step($id, $version, ['pending_approval'], 'returned', 'sent_back', $note, $user);
    }

    /**
     * The letter gets its number here, or keeps the one it had before its approval was withdrawn.
     *
     * @param int|null             $reuseId Cancelled letter whose number is used again
     * @param array<string, mixed> $user
     */
    public function approve(int $id, int $version, ?int $reuseId, array $user): void
    {
        $this->change($id, $version, ['pending_approval'], function (array $letter) use ($reuseId, $user): array {
            $columns = ['status' => 'approved', 'reviewed_by' => $user['id'], 'reviewed_at' => date('Y-m-d H:i:s')];
            $changes = [];

            if ($letter['registration_no'] === null) {
                $columns += model(LetterModel::class)->takeNumber($user, 'outgoing', $reuseId) + ['replaces_letter_id' => $reuseId];
                $changes[] = ['field' => 'registration_no', 'old' => null, 'new' => $columns['registration_no']];
            }

            $this->history($letter, $user, 'approved', null, $changes);
            service('notifications')->settle('approval_needed', (int) $letter['id'], (int) $letter['department_id']);
            service('notifications')->send('approved', (int) $letter['id'], [$letter['created_by']], $user);

            return $columns;
        });
    }

    /**
     * Possible until the letter is sent.
     *
     * @param array<string, mixed> $user
     */
    public function revoke(int $id, int $version, string $note, array $user): void
    {
        $this->step($id, $version, ['approved'], 'returned', 'approval_revoked', $note, $user);
    }

    /**
     * @param array<string, int|string>|null $file The signed copy with its number, if it was scanned again
     * @param array<string, mixed>           $user
     */
    public function markSent(int $id, int $version, string $date, string $method, ?array $file, array $user): void
    {
        $this->change($id, $version, ['approved'], function (array $letter) use ($date, $method, $file, $user): array {
            $changes = [
                ['field' => 'sent_date', 'old' => null, 'new' => $date],
                ['field' => 'sent_method', 'old' => null, 'new' => $method],
            ];

            if ($file !== null) {
                $changes[] = ['field' => 'attachment', 'old' => $this->replaceFile((int) $letter['id'], $file, $user), 'new' => $file['original_name']];
            }

            // Registered departments find the letter among those they have to receive.
            $this->db->table('letter_recipients')->where(['letter_id' => $letter['id'], 'department_id !=' => null])->update(['status' => 'pending']);
            $this->history($letter, $user, 'sent', null, $changes);
            service('notifications')->announceDeliveries((int) $letter['id']);

            return ['status' => 'sent', 'sent_date' => $date, 'sent_method' => $method];
        });
    }

    /**
     * @param array<string, mixed> $user
     */
    public function archive(int $id, int $version, array $user): void
    {
        $this->step($id, $version, ['sent'], 'archived', 'archived', null, $user);
    }

    /**
     * A number the letter already had can then be used again.
     *
     * @param array<string, mixed> $user
     */
    public function cancel(int $id, int $version, string $reason, array $user): void
    {
        $this->step($id, $version, LetterModel::OUTGOING_EDITABLE, 'cancelled', 'cancelled', $reason, $user, ['cancel_reason' => $reason]);
    }

    /**
     * @param list<string>         $from
     * @param array<string, mixed> $user
     * @param array<string, mixed> $columns
     */
    private function step(int $id, int $version, array $from, string $to, string $action, ?string $note, array $user, array $columns = []): void
    {
        $this->change($id, $version, $from, function (array $letter) use ($to, $action, $note, $user, $columns): array {
            $this->history($letter, $user, $action, $note);

            if ($action === 'submitted') {
                service('notifications')->send('approval_needed', (int) $letter['id'], [Role::DepartmentHead], $user);
            } elseif ($letter['status'] === 'pending_approval') {
                service('notifications')->settle('approval_needed', (int) $letter['id'], (int) $letter['department_id']);
            }

            if ($to === 'returned') {
                service('notifications')->send('outgoing_returned', (int) $letter['id'], [$letter['created_by']], $user);
            }

            return $columns + ['status' => $to];
        });
    }
}
