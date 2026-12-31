<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="dashboard-grid">
    <div class="column">
        <section class="banner">
            <div>
                <h2>Welcome to eRisalah</h2>
                <p>Record incoming and outgoing letters, and keep track of those that still need action.</p>
                <a class="button button-orange" href="<?= site_url('incoming-letters/create') ?>">Register incoming letter <?= icon('chevron-right') ?></a>
                <a class="quiet-link" href="<?= site_url('outgoing-letters/create') ?>">Register outgoing letter</a>
            </div>
            <img src="<?= base_url('assets/img/banner.svg') ?>" alt="" width="240" height="190">
        </section>

        <section class="stats" aria-label="This month at a glance">
            <div class="card stat"><?= icon('incoming') ?><p>Incoming letters<strong><?= $monthly['incoming'][11] ?></strong></p></div>
            <div class="card stat"><?= icon('outgoing') ?><p>Outgoing letters<strong><?= $monthly['outgoing'][11] ?></strong></p></div>
            <div class="card stat"><?= icon('clock') ?><p>Open<strong><?= $status['new'] + $status['in_progress'] ?></strong></p></div>
            <div class="card stat"><?= icon('check') ?><p>Completed<strong><?= $status['completed'] ?></strong></p></div>
        </section>

        <section class="card">
            <h2>Incoming and outgoing letters by month</h2>
            <p class="caption">Number of letters, 2026 (sample data)</p>
            <?= $this->include('partials/monthly_chart') ?>
        </section>

        <section class="card">
            <h2>Status of this month's incoming letters</h2>
            <p class="caption">December 2026 (sample data)</p>
            <?= $this->include('partials/status_chart') ?>
        </section>
    </div>

    <aside class="panel" aria-label="Calendar and actions">
        <?= $this->include('partials/calendar') ?>
        <h2>Needs action</h2>
        <ul class="actions">
            <?php foreach ($actions as $s): ?>
                <?php $due = new DateTimeImmutable($s['due_date']); ?>
                <li>
                    <span class="date-box"><strong><?= $due->format('j') ?></strong><?= esc(mb_substr(MONTHS[(int) $due->format('n') - 1], 0, 3)) ?></span>
                    <div>
                        <a href="<?= site_url('incoming-letters/' . $s['id']) ?>"><?= esc($s['subject']) ?></a>
                        <p><?= esc($s['department']) ?></p>
                        <?= status_badge($s['status']) ?>
                    </div>
                </li>
            <?php endforeach ?>
        </ul>
        <a class="button button-primary button-center" href="<?= site_url('incoming-letters') ?>">All incoming letters</a>
    </aside>

    <section class="card card-table full-row">
        <div class="card-header">
            <h2>Latest incoming letters</h2>
            <a href="<?= site_url('incoming-letters') ?>">View all</a>
        </div>
        <?= view('partials/letter_table', ['letters' => $recent, 'type' => 'incoming']) ?>
    </section>
</div>
<?= $this->endSection() ?>
