<?php

namespace App\Models;

use App\Enums\Role;
use App\Exceptions\LetterConflict;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Model;
use RuntimeException;
use Throwable;

class LetterModel extends Model
{
    public const CATEGORIES        = ['information', 'action', 'invitation', 'complaint', 'other'];
    public const PRIORITIES        = ['normal', 'urgent', 'immediate'];
    public const CONFIDENTIALITIES = ['normal', 'confidential'];
    public const INCOMING_STATUSES = [
        'new', 'under_review', 'returned', 'distributed', 'in_progress', 'awaiting_reply', 'completed', 'archived', 'cancelled',
    ];
    public const EDITABLE_STATUSES = ['new', 'under_review', 'returned'];

    /**
     * An officer's finished part can be reopened until the letter is archived.
     */
    public const REOPENABLE_STATUSES = ['in_progress', 'awaiting_reply', 'completed'];

    /**
     * From the moment the head has decided who handles the letter, until it is archived.
     */
    public const REPLYABLE_STATUSES = ['distributed', 'in_progress', 'awaiting_reply', 'completed'];
    public const CLOSED_STATUSES   = ['completed', 'archived', 'cancelled'];

    public const OUTGOING_STATUSES = ['draft', 'pending_approval', 'returned', 'approved', 'sent', 'archived', 'cancelled'];
    public const OUTGOING_EDITABLE = ['draft', 'returned'];

    /**
     * Before approval a letter is only for the people working on it.
     */
    public const OUTGOING_RELEASED = ['approved', 'sent', 'archived'];
    public const SENT_METHODS      = ['email', 'post', 'courier', 'by_hand', 'other'];

    /**
     * While the running number may still be changed by hand.
     */
    public const RENUMBER_STATUSES = ['incoming' => self::EDITABLE_STATUSES, 'outgoing' => ['approved']];

