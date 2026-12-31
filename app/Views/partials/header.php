<header class="header">
    <button class="icon-button menu-toggle" type="button" data-menu-toggle aria-controls="sidebar" aria-label="Open or close menu">
        <?= icon('menu') ?>
    </button>
    <h1><?= esc($title) ?></h1>
    <form class="search" action="<?= site_url('incoming-letters') ?>" method="get" role="search">
        <input type="search" name="q" placeholder="Search incoming letters..." aria-label="Search incoming letters">
        <button type="submit" aria-label="Search"><?= icon('search') ?></button>
    </form>
    <a class="icon-button bell" href="<?= site_url('incoming-letters?status=new') ?>" aria-label="View new incoming letters">
        <?= icon('bell') ?><span class="dot"></span>
    </a>
    <a class="button button-primary button-register" href="<?= site_url('incoming-letters/create') ?>" aria-label="Register incoming letter">
        <?= icon('plus') ?><span>Register letter</span>
    </a>
    <a class="icon-button" href="<?= site_url('login') ?>" aria-label="Log out" title="Log out"><?= icon('logout') ?></a>
</header>
