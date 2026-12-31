<?php
use App\Models\LetterModel;

$value   = static fn (string $name, string $default = ''): string => esc((string) old($name, $letter[$name] ?? $defaults[$name] ?? $default, false), 'attr');
$options = static function (string $name, array $choices, string $labels, string $default = '') use ($letter, $defaults): string {
    $html = '';

    foreach ($choices as $choice) {
        $html .= '<option value="' . $choice . '"' . (old($name, $letter[$name] ?? $defaults[$name] ?? $default, false) === $choice ? ' selected' : '') . '>'
            . esc(lang("App.{$labels}.{$choice}")) . '</option>';
    }

    return $html;
};

// After an error the form shows what was sent, also when every box was cleared.
$sent     = session('errors') !== null;
$chosen   = array_map(strval(...), $sent ? (array) old('departments', [], false) : array_filter(array_column($recipients, 'department_id')));
$external = $sent ? old('external_recipients', '', false) : implode("\n", array_filter(array_column($recipients, 'external_name')));
$numbered = ($letter['registration_no'] ?? null) !== null;
$action   = 'outgoing-letters' . ($letter === null ? '' : '/' . $letter['id']);
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<form class="card" method="post" action="<?= site_url($action) ?>" enctype="multipart/form-data" data-submit-once>
    <?= csrf_field() ?>
    <?php if ($letter !== null): ?><input type="hidden" name="version" value="<?= (int) $letter['version'] ?>"><?php endif ?>
    <?php if ($answered !== null): ?><input type="hidden" name="reply_to" value="<?= (int) $answered['id'] ?>"><?php endif ?>
    <h2><?= lang('App.letters.information') ?></h2>
    <?php if ($answered !== null): ?>
        <p class="caption"><?= lang('App.letters.replyTo') ?>: <a href="<?= site_url('incoming-letters/' . $answered['id']) ?>"><?= esc($answered['registration_no']) ?></a>, <?= esc($answered['subject']) ?></p>
    <?php endif ?>
    <p class="caption"><?= lang('App.common.required') ?> <?= $numbered ? '' : lang('App.letters.outgoing.numberNote') ?></p>
    <div class="field-grid field-grid-wide">
        <?php if ($numbered): ?>
            <p class="full"><?= lang('App.letters.registrationNo') ?>: <strong><?= esc($letter['registration_no']) ?></strong></p>
        <?php endif ?>
        <label class="wide-2"><?= lang('App.letters.referenceNo') ?> *<input type="text" name="reference_no" value="<?= $value('reference_no', $suggested) ?>" maxlength="100" required><?php if ($suggested !== ''): ?><input type="hidden" name="suggested_reference" value="<?= $value('suggested_reference', $suggested) ?>"><small><?= lang('App.letters.referenceSuggested') ?></small><?php endif ?></label>
        <label><?= lang('App.letters.letterDate') ?> *<input type="date" name="letter_date" value="<?= $value('letter_date', date('Y-m-d')) ?>" required></label>
        <label class="full"><?= lang('App.letters.subject') ?> *<input type="text" name="subject" value="<?= $value('subject') ?>" maxlength="255" required></label>
        <fieldset class="full recipients">
            <legend><?= lang('App.letters.outgoing.party') ?> *</legend>
            <?php if ($departments !== []): ?>
                <div class="choice-list">
                    <?php foreach ($departments as $id => $name): ?>
                        <label class="choice"><input type="checkbox" name="departments[]" value="<?= (int) $id ?>" <?= in_array((string) $id, $chosen, true) ? 'checked' : '' ?>> <?= esc($name) ?></label>
                    <?php endforeach ?>
                </div>
                <small><?= lang('App.letters.departmentHint') ?></small>
            <?php endif ?>
            <label><?= lang('App.letters.externalRecipients') ?><textarea name="external_recipients" rows="3"><?= esc($external) ?></textarea><small><?= lang('App.letters.externalHint') ?></small></label>
        </fieldset>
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
            <select name="confidentiality" required><?= $options('confidentiality', $levels, 'confidentialities', 'normal') ?></select>
            <small><?= lang(count($levels) === 1 ? 'App.letters.replyConfidential' : 'App.letters.outgoing.confidentialHint') ?></small>
        </label>
        <label class="wide-full"><?= lang($letter === null ? 'App.letters.attachment' : 'App.letters.newAttachment') ?><?= $letter === null ? ' *' : '' ?>
            <input type="file" name="attachment" accept="application/pdf,.pdf" <?= $letter === null ? 'required' : '' ?> data-max-bytes="<?= $maxMb * 1024 * 1024 ?>" data-too-large="<?= esc(lang('App.letters.fileTooLarge', [$maxMb]), 'attr') ?>">
            <small><?= lang($letter !== null ? 'App.letters.newFileHint' : ($sent ? 'App.letters.fileAgain' : 'App.letters.fileHint'), [$maxMb]) ?></small>
        </label>
    </div>
    <div class="form-actions">
        <button class="button button-primary" type="submit"><?= lang($letter === null ? 'App.letters.saveDraft' : 'App.common.save') ?></button>
        <a class="quiet-link" href="<?= site_url($answered === null ? $action : 'incoming-letters/' . $answered['id']) ?>"><?= lang('App.common.cancel') ?></a>
    </div>
</form>
<?= $this->endSection() ?>
