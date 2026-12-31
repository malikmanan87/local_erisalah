<?php
use App\Models\LetterModel;

$value   = static fn (string $name, string $default = ''): string => esc((string) old($name, $letter[$name] ?? $default, false), 'attr');
$options = static function (string $name, array $choices, string $labels, string $default = '') use ($letter): string {
    $html = '';

    foreach ($choices as $choice) {
        $html .= '<option value="' . $choice . '"' . (old($name, $letter[$name] ?? $default, false) === $choice ? ' selected' : '') . '>'
            . esc(lang("App.{$labels}.{$choice}")) . '</option>';
    }

    return $html;
};

$action = 'incoming-letters' . ($letter === null ? '' : '/' . $letter['id']);
// Only the head may make a confidential letter normal again.
$confidentialities = ($letter['confidentiality'] ?? '') === 'confidential' ? ['confidential'] : LetterModel::CONFIDENTIALITIES;
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<form class="card" method="post" action="<?= site_url($action) ?>" enctype="multipart/form-data" data-submit-once>
    <?= csrf_field() ?>
    <?php if ($letter !== null): ?><input type="hidden" name="version" value="<?= (int) $letter['version'] ?>"><?php endif ?>
    <h2><?= lang('App.letters.information') ?></h2>
    <p class="caption"><?= lang('App.common.required') ?> <?= $letter === null ? lang('App.letters.numberNote') : ($locked === '' ? '' : lang('App.letters.lockedBySender')) ?></p>
    <div class="field-grid field-grid-wide">
        <?php if ($letter !== null): ?>
            <p class="full"><?= lang('App.letters.registrationNo') ?>: <strong><?= esc($letter['registration_no']) ?></strong></p>
        <?php elseif ($reusable !== []): ?>
            <label class="full"><?= lang('App.letters.registrationNo') ?>
                <select name="reuse_letter_id">
                    <option value=""><?= lang('App.letters.nextNumber') ?></option>
                    <?php foreach ($reusable as $number): ?>
                        <option value="<?= $number['id'] ?>" <?= (string) $number['id'] === old('reuse_letter_id', '', false) ? 'selected' : '' ?>><?= esc(lang('App.letters.reuseNumber', [$number['registration_no']]) . ' - ' . ($number['subject'] ?? lang('App.confidentialities.confidential'))) ?></option>
                    <?php endforeach ?>
                </select>
                <small><?= lang('App.letters.reuseHint') ?></small>
            </label>
        <?php endif ?>
        <label><?= lang('App.letters.referenceNo') ?> *<input type="text" name="reference_no" value="<?= $value('reference_no') ?>" maxlength="100" required <?= $locked ?>></label>
        <label><?= lang('App.letters.letterDate') ?> *<input type="date" name="letter_date" value="<?= $value('letter_date') ?>" <?= $locked === '' ? 'max="' . date('Y-m-d') . '"' : '' ?> required <?= $locked ?>></label>
        <label><?= lang('App.letters.incoming.partyDate') ?> *<input type="date" name="received_date" value="<?= $value('received_date', date('Y-m-d')) ?>" max="<?= date('Y-m-d') ?>" required></label>
        <label><?= lang('App.letters.incoming.party') ?> *<input type="text" name="sender_name" value="<?= $value('sender_name') ?>" maxlength="150" required <?= $locked ?>></label>
        <label class="full wide-2"><?= lang('App.letters.subject') ?> *<input type="text" name="subject" value="<?= $value('subject') ?>" maxlength="255" required <?= $locked ?>></label>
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
            <select name="confidentiality" required><?= $options('confidentiality', $confidentialities, 'confidentialities', 'normal') ?></select>
            <small><?= lang(match (true) {
                count($confidentialities) > 1 => 'App.letters.confidentialHint',
                $locked !== ''                => 'App.letters.senderClassified',
                default                       => 'App.letters.onlyHeadDeclassifies',
            }) ?></small>
        </label>
        <?php if ($locked === ''): ?>
        <label class="wide-full"><?= lang($letter === null ? 'App.letters.attachment' : 'App.letters.newAttachment') ?><?= $letter === null ? ' *' : '' ?>
            <input type="file" name="attachment" accept="application/pdf,.pdf" <?= $letter === null ? 'required' : '' ?> data-max-bytes="<?= $maxMb * 1024 * 1024 ?>" data-too-large="<?= esc(lang('App.letters.fileTooLarge', [$maxMb]), 'attr') ?>">
            <small><?= lang($letter !== null ? 'App.letters.newFileHint' : (session('errors') ? 'App.letters.fileAgain' : 'App.letters.fileHint'), [$maxMb]) ?></small>
        </label>
        <?php endif ?>
    </div>
    <div class="form-actions">
        <button class="button button-primary" type="submit"><?= lang(($letter['status'] ?? '') === 'returned' ? 'App.letters.saveAndResubmit' : 'App.common.save') ?></button>
        <a class="quiet-link" href="<?= site_url($action) ?>"><?= lang('App.common.cancel') ?></a>
    </div>
</form>
<?= $this->endSection() ?>
