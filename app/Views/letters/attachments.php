<?php $fileUrl = site_url("{$letter['direction']}-letters/{$letter['id']}/attachments/"); ?>
<section class="card attachments">
    <h2><?= lang('App.letters.attachment') ?></h2>
    <ul>
        <?php foreach ($attachments as $attachment): ?>
            <li><a href="<?= $fileUrl . $attachment['id'] ?>" target="_blank" rel="noopener" data-pdf><?= esc($attachment['original_name']) ?></a> <small><?= $attachment['size'] < 1048576 ? ceil($attachment['size'] / 1024) . ' KB' : number_format($attachment['size'] / 1048576, 1) . ' MB' ?></small></li>
        <?php endforeach ?>
        <?php foreach ($oldFiles as $attachment): ?>
            <li class="old-file"><a href="<?= $fileUrl . $attachment['id'] ?>" target="_blank" rel="noopener" data-pdf><?= esc($attachment['original_name']) ?></a> <small><?= esc(lang('App.letters.fileReplaced', [format_date($attachment['replaced_at'])])) ?></small></li>
        <?php endforeach ?>
    </ul>
</section>
