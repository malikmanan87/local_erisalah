<?php

namespace App\Controllers;

use App\Enums\Role;
use App\Exceptions\LetterConflict;
use App\Models\AssignmentUpdateModel;
use App\Models\AttachmentModel;
use App\Models\AuditLogModel;
use App\Models\DepartmentSettingModel;
use App\Models\LetterAssignmentModel;
use App\Models\LetterHistoryModel;
use App\Models\LetterModel;
use App\Models\LetterRecipientModel;
use App\Models\NotificationModel;
use App\Models\UserModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

class IncomingLetters extends BaseController
{
    use SendsLetterPdf;

    public function index(): string
    {
        $search = $this->queryText('q');
        $status = $this->queryText('status');

        if (! in_array($status, LetterModel::INCOMING_STATUSES, true)) {
            $status = '';
        }

        $model   = model(LetterModel::class);
        $current = service('currentUser');
        $mine    = $current->is(Role::Officer, Role::Viewer) && $this->queryText('mine') === '1';

        if ($mine) {
            $model->assignedTo((int) $current->id());
        }

        $letters = $model->withDepartment()->incomingFor($current->get())
            ->matching($search, $status)
            ->orderBy('letters.id', 'DESC')
            ->paginate(20);

        return view('incoming_letters/index', [
            'title'   => lang('App.letters.incoming.plural'),
            'letters' => $letters,
            'pager'   => $model->pager,
            'search'  => $search,
            'status'  => $status,
            'mine'    => $mine,
        ]);
    }

    public function create(): string
    {
        return $this->form(null);
    }

    public function store(): RedirectResponse
    {
        $user    = service('currentUser')->get();
        $files   = service('letterFiles');
        $file    = $files->fromRequest($this->request);
        $reuseId = (int) $this->postText('reuse_letter_id') ?: null;

        [$fields, $errors] = $this->validatedFields();

        if (($problem = $files->problem($file)) !== null) {
            $errors['attachment'] = $problem;
        }

        if ($errors !== []) {
            return $this->backToForm(null, $errors);
        }

        $stored = $files->store($file);

        try {
            $letter = model(LetterModel::class)->registerIncoming($fields, $stored, $user, $reuseId);
        } catch (Throwable $e) {
            return $this->backToForm(null, $this->saveErrors($e, $stored));
        }

        return redirect()->to(site_url('incoming-letters/' . $letter['id']))
            ->with('message', lang('App.letters.registeredAs', [$letter['registration_no']]));
    }

    public function edit(string $id): RedirectResponse|string
    {
        $letter = $this->findOrFail($id);

        return in_array($letter['status'], LetterModel::EDITABLE_STATUSES, true) ? $this->form($letter) : $this->locked($letter);
    }

    public function update(string $id): RedirectResponse
    {
        $user   = service('currentUser')->get();
        $letter = $this->findOrFail($id);

        if (! in_array($letter['status'], LetterModel::EDITABLE_STATUSES, true)) {
            return $this->locked($letter);
        }

        [$fields, $errors] = $this->validatedFields();
        $fromDepartment    = model(LetterRecipientModel::class)->sourceOf((int) $letter['id']) !== null;

        // What another department wrote stays as it was sent.
        if ($fromDepartment) {
            foreach (['reference_no', 'letter_date', 'sender_name', 'subject'] as $name) {
                $fields[$name] = (string) $letter[$name];
                unset($errors[$name]);
            }
        }

        if ($letter['confidentiality'] === 'confidential' && $fields['confidentiality'] === 'normal') {
            $errors['confidentiality'] = lang('App.letters.onlyHeadDeclassifies');
        }

        $files = service('letterFiles');
        $file  = $files->fromRequest($this->request);

        // Without a new file the current PDF stays.
        if ($fromDepartment || ($file !== null && $file->getError() === UPLOAD_ERR_NO_FILE)) {
            $file = null;
        }

        if ($file !== null && ($problem = $files->problem($file)) !== null) {
            $errors['attachment'] = $problem;
        }

        if ($errors !== []) {
            return $this->backToForm($letter, $errors);
        }

        $stored = $file === null ? null : $files->store($file);

        try {
            service('letterWorkflow')->update((int) $letter['id'], (int) $this->postText('version'), $fields, $stored, $user);
        } catch (Throwable $e) {
            $errors = $this->saveErrors($e, $stored);

            return $e instanceof LetterConflict
                ? redirect()->to(site_url('incoming-letters/' . $letter['id']))->with('errors', $errors)
                : $this->backToForm($letter, $errors);
        }

        // Making a colleague's letter confidential hides it from the admin who did so.
        $visible = model(LetterModel::class)->findIncoming((int) $letter['id'], $user) !== null;

        return redirect()->to(site_url('incoming-letters' . ($visible ? '/' . $letter['id'] : '')))
            ->with('message', lang('App.common.saved', [$letter['registration_no']]));
    }

