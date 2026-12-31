<?php

namespace App\Controllers;

use App\Enums\Role;
use App\Exceptions\LetterConflict;
use App\Models\AttachmentModel;
use App\Models\AuditLogModel;
use App\Models\DepartmentModel;
use App\Models\DepartmentSettingModel;
use App\Models\LetterHistoryModel;
use App\Models\LetterModel;
use App\Models\LetterRecipientModel;
use App\Models\NotificationModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

class OutgoingLetters extends OutgoingLetterController
{
    use SendsLetterPdf;

    private const MAX_EXTERNAL = 20;

    public function index(): string
    {
        $search  = $this->queryText('q');
        $status  = $this->queryText('status');
        $current = service('currentUser');
        $mine    = $current->is(Role::Officer) && $this->queryText('mine') === '1';
        $model   = model(LetterModel::class);

        if (! in_array($status, LetterModel::OUTGOING_STATUSES, true)) {
            $status = '';
        }

        if ($mine) {
            $model->where('letters.created_by', (int) $current->id());
        }

        $letters = $model->withRecipients()->outgoingFor($current->get())
            ->matchingOutgoing($search, $status)
            ->orderBy('letters.id', 'DESC')
            ->paginate(20);

        return view('outgoing_letters/index', [
            'title'   => lang('App.letters.outgoing.plural'),
            'letters' => $letters,
            'pager'   => $model->pager,
            'search'  => $search,
            'status'  => $status,
            'mine'    => $mine,
        ]);
    }

    public function create(): string
    {
        $id = $this->queryText('reply_to');

        return $this->form(null, $id === '' ? null : $this->findAnswered($id));
    }

    public function store(): RedirectResponse
    {
        $id       = $this->postText('reply_to');
        $answered = $id === '' ? null : $this->findAnswered($id);

        [$fields, $recipients, $errors] = $this->validated($answered);

        $files = service('letterFiles');
        $file  = $files->fromRequest($this->request);

        if (($problem = $files->problem($file)) !== null) {
            $errors['attachment'] = $problem;
        }

        if ($errors !== []) {
            return $this->backToForm(null, $errors, $answered);
        }

        $stored    = $files->store($file);
        $automatic = $this->suggestsReference() && $fields['reference_no'] === $this->postText('suggested_reference');

        try {
            $id = service('outgoingWorkflow')->draft($fields, $recipients, $stored, service('currentUser')->get(), $automatic, $answered === null ? null : (int) $answered['id']);
        } catch (Throwable $e) {
            return $this->backToForm(null, $this->saveErrors($e, $stored), $answered);
        }

        return redirect()->to(site_url('outgoing-letters/' . $id))->with('message', lang('App.letters.draftSaved'));
    }

    public function edit(string $id): RedirectResponse|string
    {
        $letter = $this->findManaged($id);

        return in_array($letter['status'], LetterModel::OUTGOING_EDITABLE, true) ? $this->form($letter) : $this->locked($letter);
    }

    public function update(string $id): RedirectResponse
    {
        $user   = service('currentUser')->get();
        $letter = $this->findManaged($id);

        if (! in_array($letter['status'], LetterModel::OUTGOING_EDITABLE, true)) {
            return $this->locked($letter);
        }

        [$fields, $recipients, $errors] = $this->validated($this->answeredBy($letter));
        [$file, $fileErrors]            = $this->optionalFile();

        if ($errors + $fileErrors !== []) {
            return $this->backToForm($letter, $errors + $fileErrors);
        }

        $stored = $file === null ? null : service('letterFiles')->store($file);

        try {
            service('outgoingWorkflow')->update((int) $letter['id'], (int) $this->postText('version'), $fields, $recipients, $stored, $user);
        } catch (Throwable $e) {
            $errors = $this->saveErrors($e, $stored);

            return $e instanceof LetterConflict ? $this->refuse($letter, $errors) : $this->backToForm($letter, $errors);
        }

        // Making a colleague's letter confidential hides it from the admin who did so.
        $visible = model(LetterModel::class)->findOutgoing((int) $letter['id'], $user) !== null;

        return redirect()->to(site_url('outgoing-letters' . ($visible ? '/' . $letter['id'] : '')))
            ->with('message', lang('App.common.saved', [$letter['registration_no'] ?? $fields['subject']]));
    }

    public function submit(string $id): RedirectResponse
    {
        return $this->apply($this->findManaged($id), 'App.letters.submittedMessage', static fn (int $letterId, int $version, array $user) => service('outgoingWorkflow')
            ->submit($letterId, $version, $user));
    }

