<?php

namespace App\Controllers;

use App\Libraries\LetterNumbers;
use App\Libraries\NumberFormat;
use App\Models\DepartmentModel;
use App\Models\DepartmentSettingModel;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Settings of the department admin's own department.
 */
class Settings extends BaseController
{
    use ReadsNumberSettings;

    public function index(): string
    {
        $departmentId = $this->departmentId();
        $settings     = model(DepartmentSettingModel::class)->forDepartment($departmentId);

        foreach (LetterNumbers::TYPES as $type) {
            $next[$type] = $settings["{$type}_format"] === '' ? 1 : service('letterNumbers')->peek($departmentId, $type)['number'];
        }

        return view('settings/index', [
            'title'      => lang('App.settings.title'),
            'department' => model(DepartmentModel::class)->find($departmentId),
            'settings'   => $settings,
            'next'       => $next,
        ]);
    }

    public function update(): RedirectResponse
    {
        [$settings, $errors] = $this->numberSettings();

        $next = [];

        foreach (LetterNumbers::TYPES as $type) {
            if ($settings["{$type}_format"] === '') {
                continue;
            }

            $number = $this->wholeNumber("{$type}_next", 1, NumberFormat::MAX_NUMBER);

            if ($number === null) {
                $errors["{$type}_next"] = lang('App.settings.outOfRange', [lang("App.settings.{$type}_next"), 1, NumberFormat::MAX_NUMBER]);
            } elseif ((string) $number !== $this->postText("{$type}_next_shown")) {
                // A number the user left alone may have been given out since the page was opened.
                $next[$type] = $number;
            }
        }

        if ($errors === []) {
            foreach ($next as $type => $number) {
                if (service('letterNumbers')->isTaken($this->departmentId(), $type, $settings, $number)) {
                    $errors["{$type}_next"] = lang('App.settings.nextTaken', [lang("App.settings.{$type}_next"), (string) $number]);
                }
            }
        }

        $redirect = redirect()->to(site_url('settings'));

        if ($errors !== []) {
            return $redirect->withInput()->with('errors', $errors);
        }

        service('letterNumbers')->saveSettings($settings, $next, service('currentUser')->get());

        return $redirect->with('message', lang('App.settings.saved'));
    }

    private function departmentId(): int
    {
        return (int) service('currentUser')->get()['department_id'];
    }
}