    public function cancel(string $id): RedirectResponse
    {
        $letter   = $this->findOrFail($id);
        $reason   = $this->postText('reason');
        $redirect = redirect()->to(site_url('incoming-letters/' . $letter['id']));

        if ($reason === '' || mb_strlen($reason) > 500) {
            return $redirect->withInput()->with('errors', ['reason' => lang('App.letters.reasonLength')]);
        }

        try {
            service('letterWorkflow')->cancel((int) $letter['id'], (int) $this->postText('version'), $reason, service('currentUser')->get());
        } catch (LetterConflict $e) {
            return $redirect->with('errors', ['conflict' => lang($e->getMessage())]);
        }

        return $redirect->with('message', lang('App.letters.cancelledMessage', [$letter['registration_no']]));
    }

    public function archive(string $id): RedirectResponse
    {
        $letter   = $this->findOrFail($id);
        $redirect = redirect()->to(site_url('incoming-letters/' . $letter['id']));

        try {
            service('letterWorkflow')->archive((int) $letter['id'], (int) $this->postText('version'), service('currentUser')->get());
        } catch (LetterConflict $e) {
            return $redirect->with('errors', ['conflict' => lang($e->getMessage())]);
        }

        return $redirect->with('message', lang('App.letters.archivedMessage', [$letter['registration_no']]));
    }

