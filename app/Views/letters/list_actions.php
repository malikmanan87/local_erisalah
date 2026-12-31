<?php [$direction, $values] = [$filters['direction'], array_filter($filters['values'])]; ?>
<div class="list-actions">
    <?php if (isset($values['q'])): ?>
        <?php $other = $direction === 'incoming' ? 'outgoing' : 'incoming'; ?>
        <a href="<?= esc(site_url("{$other}-letters?" . http_build_query(['q' => $values['q']])), 'attr') ?>"><?= lang("App.letters.{$other}.searchHere") ?></a>
    <?php endif ?>
    <?php if ($letters !== []): ?>
        <a class="button button-light" href="<?= esc(site_url("{$direction}-letters/export?" . http_build_query($values)), 'attr') ?>"><?= icon('download') ?> <?= lang('App.export.button') ?></a>
    <?php endif ?>
    <?php if ($createLabel !== null): ?>
        <a class="button button-primary" href="<?= site_url($direction . '-letters/create') ?>"><?= icon('plus') ?> <?= esc($createLabel) ?></a>
    <?php endif ?>
</div>
