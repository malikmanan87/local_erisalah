<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Throwable;

class BackupCreate extends BaseCommand
{
    protected $group       = 'eRisalah';
    protected $name        = 'backup:create';
    protected $description = 'Copies the database and all uploaded files, and removes the oldest copies.';
    protected $usage       = 'backup:create';

    public function run(array $params)
    {
        try {
            CLI::write('Backup created: ' . service('backup')->create());
        } catch (Throwable $e) {
            log_message('critical', 'Backup failed: ' . $e);
            CLI::error('Backup failed: ' . $e->getMessage());

            return EXIT_ERROR;
        }

        return EXIT_SUCCESS;
    }
}
