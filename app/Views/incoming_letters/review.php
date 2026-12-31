<?php
$letterUrl = site_url('incoming-letters/' . $letter['id']);
$chosen    = (array) old('officers', [], false);
?>
<?php if ($canReview): ?>
    <section class="card follow-up">
        <h2><?= lang('App.letters.distribute') ?></h2>
        <?php if ($officers === []): ?>
            <p class="no-data"><?= lang('App.letters.noOfficers') ?></p>
        <?php else: ?>
            <form method="post" action="<?= $letterUrl ?>/distribute" data-submit-once>
                <?= csrf_field() ?>
                <input type="hidden" name="version" value="<?= (int) $letter['version'] ?>">
                <div class="field-stack">
                    <fieldset>
                        <legend><?= lang('App.letters.officers') ?> *</legend>
                        <?php foreach ($officers as $officer): ?>
                            <label class="choice"><input type="checkbox" name="officers[]" value="<?= (int) $officer['id'] ?>" <?= in_array((string) $officer['id'], $chosen, true) ? 'checked' : '' ?>> <?= esc($officer['name']) ?></label>
                        <?php endforeach ?>
                    </fieldset>
                    <label><?= lang('App.letters.instruction') ?> *<textarea name="instruction" rows="4" maxlength="2000" required><?= esc(old('instruction', '', false)) ?></textarea></label>
                    <label class="short"><?= lang('App.letters.dueDate') ?> *<input type="date" name="due_date" value="<?= esc(old('due_date', $dueDate, false), 'attr') ?>" min="<?= date('Y-m-d') ?>" required></label>
                </div>
                <div class="form-actions"><button class="button button-primary" type="submit"><?= lang('App.letters.distribute') ?></button></div>
            </form>
        <?php endif ?>
        <details class="inline-form" <?= isset(session('errors')['note']) ? 'open' : '' ?>>
            <summary><?= lang('App.letters.returnLetter') ?></summary>
            <form method="post" action="<?= $letterUrl ?>/return" data-submit-once>
                <?= csrf_field() ?>
                <input type="hidden" name="version" value="<?= (int) $letter['version'] ?>">
                <label><?= lang('App.letters.returnNote') ?> *<textarea name="note" rows="3" maxlength="500" required><?= esc(old('note', '', false)) ?></textarea></label>
                <button class="button button-danger" type="submit"><?= lang('App.letters.returnLetter') ?></button>
            </form>
        </details>
        <?php if ($letter['confidentiality'] === 'confidential' && $source === null): ?>
            <form class="inline-form" method="post" action="<?= $letterUrl ?>/declassify" data-confirm="<?= esc(lang('App.letters.confirmDeclassify'), 'attr') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="version" value="<?= (int) $letter['version'] ?>">
                <button class="link-button" type="submit"><?= lang('App.letters.declassify') ?></button>
            </form>
        <?php endif ?>
    </section>
<?php endif ?>
