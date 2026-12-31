<?php

namespace App\Controllers;

use App\Enums\Role;
use App\Models\UserModel;

/**
 * The form with people, an instruction and a due date, used by the head and by officers.
 */
trait ReadsAssignment
{
    /**
     * @param list<Role>  $roles   Who may be chosen
     * @param string|null $lastDay Latest due date, or null for no limit
     *
     * @return array{array<int, string>, string, string, array<string, string>} Names by user id, instruction, due date and errors
     */
    private function assignment(array $roles, ?string $lastDay = null): array
    {
        $instruction = $this->postText('instruction');
        $dueDate     = $this->postText('due_date');
        $people      = $this->chosenPeople($roles);
        $errors      = [];

        if ($people === []) {
            $errors['officers'] = lang(count($roles) > 1 ? 'App.letters.choosePerson' : 'App.letters.chooseOfficer');
        }

        if ($instruction === '' || mb_strlen($instruction) > 2000) {
            $errors['instruction'] = lang('App.letters.instructionLength');
        }

        if (preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/', $dueDate, $d) !== 1 || ! checkdate((int) $d[2], (int) $d[3], (int) $d[1]) || $dueDate < date('Y-m-d')) {
            $errors['due_date'] = lang('App.letters.dueDateInvalid');
        } elseif ($lastDay !== null && $dueDate > $lastDay) {
            $errors['due_date'] = lang('App.letters.dueDateTooLate');
        }

        return [$people, $instruction, $dueDate, $errors];
    }

    /**
     * Ignores nothing silently: one unknown person makes the whole selection invalid.
     *
     * @param list<Role> $roles
     *
     * @return array<int, string> Names by user id
     */
    private function chosenPeople(array $roles): array
    {
        $ids = $this->request->getPost('officers');
        $ids = is_array($ids) ? array_values(array_unique(array_filter($ids, 'is_string'))) : [];

        $people = array_intersect_key(
            array_column(model(UserModel::class)->activeStaff((int) service('currentUser')->get()['department_id'], $roles), 'name', 'id'),
            array_flip($ids),
        );

        return count($people) === count($ids) ? $people : [];
    }
}
