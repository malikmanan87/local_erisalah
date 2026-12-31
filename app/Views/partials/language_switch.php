<?php $locale = service('request')->getLocale(); ?>
<form class="language-switch" method="post" action="<?= site_url('language') ?>" role="group" aria-label="<?= esc(lang('App.language'), 'attr') ?>">
    <?= csrf_field() ?>
    <button type="submit" name="locale" value="en" lang="en" title="English" aria-pressed="<?= $locale === 'en' ? 'true' : 'false' ?>">EN</button>
    <button type="submit" name="locale" value="ms" lang="ms" title="Bahasa Melayu" aria-pressed="<?= $locale === 'ms' ? 'true' : 'false' ?>">BM</button>
</form>
