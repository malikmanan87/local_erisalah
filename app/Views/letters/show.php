<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<p><a class="back-link" href="<?= site_url($type . '-letters') ?>"><?= icon('chevron-left') ?> Back to list</a></p>
<section class="card">
    <div class="card-header">
        <h2><?= esc($letter['subject']) ?></h2>
        <?= status_badge($letter['status']) ?>
    </div>
    <dl class="detail-list">
        <div><dt>Reference no.</dt><dd><?= esc($letter['reference_no']) ?></dd></div>
        <div><dt>Date</dt><dd><?= esc(format_date($letter['date'])) ?></dd></div>
        <div><dt><?= $type === 'incoming' ? 'Sender' : 'Recipient' ?></dt><dd><?= esc($letter['correspondent']) ?></dd></div>
        <div><dt>Department</dt><dd><?= esc($letter['department']) ?></dd></div>
        <div><dt>Category</dt><dd><?= esc($letter['category']) ?></dd></div>
        <?php if ($type === 'incoming'): ?>
            <div><dt>Action due date</dt><dd><?= esc(format_date($letter['due_date'])) ?></dd></div>
        <?php endif ?>
    </dl>
</section>
<?= $this->endSection() ?>
