<?php
// The part whose form was refused shows what was sent.
$failed     = $errorFor === (int) $assignment['id'] && preg_grep('/^transfer_/', array_keys(session('errors') ?? [])) !== [];
$successors = array_filter(
    \App\Models\LetterAssignmentModel::successors($assignments, $assignment, $officers),
    static fn (array $officer): bool => $officer['id'] !== $assignment['officer_id'],
);
?>
<?php if ($successors === []): ?>
    <?php if ($stuck): ?><p class="caption"><?= lang('App.letters.noSuccessor') ?></p><?php endif ?>
<?php else: ?>
    <details class="inline-form inline-form-plain" <?= $failed ? 'open' : '' ?>>
        <summary><?= lang('App.letters.transfer') ?></summary>
        <form method="post" action="<?= site_url("incoming-letters/{$letter['id']}/transfer") ?>" data-submit-once>
            <?= csrf_field() ?>
            <input type="hidden" name="version" value="<?= (int) $letter['version'] ?>">
            <input type="hidden" name="assignment_id" value="<?= (int) $assignment['id'] ?>">
            <label class="short"><?= lang('App.letters.newOfficer') ?> *
                <select name="transfer_officer" required>
                    <option value=""><?= lang('App.letters.selectOfficer') ?></option>
                    <?php foreach ($successors as $officer): ?>
                        <option value="<?= (int) $officer['id'] ?>" <?= $failed && old('transfer_officer', '', false) === (string) $officer['id'] ? 'selected' : '' ?>><?= esc($officer['name']) ?></option>
                    <?php endforeach ?>
                </select>
            </label>
            <label class="short"><?= lang('App.letters.dueDate') ?> *<input type="date" name="transfer_due_date" value="<?= esc($failed ? old('transfer_due_date', '', false) : max($assignment['due_date'], date('Y-m-d')), 'attr') ?>" min="<?= date('Y-m-d') ?>" required></label>
            <label><?= lang('App.letters.transferReason') ?> *<textarea name="transfer_reason" rows="3" maxlength="500" required><?= $failed ? esc(old('transfer_reason', '', false)) : '' ?></textarea><small><?= lang('App.letters.transferHint') ?></small></label>
            <button class="button button-primary" type="submit"><?= lang('App.letters.transfer') ?></button>
        </form>
    </details>
<?php endif ?>
