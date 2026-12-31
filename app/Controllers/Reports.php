<?php

namespace App\Controllers;

use App\Enums\Role;
use App\Models\AuditLogModel;
use App\Models\DepartmentModel;
use App\Models\LetterModel;
use CodeIgniter\HTTP\ResponseInterface;
use DateTimeImmutable;

/**
 * Everything here counts only letters the user may open.
 */
class Reports extends BaseController
{
    use SendsSpreadsheet;

    private const OVERDUE_SHOWN = 10;

    public function index(): string
    {
        $report = $this->report();

        return view('reports/index', $report + [
            'title'       => lang('App.reports.title'),
            'overdueRows' => array_slice($report['overdue'], 0, self::OVERDUE_SHOWN),
        ]);
    }

    public function export(): ResponseInterface
    {
        $report = $this->report();
        $year   = $report['year'];
        $months = [[lang('App.dashboard.month'), lang('App.letters.incoming.plural'), lang('App.letters.outgoing.plural')]];

        foreach ($report['monthly']['incoming'] as $i => $incoming) {
            $months[] = [month_name($i + 1), $incoming, $report['monthly']['outgoing'][$i]];
        }

        $statuses = [[lang('App.reports.kind'), lang('App.common.status'), lang('App.reports.total')]];

        foreach ($report['statuses'] as $direction => $totals) {
            foreach ($totals as $status => $total) {
                $statuses[] = [lang("App.letters.{$direction}.plural"), status_label($status), $total];
            }
        }

        $overdue = [[
            lang('App.letters.registrationNo'), lang('App.letters.subject'), lang('App.letters.incoming.party'), lang('App.letters.dueDate'),
            lang('App.reports.daysLate'), $report['showOfficers'] ? lang('App.reports.waitingFor') : lang('App.letters.department'),
        ]];

        foreach ($report['overdue'] as $letter) {
            $overdue[] = [
                $letter['registration_no'], $letter['subject'], $letter['sender_name'], new DateTimeImmutable($letter['due_date']),
                $letter['days_late'], $report['showOfficers'] ? $letter['officers'] : $letter['department_code'],
            ];
        }

        model(AuditLogModel::class)->record('report_exported', service('currentUser')->get(), null, null, ['year' => $year]);

        return $this->sendSpreadsheet(lang('App.reports.title') . ' ' . $year, [
            lang('App.reports.byMonth') . " {$year}"  => ['widths' => [18, 16, 16], 'rows' => $months],
            lang('App.reports.byStatus') . " {$year}" => ['widths' => [18, 22, 12], 'rows' => $statuses],
            lang('App.reports.overdue')               => ['widths' => [24, 50, 32, 20, 14, 36], 'rows' => $overdue],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function report(): array
    {
        $current      = service('currentUser');
        $user         = $current->get();
        $today        = new DateTimeImmutable('today');
        $thisYear     = (int) $today->format('Y');
        $departments  = $current->is(Role::SuperAdmin) ? array_column(model(DepartmentModel::class)->orderBy('name')->findAll(), 'name', 'id') : [];
        $department   = isset($departments[$this->queryText('department')]) ? $this->queryText('department') : '';
        $showOfficers = $current->is(Role::DepartmentAdmin, Role::DepartmentHead);
        $years        = range($thisYear, min($thisYear, model(LetterModel::class)->firstYear($user) ?? $thisYear));
        $year         = in_array((int) $this->queryText('year'), $years, true) ? (int) $this->queryText('year') : $thisYear;
        $months       = $year === $thisYear ? (int) $today->format('n') : 12;
        $letters      = static fn (): LetterModel => model(LetterModel::class)->inDepartment($department);

        $overdue = $showOfficers ? $letters()->withLongLists()->withOfficers(true) : $letters();
        $overdue = array_map(static fn (array $letter): array => $letter + [
            'days_late' => (new DateTimeImmutable($letter['due_date']))->diff($today)->days,
        ], $overdue->withDepartment()->incomingFor($user)->overdue()->orderBy('due_date')->orderBy('letters.id')->findAll());

        return [
            'year'         => $year,
            'years'        => $years,
            'department'   => $department,
            'departments'  => $departments,
            'showOfficers' => $showOfficers,
            'monthly'      => [
                'incoming' => $letters()->monthlyIncoming($user, $year, $months),
                'outgoing' => $letters()->monthlyOutgoing($user, $year, $months),
            ],
            'statuses' => [
                'incoming' => $letters()->statusTotals($user, "{$year}-01-01", "{$year}-12-31"),
                'outgoing' => $letters()->outgoingStatusTotals($user, "{$year}-01-01", "{$year}-12-31"),
            ],
            'overdue' => $overdue,
        ];
    }
}
