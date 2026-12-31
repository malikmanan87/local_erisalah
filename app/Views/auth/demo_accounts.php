<section class="card demo-accounts">
    <h2><?= lang('App.auth.demoTitle') ?></h2>
    <p class="caption"><?= lang('App.auth.demoNote') ?></p>
    <?php foreach ($demoAccounts as $code => $users): ?>
        <div class="demo-group">
            <?php if ($code !== ''): ?><strong><?= esc($code) ?></strong><?php endif ?>
            <?php foreach ($users as $user): ?>
                <form method="post" action="<?= site_url('login') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="username" value="<?= esc($user['username'], 'attr') ?>">
                    <input type="hidden" name="password" value="<?= esc(\App\Libraries\DemoAccounts::PASSWORD, 'attr') ?>">
                    <button type="submit" title="<?= esc($user['username'], 'attr') ?>"><?= lang('App.roles.' . $user['role']) ?></button>
                </form>
            <?php endforeach ?>
        </div>
    <?php endforeach ?>
</section>
