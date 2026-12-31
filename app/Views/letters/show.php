<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?= $this->include('partials/template_notice') ?>
<p><a class="back-link" href="<?= site_url($type . '-letters') ?>"><?= icon('chevron-left') ?> <?= lang('App.common.back') ?></a></p>
<section class="card">
    <div class="card-header">
        <h2><?= esc($letter['subject']) ?></h2>
        <?= status_badge($letter['status']) ?>
    </div>
    <dl class="detail-list">
        <div><dt><?= lang('App.letters.referenceNo') ?></dt><dd><?= esc($letter['reference_no']) ?></dd></div>
        <div><dt><?= lang('App.letters.date') ?></dt><dd><?= esc(format_date($letter['date'])) ?></dd></div>
        <div><dt><?= lang("App.letters.{$type}.party") ?></dt><dd><?= esc($letter['correspondent']) ?></dd></div>
        <div><dt><?= lang('App.letters.department') ?></dt><dd><?= esc($letter['department']) ?></dd></div>
        <div><dt><?= lang('App.letters.category') ?></dt><dd><?= lang('App.categories.' . $letter['category']) ?></dd></div>
        <?php if ($type === 'incoming'): ?>
            <div><dt><?= lang('App.letters.dueDate') ?></dt><dd><?= esc(format_date($letter['due_date'])) ?></dd></div>
        <?php endif ?>
    </dl>
</section>
<?= $this->endSection() ?>
