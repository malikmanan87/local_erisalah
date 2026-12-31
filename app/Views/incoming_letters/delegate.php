<?php $chosen = (array) old('officers', [], false); ?>
<section class="card follow-up">
    <h2><?= lang('App.letters.delegate') ?></h2>
    <p class="caption"><?= lang('App.letters.delegateHint') ?></p>
    <?php if ($colleagues === []): ?>
        <p class="no-data"><?= lang('App.letters.noColleagues') ?></p>
    <?php else: ?>
        <details class="inline-form inline-form-plain" <?= array_intersect_key(session('errors') ?? [], ['officers' => 1, 'instruction' => 1, 'due_date' => 1]) === [] ? '' : 'open' ?>>
            <summary><?= lang('App.letters.choosePeople') ?></summary>
            <form method="post" action="<?= site_url("incoming-letters/{$letter['id']}/delegate") ?>" data-submit-once>
                <?= csrf_field() ?>
                <fieldset>
                    <legend><?= lang('App.letters.people') ?> *</legend>
                    <?php foreach ($colleagues as $person): ?>
                        <label class="choice"><input type="checkbox" name="officers[]" value="<?= (int) $person['id'] ?>" <?= in_array((string) $person['id'], $chosen, true) ? 'checked' : '' ?>> <?= esc($person['name']) ?> (<?= esc(lang('App.roles.' . $person['role'])) ?><?= $person['role'] === 'viewer' ? ', ' . lang('App.letters.remarkOnly') : '' ?>)</label>
                    <?php endforeach ?>
                </fieldset>
                <label><?= lang('App.letters.instruction') ?> *<textarea name="instruction" rows="3" maxlength="2000" required><?= esc(old('instruction', '', false)) ?></textarea></label>
                <label class="short"><?= lang('App.letters.dueDate') ?> *<input type="date" name="due_date" value="<?= esc(old('due_date', $lastDay, false), 'attr') ?>" min="<?= date('Y-m-d') ?>" max="<?= $lastDay ?>" required></label>
                <button class="button button-primary" type="submit"><?= lang('App.letters.delegateButton') ?></button>
            </form>
        </details>
    <?php endif ?>
</section>
