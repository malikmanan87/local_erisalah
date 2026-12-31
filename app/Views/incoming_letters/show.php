<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<p><a class="back-link" href="<?= site_url('incoming-letters') ?>"><?= icon('chevron-left') ?> <?= lang('App.common.back') ?></a></p>
<?php if ($letter['status'] === 'cancelled'): ?>
    <section class="alert">
        <p><strong><?= lang('App.letters.cancelReason') ?>:</strong> <?= esc($letter['cancel_reason']) ?></p>
        <?php if ($replacedBy !== null): ?>
            <p><a href="<?= site_url('incoming-letters/' . $replacedBy['id']) ?>"><?= lang('App.letters.replacedBy') ?></a></p>
        <?php endif ?>
    </section>
<?php elseif ($letter['status'] === 'returned' && $history !== []): ?>
    <section class="alert">
        <?php foreach ($history as $entry): ?>
            <?php if ($entry['action'] === 'returned'): ?>
                <p><strong><?= esc(lang('App.letters.returnedBy', [$entry['user_name']])) ?>:</strong> <?= nl2br(esc($entry['note'])) ?></p>
                <?php break ?>
            <?php endif ?>
        <?php endforeach ?>
    </section>
<?php endif ?>
<div class="split split-65">
<section class="card">
    <div class="card-header">
        <h2><?= esc($letter['subject']) ?></h2>
        <div class="badges"><?php if ($letter['edited_in_review']): ?><span class="badge badge-red"><?= lang('App.letters.editedInReview') ?></span><?php endif ?><?= status_badge($letter['status']) ?><?= priority_badge($letter['priority']) ?><?= overdue_badge($letter['due_date']) ?><?= $letter['confidentiality'] === 'confidential' ? view('letters/confidential_badge') : '' ?></div>
    </div>
    <dl class="detail-list">
        <div><dt><?= lang('App.letters.registrationNo') ?></dt><dd><?= esc($letter['registration_no']) ?><?php if (\App\Models\LetterModel::hasLabel($letter)): ?> <a class="sub" href="<?= site_url('incoming-letters/' . $letter['id'] . '/label') ?>"><?= lang('App.labels.print') ?></a><?php endif ?></dd></div>
        <div><dt><?= lang('App.letters.referenceNo') ?></dt><dd><?= esc($letter['reference_no']) ?></dd></div>
        <div><dt><?= lang('App.letters.incoming.party') ?></dt><dd><?= esc($letter['sender_name']) ?></dd></div>
        <div><dt><?= lang('App.letters.letterDate') ?></dt><dd><?= esc(format_date($letter['letter_date'])) ?></dd></div>
        <div><dt><?= lang('App.letters.incoming.partyDate') ?></dt><dd><?= esc(format_date($letter['received_date'])) ?></dd></div>
        <div><dt><?= lang('App.letters.category') ?></dt><dd><?= lang('App.categories.' . $letter['category']) ?></dd></div>
        <div><dt><?= lang('App.letters.priority') ?></dt><dd><?= lang('App.priorities.' . $letter['priority']) ?></dd></div>
        <div><dt><?= lang('App.letters.confidentiality') ?></dt><dd><?= lang('App.confidentialities.' . $letter['confidentiality']) ?></dd></div>
        <div><dt><?= lang('App.letters.department') ?></dt><dd><?= esc($letter['department_code']) ?></dd></div>
        <div><dt><?= lang('App.letters.registeredBy') ?></dt><dd><?= esc($letter['created_by_name']) ?>, <?= esc(format_date($letter['created_at'])) ?></dd></div>
        <?php if ($source !== null): ?>
            <div><dt><?= lang('App.letters.cameFrom') ?></dt><dd><?= esc($source['department_name']) ?>, <?= esc($source['registration_no']) ?></dd></div>
        <?php endif ?>
        <?php if ($replaces !== null): ?>
            <div><dt><?= lang('App.letters.numberReused') ?></dt><dd><a href="<?= site_url('incoming-letters/' . $replaces['id']) ?>"><?= lang('App.letters.cancelledLetter') ?></a></dd></div>
        <?php endif ?>
    </dl>
    <?php if ($canReply): ?>
        <div class="form-actions"><a class="button button-primary" href="<?= site_url('outgoing-letters/create?reply_to=' . $letter['id']) ?>"><?= lang('App.letters.reply') ?></a></div>
    <?php endif ?>
    <?= $this->include('incoming_letters/admin_actions') ?>
    <?php if ($canRenumber): ?><?= $this->include('letters/number_form') ?><?php endif ?>
</section>
<?= $this->include('letters/attachments') ?>
</div>
<?= $this->include('incoming_letters/review') ?>
<?php $hasForms = $canReport || $canRemark || $canDelegate; ?>
<?php if ($assignments !== [] && ($hasForms || $history !== [])): ?>
    <div class="split follow-up">
        <div class="column">
            <?= $this->include('incoming_letters/assignments') ?>
            <?php // Officers and viewers do not see the history, so their forms take its place. ?>
            <?php if ($hasForms && $history === []): ?></div><div class="column"><?php endif ?>
            <?= $this->include('incoming_letters/progress') ?>
            <?php if ($canDelegate): ?><?= $this->include('incoming_letters/delegate') ?><?php endif ?>
        </div>
        <?= $this->include('letters/history') ?>
    </div>
<?php else: ?>
    <?= $this->include('incoming_letters/assignments') ?>
    <?= $this->include('letters/history') ?>
<?php endif ?>
<?= $this->include('letters/thread') ?>
<?= $this->endSection() ?>
