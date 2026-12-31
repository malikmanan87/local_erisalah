<?php
use App\Enums\Role;

$showDepartment = service('currentUser')->is(Role::SuperAdmin);
?>
<div class="table-wrap">
    <table class="table letter-table">
        <thead>
            <tr>
                <th><?= lang('App.letters.registrationNo') ?></th>
                <th><?= lang('App.letters.incoming.partyDate') ?></th>
                <th><?= lang('App.letters.incoming.party') ?></th>
                <th><?= lang('App.letters.subject') ?></th>
                <?php if ($showDepartment): ?><th><?= lang('App.letters.department') ?></th><?php endif ?>
                <th><?= lang('App.common.status') ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($letters as $letter): ?>
                <tr>
                    <td><a href="<?= site_url('incoming-letters/' . $letter['id']) ?>"><?= esc($letter['registration_no']) ?></a><small class="sub"><?= esc($letter['reference_no']) ?></small></td>
                    <td><?= esc(format_date($letter['received_date'])) ?></td>
                    <td><?= esc($letter['sender_name']) ?></td>
                    <td class="wide"><?= esc($letter['subject']) ?></td>
                    <?php if ($showDepartment): ?><td><?= esc($letter['department_code']) ?></td><?php endif ?>
                    <td><div class="badges"><?= status_badge($letter['status']) ?><?= priority_badge($letter['priority']) ?><?= overdue_badge($letter['due_date']) ?><?= $letter['confidentiality'] === 'confidential' ? view('incoming_letters/confidential_badge') : '' ?></div></td>
                </tr>
            <?php endforeach ?>
        </tbody>
    </table>
</div>
