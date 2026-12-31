<?php $deliveryUrl = site_url('incoming-letters/deliveries/' . $delivery['id']); ?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<p><a class="back-link" href="<?= site_url('incoming-letters/deliveries') ?>"><?= icon('chevron-left') ?> <?= lang('App.common.back') ?></a></p>
<div class="split split-65">
<section class="card">
    <div class="card-header">
        <h2><?= esc($delivery['subject']) ?></h2>
        <div class="badges"><?= priority_badge($delivery['priority']) ?><?= $delivery['confidentiality'] === 'confidential' ? view('letters/confidential_badge') : '' ?></div>
    </div>
    <dl class="detail-list">
        <div><dt><?= lang('App.letters.incoming.party') ?></dt><dd><?= esc($delivery['sender_name']) ?></dd></div>
        <div><dt><?= lang('App.letters.senderNo') ?></dt><dd><?= esc($delivery['registration_no']) ?></dd></div>
        <?php if ($answered !== null): ?>
            <div><dt><?= lang('App.letters.replyTo') ?></dt><dd><?= esc($answered['registration_no']) ?></dd></div>
        <?php endif ?>
        <div><dt><?= lang('App.letters.referenceNo') ?></dt><dd><?= esc($delivery['reference_no']) ?></dd></div>
        <div><dt><?= lang('App.letters.letterDate') ?></dt><dd><?= esc(format_date($delivery['letter_date'])) ?></dd></div>
        <div><dt><?= lang('App.letters.outgoing.partyDate') ?></dt><dd><?= esc(format_date($delivery['sent_date'])) ?></dd></div>
        <div><dt><?= lang('App.letters.category') ?></dt><dd><?= lang('App.categories.' . $delivery['category']) ?></dd></div>
        <div><dt><?= lang('App.letters.confidentiality') ?></dt><dd><?= lang('App.confidentialities.' . $delivery['confidentiality']) ?></dd></div>
    </dl>
</section>
<section class="card attachments">
    <h2><?= lang('App.letters.attachment') ?></h2>
    <ul>
        <li><a href="<?= $deliveryUrl ?>/attachment" target="_blank" rel="noopener" data-pdf><?= esc($attachment['original_name']) ?></a></li>
    </ul>
</section>
</div>
<section class="card follow-up">
    <h2><?= lang('App.letters.receive') ?></h2>
    <p class="caption"><?= lang('App.letters.receiveHint') ?></p>
    <form method="post" action="<?= $deliveryUrl ?>/receive" data-submit-once>
        <?= csrf_field() ?>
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
        <?php endif ?>
        <div class="form-actions"><button class="button button-primary" type="submit"><?= lang('App.letters.receiveButton') ?></button></div>
    </form>
    <details class="inline-form" <?= isset(session('errors')['reject_reason']) ? 'open' : '' ?>>
        <summary><?= lang('App.letters.reject') ?></summary>
        <form method="post" action="<?= $deliveryUrl ?>/reject" data-submit-once>
            <?= csrf_field() ?>
            <label><?= lang('App.letters.rejectReason') ?> *<textarea name="reject_reason" rows="3" maxlength="500" required><?= esc(old('reject_reason', '', false)) ?></textarea><small><?= lang('App.letters.rejectHint') ?></small></label>
            <button class="button button-danger" type="submit"><?= lang('App.letters.reject') ?></button>
        </form>
    </details>
</section>
<?= $this->endSection() ?>