    public function withdraw(string $id): RedirectResponse
    {
        $letter = $this->findManaged($id);

        if ((int) $letter['created_by'] !== (int) service('currentUser')->id()) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->apply($letter, 'App.letters.withdrawnMessage', static fn (int $letterId, int $version, array $user) => service('outgoingWorkflow')
            ->withdraw($letterId, $version, $user));
    }

    public function markSent(string $id): RedirectResponse
    {
        $letter          = $this->findManaged($id);
        [$file, $errors] = $this->optionalFile();
        $approved        = substr((string) $letter['reviewed_at'], 0, 10);
        $recipients      = model(LetterRecipientModel::class)->forLetter((int) $letter['id']);
        $departments     = array_filter(array_column($recipients, 'name', 'department_id'), static fn (int|string $id): bool => $id !== '', ARRAY_FILTER_USE_KEY);
        $bySystem        = count($departments) === count($recipients);
        // Only outside recipients need to be reached in another way.
        $date            = $bySystem ? date('Y-m-d') : $this->postText('sent_date');
        $method          = $bySystem ? 'system' : $this->postText('sent_method');
        $unavailable     = $letter['status'] === 'approved' ? array_diff_key($departments, $this->departments()) : [];

        if ($unavailable !== []) {
            $errors['recipients'] = lang('App.letters.recipientNotReady', [implode(', ', $unavailable)]);
        }

        if (preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/', $date, $d) !== 1 || ! checkdate((int) $d[2], (int) $d[3], (int) $d[1]) || $date > date('Y-m-d') || $date < $approved) {
            $errors['sent_date'] = lang('App.letters.sentDateInvalid');
        }

        if (! $bySystem && ! in_array($method, LetterModel::SENT_METHODS, true)) {
            $errors['sent_method'] = lang('App.letters.chooseMethod');
        }

        if ($errors !== []) {
            return $this->refuse($letter, $errors);
        }

        $stored = $file === null ? null : service('letterFiles')->store($file);

        try {
            service('outgoingWorkflow')->markSent((int) $letter['id'], (int) $this->postText('version'), $date, $method, $stored, service('currentUser')->get());
        } catch (Throwable $e) {
            return $this->refuse($letter, $this->saveErrors($e, $stored));
        }

        return redirect()->to(site_url('outgoing-letters/' . $letter['id']))->with('message', lang('App.letters.sentMessage', [$letter['registration_no']]));
    }

    public function archive(string $id): RedirectResponse
    {
        return $this->apply($this->findManaged($id), 'App.letters.archivedMessage', static fn (int $letterId, int $version, array $user) => service('outgoingWorkflow')
            ->archive($letterId, $version, $user));
    }

    public function cancel(string $id): RedirectResponse
    {
        $letter = $this->findManaged($id);
        $reason = $this->postText('reason');
        $errors = $this->noteErrors('reason', $reason);

        return $errors !== [] ? $this->refuse($letter, $errors) : $this->apply($letter, 'App.letters.cancelledMessage', static fn (int $letterId, int $version, array $user) => service('outgoingWorkflow')
            ->cancel($letterId, $version, $reason, $user));
    }

