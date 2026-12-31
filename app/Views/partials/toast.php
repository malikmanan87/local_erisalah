<div class="toast" role="status" data-toast data-template-text="<?= esc(lang('App.template.notSent'), 'attr') ?>" <?= session('message') ? '' : 'hidden' ?>><?= esc(session('message') ?? '') ?></div>
