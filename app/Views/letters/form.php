<?php
use App\Libraries\SampleData;

$isIncoming = $type === 'incoming';
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?= $this->include('partials/template_notice') ?>
<form class="card form" method="post" data-template-form>
    <?= csrf_field() ?>
    <h2><?= lang('App.letters.information') ?></h2>
    <p class="caption"><?= lang('App.common.required') ?></p>
    <div class="field-grid">
        <label><?= lang('App.letters.referenceNo') ?> *<input type="text" name="reference_no" maxlength="100" required></label>
        <label><?= lang('App.letters.category') ?> *
            <select name="category" required>
                <option value=""><?= lang('App.letters.selectCategory') ?></option>
                <?php foreach (SampleData::CATEGORIES as $category): ?>
                    <option value="<?= esc($category, 'attr') ?>"><?= lang('App.categories.' . $category) ?></option>
                <?php endforeach ?>
            </select>
        </label>
        <label><?= lang('App.letters.letterDate') ?> *<input type="date" name="letter_date" required></label>
        <label><?= lang("App.letters.{$type}.partyDate") ?> *<input type="date" name="<?= $isIncoming ? 'received_date' : 'sent_date' ?>" required></label>
        <label><?= lang("App.letters.{$type}.party") ?> *<input type="text" name="correspondent" maxlength="150" required></label>
        <label><?= lang("App.letters.{$type}.department") ?> *
            <select name="department" required>
                <option value=""><?= lang('App.letters.selectDepartment') ?></option>
                <?php foreach (['Administration', 'Corporate Affairs', 'Finance', 'Planning'] as $department): ?>
                    <option><?= esc($department) ?></option>
                <?php endforeach ?>
            </select>
        </label>
        <label class="full"><?= lang('App.letters.subject') ?> *<input type="text" name="subject" maxlength="255" required></label>
        <?php if ($isIncoming): ?>
            <label><?= lang('App.letters.dueDate') ?><input type="date" name="due_date"></label>
        <?php endif ?>
        <label><?= lang('App.letters.attachment') ?><input type="file" name="attachment" accept="application/pdf"></label>
        <label class="full"><?= lang('App.letters.notes') ?><textarea name="notes" rows="4"></textarea></label>
    </div>
    <div class="form-actions">
        <button class="button button-primary" type="submit"><?= lang('App.common.save') ?></button>
        <a class="quiet-link" href="<?= site_url($type . '-letters') ?>"><?= lang('App.common.cancel') ?></a>
    </div>
</form>
<?= $this->endSection() ?>
