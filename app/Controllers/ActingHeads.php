<?php

namespace App\Controllers;

use App\Enums\Role;
use App\Models\ActingHeadModel;
use App\Models\DepartmentModel;
use App\Models\UserModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use DateTimeImmutable;

/**
 * A head appoints an officer for the days they are away. A super admin can do it for any department.
 */
class ActingHeads extends BaseController
{
    private const MAX_DAYS = 366;

    public function index(): string
    {
        $department = $this->departmentOrFail($this->queryText('department'));

        return view('acting_heads/index', [
            'title'        => lang('App.acting.title'),
            'department'   => $department,
            'officers'     => model(UserModel::class)->activeStaff((int) $department['id'], [Role::Officer]),
            'appointments' => model(ActingHeadModel::class)->forDepartment((int) $department['id']),
            'lastDay'      => date('Y-m-d', strtotime('+' . self::MAX_DAYS . ' days')),
            'isSuperAdmin' => service('currentUser')->is(Role::SuperAdmin),
        ]);
    }

    public function store(): RedirectResponse
    {
        $department = $this->departmentOrFail($this->postText('department'));
        $officers   = array_column(model(UserModel::class)->activeStaff((int) $department['id'], [Role::Officer]), 'name', 'id');
        $officerId  = (int) $this->postText('officer');
        $from       = $this->postText('starts_on');
        $to         = $this->postText('ends_on');
        $errors     = [];

        if (! isset($officers[$officerId])) {
            $errors['officer'] = lang('App.acting.chooseOfficer');
        }

        if (! $this->isDate($from) || ! $this->isDate($to) || $from < date('Y-m-d') || $to < $from || $to > date('Y-m-d', strtotime('+' . self::MAX_DAYS . ' days'))) {
            $errors['starts_on'] = lang('App.acting.datesInvalid');
        }

        if ($errors === [] && ! model(ActingHeadModel::class)->appoint((int) $department['id'], $officerId, $from, $to, service('currentUser')->get())) {
            $errors['starts_on'] = lang('App.acting.overlap');
        }

        return $errors === []
            ? $this->toList($department)->with('message', lang('App.acting.appointed', [$officers[$officerId]]))
            : $this->toList($department)->withInput()->with('errors', $errors);
    }

    public function stop(string $id): RedirectResponse
    {
        $department  = $this->departmentOrFail($this->postText('department'));
        $appointment = array_column(model(ActingHeadModel::class)->forDepartment((int) $department['id']), null, 'id')[(int) $id] ?? throw PageNotFoundException::forPageNotFound();

        if ($appointment['state'] !== 'ended') {
            model(ActingHeadModel::class)->stop($appointment, service('currentUser')->get());
        }

        return $this->toList($department)->with('message', lang('App.acting.stopped', [$appointment['name']]));
    }

    /**
     * An acting head has the powers of the head, except the one to pass them on.
     *
     * @param string $chosen Only a super admin chooses
     *
     * @return array<string, mixed>
     */
    private function departmentOrFail(string $chosen): array
    {
        $user = service('currentUser')->get();
        $id   = match ($user['role']) {
            Role::SuperAdmin->value     => (int) $chosen,
            Role::DepartmentHead->value => (int) $user['department_id'],
            default                     => 0,
        };

        return model(DepartmentModel::class)->where('id', $id)->first() ?? throw PageNotFoundException::forPageNotFound();
    }

    /**
     * @param array<string, mixed> $department
     */
    private function toList(array $department): RedirectResponse
    {
        return redirect()->to(site_url('acting-heads' . (service('currentUser')->is(Role::SuperAdmin) ? '?department=' . $department['id'] : '')));
    }

    private function isDate(string $text): bool
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $text);

        return $date !== false && $date->format('Y-m-d') === $text;
    }
}
