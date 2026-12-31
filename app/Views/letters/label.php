<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<p><a class="back-link" href="<?= site_url("{$letter['direction']}-letters/{$letter['id']}") ?>"><?= icon('chevron-left') ?> <?= lang('App.labels.back') ?></a></p>
<section class="card label-card">
    <h2><?= lang('App.labels.title') ?></h2>
    <p class="caption"><?= lang('App.labels.hint') ?></p>
    <?php // No subject or sender: anyone can read what is on the paper. ?>
    <div class="qr-label">
        <?= $qrCode ?>
        <div>
            <strong><?= esc($letter['registration_no']) ?></strong>
            <p><?= esc($letter['department_code']) ?></p>
            <p><?= lang($letter['direction'] === 'incoming' ? 'App.letters.incoming.partyDate' : 'App.letters.letterDate') ?>: <?= esc(format_date($letter['direction'] === 'incoming' ? $letter['received_date'] : $letter['letter_date'])) ?></p>
            <p><?= lang('App.labels.scan') ?></p>
        </div>
    </div>
    <div class="form-actions"><button class="button button-primary" type="button" data-print><?= lang('App.labels.print') ?></button></div>
</section>
<?= $this->endSection() ?>