    public function show(string $id): string
    {
        $current = service('currentUser');
        $user    = $current->get();
        $letter  = $this->findOrFail($id);

        if (service('letterWorkflow')->open($letter, $user)) {
            $letter = $this->findOrFail($id);
        }

        model(AuditLogModel::class)->record('letter_viewed', $user, 'letter', (int) $letter['id']);
        model(NotificationModel::class)->markRead($user, (int) $letter['id']);

        $isStaff     = $current->is(Role::DepartmentAdmin, Role::DepartmentHead);
        $assignments = model(LetterAssignmentModel::class)->forLetter((int) $letter['id']);

        // Instructions are for the people handling the letter, not for everyone who may read it.
        $own = array_values(array_filter($assignments, static fn (array $a): bool => (int) $a['officer_id'] === (int) $user['id']))[0] ?? null;

        if (! $isStaff && $own === null) {
            $assignments = [];
        }

        $attachments = model(AttachmentModel::class)->where(['letter_id' => $letter['id'], 'assignment_update_id' => null])->orderBy('id', 'DESC')->findAll();
        $newer       = model(LetterModel::class)->select('id')->where('replaces_letter_id', $letter['id'])->first();
        $canReview   = $current->is(Role::DepartmentHead) && $letter['status'] === 'under_review';

        // A viewer may add remarks for as long as the officer who asked is not done.
        $openIds     = array_column(array_filter($assignments, static fn (array $a): bool => $a['status'] !== 'completed'), 'id');
        $canDelegate = $own !== null && $own['status'] !== 'completed' && $current->is(Role::Officer);

        $canTransfer = $current->is(Role::DepartmentHead) && in_array($letter['status'], ['distributed', 'in_progress', 'awaiting_reply'], true);

        return view('incoming_letters/show', [
            'title'       => lang('App.letters.incoming.details'),
            'letter'      => $letter,
            'source'      => model(LetterRecipientModel::class)->sourceOf((int) $letter['id']),
            'thread'      => model(LetterModel::class)->thread((int) $letter['id'], $user),
            'canReply'    => model(LetterModel::class)->findReplyable((int) $letter['id'], $user) !== null,
            'attachments' => array_filter($attachments, static fn (array $a): bool => $a['replaced_at'] === null),
            'oldFiles'    => $isStaff ? array_filter($attachments, static fn (array $a): bool => $a['replaced_at'] !== null) : [],
            'assignments' => $assignments,
            'updates'     => $assignments === [] ? [] : model(AssignmentUpdateModel::class)->forLetter((int) $letter['id']),
            'canReport'   => $own !== null && $own['status'] !== 'completed' && $current->is(Role::Officer),
            'canRemark'   => $current->is(Role::Viewer) && in_array($own['parent_id'] ?? $own['id'] ?? null, $openIds, true),
            'waitsFor'    => $own === null ? [] : array_column(array_filter($assignments, static fn (array $a): bool => $a['parent_id'] === $own['id'] && $a['status'] !== 'completed' && ! LetterAssignmentModel::isRemark($a)), 'officer_name'),
            'canDelegate' => $canDelegate,
            'colleagues'  => $canDelegate ? array_filter(
                model(UserModel::class)->activeStaff((int) $user['department_id'], [Role::Officer, Role::Viewer]),
                static fn (array $person): bool => ! in_array($person['id'], array_column($assignments, 'officer_id'), true),
            ) : [],
            'lastDay'     => $canDelegate ? LetterAssignmentModel::lastDelegationDay($own) : '',
            'canArchive'  => $current->is(Role::DepartmentAdmin) && $letter['status'] === 'completed',
            'history'     => $isStaff ? model(LetterHistoryModel::class)->forLetter((int) $letter['id']) : [],
            'replacedBy'  => $newer === null ? null : model(LetterModel::class)->findIncoming((int) $newer['id'], $user),
            'replaces'    => $letter['replaces_letter_id'] === null ? null : model(LetterModel::class)->findIncoming((int) $letter['replaces_letter_id'], $user),
            'canEdit'     => $current->is(Role::DepartmentAdmin) && in_array($letter['status'], LetterModel::EDITABLE_STATUSES, true),
            'canRenumber' => $current->is(Role::DepartmentAdmin) && $letter['number_base'] !== null && in_array($letter['status'], LetterModel::RENUMBER_STATUSES['incoming'], true),
            'canReview'   => $canReview,
            'dueDate'     => $canReview ? date('Y-m-d', strtotime('+' . model(DepartmentSettingModel::class)->forDepartment((int) $user['department_id'])['due_days'] . ' days')) : '',
            'canRecall'   => $current->is(Role::DepartmentHead) && $letter['status'] === 'distributed',
            'canReopen'   => $current->is(Role::DepartmentHead) && in_array($letter['status'], LetterModel::REOPENABLE_STATUSES, true),
            'canTransfer' => $canTransfer,
            'officers'    => $canReview || $canTransfer ? model(UserModel::class)->activeStaff((int) $user['department_id'], [Role::Officer]) : [],
        ]);
    }

