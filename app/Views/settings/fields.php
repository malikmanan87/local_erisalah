<?php
// $settings, $code (department code for the examples) and $next (next numbers by type, or null where there are none).
$value  = static fn (string $name, int|string $default): string => esc((string) old($name, (string) $default, false), 'attr');
$number = static fn (string $type): string => '<input type="number" name="' . $type . '_next" value="' . $value("{$type}_next", $next[$type]) . '" min="1" max="999999" required>'
    . '<input type="hidden" name="' . $type . '_next_shown" value="' . $value("{$type}_next_shown", $next[$type]) . '">';
?>
    <p class="caption"><?= esc(lang('App.settings.codes', ['dept' => '{DEPT}', 'year' => '{YEAR}', 'no' => '{NO}'])) ?></p>
    <div class="field-grid">
        <?php foreach (['incoming', 'outgoing'] as $type): ?>
            <label><?= lang("App.settings.{$type}_format") ?> *<input type="text" name="<?= $type ?>_format" value="<?= $value("{$type}_format", $settings["{$type}_format"]) ?>" maxlength="60" spellcheck="false" required><small><?= lang('App.settings.example') ?> <strong data-preview="<?= $type ?>"></strong></small></label>
            <?php if ($next !== null): ?><label><?= lang("App.settings.{$type}_next") ?> *<?= $number($type) ?><small><?= lang('App.settings.nextHint') ?></small></label><?php endif ?>
        <?php endforeach ?>
        <label><?= lang('App.settings.number_digits') ?> *
            <select name="number_digits">
                <?php foreach ([3, 4, 5, 6] as $digits): ?><option value="<?= $digits ?>" <?= $value('number_digits', $settings['number_digits']) === (string) $digits ? 'selected' : '' ?>><?= $digits ?> (<?= sprintf("%0{$digits}d", 1) ?>)</option><?php endforeach ?>
            </select>
        </label>
        <label><?= lang('App.settings.restart_yearly') ?> *
            <select name="restart_yearly">
                <?php foreach ([1 => 'yes', 0 => 'no'] as $choice => $label): ?><option value="<?= $choice ?>" <?= $value('restart_yearly', $settings['restart_yearly']) === (string) $choice ? 'selected' : '' ?>><?= lang("App.settings.{$label}") ?></option><?php endforeach ?>
            </select>
            <small><?= esc(lang('App.settings.restartHint', ['year' => '{YEAR}'])) ?></small>
        </label>
        <label><?= lang('App.settings.reference_format') ?><input type="text" name="reference_format" value="<?= $value('reference_format', $settings['reference_format']) ?>" maxlength="100" spellcheck="false" placeholder="<?= esc($code, 'attr') ?>.100-1/{NO}"><small><?= lang('App.settings.example') ?> <strong data-preview="reference"></strong></small><small><?= lang('App.settings.referenceHint') ?></small></label>
        <?php if ($next !== null): ?><label><?= lang('App.settings.reference_next') ?> *<?= $number('reference') ?></label><?php endif ?>
    </div>
    <h2 class="form-heading"><?= lang('App.settings.actions') ?></h2>
    <div class="field-grid">
        <label><?= lang('App.settings.due_days') ?> *<input type="number" name="due_days" value="<?= $value('due_days', $settings['due_days']) ?>" min="1" max="365" required><small><?= lang('App.settings.dueHint') ?></small></label>
    </div>
