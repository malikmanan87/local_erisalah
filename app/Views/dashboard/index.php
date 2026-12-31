<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?= $this->include('partials/template_notice') ?>
<div class="dashboard-grid">
    <div class="column">
        <section class="banner">
            <div>
                <h2><?= lang('App.dashboard.welcome') ?></h2>
                <p><?= lang('App.dashboard.intro') ?></p>
                <a class="button button-orange" href="<?= site_url('incoming-letters/create') ?>"><?= lang('App.letters.incoming.register') ?> <?= icon('chevron-right') ?></a>
                <a class="quiet-link" href="<?= site_url('outgoing-letters/create') ?>"><?= lang('App.letters.outgoing.register') ?></a>
            </div>
            <img src="<?= base_url('assets/img/banner.svg') ?>" alt="" width="240" height="190">
        </section>

        <section class="stats" aria-label="<?= esc(lang('App.dashboard.summary'), 'attr') ?>">
            <div class="card stat"><?= icon('incoming') ?><p><?= lang('App.dashboard.incoming') ?><strong><?= $monthly['incoming'][11] ?></strong></p></div>
            <div class="card stat"><?= icon('outgoing') ?><p><?= lang('App.dashboard.outgoing') ?><strong><?= $monthly['outgoing'][11] ?></strong></p></div>
            <div class="card stat"><?= icon('clock') ?><p><?= lang('App.dashboard.open') ?><strong><?= $status['new'] + $status['in_progress'] ?></strong></p></div>
            <div class="card stat"><?= icon('check') ?><p><?= lang('App.statuses.completed') ?><strong><?= $status['completed'] ?></strong></p></div>
        </section>

        <section class="card">
            <h2><?= lang('App.dashboard.byMonth') ?></h2>
            <p class="caption"><?= lang('App.dashboard.byMonthCaption') ?></p>
            <?= $this->include('partials/monthly_chart') ?>
        </section>

        <section class="card">
            <h2><?= lang('App.dashboard.byStatus') ?></h2>
            <p class="caption"><?= lang('App.dashboard.byStatusCaption') ?></p>
            <?= $this->include('partials/status_chart') ?>
        </section>
    </div>

    <aside class="panel" aria-label="<?= esc(lang('App.dashboard.panel'), 'attr') ?>">
        <?= $this->include('partials/calendar') ?>
        <h2><?= lang('App.dashboard.needsAction') ?></h2>
        <ul class="actions">
            <?php foreach ($actions as $s): ?>
                <?php $due = new DateTimeImmutable($s['due_date']); ?>
                <li>
                    <span class="date-box"><strong><?= $due->format('j') ?></strong><?= esc(mb_substr(month_name((int) $due->format('n')), 0, 3)) ?></span>
                    <div>
                        <a href="<?= site_url('incoming-letters/' . $s['id']) ?>"><?= esc($s['subject']) ?></a>
                        <p><?= esc($s['department']) ?></p>
                        <?= status_badge($s['status']) ?>
                    </div>
                </li>
            <?php endforeach ?>
        </ul>
        <a class="button button-primary button-center" href="<?= site_url('incoming-letters') ?>"><?= lang('App.dashboard.allIncoming') ?></a>
    </aside>

    <section class="card card-table full-row">
        <div class="card-header">
            <h2><?= lang('App.dashboard.latest') ?></h2>
            <a href="<?= site_url('incoming-letters') ?>"><?= lang('App.dashboard.viewAll') ?></a>
        </div>
        <?= view('partials/letter_table', ['letters' => $recent, 'type' => 'incoming']) ?>
    </section>
</div>
<?= $this->endSection() ?>
