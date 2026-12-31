<?php

namespace App\Controllers;

use App\Enums\Role;
use App\Models\ActingHeadModel;
use App\Models\LetterAssignmentModel;
use App\Models\LetterModel;
use App\Models\LetterRecipientModel;
use DateTimeImmutable;

class Dashboard extends BaseController
{
    public function index(): string
    {
        $user   = service('currentUser')->get();
        $model  = model(LetterModel::class);
        $today  = new DateTimeImmutable('today');
        $months = (int) $today->format('n');
        $totals = $model->statusTotals($user, $today->format('Y-m-01'), $today->format('Y-m-t'));
        $isOfficer = service('currentUser')->is(Role::Officer);
        $tasks     = service('currentUser')->is(Role::Officer, Role::Viewer) ? model(LetterAssignmentModel::class)->openFor((int) $user['id'], 3) : [];
        $acting    = $user['department_id'] === null ? null : model(ActingHeadModel::class)->current((int) $user['department_id']);
        // Someone who acts as head has the whole department to look after.
        $showTasks = ! service('currentUser')->isActing() && ($isOfficer || $tasks !== []);
        $closed    = $totals['completed'] + $totals['archived'];

        return view('dashboard/index', [
            'title'   => lang('App.nav.dashboard'),
            'recent'  => $model->withDepartment()->incomingFor($user)->orderBy('letters.id', 'DESC')->findAll(5),
            'isOfficer' => $isOfficer,
            'acting'    => service('currentUser')->is(Role::DepartmentHead, Role::DepartmentAdmin) ? $acting : null,
            'showTasks' => $showTasks,
            // Officers, and viewers who were given work, see their own tasks; everyone else sees the department's open letters.
            'actions' => $showTasks ? $tasks : $model->needingAction($user, 3),
            'monthly' => [
                'incoming' => $model->monthlyIncoming($user, (int) $today->format('Y'), $months),
                'outgoing' => $model->monthlyOutgoing($user, (int) $today->format('Y'), $months),
            ],
            'status' => [
                'new'         => $totals['new'],
                'in_progress' => array_sum($totals) - $totals['new'] - $closed - $totals['cancelled'],
                'completed'   => $closed,
            ],
            'waiting' => $model->outgoingWaiting($user),
            'toReceive' => service('currentUser')->is(Role::DepartmentAdmin)
                ? model(LetterRecipientModel::class)->countPending((int) $user['department_id'])
                : 0,
            'today' => $today,
        ]);
    }
}
