<?php
use App\Models\LetterModel;

$value   = static fn (string $name, string $default = ''): string => esc((string) old($name, $default, false), 'attr');
$options = static function (string $name, array $choices, string $labels, string $default = ''): string {
    $html = '';

    foreach ($choices as $choice) {
        $html .= '<option value="' . $choice . '"' . (old($name, $default, false) === $choice ? ' selected' : '') . '>'
            . esc(lang("App.{$labels}.{$choice}")) . '</option>';
    }

    return $html;
};
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<form class="card form" method="post" action="<?= site_url('incoming-letters') ?>" enctype="multipart/form-data" data-submit-once>
    <?= csrf_field() ?>
    <h2><?= lang('App.letters.information') ?></h2>
    <p class="caption"><?= lang('App.common.required') ?> <?= lang('App.letters.numberNote') ?></p>
    <div class="field-grid">
        <label><?= lang('App.letters.referenceNo') ?> *<input type="text" name="reference_no" value="<?= $value('reference_no') ?>" maxlength="100" required></label>
        <label><?= lang('App.letters.incoming.party') ?> *<input type="text" name="sender_name" value="<?= $value('sender_name') ?>" maxlength="150" required></label>
        <label><?= lang('App.letters.letterDate') ?> *<input type="date" name="letter_date" value="<?= $value('letter_date') ?>" max="<?= date('Y-m-d') ?>" required></label>
        <label><?= lang('App.letters.incoming.partyDate') ?> *<input type="date" name="received_date" value="<?= $value('received_date', date('Y-m-d')) ?>" max="<?= date('Y-m-d') ?>" required></label>
        <label class="full"><?= lang('App.letters.subject') ?> *<input type="text" name="subject" value="<?= $value('subject') ?>" maxlength="255" required></label>
        <label><?= lang('App.letters.category') ?> *
            <select name="category" required>
                <option value=""><?= lang('App.letters.selectCategory') ?></option>
                <?= $options('category', LetterModel::CATEGORIES, 'categories') ?>
            </select>
        </label>
        <label><?= lang('App.letters.priority') ?> *
            <select name="priority" required><?= $options('priority', LetterModel::PRIORITIES, 'priorities', 'normal') ?></select>
        </label>
        <label><?= lang('App.letters.confidentiality') ?> *
            <select name="confidentiality" required><?= $options('confidentiality', LetterModel::CONFIDENTIALITIES, 'confidentialities', 'normal') ?></select>
            <small><?= lang('App.letters.confidentialHint') ?></small>
        </label>
        <label><?= lang('App.letters.attachment') ?> *
            <input type="file" name="attachment" accept="application/pdf,.pdf" required data-max-bytes="<?= $maxBytes ?>" data-too-large="<?= esc(lang('App.letters.fileTooLarge'), 'attr') ?>">
            <small><?= lang(session('errors') ? 'App.letters.fileAgain' : 'App.letters.fileHint') ?></small>
        </label>
    </div>
    <div class="form-actions">
        <button class="button button-primary" type="submit"><?= lang('App.common.save') ?></button>
        <a class="quiet-link" href="<?= site_url('incoming-letters') ?>"><?= lang('App.common.cancel') ?></a>
    </div>
</form>
<?= $this->endSection() ?>
