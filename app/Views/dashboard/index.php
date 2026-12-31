<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="dashboard-grid">
    <div class="column">
        <section class="banner">
            <div>
                <h2>Selamat datang ke eRisalah</h2>
                <p>Rekod surat masuk dan surat keluar, dan pantau surat yang masih memerlukan tindakan.</p>
                <a class="button button-orange" href="<?= site_url('incoming-letters/create') ?>">Daftar surat masuk <?= icon('chevron-right') ?></a>
                <a class="quiet-link" href="<?= site_url('outgoing-letters/create') ?>">Daftar surat keluar</a>
            </div>
            <img src="<?= base_url('assets/img/banner.svg') ?>" alt="" width="240" height="190">
        </section>

        <section class="stats" aria-label="Ringkasan bulan ini">
            <div class="card stat"><?= icon('incoming') ?><p>Surat masuk<strong><?= $monthly['incoming'][11] ?></strong></p></div>
            <div class="card stat"><?= icon('outgoing') ?><p>Surat keluar<strong><?= $monthly['outgoing'][11] ?></strong></p></div>
            <div class="card stat"><?= icon('clock') ?><p>Belum selesai<strong><?= $status['new'] + $status['in_progress'] ?></strong></p></div>
            <div class="card stat"><?= icon('check') ?><p>Selesai<strong><?= $status['completed'] ?></strong></p></div>
        </section>

        <section class="card">
            <h2>Surat masuk dan keluar mengikut bulan</h2>
            <p class="caption">Bilangan surat, 2026 (data contoh)</p>
            <?= $this->include('partials/monthly_chart') ?>
        </section>

        <section class="card">
            <h2>Status surat masuk bulan ini</h2>
            <p class="caption">Disember 2026 (data contoh)</p>
            <?= $this->include('partials/status_chart') ?>
        </section>
    </div>

    <aside class="panel" aria-label="Kalendar dan tindakan">
        <?= $this->include('partials/calendar') ?>
        <h2>Perlu tindakan</h2>
        <ul class="actions">
            <?php foreach ($actions as $s): ?>
                <?php $due = new DateTimeImmutable($s['due_date']); ?>
                <li>
                    <span class="date-box"><strong><?= $due->format('j') ?></strong><?= esc(mb_substr(MONTHS_MS[(int) $due->format('n') - 1], 0, 3)) ?></span>
                    <div>
                        <a href="<?= site_url('incoming-letters/' . $s['id']) ?>"><?= esc($s['subject']) ?></a>
                        <p><?= esc($s['department']) ?></p>
                        <?= status_badge($s['status']) ?>
                    </div>
                </li>
            <?php endforeach ?>
        </ul>
        <a class="button button-primary button-center" href="<?= site_url('incoming-letters') ?>">Semua surat masuk</a>
    </aside>

    <section class="card card-table full-row">
        <div class="card-header">
            <h2>Surat masuk terkini</h2>
            <a href="<?= site_url('incoming-letters') ?>">Lihat semua</a>
        </div>
        <?= view('partials/letter_table', ['letters' => $recent, 'type' => 'incoming']) ?>
    </section>
</div>
<?= $this->endSection() ?>
