<?php

namespace App\Controllers;

use App\Enums\Role;
use App\Libraries\QrCode;
use App\Models\LetterModel;
use App\Models\LetterRecipientModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Labels with a QR code for letters on paper. The code only holds a link; whoever scans it
 * must log in and may only open what they could open anyway.
 */
class LetterLabels extends BaseController
{
    public function show(string $direction, string $id): string
    {
        $letters = model(LetterModel::class);
        $user    = service('currentUser')->get();
        $letter  = $direction === 'incoming' ? $letters->findIncoming((int) $id, $user) : $letters->findOutgoing((int) $id, $user);

        if ($letter === null || ! LetterModel::hasLabel($letter)) {
            throw PageNotFoundException::forPageNotFound();
        }

        return view('letters/label', [
            'title'  => lang('App.labels.title'),
            'letter' => $letter,
            'qrCode' => QrCode::svg(site_url('q/' . $letters->publicToken((int) $id))),
        ]);
    }

    public function scan(string $token): RedirectResponse
    {
        session()->remove('scanned');
        $path = $this->pathOf($token);

        // The same answer for a letter that is not theirs and for a code that does not exist.
        return $path === null
            ? redirect()->to(site_url('/'))->with('errors', ['scan' => lang('App.labels.noAccess')])
            : redirect()->to(site_url($path));
    }

    private function pathOf(string $token): ?string
    {
        $user   = service('currentUser')->get();
        $letter = model(LetterModel::class)->select('id, direction')->where('public_token', $token)->first();

        if ($letter === null) {
            return null;
        }

        $id = (int) $letter['id'];

        if ($letter['direction'] === 'incoming') {
            return model(LetterModel::class)->findIncoming($id, $user) === null ? null : "incoming-letters/{$id}";
        }

        if (model(LetterModel::class)->findOutgoing($id, $user) !== null) {
            return "outgoing-letters/{$id}";
        }

        // The paper may have arrived at another department, which has its own copy of the letter.
        $recipient = $user['department_id'] === null ? null : model(LetterRecipientModel::class)
            ->where(['letter_id' => $id, 'department_id' => (int) $user['department_id']])->first();

        if ($recipient === null) {
            return null;
        }

        if ($recipient['incoming_letter_id'] !== null) {
            $copy = (int) $recipient['incoming_letter_id'];

            return model(LetterModel::class)->findIncoming($copy, $user) === null ? null : "incoming-letters/{$copy}";
        }

        return $recipient['status'] === 'pending' && service('currentUser')->is(Role::DepartmentAdmin)
            ? "incoming-letters/deliveries/{$recipient['id']}"
            : null;
    }
}
