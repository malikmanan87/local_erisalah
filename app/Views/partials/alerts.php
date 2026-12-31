<?php if (session('errors')): ?>
    <ul class="alert" role="alert">
        <?php foreach (session('errors') as $error): ?><li><?= esc($error) ?></li><?php endforeach ?>
    </ul>
<?php endif ?>
