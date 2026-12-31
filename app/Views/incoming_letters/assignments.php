<?php if ($assignments !== []): ?>
    <section class="card follow-up">
        <h2><?= lang('App.letters.assignedTo') ?></h2>
        <dl class="detail-list">
            <div><dt><?= lang('App.letters.officers') ?></dt><dd><?= esc(implode(', ', array_column($assignments, 'officer_name'))) ?></dd></div>
            <div><dt><?= lang('App.letters.dueDate') ?></dt><dd><?= esc(format_date($assignments[0]['due_date'])) ?></dd></div>
            <div><dt><?= lang('App.letters.instruction') ?></dt><dd><?= nl2br(esc($assignments[0]['instruction'])) ?></dd></div>
        </dl>
        <?php if ($canRecall): ?>
            <form class="inline-form" method="post" action="<?= site_url("incoming-letters/{$letter['id']}/recall") ?>" data-confirm="<?= esc(lang('App.letters.confirmRecall'), 'attr') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="version" value="<?= (int) $letter['version'] ?>">
                <button class="link-button" type="submit"><?= lang('App.letters.recall') ?></button>
            </form>
        <?php endif ?>
    </section>
<?php endif ?>
