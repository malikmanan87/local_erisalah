<?php

namespace App\Controllers;

use App\Exceptions\LetterConflict;
use App\Libraries\NumberFormat;
use App\Models\LetterModel;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Changes the running number of a letter that already has one.
 */
class LetterRenumbering extends BaseController
{
    public function incoming(string $id): RedirectResponse
    {
        return $this->renumber(model(LetterModel::class)->findIncoming((int) $id, service('currentUser')->get()));
    }

    public function outgoing(string $id): RedirectResponse
    {
        return $this->renumber(model(LetterModel::class)->findOutgoing((int) $id, service('currentUser')->get()));
    }

    /**
     * @param array<string, mixed>|null $letter Null also when the user may not see it
     */
    private function renumber(?array $letter): RedirectResponse
    {
        if ($letter === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $redirect = redirect()->to(site_url("{$letter['direction']}-letters/{$letter['id']}"));
        $number   = $this->postText('running_no');
        $reason   = $this->postText('number_reason');
        $errors   = [];

        if (! ctype_digit($number) || (int) $number < 1 || (int) $number > NumberFormat::MAX_NUMBER) {
            $errors['running_no'] = lang('App.letters.numberInvalid');
        }

        if ($reason === '' || mb_strlen($reason) > 500) {
            $errors['number_reason'] = lang('App.letters.reasonLength');
        }

        if ($errors !== []) {
            return $redirect->withInput()->with('errors', $errors);
        }

        try {
            service('letterNumbers')->renumber((int) $letter['id'], (int) $this->postText('version'), $letter['direction'], (int) $number, $this->postText('may_jump') === '1', $reason, service('currentUser')->get());
        } catch (LetterConflict $e) {
            $field = ['App.letters.numberJump' => 'may_jump', 'App.letters.numberInUse' => 'running_no'][$e->getMessage()] ?? 'conflict';

            return $redirect->withInput()->with('errors', [$field => lang($e->getMessage())]);
        } catch (DatabaseException $e) {
            // Usually another letter took the same number a moment earlier.
            log_message('error', 'Letter not renumbered: ' . $e);

            return $redirect->withInput()->with('errors', ['running_no' => lang('App.letters.numberTaken')]);
        }

        return $redirect->with('message', lang('App.letters.renumberedMessage'));
    }
}
