<?php
use App\Models\LetterModel;

$maxMb     = service('letterFiles')->maxMegabytes();
$letterUrl = site_url('outgoing-letters/' . $letter['id']);
$version   = '<input type="hidden" name="version" value="' . (int) $letter['version'] . '">';
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<p><a class="back-link" href="<?= site_url('outgoing-letters') ?>"><?= icon('chevron-left') ?> <?= lang('App.common.back') ?></a></p>
<?php if ($letter['status'] === 'cancelled'): ?>
    <section class="alert">
        <p><strong><?= lang('App.letters.cancelReason') ?>:</strong> <?= esc($letter['cancel_reason']) ?></p>
        <?php if ($replacedBy !== null): ?>
            <p><a href="<?= site_url('outgoing-letters/' . $replacedBy['id']) ?>"><?= lang('App.letters.replacedBy') ?></a></p>
        <?php endif ?>
    </section>
<?php elseif ($letter['status'] === 'returned'): ?>
    <section class="alert">
        <?php foreach ($history as $entry): ?>
            <?php if (in_array($entry['action'], ['sent_back', 'approval_revoked'], true)): ?>
                <p><strong><?= esc(lang('App.letters.returnedBy', [$entry['user_name']])) ?>:</strong> <?= nl2br(esc($entry['note'])) ?></p>
                <?php break ?>
            <?php endif ?>
        <?php endforeach ?>
    </section>
<?php endif ?>
<div class="split split-65 split-history">
<section class="card">
    <div class="card-header">
        <h2><?= esc($letter['subject']) ?></h2>
        <div class="badges"><?= status_badge($letter['status']) ?><?= priority_badge($letter['priority']) ?><?= $letter['confidentiality'] === 'confidential' ? view('letters/confidential_badge') : '' ?></div>
    </div>
    <dl class="detail-list">
        <div><dt><?= lang('App.letters.registrationNo') ?></dt><dd><?= esc($letter['registration_no'] ?? lang('App.letters.noNumberYet')) ?><?php if (LetterModel::hasLabel($letter)): ?> <a class="sub" href="<?= site_url('outgoing-letters/' . $letter['id'] . '/label') ?>"><?= lang('App.labels.print') ?></a><?php endif ?></dd></div>
        <div><dt><?= lang('App.letters.referenceNo') ?></dt><dd><?= esc($letter['reference_no']) ?></dd></div>
        <div><dt><?= lang('App.letters.outgoing.party') ?></dt><?php foreach ($recipients as $recipient): ?><dd><?= esc($recipient['name']) ?><?php if ($recipient['delivery'] !== null): ?> <?= delivery_badge($recipient['delivery']) ?><?php endif ?><?php if ($seesReason && $recipient['reject_reason'] !== null): ?><small class="sub"><?= esc($recipient['reject_reason']) ?></small><?php endif ?></dd><?php endforeach ?></div>
        <div><dt><?= lang('App.letters.letterDate') ?></dt><dd><?= esc(format_date($letter['letter_date'])) ?></dd></div>
        <div><dt><?= lang('App.letters.category') ?></dt><dd><?= lang('App.categories.' . $letter['category']) ?></dd></div>
        <div><dt><?= lang('App.letters.priority') ?></dt><dd><?= lang('App.priorities.' . $letter['priority']) ?></dd></div>
        <div><dt><?= lang('App.letters.confidentiality') ?></dt><dd><?= lang('App.confidentialities.' . $letter['confidentiality']) ?></dd></div>
        <div><dt><?= lang('App.letters.department') ?></dt><dd><?= esc($letter['department_code']) ?></dd></div>
        <div><dt><?= lang('App.letters.preparedBy') ?></dt><dd><?= esc($letter['created_by_name']) ?>, <?= esc(format_date($letter['created_at'])) ?></dd></div>
        <?php if (in_array($letter['status'], LetterModel::OUTGOING_RELEASED, true)): ?>
            <div><dt><?= lang('App.letters.approvedBy') ?></dt><dd><?= esc($letter['reviewed_by_name']) ?>, <?= esc(format_date($letter['reviewed_at'])) ?></dd></div>
        <?php endif ?>
        <?php if ($letter['sent_date'] !== null): ?>
            <div><dt><?= lang('App.letters.outgoing.partyDate') ?></dt><dd><?= esc(format_date($letter['sent_date'])) ?>, <?= esc(lang('App.sentMethods.' . $letter['sent_method'])) ?></dd></div>
        <?php endif ?>
        <?php if ($replaces !== null): ?>
            <div><dt><?= lang('App.letters.numberReused') ?></dt><dd><a href="<?= site_url('outgoing-letters/' . $replaces['id']) ?>"><?= lang('App.letters.cancelledLetter') ?></a></dd></div>
        <?php endif ?>
    </dl>
    <?php if ($canEdit): ?>
        <div class="form-actions">
            <form method="post" action="<?= $letterUrl ?>/submit" data-submit-once>
                <?= csrf_field() ?><?= $version ?>
                <button class="button button-primary" type="submit"><?= lang('App.letters.submit') ?></button>
            </form>
            <a class="quiet-link" href="<?= $letterUrl ?>/edit"><?= lang($letter['status'] === 'returned' ? 'App.letters.correct' : 'App.common.edit') ?></a>
        </div>
        <?= view('outgoing_letters/note_form', ['letter' => $letter, 'action' => 'cancel', 'name' => 'reason', 'summary' => lang('App.letters.cancelLetter'), 'label' => lang('App.letters.cancelReason'), 'hint' => lang('App.letters.outgoing.cancelHint'), 'button' => lang('App.letters.confirmCancel')]) ?>
    <?php endif ?>
    <?php if ($needsHead): ?><p class="notice"><?= lang('App.acting.ownLetter') ?></p><?php endif ?>
    <?php if ($canWithdraw): ?>
        <form class="inline-form" method="post" action="<?= $letterUrl ?>/withdraw" data-submit-once>
            <?= csrf_field() ?><?= $version ?>
            <button class="link-button" type="submit"><?= lang('App.letters.withdraw') ?></button>
        </form>
    <?php endif ?>
    <?php if ($canArchive): ?>
        <form class="form-actions" method="post" action="<?= $letterUrl ?>/archive" data-confirm="<?= esc(lang('App.letters.confirmArchive'), 'attr') ?>" data-submit-once>
            <?= csrf_field() ?><?= $version ?>
            <button class="button button-primary" type="submit"><?= lang('App.letters.archive') ?></button>
        </form>
    <?php endif ?>
    <?php if ($canRenumber): ?><?= $this->include('letters/number_form') ?><?php endif ?>
    <?php if ($canRevoke): ?>
        <?= view('outgoing_letters/note_form', ['letter' => $letter, 'action' => 'revoke', 'name' => 'note', 'summary' => lang('App.letters.revoke'), 'label' => lang('App.letters.returnNote'), 'hint' => lang('App.letters.revokeHint'), 'button' => lang('App.letters.revoke')]) ?>
    <?php endif ?>
