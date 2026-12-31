<?php $errorFor = (int) old('assignment_id', 0, false); // The person whose reopen form was refused. ?>
<?php if ($assignments !== []): ?>
    <section class="card follow-up">
        <h2><?= lang('App.letters.assignedTo') ?></h2>
        <dl class="detail-list">
            <div><dt><?= lang('App.letters.dueDate') ?></dt><dd><?= esc(format_date($assignments[0]['due_date'])) ?></dd></div>
            <div><dt><?= lang('App.letters.instruction') ?></dt><dd><?= nl2br(esc($assignments[0]['instruction'])) ?></dd></div>
        </dl>
        <ul class="progress">
            <?php foreach ($assignments as $assignment): ?>
                <?php
                $isRemark = \App\Models\LetterAssignmentModel::isRemark($assignment);
                $given    = isset($updates[(int) $assignment['id']]);
                $open     = $assignment['status'] !== 'completed' && ! $isRemark;
                $stuck    = $open && (! $assignment['officer_active'] || $assignment['officer_role'] !== 'officer' || $assignment['officer_department_id'] !== $letter['department_id']);
                ?>
                <li<?= $assignment['depth'] === 0 ? '' : ' class="passed-on" style="--depth: ' . min(3, $assignment['depth']) . '"' ?>>
                    <div class="badges"><strong><?= esc($assignment['officer_name']) ?></strong><?php if ($assignment['officer_role'] === 'viewer'): ?> <small><?= lang('App.roles.viewer') ?></small><?php endif ?> <?= $isRemark ? '<span class="badge ' . ($given ? 'badge-green' : 'badge-gray') . '">' . lang('App.letters.' . ($given ? 'remarkGiven' : ($assignment['status'] === 'completed' ? 'remarkNone' : 'remarkWaiting'))) . '</span>' : status_badge($assignment['status']) ?><?= $assignment['status'] === 'completed' ? '' : overdue_badge($assignment['due_date']) ?><?php if ($stuck): ?><span class="badge badge-red"><?= lang('App.letters.holderUnavailable') ?></span><?php endif ?></div>
                    <?php if ($assignment['depth'] === 0 && $assignment['due_date'] !== $assignments[0]['due_date']): ?>
                        <p class="caption"><?= lang('App.letters.dueDate') ?>: <?= esc(format_date($assignment['due_date'])) ?></p>
                    <?php endif ?>
                    <?php if ($assignment['depth'] > 0): ?>
                        <p class="caption"><?= esc(lang('App.letters.passedOnBy', [$assignment['assigned_by_name'], format_date($assignment['due_date'])])) ?></p>
                        <p><?= nl2br(esc($assignment['instruction'])) ?></p>
                        <?php if ($canDelegate && $assignment['status'] === 'assigned' && (int) $assignment['parent_officer_id'] === (int) service('currentUser')->id()): ?>
                            <form class="inline-form" method="post" action="<?= site_url("incoming-letters/{$letter['id']}/delegate/withdraw") ?>" data-confirm="<?= esc(lang('App.letters.confirmWithdrawDelegation'), 'attr') ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="assignment_id" value="<?= (int) $assignment['id'] ?>">
                                <button class="link-button" type="submit"><?= lang('App.letters.recall') ?></button>
                            </form>
                        <?php endif ?>
                    <?php endif ?>
                    <?php foreach ($updates[(int) $assignment['id']] ?? [] as $update): ?>
                        <div class="update">
                            <small><?= esc(format_date($update['created_at'])) ?> <?= esc(substr($update['created_at'], 11, 5)) ?>, <?= esc(match (true) {
                                $update['status'] === 'transferred'             => lang('App.letters.transferredBy', [$update['author_name']]),
                                // Before RBM-042 these notes had the status of the part.
                                $update['status'] === 'reopened' || $update['author_role'] === 'department_head' => lang('App.letters.reopenedBy', [$update['author_name']]),
                                // Written by whoever had this part before it was transferred.
                                $update['user_id'] !== $assignment['officer_id'] => $update['author_name'] . ', ' . status_label($update['status']),
                                $update['status'] === 'remark'                  => lang('App.letters.remark'),
                                default                                         => status_label($update['status']),
                            }) ?></small>
                            <p><?= nl2br(esc($update['note'])) ?></p>
                            <?php if ($update['attachment_id'] !== null): ?>
                                <a href="<?= site_url("incoming-letters/{$letter['id']}/attachments/{$update['attachment_id']}") ?>" target="_blank" rel="noopener" data-pdf><?= esc($update['original_name']) ?></a>
                            <?php endif ?>
                        </div>
                    <?php endforeach ?>
                    <?php if ($canTransfer && $open): ?><?= view('incoming_letters/transfer', ['assignment' => $assignment, 'assignments' => $assignments, 'officers' => $officers, 'letter' => $letter, 'errorFor' => $errorFor, 'stuck' => $stuck]) ?><?php endif ?>
                    <?php if ($canReopen && ! $isRemark && $assignment['status'] === 'completed'): ?>
                        <details class="inline-form" <?= $errorFor === (int) $assignment['id'] ? 'open' : '' ?>>
                            <summary><?= lang('App.letters.reopen') ?></summary>
                            <form method="post" action="<?= site_url("incoming-letters/{$letter['id']}/reopen") ?>" data-submit-once>
                                <?= csrf_field() ?>
                                <input type="hidden" name="version" value="<?= (int) $letter['version'] ?>">
                                <input type="hidden" name="assignment_id" value="<?= (int) $assignment['id'] ?>">
                                <label><?= lang('App.letters.reopenReason') ?> *<textarea name="reopen_reason" rows="3" maxlength="500" required><?= $errorFor === (int) $assignment['id'] ? esc(old('reopen_reason', '', false)) : '' ?></textarea><small><?= lang('App.letters.reopenHint') ?></small></label>
                                <button class="button button-primary" type="submit"><?= lang('App.letters.reopen') ?></button>
                            </form>
                        </details>
                    <?php endif ?>
                </li>
            <?php endforeach ?>
        </ul>
        <?php if ($canRecall): ?>
            <form class="inline-form" method="post" action="<?= site_url("incoming-letters/{$letter['id']}/recall") ?>" data-confirm="<?= esc(lang('App.letters.confirmRecall'), 'attr') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="version" value="<?= (int) $letter['version'] ?>">
                <button class="link-button" type="submit"><?= lang('App.letters.recall') ?></button>
            </form>
        <?php endif ?>
    </section>
<?php endif ?>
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
