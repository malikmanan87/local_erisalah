<?php

namespace App\Controllers;

use App\Exceptions\LetterConflict;
use App\Models\AttachmentModel;
use App\Models\AuditLogModel;
use App\Models\LetterModel;
use App\Models\LetterRecipientModel;
use App\Models\NotificationModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

/**
 * Letters from other departments that the department admin has not received or rejected yet.
 */
class Deliveries extends BaseController
{
    use SendsLetterPdf;

    private const LIST_PATH = 'incoming-letters/deliveries';

    public function index(): string
    {
        return view('deliveries/index', [
            'title'      => lang('App.letters.deliveries'),
            'deliveries' => model(LetterRecipientModel::class)->pendingFor($this->departmentId()),
        ]);
    }

    public function show(string $id): RedirectResponse|string
    {
        $delivery = $this->find($id);

        if ($delivery === null) {
            return $this->gone();
        }

        $user = service('currentUser')->get();
        model(AuditLogModel::class)->record('letter_viewed', $user, 'letter', (int) $delivery['letter_id']);
        model(NotificationModel::class)->markRead($user, (int) $delivery['letter_id']);

        return view('deliveries/show', [
            'title'      => lang('App.letters.deliveryDetails'),
            'delivery'   => $delivery,
            'attachment' => $this->attachmentOf($delivery),
            'answered'   => model(LetterRecipientModel::class)->answeredLetter((int) $delivery['letter_id'], $this->departmentId()),
            'reusable'   => model(LetterModel::class)->reusableNumbers($user, 'incoming'),
        ]);
    }

    public function attachment(string $id): ResponseInterface
    {
        $delivery = $this->find($id) ?? throw PageNotFoundException::forPageNotFound();

        return $this->sendPdf($this->attachmentOf($delivery), $delivery['registration_no']);
    }

    public function receive(string $id): RedirectResponse
    {
        $delivery = $this->find($id);

        if ($delivery === null) {
            return $this->gone();
        }

        $files  = service('letterFiles');
        $stored = null;

        try {
            $stored = $files->copy($this->attachmentOf($delivery));
            $letter = service('deliveryWorkflow')->receive($delivery, $stored, service('currentUser')->get(), (int) $this->postText('reuse_letter_id') ?: null);
        } catch (Throwable $e) {
            if ($stored !== null) {
                $files->delete($stored['stored_name']);
            }

            if (! $e instanceof LetterConflict) {
                log_message('error', 'Delivery not received: ' . $e);
            }

            return redirect()->to(site_url(self::LIST_PATH . '/' . $delivery['id']))
                ->with('errors', ['save' => lang($e instanceof LetterConflict ? $e->getMessage() : 'App.letters.saveFailed')]);
        }

        return redirect()->to(site_url('incoming-letters/' . $letter['id']))
            ->with('message', lang('App.letters.registeredAs', [$letter['registration_no']]));
    }

    public function reject(string $id): RedirectResponse
    {
        $delivery = $this->find($id);
        $reason   = $this->postText('reject_reason');

        if ($delivery === null) {
            return $this->gone();
        }

        if ($reason === '' || mb_strlen($reason) > 500) {
            return redirect()->to(site_url(self::LIST_PATH . '/' . $delivery['id']))
                ->withInput()->with('errors', ['reject_reason' => lang('App.letters.reasonLength')]);
        }

        try {
            service('deliveryWorkflow')->reject($delivery, $reason, service('currentUser')->get());
        } catch (LetterConflict) {
            return $this->gone();
        }

        return redirect()->to(site_url(self::LIST_PATH))->with('message', lang('App.letters.rejectedMessage', [$delivery['registration_no']]));
    }

    /**
     * @return array<string, mixed>|null
     */
    private function find(string $id): ?array
    {
        return model(LetterRecipientModel::class)->findPending((int) $id, $this->departmentId());
    }

    /**
     * @param array<string, mixed> $delivery
     *
     * @return array<string, mixed>
     */
    private function attachmentOf(array $delivery): array
    {
        return model(AttachmentModel::class)->where(['letter_id' => $delivery['letter_id'], 'replaced_at' => null])->first()
            ?? throw PageNotFoundException::forPageNotFound();
    }

    private function departmentId(): int
    {
        return (int) service('currentUser')->get()['department_id'];
    }

    /**
     * Usually another admin of the department was first.
     */
    private function gone(): RedirectResponse
    {
        return redirect()->to(site_url(self::LIST_PATH))->with('errors', ['conflict' => lang('App.letters.deliveryHandled')]);
    }
}
