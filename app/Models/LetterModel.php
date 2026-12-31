<?php

namespace App\Models;

use App\Enums\Role;
use CodeIgniter\Model;
use RuntimeException;
use Throwable;

class LetterModel extends Model
{
    public const CATEGORIES        = ['information', 'action', 'invitation', 'complaint', 'other'];
    public const PRIORITIES        = ['normal', 'urgent', 'immediate'];
    public const CONFIDENTIALITIES = ['normal', 'confidential'];
    public const INCOMING_STATUSES = [
        'new', 'under_review', 'distributed', 'in_progress', 'awaiting_reply', 'completed', 'archived',
    ];
    public const CLOSED_STATUSES = ['completed', 'archived'];

    protected $table         = 'letters';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'department_id', 'direction', 'registration_no', 'reference_no', 'letter_date', 'received_date',
        'sender_name', 'subject', 'category', 'priority', 'confidentiality', 'status', 'created_by',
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
     * confidential letters are limited to the person who registered them and the head.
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

        if ($user['role'] !== Role::DepartmentHead->value) {
            $this->groupStart()
                ->where('letters.confidentiality', 'normal')
                ->orWhere('letters.created_by', (int) $user['id'])
                ->groupEnd();
        }

        return $this;
    }

    public function withDepartment(): static
    {
        return $this->select('letters.*, departments.code AS department_code')
            ->join('departments', 'departments.id = letters.department_id');
    }

    public function matching(string $search, string $status): static
    {
        if ($search !== '') {
            $this->groupStart()
                ->like('letters.registration_no', $search)
                ->orLike('letters.reference_no', $search)
                ->orLike('letters.sender_name', $search)
                ->orLike('letters.subject', $search)
                ->groupEnd();
        }

        return $status === '' ? $this : $this->where('letters.status', $status);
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
            ->where('letters.received_date <=', "{$year}-12-31");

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
     * Saves the letter, its number, its PDF and the audit entry together, or nothing at all.
     * The caller must have validated $fields.
     *
     * @param array<string, string>     $fields
     * @param array<string, int|string> $file   From LetterFiles::store()
     * @param array<string, mixed>      $user   Must belong to a department
     *
     * @return array{id: int, registration_no: string}
     */
    public function registerIncoming(array $fields, array $file, array $user): array
    {
        $this->db->transException(true)->transBegin();

        try {
            $registrationNo = $this->nextRegistrationNo($user, 'incoming', 'IN');
            $id             = $this->insert($fields + [
                'department_id'   => (int) $user['department_id'],
                'direction'       => 'incoming',
                'registration_no' => $registrationNo,
                'status'          => 'new',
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
            model(AuditLogModel::class)->record('letter_registered', $user, 'letter', (int) $id, ['registration_no' => $registrationNo]);

            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        return ['id' => (int) $id, 'registration_no' => $registrationNo];
    }

    /**
     * Must run inside a transaction: the row stays locked until commit, so two letters
     * registered at the same moment cannot get the same number.
     *
     * @param array<string, mixed> $user
     */
    private function nextRegistrationNo(array $user, string $direction, string $label): string
    {
        $key = ['department_id' => (int) $user['department_id'], 'direction' => $direction, 'year' => (int) date('Y')];

        $this->db->query(
            'INSERT INTO number_sequences (department_id, direction, year, last_number) VALUES (?, ?, ?, 1)
             ON DUPLICATE KEY UPDATE last_number = last_number + 1',
            array_values($key),
        );
        $number     = $this->db->table('number_sequences')->where($key)->get()->getRowArray()['last_number'];
        $department = $this->db->table('departments')->where('id', $key['department_id'])->get()->getRowArray();

        return sprintf('%s/%s/%d/%04d', $department['code'], $label, $key['year'], $number);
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