    protected $table         = 'letters';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'department_id', 'direction', 'registration_no', 'running_no', 'number_base', 'number_year', 'reference_no', 'letter_date', 'received_date',
        'sender_name', 'subject', 'category', 'priority', 'confidentiality', 'status', 'created_by',
        'replaces_letter_id', 'reply_to_letter_id',
    ];
    protected $validationRules = [
        'reference_no'    => ['label' => 'App.letters.referenceNo', 'rules' => 'required|max_length[100]'],
        'letter_date'     => ['label' => 'App.letters.letterDate', 'rules' => 'required|valid_date[Y-m-d]'],
        'received_date'   => ['label' => 'App.letters.incoming.partyDate', 'rules' => 'required|valid_date[Y-m-d]'],
        'sender_name'     => ['label' => 'App.letters.incoming.party', 'rules' => 'required|max_length[150]'],
        'subject'         => ['label' => 'App.letters.subject', 'rules' => 'required|max_length[255]'],
        'category'        => ['label' => 'App.letters.category', 'rules' => 'required|in_list[information,action,invitation,complaint,other]'],
        'priority'        => ['label' => 'App.letters.priority', 'rules' => 'required|in_list[normal,urgent,immediate]'],
        'confidentiality' => ['label' => 'App.letters.confidentiality', 'rules' => 'required|in_list[normal,confidential]'],
    ];

    /**
     * Every read of incoming letters must start here. A user sees only their own department;
     * confidential letters are limited to the person who registered them, the head and
     * the officers they are assigned to.
     * A super admin sees normal letters of every department, never confidential ones.
     *
     * @param array<string, mixed> $user
     */
    public function incomingFor(array $user): static
    {
        $this->where('letters.direction', 'incoming');

        if ($user['role'] === Role::SuperAdmin->value) {
            return $this->where('letters.confidentiality', 'normal');
        }

        $this->where('letters.department_id', (int) $user['department_id']);

        if (! UserModel::isHead($user)) {
            $this->groupStart()
                ->where('letters.confidentiality', 'normal')
                ->orWhere('letters.created_by', (int) $user['id'])
                ->orWhereIn('letters.id', static fn (BaseBuilder $assignments) => $assignments
                    ->select('letter_id')->from('letter_assignments')->where('officer_id', (int) $user['id']))
                ->groupEnd();
        }

        return $this;
    }

    /**
     * @param array<string, mixed> $user
     *
     * @return array<string, mixed>|null Null also when the user may not see it
     */
    public function findIncoming(int $id, array $user): ?array
    {
        return $this->withDepartment()->incomingFor($user)
            ->select('users.name AS created_by_name')
            ->join('users', 'users.id = letters.created_by')
            ->find($id);
    }

    /**
     * A reply is prepared by the department admin or by an officer who has the letter.
     *
     * @param array<string, mixed> $user
     *
     * @return array<string, mixed>|null
     */
    public function findReplyable(int $id, array $user): ?array
    {
        if ($user['role'] === Role::Officer->value) {
            $this->assignedTo((int) $user['id']);
        } elseif ($user['role'] !== Role::DepartmentAdmin->value) {
            return null;
        }

        return $this->whereIn('letters.status', self::REPLYABLE_STATUSES)->findIncoming($id, $user);
    }

    /**
     * The whole conversation a letter belongs to, oldest first, without the letters the user may not see.
     *
     * @param array<string, mixed> $user
     *
     * @return list<array<string, mixed>> Each with the other 'party'
     */
    public function thread(int $id, array $user): array
    {
        $ids = array_column($this->db->query("WITH RECURSIVE older AS (
                SELECT id, reply_to_letter_id FROM letters WHERE id = ?
                UNION ALL SELECT l.id, l.reply_to_letter_id FROM letters l JOIN older ON l.id = older.reply_to_letter_id
            ), thread AS (
                SELECT id FROM older WHERE reply_to_letter_id IS NULL
                UNION ALL SELECT l.id FROM letters l JOIN thread ON l.reply_to_letter_id = thread.id
            ) SELECT id FROM thread", [$id])->getResultArray(), 'id');

        if (count($ids) < 2) {
            return [];
        }

        $letters = [
            ...$this->withDepartment()->incomingFor($user)->select('letters.sender_name AS party')->whereIn('letters.id', $ids)->findAll(),
            ...array_map(
                static fn (array $letter): array => $letter + ['party' => $letter['recipients']],
                $this->withRecipients()->outgoingFor($user)->whereIn('letters.id', $ids)->findAll(),
            ),
        ];
        usort($letters, static fn (array $a, array $b): int => $a['id'] <=> $b['id']);

        return $letters;
    }

    /**
     * Every read of outgoing letters must start here. The head sees all letters of the department.
     * Others see approved normal letters and their own; the department admin also sees normal
     * letters that are not approved yet.
     *
     * @param array<string, mixed> $user
     */
    public function outgoingFor(array $user): static
    {
        $this->where('letters.direction', 'outgoing');

        if ($user['role'] === Role::SuperAdmin->value) {
            return $this->where('letters.confidentiality', 'normal')->whereIn('letters.status', self::OUTGOING_RELEASED);
        }

        $this->where('letters.department_id', (int) $user['department_id']);

        if (UserModel::isHead($user)) {
            return $this;
        }

        $this->groupStart()
            ->where('letters.created_by', (int) $user['id'])
            ->orGroupStart()
            ->where('letters.confidentiality', 'normal');

        if ($user['role'] !== Role::DepartmentAdmin->value) {
            $this->whereIn('letters.status', self::OUTGOING_RELEASED);
        }

        return $this->groupEnd()->groupEnd();
    }

    /**
     * @param array<string, mixed> $user
     *
     * @return array<string, mixed>|null Null also when the user may not see it
     */
    public function findOutgoing(int $id, array $user): ?array
    {
        return $this->withDepartment()->outgoingFor($user)
            ->select('users.name AS created_by_name, approver.name AS reviewed_by_name')
            ->join('users', 'users.id = letters.created_by')
            ->join('users AS approver', 'approver.id = letters.reviewed_by', 'left')
            ->find($id);
    }

    /**
     * For lists only: a very long set of recipients is cut short.
     */
    public function withRecipients(): static
    {
        return $this->withDepartment()->select("(SELECT GROUP_CONCAT(COALESCE(d.name, r.external_name) ORDER BY r.id SEPARATOR ', ')
                FROM letter_recipients r LEFT JOIN departments d ON d.id = r.department_id
                WHERE r.letter_id = letters.id) AS recipients,
                EXISTS (SELECT 1 FROM letter_recipients j WHERE j.letter_id = letters.id AND j.status = 'rejected') AS has_rejection", false);
    }

    /**
     * How many outgoing letters wait for this user, by status.
     *
     * @param array<string, mixed> $user
     *
     * @return array<string, int>
     */
    public function outgoingWaiting(array $user): array
    {
        // An acting head approves the letters of others and still looks after their own.
        if (UserModel::isActing($user)) {
            $pending = $this->outgoingFor($user)->where(['letters.status' => 'pending_approval', 'letters.created_by !=' => (int) $user['id']])->countAllResults();

            return array_filter(['pending_approval' => $pending]) + $this->outgoingWaiting(['acting_until' => null] + $user);
        }

        $statuses = match ($user['role']) {
            Role::DepartmentHead->value                         => ['pending_approval'],
            Role::DepartmentAdmin->value, Role::Officer->value  => ['returned', 'approved'],
            default                                             => [],
        };

        if ($statuses === []) {
            return [];
        }

        if ($user['role'] === Role::Officer->value) {
            $this->where('letters.created_by', (int) $user['id']);
        }

        $rows = $this->outgoingFor($user)->select('letters.status AS status, COUNT(*) AS total', false);

        $waiting = array_combine($statuses, $this->countBy($rows, 'status', $statuses));

        // A rejected letter stays on the list until it is archived.
        if ($user['role'] !== Role::DepartmentHead->value) {
            if ($user['role'] === Role::Officer->value) {
                $this->where('letters.created_by', (int) $user['id']);
            }

            $waiting['sent'] = $this->outgoingFor($user)
                ->where('letters.status', 'sent')
                ->whereIn('letters.id', static fn (BaseBuilder $rejected) => $rejected
                    ->select('letter_id')->from('letter_recipients')->where('status', 'rejected'))
                ->countAllResults();
        }

        return array_filter($waiting);
    }

    /**
     * @param array<string, string> $fields
     *
     * @return array<string, string>
     */
    public function outgoingErrors(array $fields): array
    {
        $validation = service('validation', null, false);
        $validation->setRules(array_diff_key($this->validationRules, ['received_date' => true, 'sender_name' => true]));

        return $validation->run($fields) ? [] : $validation->getErrors();
    }

    /**
     * Cancelled numbers of the current series that no other letter has taken over. The subject is left
     * out when the user may not see the cancelled letter.
     *
     * @param array<string, mixed> $user
     *
     * @return list<array{id: int, registration_no: string, subject: string|null}>
     */
    public function reusableNumbers(array $user, string $direction): array
    {
        $rows = $this->select('letters.id, letters.registration_no, letters.subject, letters.confidentiality, letters.created_by')
            ->join('letters AS newer', 'newer.replaces_letter_id = letters.id', 'left')
            ->where(['letters.department_id' => (int) $user['department_id'], 'letters.direction' => $direction, 'letters.status' => 'cancelled'])
            ->where('newer.id', null)
            ->whereIn('letters.number_year', [0, (int) date('Y')])
            ->orderBy('letters.registration_no')
            ->findAll();

        return array_map(static fn (array $row): array => [
            'id'              => (int) $row['id'],
            'registration_no' => $row['registration_no'],
            'subject'         => $row['confidentiality'] === 'normal' || (int) $row['created_by'] === (int) $user['id'] ? $row['subject'] : null,
        ], $rows);
    }

    /**
     * @param array<string, mixed> $letter
     */
    public static function hasLabel(array $letter): bool
    {
        return $letter['registration_no'] !== null && $letter['status'] !== 'cancelled';
    }

    /**
     * Made when it is first needed, and never changed: it may be on paper already.
     */
    public function publicToken(int $id): string
    {
        $this->db->table('letters')->where(['id' => $id, 'public_token' => null])->update(['public_token' => bin2hex(random_bytes(10))]);

        return $this->db->table('letters')->select('public_token')->where('id', $id)->get()->getRowArray()['public_token'];
    }

    public function withDepartment(): static
    {
        // The nearest due date among officers who have not finished.
        return $this->select("letters.*, departments.code AS department_code, (SELECT MIN(open.due_date)
                FROM letter_assignments open WHERE open.letter_id = letters.id AND open.status <> 'completed') AS due_date", false)
            ->join('departments', 'departments.id = letters.department_id');
    }

    /**
     * @param array<string, string> $filters From ReadsLetterFilters; an empty value means "any"
     */
    public function filterIncoming(array $filters): static
    {
        if ($filters['person'] !== '') {
            $this->assignedTo((int) $filters['person']);
        }

        if ($filters['overdue'] !== '') {
            $this->overdue();
        }

        return $this->matching($filters['q'])->filterBy($filters, 'received_date');
    }

    /**
     * @param array<string, string> $filters From ReadsLetterFilters; an empty value means "any"
     */
    public function filterOutgoing(array $filters): static
    {
        if ($filters['person'] !== '') {
            $this->where('letters.created_by', (int) $filters['person']);
        }

        return $this->matchingOutgoing($filters['q'])->filterBy($filters, 'letter_date');
    }

    /**
     * Letters with work that should have been finished before today.
     */
    public function overdue(): static
    {
        return $this->whereIn('letters.id', static fn (BaseBuilder $late) => $late
            ->select('letter_id')->from('letter_assignments')->where('status !=', 'completed')->where('due_date <', date('Y-m-d')));
    }

    /**
     * An empty id means every department the user may see.
     */
    public function inDepartment(string $id): static
    {
        return $id === '' ? $this : $this->where('letters.department_id', (int) $id);
    }

    /**
     * Names of the people who have the letter, or only of those who are late.
     */
    public function withOfficers(bool $lateOnly = false): static
    {
        $late = $lateOnly ? "AND a.status <> 'completed' AND a.due_date < " . $this->db->escape(date('Y-m-d')) : '';

        return $this->select("(SELECT GROUP_CONCAT(u.name ORDER BY u.name SEPARATOR ', ') FROM letter_assignments a
                JOIN users u ON u.id = a.officer_id WHERE a.letter_id = letters.id {$late}) AS officers", false);
    }

    public function withCreator(): static
    {
        return $this->select('creator.name AS created_by_name')->join('users AS creator', 'creator.id = letters.created_by');
    }

    /**
     * MySQL cuts joined names off after 1,024 bytes, which is only good enough for lists on a page.
     */
    public function withLongLists(): static
    {
        $this->db->query('SET SESSION group_concat_max_len = 100000');

        return $this;
    }

    /**
     * @param array<string, string> $filters
     */
    private function filterBy(array $filters, string $dateColumn): static
    {
        foreach (['status' => 'status', 'category' => 'category', 'priority' => 'priority', 'department' => 'department_id'] as $name => $column) {
            if ($filters[$name] !== '') {
                $this->where("letters.{$column}", $filters[$name]);
            }
        }

        foreach (['from' => '>=', 'to' => '<='] as $name => $operator) {
            if ($filters[$name] !== '') {
                $this->where("letters.{$dateColumn} {$operator}", $filters[$name]);
            }
        }

        return $this;
    }

    private function matching(string $search): static
    {
        if ($search !== '') {
            $this->groupStart()
                ->like('letters.registration_no', $search)
                ->orLike('letters.reference_no', $search)
                ->orLike('letters.sender_name', $search)
                ->orLike('letters.subject', $search)
                ->groupEnd();
        }

        return $this;
    }

    private function matchingOutgoing(string $search): static
    {
        if ($search !== '') {
            $this->groupStart()
                ->like('letters.registration_no', $search)
                ->orLike('letters.reference_no', $search)
                ->orLike('letters.subject', $search)
                ->orWhereIn('letters.id', static fn (BaseBuilder $recipients) => $recipients
                    ->select('letter_recipients.letter_id')->from('letter_recipients')
                    ->join('departments', 'departments.id = letter_recipients.department_id', 'left')
                    ->like('departments.name', $search)
                    ->orLike('letter_recipients.external_name', $search))
                ->groupEnd();
        }

        return $this;
    }

    public function assignedTo(int $officerId): static
    {
        return $this->whereIn('letters.id', static fn (BaseBuilder $assignments) => $assignments
            ->select('letter_id')->from('letter_assignments')->where('officer_id', $officerId));
    }

    /**
     * Open letters, most urgent first, then longest waiting.
     *
     * @param array<string, mixed> $user
     *
     * @return list<array<string, mixed>>
     */
    public function needingAction(array $user, int $limit): array
    {
        return $this->withDepartment()->incomingFor($user)
            ->whereNotIn('letters.status', self::CLOSED_STATUSES)
            ->orderBy("FIELD(letters.priority, 'immediate', 'urgent', 'normal')", '', false)
            ->orderBy('letters.received_date')
            ->orderBy('letters.id')
            ->findAll($limit);
    }

    /**
     * Letters received in each month from January to $months.
     *
     * @param array<string, mixed> $user
     *
     * @return list<int>
     */
    public function monthlyIncoming(array $user, int $year, int $months): array
    {
        $rows = $this->incomingFor($user)
            ->select('MONTH(letters.received_date) AS month, COUNT(*) AS total', false)
            ->where('letters.received_date >=', "{$year}-01-01")
            ->where('letters.received_date <=', "{$year}-12-31")
            ->where('letters.status !=', 'cancelled');

        return $this->countBy($rows, 'month', range(1, $months));
    }

    /**
     * Letters sent in each month from January to $months.
     *
     * @param array<string, mixed> $user
     *
     * @return list<int>
     */
    public function monthlyOutgoing(array $user, int $year, int $months): array
    {
        $rows = $this->outgoingFor($user)
            ->select('MONTH(letters.sent_date) AS month, COUNT(*) AS total', false)
            ->where('letters.sent_date >=', "{$year}-01-01")
            ->where('letters.sent_date <=', "{$year}-12-31");

        return $this->countBy($rows, 'month', range(1, $months));
    }

    /**
     * @param array<string, mixed> $user
     *
     * @return array<string, int> Every status, with zero where there are no letters
     */
    public function statusTotals(array $user, string $from, string $to): array
    {
        $rows = $this->incomingFor($user)
            ->select('letters.status AS status, COUNT(*) AS total', false)
            ->where('letters.received_date >=', $from)
            ->where('letters.received_date <=', $to);

        return array_combine(self::INCOMING_STATUSES, $this->countBy($rows, 'status', self::INCOMING_STATUSES));
    }

    /**
     * @param array<string, mixed> $user
     *
     * @return array<string, int> Every status the user can see, by date of the letter
     */
    public function outgoingStatusTotals(array $user, string $from, string $to): array
    {
        $statuses = $user['role'] === Role::SuperAdmin->value ? self::OUTGOING_RELEASED : self::OUTGOING_STATUSES;
        $rows     = $this->outgoingFor($user)
            ->select('letters.status AS status, COUNT(*) AS total', false)
            ->where('letters.letter_date >=', $from)
            ->where('letters.letter_date <=', $to);

        return array_combine($statuses, $this->countBy($rows, 'status', $statuses));
    }

    /**
     * The year of the oldest letter the user may see.
     *
     * @param array<string, mixed> $user
     */
    public function firstYear(array $user): ?int
    {
        $dates = array_filter([
            $this->incomingFor($user)->selectMin('letters.received_date', 'first_date')->first()['first_date'] ?? null,
            $this->outgoingFor($user)->selectMin('letters.letter_date', 'first_date')->first()['first_date'] ?? null,
        ]);

        return $dates === [] ? null : (int) min($dates);
    }

    /**
     * Saves the letter, its number, its PDF and the audit entry together, or nothing at all.
     * The caller must have validated $fields.
     *
     * @param array<string, string>     $fields
     * @param array<string, int|string> $file   From LetterFiles::store()
     * @param array<string, mixed>      $user    Must belong to a department
     * @param int|null                  $reuseId Cancelled letter whose number is used again
     * @param string                    $action  Name of the first history entry
     *
     * @return array{id: int, registration_no: string}
     */
    public function registerIncoming(array $fields, array $file, array $user, ?int $reuseId = null, string $action = 'registered'): array
    {
        $this->db->transException(true)->transBegin();

        try {
            $number = $this->takeNumber($user, 'incoming', $reuseId);
            $id     = $this->insert($fields + $number + [
                'department_id'   => (int) $user['department_id'],
                'direction'       => 'incoming',
                'status'          => 'new',
                'replaces_letter_id' => $reuseId,
                'created_by'      => (int) $user['id'],
            ]);

            if ($id === false) {
                throw new RuntimeException('Letter failed validation: ' . implode(' ', $this->errors()));
            }

            model(AttachmentModel::class)->insert($file + [
                'letter_id'   => $id,
                'uploaded_by' => (int) $user['id'],
                'created_at'  => date('Y-m-d H:i:s'),
            ]);
            model(LetterHistoryModel::class)->record((int) $id, $user, $action);
            service('notifications')->send('review_needed', (int) $id, [Role::DepartmentHead], $user);

            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        return ['id' => (int) $id, 'registration_no' => $number['registration_no']];
    }

    /**
     * Must run inside a transaction.
     *
     * @param array<string, mixed> $user
     * @param int|null             $reuseId Cancelled letter whose number is used again
     *
     * @return array{registration_no: string, running_no: int, number_base: string, number_year: int} Columns of the letter
     */
    public function takeNumber(array $user, string $direction, ?int $reuseId): array
    {
        if ($reuseId !== null) {
            return $this->takeCancelledNo($reuseId, $user, $direction);
        }

        $number = service('letterNumbers')->next((int) $user['department_id'], $direction);

        return ['registration_no' => $number['text'], 'running_no' => $number['number'], 'number_base' => $number['base'], 'number_year' => $number['year']];
    }

    /**
     * Locks the cancelled letter first, so two admins cannot take the same number.
     *
     * @param array<string, mixed> $user
     *
     * @return array{registration_no: string, running_no: int, number_base: string, number_year: int}
     */
    private function takeCancelledNo(int $cancelledId, array $user, string $direction): array
    {
        $letter = $this->db->query('SELECT registration_no, running_no, number_base, number_year FROM letters WHERE id = ? FOR UPDATE', [$cancelledId])->getRowArray();

        foreach ($this->reusableNumbers($user, $direction) as $number) {
            if ($number['id'] === $cancelledId) {
                return $letter;
            }
        }

        throw new LetterConflict('App.letters.numberTaken');
    }

    /**
     * @param list<int|string> $keys
     *
     * @return list<int>
     */
    private function countBy(self $rows, string $column, array $keys): array
    {
        $totals = array_column($rows->groupBy($column)->findAll(), 'total', $column);

        return array_map(static fn (int|string $key): int => (int) ($totals[$key] ?? 0), $keys);
    }
}
