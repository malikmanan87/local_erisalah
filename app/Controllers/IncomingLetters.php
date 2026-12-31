<?php

namespace App\Controllers;

use App\Libraries\LetterFiles;
use App\Models\AttachmentModel;
use App\Models\AuditLogModel;
use App\Models\LetterModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

class IncomingLetters extends BaseController
{
    public function index(): string
    {
        $search = $this->queryText('q');
        $status = $this->queryText('status');

        if (! in_array($status, LetterModel::INCOMING_STATUSES, true)) {
            $status = '';
        }

        $model   = model(LetterModel::class);
        $letters = $model->withDepartment()->incomingFor(service('currentUser')->get())
            ->matching($search, $status)
            ->orderBy('letters.id', 'DESC')
            ->paginate(20);

        return view('incoming_letters/index', [
            'title'   => lang('App.letters.incoming.plural'),
            'letters' => $letters,
            'pager'   => $model->pager,
            'search'  => $search,
            'status'  => $status,
        ]);
    }

    public function create(): string
    {
        return view('incoming_letters/form', [
            'title'    => lang('App.letters.incoming.register'),
            'maxBytes' => LetterFiles::MAX_BYTES,
        ]);
    }

    public function store(): RedirectResponse
    {
        $user   = service('currentUser')->get();
        $files  = service('letterFiles');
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

        $errors += $this->dateErrors($fields, $errors);
        $file    = $files->fromRequest($this->request);

        if (($problem = $files->problem($file)) !== null) {
            $errors['attachment'] = lang($problem);
        }

        if ($errors !== []) {
            return $this->backToForm($errors);
        }

        $stored = $files->store($file);

        try {
            $letter = $model->registerIncoming($fields, $stored, $user);
        } catch (Throwable $e) {
            $files->delete($stored['stored_name']);
            log_message('error', 'Incoming letter not saved: ' . $e);

            return $this->backToForm(['save' => lang('App.letters.saveFailed')]);
        }

        return redirect()->to(site_url('incoming-letters/' . $letter['id']))
            ->with('message', lang('App.letters.registeredAs', [$letter['registration_no']]));
    }

    public function show(string $id): string
    {
        $letter = $this->findOrFail($id);
        model(AuditLogModel::class)->record('letter_viewed', service('currentUser')->get(), 'letter', (int) $letter['id']);

        return view('incoming_letters/show', [
            'title'       => lang('App.letters.incoming.details'),
            'letter'      => $letter,
            'attachments' => model(AttachmentModel::class)->where('letter_id', $letter['id'])->orderBy('id')->findAll(),
        ]);
    }

    public function attachment(string $id, string $attachmentId): ResponseInterface
    {
        $letter     = $this->findOrFail($id);
        $attachment = model(AttachmentModel::class)->where('letter_id', $letter['id'])->find((int) $attachmentId);

        if ($attachment === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $path = service('letterFiles')->path($attachment['stored_name']);

        if (! is_file($path)) {
            log_message('error', "Attachment {$attachment['id']} is missing from disk.");

            throw PageNotFoundException::forPageNotFound();
        }

        model(AuditLogModel::class)->record('attachment_opened', service('currentUser')->get(), 'letter', (int) $letter['id'], ['attachment_id' => (int) $attachment['id']]);

        return $this->response->download($path, null)
            ->setFileName(str_replace('/', '-', $letter['registration_no']) . '.pdf')
            ->setContentType('application/pdf', '')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->inline();
    }

    /**
     * Letters the user may not see look the same as letters that do not exist.
     *
     * @return array<string, mixed>
     */
    private function findOrFail(string $id): array
    {
        return model(LetterModel::class)
            ->withDepartment()->incomingFor(service('currentUser')->get())
            ->select('users.name AS created_by_name')
            ->join('users', 'users.id = letters.created_by')
            ->find((int) $id) ?? throw PageNotFoundException::forPageNotFound();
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
     * @param array<string, string> $errors
     */
    private function backToForm(array $errors): RedirectResponse
    {
        return redirect()->to(site_url('incoming-letters/create'))->withInput()->with('errors', $errors);
    }
}
