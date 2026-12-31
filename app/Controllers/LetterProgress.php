<?php

namespace App\Controllers;

use App\Enums\Role;
use App\Exceptions\LetterConflict;
use App\Models\LetterAssignmentModel;
use App\Models\LetterModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use Throwable;

/**
 * What an officer reports about a letter assigned to them, or the remark a viewer was asked for.
 */
class LetterProgress extends BaseController
{
    public function store(string $id): RedirectResponse
    {
        $user   = service('currentUser')->get();
        $letter = model(LetterModel::class)->findIncoming((int) $id, $user) ?? throw PageNotFoundException::forPageNotFound();
        $remark = service('currentUser')->is(Role::Viewer);
        $status = $this->postText('status');
        $note   = $this->postText('progress_note');
        $files  = service('letterFiles');
        $file   = $files->fromRequest($this->request);
        $errors = [];

        if ($file !== null && $file->getError() === UPLOAD_ERR_NO_FILE) {
            $file = null;
        }

        if (! $remark && ! in_array($status, LetterAssignmentModel::REPORT_STATUSES, true)) {
            $errors['status'] = lang('App.letters.chooseStatus');
        }

        if ($note === '' || mb_strlen($note) > 2000) {
            $errors['progress_note'] = lang('App.letters.progressNoteLength');
        }

        if ($file !== null && ($problem = $files->problem($file)) !== null) {
            $errors['attachment'] = $problem;
        }

        $redirect = redirect()->to(site_url('incoming-letters/' . $letter['id']));

        if ($errors !== []) {
            return $redirect->withInput()->with('errors', $errors);
        }

        $stored = $file === null ? null : $files->store($file);

        try {
            if ($remark) {
                service('letterWorkflow')->remark((int) $letter['id'], $note, $stored, $user);
            } else {
                service('letterWorkflow')->report((int) $letter['id'], $status, $note, $stored, $user);
            }
        } catch (Throwable $e) {
            if ($stored !== null) {
                $files->delete($stored['stored_name']);
            }

            if ($e instanceof LetterConflict) {
                return $redirect->withInput()->with('errors', ['conflict' => lang($e->getMessage())]);
            }

            log_message('error', 'Progress not saved: ' . $e);

            return $redirect->withInput()->with('errors', ['save' => lang('App.letters.saveFailed')]);
        }

        return $redirect->with('message', lang($remark ? 'App.letters.remarkSaved' : 'App.letters.progressSaved'));
    }
}
