<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Throwable;

class BackupVerify extends BaseCommand
{
    protected $group       = 'eRisalah';
    protected $name        = 'backup:verify';
    protected $description = 'Loads a backup into a temporary database and checks every PDF.';
    protected $usage       = 'backup:verify [name]';
    protected $arguments   = ['name' => 'Name of the backup; the newest one when left out'];

    public function run(array $params)
    {
        try {
            $name   = $params[0] ?? service('backup')->names()[0] ?? '';
            $result = service('backup')->verify($name);
        } catch (Throwable $e) {
            log_message('critical', 'Backup could not be verified: ' . $e);
            CLI::error('Backup could not be verified: ' . $e->getMessage());

            return EXIT_ERROR;
        }

        foreach ($result['problems'] as $problem) {
            log_message('critical', "Backup {$name}: {$problem}");
            CLI::error($problem);
        }

        CLI::write("Backup {$name}: {$result['letters']} letters, {$result['attachments']} PDF files, " . count($result['problems']) . ' problems.');

        return $result['problems'] === [] ? EXIT_SUCCESS : EXIT_ERROR;
    }
}
