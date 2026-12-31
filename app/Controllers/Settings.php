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
    /**
     * Longest number that fits the letters table.
     */
    private const MAX_LENGTHS = ['incoming' => 40, 'outgoing' => 40, 'reference' => 100];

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
        $settings = [];
        $next     = [];
        $errors   = [];

        foreach (LetterNumbers::TYPES as $type) {
            $settings["{$type}_format"] = $this->postText("{$type}_format");
        }

        foreach (['number_digits' => [3, 6], 'restart_yearly' => [0, 1], 'due_days' => [1, 365]] as $name => [$min, $max]) {
            $settings[$name] = $this->wholeNumber($name, $min, $max);

            if ($settings[$name] === null) {
                $errors[$name] = lang('App.settings.outOfRange', [lang("App.settings.{$name}"), $min, $max]);
            }
        }

        foreach (LetterNumbers::TYPES as $type) {
            $format = $settings["{$type}_format"];

            // Without a format of its own the department types its reference numbers.
            if ($type === 'reference' && $format === '') {
                continue;
            }

            $problem = NumberFormat::problem($format, self::MAX_LENGTHS[$type]);

            if ($problem === null && $type !== 'reference' && $settings['restart_yearly'] === 1 && ! str_contains($format, '{YEAR}')) {
                $problem = 'App.settings.formatYear';
            }

            if ($problem !== null) {
                $errors["{$type}_format"] = lang("App.settings.{$type}_format") . ': ' . lang($problem);
            }

            $number = $this->wholeNumber("{$type}_next", 1, NumberFormat::MAX_NUMBER);

            if ($number === null) {
                $errors["{$type}_next"] = lang('App.settings.outOfRange', [lang("App.settings.{$type}_next"), 1, NumberFormat::MAX_NUMBER]);
            } elseif ((string) $number !== $this->postText("{$type}_next_shown")) {
                // A number the user left alone may have been given out since the page was opened.
                $next[$type] = $number;
            }
        }

        if (strcasecmp($settings['incoming_format'], $settings['outgoing_format']) === 0) {
            $errors['outgoing_format'] ??= lang('App.settings.formatSame');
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

    private function wholeNumber(string $name, int $min, int $max): ?int
    {
        $text = $this->postText($name);

        return ctype_digit($text) && strlen($text) <= 6 && (int) $text >= $min && (int) $text <= $max ? (int) $text : null;
    }

    private function departmentId(): int
    {
        return (int) service('currentUser')->get()['department_id'];
    }
}
