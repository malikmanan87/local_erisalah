<details class="inline-form" <?= isset(session('errors')[$name]) ? 'open' : '' ?>>
    <summary><?= esc($summary) ?></summary>
    <form method="post" action="<?= site_url("outgoing-letters/{$letter['id']}/{$action}") ?>" data-submit-once>
        <?= csrf_field() ?>
        <input type="hidden" name="version" value="<?= (int) $letter['version'] ?>">
        <label><?= esc($label) ?> *<textarea name="<?= $name ?>" rows="3" maxlength="500" required><?= esc(old($name, '', false)) ?></textarea><?php if ($hint !== ''): ?><small><?= esc($hint) ?></small><?php endif ?></label>
        <button class="button button-danger" type="submit"><?= esc($button) ?></button>
    </form>
</details>