    public function show(string $id): string
    {
        $user   = service('currentUser')->get();
        $letter = $this->findOrFail($id);
        $isHead = service('currentUser')->is(Role::DepartmentHead);
        $manage = $this->manages($letter);

        model(AuditLogModel::class)->record('letter_viewed', $user, 'letter', (int) $letter['id']);
        model(NotificationModel::class)->markRead($user, (int) $letter['id']);

        $attachments = model(AttachmentModel::class)->where('letter_id', $letter['id'])->orderBy('id', 'DESC')->findAll();
        $canApprove  = $isHead && $letter['status'] === 'pending_approval';
        $newer       = model(LetterModel::class)->select('id')->where('replaces_letter_id', $letter['id'])->first();

        $recipients  = model(LetterRecipientModel::class)->forLetter((int) $letter['id']);

        return view('outgoing_letters/show', [
            'title'       => lang('App.letters.outgoing.details'),
            'letter'      => $letter,
            'recipients'  => $recipients,
            'hasOutside'  => in_array(null, array_column($recipients, 'department_id'), true),
            'hasInside'   => array_filter(array_column($recipients, 'department_id')) !== [],
            'seesReason'  => $isHead || $manage,
            'thread'      => model(LetterModel::class)->thread((int) $letter['id'], $user),
            'attachments' => array_filter($attachments, static fn (array $a): bool => $a['replaced_at'] === null),
            'oldFiles'    => $isHead || $manage ? array_filter($attachments, static fn (array $a): bool => $a['replaced_at'] !== null) : [],
            'history'     => $isHead || $manage ? model(LetterHistoryModel::class)->forLetter((int) $letter['id']) : [],
            'replacedBy'  => $newer === null ? null : model(LetterModel::class)->findOutgoing((int) $newer['id'], $user),
            'replaces'    => $letter['replaces_letter_id'] === null ? null : model(LetterModel::class)->findOutgoing((int) $letter['replaces_letter_id'], $user),
            'canEdit'     => $manage && in_array($letter['status'], LetterModel::OUTGOING_EDITABLE, true),
            'canWithdraw' => $manage && $letter['status'] === 'pending_approval' && (int) $letter['created_by'] === (int) $user['id'],
            'canSend'     => $manage && $letter['status'] === 'approved',
            'canArchive'  => $manage && $letter['status'] === 'sent',
            'canRenumber' => $letter['status'] === 'approved' && $letter['number_base'] !== null && service('currentUser')->is(Role::DepartmentAdmin, Role::DepartmentHead),
            'canApprove'  => $canApprove,
            'canRevoke'   => $isHead && $letter['status'] === 'approved',
            'reusable'    => $canApprove && $letter['registration_no'] === null ? model(LetterModel::class)->reusableNumbers($user, 'outgoing') : [],
        ]);
    }

    public function attachment(string $id, string $attachmentId): ResponseInterface
    {
        $letter     = $this->findOrFail($id);
        $attachment = model(AttachmentModel::class)->where('letter_id', $letter['id'])->find((int) $attachmentId);

        // A replaced PDF may be an earlier draft or attached by mistake.
        if ($attachment === null || ($attachment['replaced_at'] !== null && ! $this->manages($letter) && ! service('currentUser')->is(Role::DepartmentHead))) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->sendPdf($attachment, $letter['registration_no'] ?? 'draft-' . $letter['id']);
    }

    /**
     * The person who prepared the letter and the department admin look after it.
     *
     * @param array<string, mixed> $letter
     */
    private function manages(array $letter): bool
    {
        $current = service('currentUser');

        return $current->is(Role::DepartmentAdmin)
            || ($current->is(Role::Officer) && (int) $letter['created_by'] === (int) $current->id());
    }

    /**
     * @return array<string, mixed>
     */
    private function findManaged(string $id): array
    {
        $letter = $this->findOrFail($id);

        return $this->manages($letter) ? $letter : throw PageNotFoundException::forPageNotFound();
    }

    /**
     * @return array<string, mixed>
     */
    private function findAnswered(string $id): array
    {
        return model(LetterModel::class)->findReplyable((int) $id, service('currentUser')->get()) ?? throw PageNotFoundException::forPageNotFound();
    }

    /**
     * @param array<string, mixed> $letter
     *
     * @return array<string, mixed>|null The incoming letter it answers; the user may not be allowed to see it
     */
    private function answeredBy(array $letter): ?array
    {
        return $letter['reply_to_letter_id'] === null ? null : model(LetterModel::class)->find($letter['reply_to_letter_id']);
    }

    /**
     * A reply goes to the sender, unless the user decides otherwise.
     *
     * @param array<string, mixed> $answered
     *
     * @return list<array{department_id: int|string|null, external_name: string|null}>
     */
    private function sender(array $answered): array
    {
        $source = model(LetterRecipientModel::class)->sourceOf((int) $answered['id']);

        return [$source === null
            ? ['department_id' => null, 'external_name' => $answered['sender_name']]
            : ['department_id' => $source['department_id'], 'external_name' => null]];
    }

    /**
     * @param array<string, mixed>|null $letter   Null for a new letter
     * @param array<string, mixed>|null $answered For a new reply
     */
    private function form(?array $letter, ?array $answered = null): string
    {
        $existing = $letter === null ? $answered : $this->answeredBy($letter);

        return view('outgoing_letters/form', [
            'title'       => lang($letter === null ? 'App.letters.outgoing.register' : 'App.letters.outgoing.edit'),
            'letter'      => $letter,
            'answered'    => $answered,
            'defaults'    => $answered === null ? [] : array_intersect_key($answered, ['subject' => 1, 'priority' => 1, 'confidentiality' => 1]),
            'levels'      => ($existing['confidentiality'] ?? '') === 'confidential' ? ['confidential'] : LetterModel::CONFIDENTIALITIES,
            'recipients'  => match (true) {
                $letter !== null   => model(LetterRecipientModel::class)->forLetter((int) $letter['id']),
                $answered !== null => $this->sender($answered),
                default            => [],
            },
            'departments' => $this->departments(),
            'suggested'   => $letter === null && $this->suggestsReference()
                ? service('letterNumbers')->peek((int) service('currentUser')->get()['department_id'], 'reference')['text'] : '',
            'maxMb'       => service('letterFiles')->maxMegabytes(),
        ]);
    }

