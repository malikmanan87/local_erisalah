<?php if ($canEdit): ?>
    <div class="form-actions">
        <a class="button button-primary" href="<?= site_url("incoming-letters/{$letter['id']}/edit") ?>"><?= lang($letter['status'] === 'returned' ? 'App.letters.correct' : 'App.common.edit') ?></a>
        <details class="inline-form" <?= isset(session('errors')['reason']) ? 'open' : '' ?>>
            <summary><?= lang('App.letters.cancelLetter') ?></summary>
            <form method="post" action="<?= site_url("incoming-letters/{$letter['id']}/cancel") ?>" data-submit-once>
                <?= csrf_field() ?>
                <input type="hidden" name="version" value="<?= (int) $letter['version'] ?>">
                <label><?= lang('App.letters.cancelReason') ?> *<textarea name="reason" rows="3" maxlength="500" required><?= esc(old('reason', '', false)) ?></textarea><small><?= lang('App.letters.cancelHint') ?></small></label>
                <button class="button button-danger" type="submit"><?= lang('App.letters.confirmCancel') ?></button>
            </form>
        </details>
    </div>
<?php endif ?>
