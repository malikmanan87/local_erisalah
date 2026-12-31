<?php $failed = array_intersect_key(session('errors') ?? [], ['running_no' => true, 'number_reason' => true, 'may_jump' => true]); ?>
<details class="inline-form inline-form-plain" <?= $failed === [] ? '' : 'open' ?>>
    <summary><?= lang('App.letters.renumber') ?></summary>
    <form method="post" action="<?= site_url("{$letter['direction']}-letters/{$letter['id']}/number") ?>" data-submit-once>
        <?= csrf_field() ?>
        <input type="hidden" name="version" value="<?= (int) $letter['version'] ?>">
        <label><?= lang('App.letters.runningNo') ?> *<input type="number" name="running_no" value="<?= esc(old('running_no', $letter['running_no'], false), 'attr') ?>" min="1" max="999999" required><small><?= esc(lang('App.letters.runningNoHint', [str_replace('{NO}', '…', $letter['number_base'])])) ?></small></label>
        <?php if (isset($failed['may_jump'])): ?>
            <label class="choice"><input type="checkbox" name="may_jump" value="1" required> <?= lang('App.letters.mayJump') ?></label>
        <?php endif ?>
        <label><?= lang('App.letters.renumberReason') ?> *<textarea name="number_reason" rows="2" maxlength="500" required><?= esc(old('number_reason', '', false)) ?></textarea></label>
        <button class="button button-primary" type="submit"><?= lang('App.letters.renumber') ?></button>
    </form>
</details>
