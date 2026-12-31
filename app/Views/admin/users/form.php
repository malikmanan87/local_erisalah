<?php
$role         = old('role', $user['role'] ?? '', false);
$departmentId = (int) old('department_id', $user['department_id'] ?? 0, false);
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<form class="card form form-narrow" method="post" action="<?= site_url('admin/users' . ($user === null ? '' : '/' . $user['id'])) ?>">
    <?= csrf_field() ?>
    <p class="caption"><?= lang('App.common.required') ?></p>
    <div class="field-stack">
        <label><?= lang('App.users.name') ?> *<input type="text" name="name" value="<?= esc(old('name', $user['name'] ?? '', false), 'attr') ?>" maxlength="150" required></label>
        <label><?= lang('App.users.username') ?> *<input type="text" name="username" value="<?= esc(old('username', $user['username'] ?? '', false), 'attr') ?>" minlength="3" maxlength="50" autocapitalize="none" spellcheck="false" required><small><?= lang('App.users.usernameHint') ?></small></label>
        <label><?= lang('App.users.email') ?><input type="email" name="email" value="<?= esc(old('email', $user['email'] ?? '', false), 'attr') ?>" maxlength="190"><small><?= lang('App.users.emailHint') ?></small></label>
        <label><?= lang('App.users.role') ?> *
            <select name="role" required <?= $isSelf ? 'disabled' : '' ?>>
                <option value=""><?= lang('App.users.selectRole') ?></option>
                <?php foreach ($roles as $option): ?>
                    <option value="<?= $option->value ?>" <?= $option->value === $role ? 'selected' : '' ?>><?= esc($option->label()) ?></option>
                <?php endforeach ?>
            </select>
            <?php if ($isSelf): ?><small><?= lang('App.users.ownRole') ?></small><?php elseif ($departments === null): ?><small><?= lang('App.users.departmentRoles') ?></small><?php endif ?>
        </label>
        <?php if (! $isSelf && $departments !== null): ?>
            <label><?= lang('App.users.department') ?>
                <select name="department_id">
                    <option value=""><?= lang('App.letters.selectDepartment') ?></option>
                    <?php foreach ($departments as $d): ?>
                        <option value="<?= (int) $d['id'] ?>" <?= (int) $d['id'] === $departmentId ? 'selected' : '' ?>><?= esc($d['code'] . ' - ' . $d['name']) ?></option>
                    <?php endforeach ?>
                </select>
                <small><?= lang('App.users.departmentHint') ?></small>
            </label>
        <?php endif ?>
    </div>
    <div class="form-actions">
        <button class="button button-primary" type="submit"><?= lang('App.common.save') ?></button>
        <a class="quiet-link" href="<?= site_url('admin/users') ?>"><?= lang('App.common.cancel') ?></a>
    </div>
</form>
<?= $this->endSection() ?>
