<?php
$scope = $department === '' ? [] : ['department' => $department];
$dates = $scope + ['from' => "{$year}-01-01", 'to' => "{$year}-12-31"];
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<form class="card filters report-filters" method="get" action="<?= site_url('reports') ?>">
    <?php if ($departments !== []): ?>
        <label><?= lang('App.letters.department') ?>
            <select name="department">
                <option value=""><?= lang('App.reports.allDepartments') ?></option>
                <?php foreach ($departments as $id => $name): ?>
                    <option value="<?= $id ?>" <?= (string) $id === $department ? 'selected' : '' ?>><?= esc($name) ?></option>
                <?php endforeach ?>
            </select>
        </label>
    <?php endif ?>
    <label><?= lang('App.reports.year') ?>
        <select name="year">
            <?php foreach ($years as $option): ?><option value="<?= $option ?>" <?= $option === $year ? 'selected' : '' ?>><?= $option ?></option><?php endforeach ?>
        </select>
    </label>
    <button class="button button-primary" type="submit"><?= lang('App.reports.show') ?></button>
    <a class="button button-light" href="<?= esc(site_url('reports/export?' . http_build_query($scope + ['year' => $year])), 'attr') ?>"><?= icon('download') ?> <?= lang('App.export.button') ?></a>
    <p class="caption"><?= lang('App.reports.scope') ?></p>
</form>

<div class="column">
    <div class="split split-70">
    <section class="card">
        <h2><?= lang('App.dashboard.byMonth') ?></h2>
        <p class="caption"><?= lang('App.reports.byMonthCaption', [$year]) ?></p>
        <?= $this->include('partials/monthly_chart') ?>
    </section>
    <section class="stats" aria-label="<?= esc(lang('App.reports.summary'), 'attr') ?>">
        <div class="card stat"><?= icon('incoming') ?><p><?= lang('App.reports.received', [$year]) ?><strong><?= array_sum($monthly['incoming']) ?></strong></p></div>
        <div class="card stat"><?= icon('outgoing') ?><p><?= lang('App.reports.sent', [$year]) ?><strong><?= array_sum($monthly['outgoing']) ?></strong></p></div>
        <div class="card stat"><?= icon('clock') ?><p><?= lang('App.reports.overdueNow') ?><strong><?= count($overdue) ?></strong></p></div>
    </section>
    </div>

    <section class="card card-table">
        <div class="card-header">
            <h2><?= lang('App.reports.overdue') ?></h2>
            <?php if (count($overdue) > count($overdueRows)): ?>
                <a href="<?= esc(site_url('incoming-letters?' . http_build_query($scope + ['overdue' => 1])), 'attr') ?>"><?= lang('App.reports.allOverdue', [count($overdue)]) ?></a>
            <?php endif ?>
        </div>
        <?php if ($overdue === []): ?>
            <p class="empty"><?= lang('App.reports.noneOverdue') ?></p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table letter-table">
                    <thead><tr>
                        <th><?= lang('App.letters.registrationNo') ?></th><th><?= lang('App.letters.subject') ?></th><th><?= lang('App.letters.dueDate') ?></th>
                        <th class="number"><?= lang('App.reports.daysLate') ?></th><th><?= lang($showOfficers ? 'App.reports.waitingFor' : 'App.letters.department') ?></th>
                    </tr></thead>
                    <tbody>
                        <?php foreach ($overdueRows as $letter): ?>
                            <tr>
                                <td><a href="<?= site_url('incoming-letters/' . $letter['id']) ?>"><?= esc($letter['registration_no']) ?></a></td>
                                <td class="wide"><?= esc($letter['subject']) ?></td>
                                <td><?= esc(format_date($letter['due_date'])) ?></td>
                                <td class="number"><?= $letter['days_late'] ?></td>
                                <td><?= esc($showOfficers ? $letter['officers'] : $letter['department_code']) ?></td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        <?php endif ?>
    </section>

    <div class="report-tables">
        <?php foreach ($statuses as $direction => $totals): ?>
            <section class="card card-table">
                <div class="card-header"><h2><?= lang("App.letters.{$direction}.plural") ?></h2></div>
                <p class="caption"><?= lang("App.reports.{$direction}Caption", [$year]) ?></p>
                <div class="table-wrap">
                    <table class="table table-compact">
                        <thead><tr><th><?= lang('App.common.status') ?></th><th class="number"><?= lang('App.reports.total') ?></th></tr></thead>
                        <tbody>
                            <?php foreach ($totals as $status => $total): ?>
                                <tr>
                                    <td><?= status_badge($status) ?></td>
                                    <td class="number"><?php if ($total === 0): ?>0<?php else: ?><a href="<?= esc(site_url("{$direction}-letters?" . http_build_query(['status' => $status] + $dates)), 'attr') ?>"><?= $total ?></a><?php endif ?></td>
                                </tr>
                            <?php endforeach ?>
                        </tbody>
                        <tfoot><tr><th scope="row"><?= lang('App.reports.total') ?></th><td class="number"><strong><?= array_sum($totals) ?></strong></td></tr></tfoot>
                    </table>
                </div>
            </section>
        <?php endforeach ?>
    </div>
</div>
<?= $this->endSection() ?>
