<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="card">
    <div class="card-header">
        <h2><?= lang('App.notifications.title') ?></h2>
        <?php if ($unread > 0): ?>
            <form method="post" action="<?= site_url('notifications/read') ?>">
                <?= csrf_field() ?>
                <button class="link-button" type="submit"><?= lang('App.notifications.markAll') ?></button>
            </form>
        <?php endif ?>
    </div>
    <?php if ($notifications === []): ?>
        <p class="no-data"><?= lang('App.notifications.empty') ?></p>
    <?php else: ?>
        <ul class="notifications">
            <?php foreach ($notifications as $item): ?>
                <li<?= $item['read_at'] === null ? ' class="unread"' : '' ?>>
                    <a href="<?= site_url('notifications/' . $item['id']) ?>"><?= lang('App.notifications.types.' . $item['type']) ?></a>
                    <?php if ($item['read_at'] === null): ?><span class="badge badge-blue"><?= lang('App.notifications.unread') ?></span><?php endif ?>
                    <p><?= esc($item['registration_no'] ?? lang('App.letters.noNumberYet')) ?>, <?= esc($item['subject'] ?? lang('App.confidentialities.confidential')) ?></p>
                    <small><?= esc(format_date($item['created_at'])) ?> <?= esc(substr($item['created_at'], 11, 5)) ?><?= $item['due_date'] === null ? '' : ', ' . esc(lang('App.notifications.due', [format_date($item['due_date'])])) ?></small>
                </li>
            <?php endforeach ?>
        </ul>
        <?= view('partials/pages', ['pager' => $pager, 'keep' => []]) ?>
    <?php endif ?>
</section>
<?= $this->endSection() ?>