    private function suggestsReference(): bool
    {
        return model(DepartmentSettingModel::class)->forDepartment((int) service('currentUser')->get()['department_id'])['reference_format'] !== '';
    }

    /**
     * Other departments that have someone to receive a letter.
     *
     * @return array<int, string> Names by id
     */
    private function departments(): array
    {
        $own   = (int) service('currentUser')->get()['department_id'];
        $ready = array_filter(model(DepartmentModel::class)->withStaffCounts(), static fn (array $d): bool => $d['is_ready'] && (int) $d['id'] !== $own);

        return array_column($ready, 'name', 'id');
    }

    /**
     * @param array<string, mixed>|null $answered Letter this one replies to
     *
     * @return array{array<string, string>, array{departments: array<int, string>, external: list<string>}, array<string, string>} Fields, recipients and errors
     */
    private function validated(?array $answered): array
    {
        $fields = [];

        foreach (['reference_no', 'letter_date', 'subject', 'category', 'priority', 'confidentiality'] as $name) {
            $fields[$name] = $this->postText($name);
        }

        $errors = model(LetterModel::class)->outgoingErrors($fields);

        // The reply usually repeats what the confidential letter says.
        if (($answered['confidentiality'] ?? '') === 'confidential' && $fields['confidentiality'] === 'normal') {
            $errors['confidentiality'] = lang('App.letters.replyConfidential');
        }

        // The rule also accepts 2026-1-5, which would not compare or sort correctly.
        if (! isset($errors['letter_date'])) {
            $fields['letter_date'] = date('Y-m-d', strtotime($fields['letter_date']));
        }

        $ids        = $this->request->getPost('departments');
        $ids        = is_array($ids) ? array_unique(array_map(intval(...), array_filter($ids, 'is_string'))) : [];
        $recipients = [
            'departments' => array_intersect_key($this->departments(), array_flip($ids)),
            'external'    => array_values(array_unique(array_filter(array_map(trim(...), preg_split('/\R/', $this->postText('external_recipients'))), static fn (string $name): bool => $name !== ''))),
        ];

        if (count($recipients['departments']) !== count($ids)) {
            $errors['recipients'] = lang('App.letters.recipientUnavailable');
        } elseif ($recipients['departments'] === [] && $recipients['external'] === []) {
            $errors['recipients'] = lang('App.letters.recipientRequired');
        } elseif (count($recipients['external']) > self::MAX_EXTERNAL || max([0, ...array_map(mb_strlen(...), $recipients['external'])]) > 150) {
            $errors['recipients'] = lang('App.letters.externalLimit');
        }

        return [$fields, $recipients, $errors];
    }

    /**
     * Without a new file the current PDF stays.
     *
     * @return array{\CodeIgniter\HTTP\Files\UploadedFile|null, array<string, string>}
     */
    private function optionalFile(): array
    {
        $files = service('letterFiles');
        $file  = $files->fromRequest($this->request);

        if ($file === null || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return [null, []];
        }

        $problem = $files->problem($file);

        return [$file, $problem === null ? [] : ['attachment' => $problem]];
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

        log_message('error', 'Outgoing letter not saved: ' . $e);

        return ['save' => lang('App.letters.saveFailed')];
    }

    /**
     * @param array<string, mixed> $letter
     */
    private function locked(array $letter): RedirectResponse
    {
        return redirect()->to(site_url('outgoing-letters/' . $letter['id']))->with('errors', ['locked' => lang('App.letters.locked')]);
    }

    /**
     * @param array<string, mixed>|null $letter
     * @param array<string, string>     $errors
     * @param array<string, mixed>|null $answered For a new reply
     */
    private function backToForm(?array $letter, array $errors, ?array $answered = null): RedirectResponse
    {
        $create = 'create' . ($answered === null ? '' : '?reply_to=' . $answered['id']);

        return redirect()->to(site_url('outgoing-letters/' . ($letter === null ? $create : $letter['id'] . '/edit')))->withInput()->with('errors', $errors);
    }
}
