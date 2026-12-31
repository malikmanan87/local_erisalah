<?php if ($pager->getPageCount() > 1): ?>
    <nav class="pages" aria-label="<?= esc(lang('App.common.pages'), 'attr') ?>">
        <?php for ($page = 1; $page <= $pager->getPageCount(); $page++): ?>
            <a href="<?= esc($pager->only($keep)->getPageURI($page), 'attr') ?>" <?= $page === $pager->getCurrentPage() ? 'aria-current="page"' : '' ?>><?= $page ?></a>
        <?php endfor ?>
    </nav>
<?php endif ?>
