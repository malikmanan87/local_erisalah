<?php $scope = $isSuperAdmin ? '<input type="hidden" name="department" value="' . (int) $department['id'] . '">' : ''; ?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php if ($isSuperAdmin): ?><p><a class="back-link" href="<?= site_url('admin/departments') ?>"><?= icon('chevron-left') ?> <?= lang('App.common.back') ?></a></p><?php endif ?>
<section class="card">
    <h2><?= lang('App.acting.appoint') ?></h2>
    <p class="caption"><?= esc($department['name']) ?>. <?= lang('App.acting.intro') ?></p>
    <?php if ($officers === []): ?>
        <p class="no-data"><?= lang('App.letters.noOfficers') ?></p>
    <?php else: ?>
        <form method="post" action="<?= site_url('acting-heads') ?>" data-submit-once>
            <?= csrf_field() ?><?= $scope ?>
            <div class="field-grid field-grid-wide">
                <label><?= lang('App.roles.officer') ?> *
                    <select name="officer" required>
                        <option value=""><?= lang('App.acting.selectOfficer') ?></option>
                        <?php foreach ($officers as $officer): ?>
                            <option value="<?= (int) $officer['id'] ?>" <?= old('officer', '', false) === (string) $officer['id'] ? 'selected' : '' ?>><?= esc($officer['name']) ?></option>
                        <?php endforeach ?>
                    </select>
                </label>
                <label><?= lang('App.acting.firstDay') ?> *<input type="date" name="starts_on" value="<?= esc(old('starts_on', date('Y-m-d'), false), 'attr') ?>" min="<?= date('Y-m-d') ?>" max="<?= $lastDay ?>" required></label>
                <label><?= lang('App.acting.lastDay') ?> *<input type="date" name="ends_on" value="<?= esc(old('ends_on', '', false), 'attr') ?>" min="<?= date('Y-m-d') ?>" max="<?= $lastDay ?>" required></label>
            </div>
            <div class="form-actions"><button class="button button-primary" type="submit"><?= lang('App.acting.appoint') ?></button></div>
        </form>
    <?php endif ?>
</section>
<section class="card card-table follow-up">
    <div class="card-header"><h2><?= lang('App.acting.list') ?></h2></div>
    <?php if ($appointments === []): ?>
        <p class="empty"><?= lang('App.acting.none') ?></p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th><?= lang('App.roles.officer') ?></th><th><?= lang('App.acting.firstDay') ?></th><th><?= lang('App.acting.lastDay') ?></th><th><?= lang('App.acting.appointedBy') ?></th><th><?= lang('App.common.status') ?></th><th><?= lang('App.common.actions') ?></th></tr></thead>
                <tbody>
                    <?php foreach ($appointments as $a): ?>
                        <tr>
                            <td><?= esc($a['name']) ?></td>
                            <td><?= esc(format_date($a['starts_on'])) ?></td>
                            <td><?= esc(format_date($a['ends_on'])) ?><?php if ($a['ended_at'] !== null): ?><small class="sub"><?= esc(lang('App.acting.stoppedOn', [format_date($a['ended_at'])])) ?></small><?php endif ?></td>
                            <td><?= esc($a['appointed_by_name']) ?></td>
                            <td><span class="badge badge-<?= ['active' => 'green', 'scheduled' => 'blue', 'ended' => 'gray'][$a['state']] ?>"><?= lang('App.acting.states.' . $a['state']) ?></span></td>
                            <td>
                                <?php if ($a['state'] === 'ended'): ?>-<?php else: ?>
                                    <form method="post" action="<?= site_url("acting-heads/{$a['id']}/stop") ?>" data-confirm="<?= esc(lang('App.acting.confirmStop', [$a['name']]), 'attr') ?>">
                                        <?= csrf_field() ?><?= $scope ?>
                                        <button class="link-button" type="submit"><?= lang('App.acting.stop') ?></button>
                                    </form>
                                <?php endif ?>
                            </td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
    <?php endif ?>
</section>
<?= $this->endSection() ?>
