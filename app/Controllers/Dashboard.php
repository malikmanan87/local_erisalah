<?php

namespace App\Controllers;

use App\Models\LetterModel;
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
        $closed = $totals['completed'] + $totals['archived'];

        return view('dashboard/index', [
            'title'   => lang('App.nav.dashboard'),
            'recent'  => $model->withDepartment()->incomingFor($user)->orderBy('letters.id', 'DESC')->findAll(5),
            'actions' => $model->needingAction($user, 3),
            'monthly' => [
                'incoming' => $model->monthlyIncoming($user, (int) $today->format('Y'), $months),
                // Outgoing letters are not recorded yet.
                'outgoing' => array_fill(0, $months, 0),
            ],
            'status' => [
                'new'         => $totals['new'],
                'in_progress' => array_sum($totals) - $totals['new'] - $closed - $totals['cancelled'],
                'completed'   => $closed,
            ],
            'today' => $today,
        ]);
    }
}
