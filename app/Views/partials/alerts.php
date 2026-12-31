<?php // Only set when a form was refused because its security token did not match. ?>
<?php if (session('error')): ?><p class="alert" role="alert"><?= lang('App.errors.expired') ?></p><?php endif ?>
<?php if (session('errors')): ?>
    <ul class="alert" role="alert">
        <?php foreach (session('errors') as $error): ?><li><?= esc($error) ?></li><?php endforeach ?>
    </ul>
<?php endif ?>
