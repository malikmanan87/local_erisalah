<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<p><a class="back-link" href="<?= site_url('incoming-letters') ?>"><?= icon('chevron-left') ?> <?= lang('App.common.back') ?></a></p>
<section class="card">
    <div class="card-header">
        <h2><?= esc($letter['subject']) ?></h2>
        <div class="badges"><?= status_badge($letter['status']) ?><?= priority_badge($letter['priority']) ?><?= $letter['confidentiality'] === 'confidential' ? view('incoming_letters/confidential_badge') : '' ?></div>
    </div>
    <dl class="detail-list">
        <div><dt><?= lang('App.letters.registrationNo') ?></dt><dd><?= esc($letter['registration_no']) ?></dd></div>
        <div><dt><?= lang('App.letters.referenceNo') ?></dt><dd><?= esc($letter['reference_no']) ?></dd></div>
        <div><dt><?= lang('App.letters.incoming.party') ?></dt><dd><?= esc($letter['sender_name']) ?></dd></div>
        <div><dt><?= lang('App.letters.letterDate') ?></dt><dd><?= esc(format_date($letter['letter_date'])) ?></dd></div>
        <div><dt><?= lang('App.letters.incoming.partyDate') ?></dt><dd><?= esc(format_date($letter['received_date'])) ?></dd></div>
        <div><dt><?= lang('App.letters.category') ?></dt><dd><?= lang('App.categories.' . $letter['category']) ?></dd></div>
        <div><dt><?= lang('App.letters.priority') ?></dt><dd><?= lang('App.priorities.' . $letter['priority']) ?></dd></div>
        <div><dt><?= lang('App.letters.confidentiality') ?></dt><dd><?= lang('App.confidentialities.' . $letter['confidentiality']) ?></dd></div>
        <div><dt><?= lang('App.letters.department') ?></dt><dd><?= esc($letter['department_code']) ?></dd></div>
        <div><dt><?= lang('App.letters.registeredBy') ?></dt><dd><?= esc($letter['created_by_name']) ?>, <?= esc(format_date($letter['created_at'])) ?></dd></div>
    </dl>
</section>

<section class="card attachments">
    <h2><?= lang('App.letters.attachment') ?></h2>
    <ul>
        <?php foreach ($attachments as $attachment): ?>
            <li><a href="<?= site_url("incoming-letters/{$letter['id']}/attachments/{$attachment['id']}") ?>" target="_blank" rel="noopener"><?= esc($attachment['original_name']) ?></a> <small><?= $attachment['size'] < 1048576 ? ceil($attachment['size'] / 1024) . ' KB' : number_format($attachment['size'] / 1048576, 1) . ' MB' ?></small></li>
        <?php endforeach ?>
    </ul>
</section>
<?= $this->endSection() ?>
