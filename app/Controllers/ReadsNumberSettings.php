<?php

namespace App\Controllers;

use App\Libraries\LetterNumbers;
use App\Libraries\NumberFormat;

/**
 * The settings a department has, which the system also keeps for new departments.
 */
trait ReadsNumberSettings
{
    /**
     * @return array{array<string, int|string|null>, array<string, string>} Settings and errors
     */
    private function numberSettings(): array
    {
        $settings = [];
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

        // The longest number that fits the letters table.
        foreach (['incoming' => 40, 'outgoing' => 40, 'reference' => 100] as $type => $maxLength) {
            $format = $settings["{$type}_format"];

            // Without a format of its own the department types its reference numbers.
            if ($type === 'reference' && $format === '') {
                continue;
            }

            $problem = NumberFormat::problem($format, $maxLength);

            if ($problem === null && $type !== 'reference' && $settings['restart_yearly'] === 1 && ! str_contains($format, '{YEAR}')) {
                $problem = 'App.settings.formatYear';
            }

            if ($problem !== null) {
                $errors["{$type}_format"] = lang("App.settings.{$type}_format") . ': ' . lang($problem);
            }
        }

        if (strcasecmp($settings['incoming_format'], $settings['outgoing_format']) === 0) {
            $errors['outgoing_format'] ??= lang('App.settings.formatSame');
        }

        return [$settings, $errors];
    }

    private function wholeNumber(string $name, int $min, int $max): ?int
    {
        $text = $this->postText($name);

        return ctype_digit($text) && strlen($text) <= 6 && (int) $text >= $min && (int) $text <= $max ? (int) $text : null;
    }
}
