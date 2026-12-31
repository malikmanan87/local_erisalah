<?php

namespace App\Controllers;

use App\Models\UserModel;
use CodeIgniter\HTTP\RedirectResponse;

class Language extends BaseController
{
    public function update(): RedirectResponse
    {
        $locale = $this->postText('locale');

        if (in_array($locale, config('App')->supportedLocales, true)) {
            session()->set('locale', $locale);

            if (session('user_id') === null) {
                // Remembered so that login saves this choice to the account.
                session()->set('locale_chosen', true);
            } else {
                model(UserModel::class)->update((int) session('user_id'), ['locale' => $locale]);
            }
        }

        return redirect()->back();
    }
}
