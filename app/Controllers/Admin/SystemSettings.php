<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Controllers\ReadsNumberSettings;
use App\Libraries\LetterFiles;
use CodeIgniter\HTTP\RedirectResponse;
use Throwable;

class SystemSettings extends BaseController
{
    use ReadsNumberSettings;

    public function index(): string
    {
        return view('admin/settings', [
            'title'     => lang('App.system.title'),
            'settings'  => service('systemSettings')->all(),
            'maxFileMb' => LetterFiles::serverMegabytes(),
        ]);
    }

    public function update(): RedirectResponse
    {
        [$settings, $errors] = $this->numberSettings();

        $current = service('systemSettings');
        $logos   = service('logoFile');
        $file    = $logos->fromRequest($this->request);
        $oldLogo = $current->get('logo_file');

        $settings['organization_name'] = $this->postText('organization_name');
        $settings['default_locale']    = $this->postText('default_locale');
        $settings['max_file_mb']       = $this->wholeNumber('max_file_mb', 1, LetterFiles::serverMegabytes());
        $settings['logo_file']         = $this->postText('remove_logo') === '1' ? '' : $oldLogo;

        if (mb_strlen($settings['organization_name']) > 150) {
            $errors['organization_name'] = lang('App.system.nameLength');
        }

        if (! in_array($settings['default_locale'], config('App')->supportedLocales, true)) {
            $errors['default_locale'] = lang('App.system.chooseLanguage');
        }

        if ($settings['max_file_mb'] === null) {
            $errors['max_file_mb'] = lang('App.settings.outOfRange', [lang('App.system.maxFile'), 1, LetterFiles::serverMegabytes()]);
        }

        if ($file !== null && $file->getError() === UPLOAD_ERR_NO_FILE) {
            $file = null;
        }

        if ($file !== null && ($problem = $logos->problem($file)) !== null) {
            $errors['logo'] = lang($problem);
        }

        $redirect = redirect()->to(site_url('admin/settings'));

        if ($errors !== []) {
            return $redirect->withInput()->with('errors', $errors);
        }

        $newLogo = null;

        try {
            if ($file !== null) {
                $settings['logo_file'] = $newLogo = $logos->store($file);
            }

            $current->save($settings, service('currentUser')->get());
        } catch (Throwable $e) {
            $logos->delete($newLogo ?? '');
            log_message('error', 'System settings not saved: ' . $e);

            return $redirect->withInput()->with('errors', ['save' => lang('App.system.saveFailed')]);
        }

        if ($settings['logo_file'] !== $oldLogo) {
            $logos->delete($oldLogo);
        }

        return $redirect->with('message', lang('App.settings.saved'));
    }
}
