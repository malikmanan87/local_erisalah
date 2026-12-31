<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php if ($acting !== null): ?>
    <p class="notice"><?= esc(service('currentUser')->isActing() ? lang('App.acting.youAct', [format_date($acting['ends_on'])]) : lang('App.acting.someoneActs', [$acting['name'], format_date($acting['ends_on'])])) ?></p>
<?php endif ?>
<div class="dashboard-grid">
    <div class="column">
        <section class="banner">
            <div>
                <h2><?= lang('App.dashboard.welcome') ?></h2>
                <p><?= lang('App.dashboard.intro') ?></p>
                <?php if (service('currentUser')->is(\App\Enums\Role::DepartmentAdmin)): ?>
                    <a class="button button-orange" href="<?= site_url('incoming-letters/create') ?>"><?= lang('App.letters.incoming.register') ?> <?= icon('chevron-right') ?></a>
                <?php else: ?>
                    <a class="button button-orange" href="<?= site_url('incoming-letters') ?>"><?= lang('App.dashboard.allIncoming') ?> <?= icon('chevron-right') ?></a>
                <?php endif ?>
            </div>
            <img src="<?= base_url('assets/img/banner.svg') ?>" alt="" width="240" height="190">
        </section>

        <section class="stats" aria-label="<?= esc(lang('App.dashboard.summary'), 'attr') ?>">
            <div class="card stat"><?= icon('incoming') ?><p><?= lang('App.dashboard.incoming') ?><strong><?= array_sum($status) ?></strong></p></div>
            <div class="card stat"><?= icon('outgoing') ?><p><?= lang('App.dashboard.outgoing') ?><strong><?= end($monthly['outgoing']) ?></strong></p></div>
            <div class="card stat"><?= icon('clock') ?><p><?= lang('App.dashboard.open') ?><strong><?= $status['new'] + $status['in_progress'] ?></strong></p></div>
            <div class="card stat"><?= icon('check') ?><p><?= lang('App.statuses.completed') ?><strong><?= $status['completed'] ?></strong></p></div>
        </section>
    </div>

    <aside class="panel" aria-label="<?= esc(lang('App.dashboard.panel'), 'attr') ?>">
        <?= $this->include('partials/calendar') ?>
    </aside>

    <section class="card full-row">
        <div class="card-header">
            <div>
                <h2><?= lang($showTasks ? 'App.letters.myTasks' : 'App.dashboard.needsAction') ?></h2>
                <p class="caption"><?= lang($actions === [] ? 'App.dashboard.nothingToDo' : ($showTasks ? 'App.dashboard.byDueDate' : 'App.dashboard.byReceivedDate')) ?></p>
            </div>
            <a href="<?= site_url('incoming-letters' . ($showTasks ? '?mine=1' : '')) ?>"><?= lang($showTasks ? 'App.letters.allMyTasks' : 'App.dashboard.allIncoming') ?></a>
        </div>
        <?php if ($actions !== []): ?>
        <ul class="actions">
            <?php foreach ($actions as $s): ?>
                <?php $received = new DateTimeImmutable($s[$showTasks ? 'due_date' : 'received_date']); ?>
                <li>
                    <span class="date-box"><strong><?= $received->format('j') ?></strong><?= esc(mb_substr(month_name((int) $received->format('n')), 0, 3)) ?></span>
                    <div>
                        <a href="<?= site_url('incoming-letters/' . $s['id']) ?>"><?= esc($s['subject']) ?></a>
                        <p><?= esc($s['sender_name']) ?></p>
                        <div class="badges"><?= status_badge($s['status']) ?><?= priority_badge($s['priority']) ?><?= overdue_badge($s['due_date']) ?></div>
                    </div>
                </li>
            <?php endforeach ?>
        </ul>
        <?php endif ?>
        <?php if ($toReceive > 0 || $waiting !== []): ?>
            <div class="waiting">
        <?php if ($toReceive > 0): ?>
                <p><strong><?= lang('App.letters.deliveries') ?>:</strong> <a href="<?= site_url('incoming-letters/deliveries') ?>"><?= esc(lang('App.dashboard.toReceive', [$toReceive])) ?></a></p>
        <?php endif ?>
        <?php if ($waiting !== []): ?>
                <?php foreach ($waiting as $waitingStatus => $count): ?>
                    <p><strong><?= lang('App.letters.outgoing.plural') ?>:</strong> <a href="<?= site_url('outgoing-letters?status=' . $waitingStatus . ($isOfficer && $waitingStatus !== 'pending_approval' ? '&mine=1' : '')) ?>"><?= esc(lang('App.dashboard.waiting.' . $waitingStatus, [$count])) ?></a></p>
                <?php endforeach ?>
        <?php endif ?>
            </div>
        <?php endif ?>
    </section>

    <div class="split full-row">
        <section class="card">
            <h2><?= lang('App.dashboard.byMonth') ?></h2>
            <p class="caption"><?= lang('App.dashboard.byMonthCaption', [$today->format('Y')]) ?></p>
            <?= $this->include('partials/monthly_chart') ?>
        </section>

        <section class="card">
            <h2><?= lang('App.dashboard.byStatus') ?></h2>
            <p class="caption"><?= esc(month_name((int) $today->format('n'))) ?> <?= $today->format('Y') ?></p>
            <?php if (array_sum($status) === 0): ?>
                <p class="no-data"><?= lang('App.dashboard.noneThisMonth') ?></p>
            <?php else: ?>
                <?= $this->include('partials/status_chart') ?>
            <?php endif ?>
        </section>
    </div>
    <section class="card card-table full-row">
        <div class="card-header">
            <h2><?= lang('App.dashboard.latest') ?></h2>
            <a href="<?= site_url('incoming-letters') ?>"><?= lang('App.dashboard.viewAll') ?></a>
        </div>
        <?php if ($recent === []): ?>
            <p class="empty"><?= lang('App.letters.incoming.empty') ?></p>
        <?php else: ?>
            <?= view('incoming_letters/table', ['letters' => $recent]) ?>
        <?php endif ?>
    </section>
</div>
<?= $this->endSection() ?>