</section>
<?= $this->include('letters/attachments') ?>
<?php if ($canApprove): ?>
    <section class="card follow-up">
        <h2><?= lang('App.letters.approval') ?></h2>
        <form method="post" action="<?= $letterUrl ?>/approve" data-submit-once>
            <?= csrf_field() ?><?= $version ?>
            <?php if ($reusable !== []): ?>
                <div class="field-stack">
                    <label><?= lang('App.letters.registrationNo') ?>
                        <select name="reuse_letter_id">
                            <option value=""><?= lang('App.letters.nextNumber') ?></option>
                            <?php foreach ($reusable as $number): ?>
                                <option value="<?= $number['id'] ?>"><?= esc(lang('App.letters.reuseNumber', [$number['registration_no']]) . ' - ' . ($number['subject'] ?? lang('App.confidentialities.confidential'))) ?></option>
                            <?php endforeach ?>
                        </select>
                        <small><?= lang('App.letters.reuseHint') ?></small>
                    </label>
                </div>
            <?php else: ?>
                <p class="caption"><?= $letter['registration_no'] === null ? lang('App.letters.approveHint') : esc(lang('App.letters.keepsNumber', [$letter['registration_no']])) ?></p>
            <?php endif ?>
            <div class="form-actions"><button class="button button-primary" type="submit"><?= lang('App.letters.approve') ?></button></div>
        </form>
        <?= view('outgoing_letters/note_form', ['letter' => $letter, 'action' => 'return', 'name' => 'note', 'summary' => lang('App.letters.sendBack'), 'label' => lang('App.letters.returnNote'), 'hint' => '', 'button' => lang('App.letters.sendBack')]) ?>
    </section>
<?php endif ?>
<?php if ($canSend): ?>
    <section class="card follow-up">
        <h2><?= lang($hasOutside ? 'App.letters.recordSent' : 'App.letters.sendLetter') ?></h2>
        <p class="caption"><?= $hasInside ? lang('App.letters.deliverHint') : '' ?> <?= lang('App.letters.recordSentHint') ?></p>
        <form method="post" action="<?= $letterUrl ?>/sent" enctype="multipart/form-data" data-submit-once>
            <?= csrf_field() ?><?= $version ?>
            <div class="field-grid">
                <?php if ($hasOutside): ?>
                <label><?= lang('App.letters.outgoing.partyDate') ?> *<input type="date" name="sent_date" value="<?= esc(old('sent_date', date('Y-m-d'), false), 'attr') ?>" min="<?= substr($letter['reviewed_at'], 0, 10) ?>" max="<?= date('Y-m-d') ?>" required></label>
                <label><?= lang('App.letters.sentMethod') ?> *
                    <select name="sent_method" required>
                        <option value=""><?= lang('App.letters.selectMethod') ?></option>
                        <?php foreach (LetterModel::SENT_METHODS as $option): ?>
                            <option value="<?= $option ?>" <?= old('sent_method', '', false) === $option ? 'selected' : '' ?>><?= esc(lang('App.sentMethods.' . $option)) ?></option>
                        <?php endforeach ?>
                    </select>
                </label>
                <?php endif ?>
                <label class="full"><?= lang('App.letters.signedCopy') ?>
                    <input type="file" name="attachment" accept="application/pdf,.pdf" data-max-bytes="<?= $maxMb * 1024 * 1024 ?>" data-too-large="<?= esc(lang('App.letters.fileTooLarge', [$maxMb]), 'attr') ?>">
                    <small><?= lang('App.letters.signedCopyHint') ?></small>
                </label>
            </div>
            <div class="form-actions"><button class="button button-primary" type="submit"><?= lang($hasOutside ? 'App.letters.markSent' : 'App.letters.sendLetter') ?></button></div>
        </form>
    </section>
<?php endif ?>
<?= $this->include('letters/history') ?>
</div>
<?= $this->include('letters/thread') ?>
<?= $this->endSection() ?>
