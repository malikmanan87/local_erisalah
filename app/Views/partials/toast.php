<div class="toast" role="status" data-toast <?= session('message') ? '' : 'hidden' ?>><?= esc(session('message') ?? '') ?></div>
