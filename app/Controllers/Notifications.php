<?php

namespace App\Controllers;

use App\Models\NotificationModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

class Notifications extends BaseController
{
    public function index(): string
    {
        $user  = service('currentUser')->get();
        $model = model(NotificationModel::class);

        return view('notifications/index', [
            'title'         => lang('App.notifications.title'),
            'notifications' => $model->withLetter()->ownedBy($user)->orderBy('notifications.id', 'DESC')->paginate(20),
            'pager'         => $model->pager,
            'unread'        => $model->countUnread($user),
        ]);
    }

    public function open(string $id): RedirectResponse
    {
        $model        = model(NotificationModel::class);
        $notification = $model->ownedBy(service('currentUser')->get())->find((int) $id) ?? throw PageNotFoundException::forPageNotFound();

        if ($notification['read_at'] === null) {
            $model->update($notification['id'], ['read_at' => date('Y-m-d H:i:s')]);
        }

        return redirect()->to(site_url($notification['path']));
    }

    public function readAll(): RedirectResponse
    {
        model(NotificationModel::class)->markRead(service('currentUser')->get());

        return redirect()->to(site_url('notifications'));
    }
}
