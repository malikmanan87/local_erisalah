<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<p><a class="back-link" href="<?= site_url($type . '-letters') ?>"><?= icon('chevron-left') ?> Kembali ke senarai</a></p>
<section class="card">
    <div class="card-header">
        <h2><?= esc($letter['subject']) ?></h2>
        <?= status_badge($letter['status']) ?>
    </div>
    <dl class="detail-list">
        <div><dt>No. rujukan</dt><dd><?= esc($letter['reference_no']) ?></dd></div>
        <div><dt>Tarikh</dt><dd><?= esc(format_date_ms($letter['date'])) ?></dd></div>
        <div><dt><?= $type === 'incoming' ? 'Pengirim' : 'Penerima' ?></dt><dd><?= esc($letter['correspondent']) ?></dd></div>
        <div><dt>Bahagian</dt><dd><?= esc($letter['department']) ?></dd></div>
        <div><dt>Kategori</dt><dd><?= esc($letter['category']) ?></dd></div>
        <?php if ($type === 'incoming'): ?>
            <div><dt>Tarikh akhir tindakan</dt><dd><?= esc(format_date_ms($letter['due_date'])) ?></dd></div>
        <?php endif ?>
    </dl>
</section>
<?= $this->endSection() ?>
