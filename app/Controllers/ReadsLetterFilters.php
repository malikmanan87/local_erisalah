<?php

namespace App\Controllers;

use App\Enums\Role;
use App\Models\DepartmentModel;
use App\Models\LetterModel;
use App\Models\UserModel;
use DateTimeImmutable;

/**
 * The lists of letters and their Excel files use the same filters.
 */
trait ReadsLetterFilters
{
    /**
     * Values that are not valid are left out, as if they had not been chosen.
     *
     * @return array{direction: string, values: array<string, string>, people: array<int, string>, departments: array<int, string>}
     */
    private function letterFilters(string $direction): array
    {
        $current     = service('currentUser');
        $incoming    = $direction === 'incoming';
        $people      = [];
        $departments = [];

        // Only they see who handles every letter; the others can ask for their own.
        if ($current->is(Role::DepartmentAdmin, Role::DepartmentHead)) {
            $people = model(UserModel::class)->staffNames(
                (int) $current->get()['department_id'],
                $incoming ? [Role::Officer, Role::Viewer] : [Role::DepartmentAdmin, Role::Officer],
            );
        } elseif ($current->is(Role::SuperAdmin)) {
            $departments = array_column(model(DepartmentModel::class)->orderBy('name')->findAll(), 'name', 'id');
        }

        $choices = [
            'status'     => $incoming ? LetterModel::INCOMING_STATUSES : LetterModel::OUTGOING_STATUSES,
            'category'   => LetterModel::CATEGORIES,
            'priority'   => LetterModel::PRIORITIES,
            'person'     => array_map(strval(...), array_keys($people)),
            'department' => array_map(strval(...), array_keys($departments)),
            'overdue'    => $incoming ? ['1'] : [],
            'mine'       => $current->is(...($incoming ? [Role::Officer, Role::Viewer] : [Role::Officer])) ? ['1'] : [],
        ];
        $values = ['q' => $this->queryText('q')];

        foreach (['from', 'to'] as $name) {
            $date          = DateTimeImmutable::createFromFormat('!Y-m-d', $this->queryText($name));
            $values[$name] = $date !== false && $date->format('Y-m-d') === $this->queryText($name) ? $this->queryText($name) : '';
        }

        foreach ($choices as $name => $allowed) {
            $values[$name] = in_array($this->queryText($name), $allowed, true) ? $this->queryText($name) : '';
        }

        return ['direction' => $direction, 'values' => $values, 'people' => $people, 'departments' => $departments];
    }

    /**
     * @param array<string, string> $values From letterFilters()
     */
    private function filteredLetters(LetterModel $model, string $direction, array $values): LetterModel
    {
        $user = service('currentUser')->get();

        if ($values['mine'] === '1') {
            $values['person'] = (string) $user['id'];
        }

        return $direction === 'incoming'
            ? $model->withDepartment()->incomingFor($user)->filterIncoming($values)
            : $model->withRecipients()->outgoingFor($user)->filterOutgoing($values);
    }
}
