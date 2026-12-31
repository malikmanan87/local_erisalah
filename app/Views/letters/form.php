<?php $isIncoming = $type === 'incoming'; ?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<form class="card form" method="post" data-template-form>
    <?= csrf_field() ?>
    <h2>Letter details</h2>
    <p class="caption">Fields marked * are required.</p>
    <div class="field-grid">
        <label>Letter reference no. *<input type="text" name="reference_no" maxlength="100" required></label>
        <label>Category
            <select name="category">
                <option value="">Select a category</option>
                <?php foreach (['Approval', 'Circular', 'Invitation', 'Quotation', 'Reply', 'Request'] as $k): ?>
                    <option><?= esc($k) ?></option>
                <?php endforeach ?>
            </select>
        </label>
        <label>Letter date *<input type="date" name="letter_date" required></label>
        <label><?= $isIncoming ? 'Date received' : 'Date sent' ?> *<input type="date" name="<?= $isIncoming ? 'received_date' : 'sent_date' ?>" required></label>
        <label><?= $isIncoming ? 'Sender' : 'Recipient' ?> *<input type="text" name="correspondent" maxlength="150" required></label>
        <label><?= $isIncoming ? 'Department taking action' : 'Sending department' ?> *
            <select name="department" required>
                <option value="">Select a department</option>
                <?php foreach (['Administration', 'Corporate Affairs', 'Finance', 'Planning'] as $b): ?>
                    <option><?= esc($b) ?></option>
                <?php endforeach ?>
            </select>
        </label>
        <label class="full">Subject *<input type="text" name="subject" maxlength="255" required></label>
        <?php if ($isIncoming): ?>
            <label>Action due date<input type="date" name="due_date"></label>
        <?php endif ?>
        <label>Letter copy (PDF)<input type="file" name="attachment" accept="application/pdf"></label>
        <label class="full">Notes<textarea name="notes" rows="4"></textarea></label>
    </div>
    <div class="form-actions">
        <button class="button button-primary" type="submit">Save</button>
        <a class="quiet-link" href="<?= site_url($type . '-letters') ?>">Cancel</a>
    </div>
</form>
<?= $this->endSection() ?>