    public function attachment(string $id, string $attachmentId): ResponseInterface
    {
        $letter     = $this->findOrFail($id);
        $attachment = model(AttachmentModel::class)->where('letter_id', $letter['id'])->find((int) $attachmentId);

        // A replaced PDF may have been attached by mistake, and an officer's document is part of
        // the handling of the letter. Neither is for everyone who may read the letter itself.
        $isStaff = service('currentUser')->is(Role::DepartmentAdmin, Role::DepartmentHead);

        if ($attachment !== null && ! $isStaff) {
            $handles = $attachment['assignment_update_id'] !== null && model(LetterAssignmentModel::class)
                ->where(['letter_id' => $letter['id'], 'officer_id' => service('currentUser')->id()])
                ->countAllResults() > 0;

            if ($attachment['replaced_at'] !== null || ($attachment['assignment_update_id'] !== null && ! $handles)) {
                $attachment = null;
            }
        }

        if ($attachment === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->sendPdf($attachment, $letter['registration_no'] . ($attachment['assignment_update_id'] === null ? '' : '-' . $attachment['id']));
    }

    /**
     * Letters the user may not see look the same as letters that do not exist.
     *
     * @return array<string, mixed>
     */
    private function findOrFail(string $id): array
    {
        return model(LetterModel::class)->findIncoming((int) $id, service('currentUser')->get())
            ?? throw PageNotFoundException::forPageNotFound();
    }

    /**
     * @param array<string, mixed>|null $letter Null for a new letter
     */
    private function form(?array $letter): string
    {
        return view('incoming_letters/form', [
            'title'    => lang($letter === null ? 'App.letters.incoming.register' : 'App.letters.incoming.edit'),
            'letter'   => $letter,
            'locked'   => $letter !== null && model(LetterRecipientModel::class)->sourceOf((int) $letter['id']) !== null ? 'readonly' : '',
            'reusable' => $letter === null ? model(LetterModel::class)->reusableNumbers(service('currentUser')->get(), 'incoming') : [],
            'maxMb'    => service('letterFiles')->maxMegabytes(),
        ]);
    }

    /**
     * @return array{array<string, string>, array<string, string>} Fields and errors
     */
    private function validatedFields(): array
    {
        $model  = model(LetterModel::class);
        $fields = [];

        foreach (['reference_no', 'letter_date', 'received_date', 'sender_name', 'subject', 'category', 'priority', 'confidentiality'] as $name) {
            $fields[$name] = $this->postText($name);
        }

        $errors = $model->validate($fields) ? [] : $model->errors();

        // The rule also accepts 2026-1-5, which would not compare or sort correctly.
        foreach (['letter_date', 'received_date'] as $name) {
            if (! isset($errors[$name])) {
                $fields[$name] = date('Y-m-d', strtotime($fields[$name]));
            }
        }

        return [$fields, $errors + $this->dateErrors($fields, $errors)];
    }

    /**
     * @param array<string, int|string>|null $stored The uploaded file, which is no longer needed
     *
     * @return array<string, string>
     */
    private function saveErrors(Throwable $e, ?array $stored): array
    {
        if ($stored !== null) {
            service('letterFiles')->delete($stored['stored_name']);
        }

        if ($e instanceof LetterConflict) {
            return ['conflict' => lang($e->getMessage())];
        }

        log_message('error', 'Incoming letter not saved: ' . $e);

        return ['save' => lang('App.letters.saveFailed')];
    }

    /**
     * @param array<string, mixed> $letter
     */
    private function locked(array $letter): RedirectResponse
    {
        return redirect()->to(site_url('incoming-letters/' . $letter['id']))->with('errors', ['locked' => lang('App.letters.locked')]);
    }

    /**
     * @param array<string, string> $fields
     * @param array<string, string> $errors Problems found so far
     *
     * @return array<string, string>
     */
    private function dateErrors(array $fields, array $errors): array
    {
        if (isset($errors['letter_date']) || isset($errors['received_date'])) {
            return [];
        }

        if ($fields['received_date'] > date('Y-m-d')) {
            return ['received_date' => lang('App.letters.receivedInFuture')];
        }

        return $fields['letter_date'] > $fields['received_date']
            ? ['letter_date' => lang('App.letters.letterAfterReceived')]
            : [];
    }

    /**
     * @param array<string, mixed>|null $letter
     * @param array<string, string>     $errors
     */
    private function backToForm(?array $letter, array $errors): RedirectResponse
    {
        return redirect()->to(site_url('incoming-letters/' . ($letter === null ? 'create' : $letter['id'] . '/edit')))->withInput()->with('errors', $errors);
    }
}
