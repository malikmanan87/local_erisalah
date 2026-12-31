<?php if ($canReport || $canRemark): ?>
    <section class="card follow-up">
        <h2><?= lang($canRemark ? 'App.letters.addRemark' : 'App.letters.reportProgress') ?></h2>
        <form method="post" action="<?= site_url("incoming-letters/{$letter['id']}/progress") ?>" enctype="multipart/form-data" data-submit-once>
            <?= csrf_field() ?>
            <div class="field-stack">
                <?php if ($canReport): ?>
                <label class="short"><?= lang('App.common.status') ?> *
                    <select name="status" required>
                        <?php foreach (\App\Models\LetterAssignmentModel::REPORT_STATUSES as $option): ?>
                            <option value="<?= $option ?>" <?= $option === 'completed' && $waitsFor !== [] ? 'disabled' : (old('status', '', false) === $option ? 'selected' : '') ?>><?= esc(status_label($option)) ?></option>
                        <?php endforeach ?>
                    </select>
                    <small><?= $waitsFor === [] ? lang('App.letters.completedHint') : esc(lang('App.letters.waitsFor', [implode(', ', $waitsFor)])) ?></small>
                </label>
                <?php endif ?>
                <label><?= lang($canRemark ? 'App.letters.remark' : 'App.letters.notes') ?> *<textarea name="progress_note" rows="4" maxlength="2000" required><?= esc(old('progress_note', '', false)) ?></textarea></label>
                <label><?= lang('App.letters.document') ?>
                    <input type="file" name="attachment" accept="application/pdf,.pdf" data-max-bytes="<?= service('letterFiles')->maxBytes() ?>" data-too-large="<?= esc(lang('App.letters.fileTooLarge', [service('letterFiles')->maxMegabytes()]), 'attr') ?>">
                    <small><?= lang('App.letters.documentHint', [service('letterFiles')->maxMegabytes()]) ?></small>
                </label>
            </div>
            <div class="form-actions"><button class="button button-primary" type="submit"><?= lang('App.common.save') ?></button></div>
        </form>
    </section>
<?php endif ?>
