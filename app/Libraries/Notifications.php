<?php

namespace App\Libraries;

use App\Enums\Role;
use App\Models\ActingHeadModel;
use App\Models\LetterModel;
use App\Models\NotificationModel;
use App\Models\UserModel;
use CodeIgniter\Database\BaseConnection;

/**
 * Tells people about letters that need them. Called inside the transaction of the change itself,
 * so nobody hears about something that was not saved.
 */
class Notifications
{
    /**
     * Days before the due date on which the two reminders start.
     */
    private const REMIND_DAYS = ['due_soon' => 3, 'due_now' => 1];

    public function __construct(private readonly BaseConnection $db)
    {
    }

    /**
     * Only active people of the letter's department who may open the letter are told, and never
     * the person who made the change.
     *
     * @param list<int|string|Role> $to    User ids, or a role for everyone who has it
     * @param array<string, mixed>  $actor
     */
    public function send(string $type, int $letterId, array $to, array $actor): void
    {
        $letter = $this->db->table('letters')->select('id, department_id, direction')->where('id', $letterId)->get()->getRowArray();
        $roles  = array_column(array_filter($to, static fn (mixed $t): bool => $t instanceof Role), 'value');
        $ids    = array_filter($to, static fn (mixed $t): bool => ! $t instanceof Role);

        if (in_array(Role::DepartmentHead, $to, true)) {
            $ids[] = model(ActingHeadModel::class, false)->current((int) $letter['department_id'])['user_id'] ?? 0;
        }

        $users = model(UserModel::class, false)->select('users.*')->withActing()
            ->where(['department_id' => $letter['department_id'], 'is_active' => 1, 'id !=' => (int) $actor['id']])
            ->groupStart()->whereIn('id', $ids ?: [0])->orWhereIn('role', $roles ?: [''])->groupEnd()
            ->findAll();

        foreach ($users as $user) {
            $letters = model(LetterModel::class, false);
            $visible = $letter['direction'] === 'incoming' ? $letters->findIncoming($letterId, $user) : $letters->findOutgoing($letterId, $user);

            if ($visible !== null) {
                $this->add($type, $user, $letterId, "{$letter['direction']}-letters/{$letterId}");
            }
        }
    }

    /**
     * The admins of every registered department the letter was just sent to.
     */
    public function announceDeliveries(int $letterId): void
    {
        $admins = $this->db->table('letter_recipients')
            ->select('letter_recipients.id AS delivery_id, users.id, users.department_id')
            ->join('users', 'users.department_id = letter_recipients.department_id')
            ->where(['letter_recipients.letter_id' => $letterId, 'letter_recipients.status' => 'pending', 'users.role' => Role::DepartmentAdmin->value, 'users.is_active' => 1])
            ->get()->getResultArray();

        foreach ($admins as $admin) {
            $this->add('delivery_waiting', $admin, $letterId, 'incoming-letters/deliveries/' . $admin['delivery_id']);
        }
    }

    /**
     * Somebody has done what these people were asked to do.
     */
    public function settle(string $type, int $letterId, int $departmentId): void
    {
        $this->db->table('notifications')
            ->where(['type' => $type, 'letter_id' => $letterId, 'department_id' => $departmentId, 'read_at' => null])
            ->update(['read_at' => date('Y-m-d H:i:s')]);
    }

    /**
     * For people who no longer have the letter.
     *
     * @param list<int|string> $userIds
     */
    public function withdraw(int $letterId, array $userIds): void
    {
        if ($userIds !== []) {
            $this->db->table('notifications')->where('letter_id', $letterId)->whereIn('user_id', $userIds)->delete();
        }
    }

    /**
     * Tells the heads which letters are stuck because this person can no longer finish their part.
     *
     * @param array<string, mixed> $actor
     */
    public function reportUnavailable(int $userId, array $actor): void
    {
        $letters = $this->db->table('letter_assignments a')->select('a.letter_id')
            ->join('users u', 'u.id = a.officer_id')
            ->join('letters l', 'l.id = a.letter_id')
            ->where(['a.officer_id' => $userId, 'a.status !=' => 'completed'])
            ->where("(u.is_active = 0 OR u.department_id IS NULL OR u.department_id <> l.department_id OR u.role <> 'officer')")
            // Nobody waits for viewers who only give remarks.
            ->where("NOT (u.role = 'viewer' AND a.parent_id IS NOT NULL)")
            ->where("NOT EXISTS (SELECT 1 FROM notifications n WHERE n.letter_id = l.id AND n.type = 'holder_unavailable' AND n.read_at IS NULL)")
            ->get()->getResultArray();

        foreach ($letters as $letter) {
            $this->send('holder_unavailable', (int) $letter['letter_id'], [Role::DepartmentHead], $actor);
        }
    }

    /**
     * What a person was told as acting head no longer concerns them afterwards.
     */
    public function forgetHeadTasks(int $userId): void
    {
        $this->db->table('notifications')->where(['user_id' => $userId, 'read_at' => null])
            ->whereIn('type', ['review_needed', 'approval_needed', 'letter_overdue', 'holder_unavailable'])
            ->update(['read_at' => date('Y-m-d H:i:s')]);
    }

    /**
     * Made when the user comes in, so no scheduled task is needed. Each reminder is made once per due date.
     *
     * @param array<string, mixed> $user
     */
    public function remind(array $user): void
    {
        if ($user['department_id'] === null) {
            return;
        }

        $today = date('Y-m-d');
        $tasks = $this->db->table('letter_assignments')->select('letter_assignments.letter_id, letter_assignments.due_date')
            ->join('letters', 'letters.id = letter_assignments.letter_id')
            ->where([
                'letters.department_id' => $user['department_id'], 'letter_assignments.officer_id' => $user['id'], 'letter_assignments.status !=' => 'completed',
                'letter_assignments.due_date <=' => date('Y-m-d', strtotime('+' . self::REMIND_DAYS['due_soon'] . ' days')),
                // Work given today was announced today.
                'letter_assignments.created_at <' => $today,
            ])->get()->getResultArray();

        foreach ($tasks as $task) {
            $this->add(match (true) {
                $task['due_date'] < $today => 'overdue',
                $task['due_date'] <= date('Y-m-d', strtotime('+' . self::REMIND_DAYS['due_now'] . ' days')) => 'due_now',
                default => 'due_soon',
            }, $user, (int) $task['letter_id'], 'incoming-letters/' . $task['letter_id'], $task['due_date']);
        }

        if (! UserModel::isHead($user)) {
            $this->forgetHeadTasks((int) $user['id']);
        } else {
            $late = $this->db->table('letter_assignments')->select('letter_id, MIN(letter_assignments.due_date) AS due_date')
                ->join('letters', 'letters.id = letter_assignments.letter_id')
                ->where(['letters.department_id' => $user['department_id'], 'letter_assignments.status !=' => 'completed', 'letter_assignments.due_date <' => $today])
                ->groupBy('letter_id')->get()->getResultArray();

            foreach ($late as $letter) {
                $this->add('letter_overdue', $user, (int) $letter['letter_id'], 'incoming-letters/' . $letter['letter_id'], $letter['due_date']);
            }
        }
    }

    /**
     * @param array<string, mixed> $user
     */
    private function add(string $type, array $user, int $letterId, string $path, ?string $dueDate = null): void
    {
        model(NotificationModel::class, false)->ignore()->insert([
            'user_id'    => $user['id'], 'department_id' => $user['department_id'], 'letter_id' => $letterId, 'type' => $type,
            'path'       => $path, 'due_date' => $dueDate, 'created_at' => date('Y-m-d H:i:s'),
        ]);
    }
}
