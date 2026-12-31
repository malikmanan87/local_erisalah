<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Throwable;

class BackupRestore extends BaseCommand
{
    protected $group       = 'eRisalah';
    protected $name        = 'backup:restore';
    protected $description = 'Replaces the current database with a backup. The current one is backed up first.';
    protected $usage       = 'backup:restore <name> --confirm <database>';
    protected $arguments   = ['name' => 'Name of the backup'];
    protected $options     = ['--confirm' => 'Name of the database that will be replaced'];

    public function run(array $params)
    {
        $database = db_connect()->getDatabase();

        if (! isset($params[0]) || ($params['confirm'] ?? CLI::getOption('confirm')) !== $database) {
            CLI::error("This replaces everything in \"{$database}\". To go on: php spark backup:restore <name> --confirm {$database}");
            CLI::write('Backups: ' . (implode(', ', service('backup')->names()) ?: 'none'));

            return EXIT_USER_INPUT;
        }

        try {
            $before = service('backup')->restore($params[0]);
        } catch (Throwable $e) {
            log_message('critical', 'Restore failed: ' . $e);
            CLI::error('Restore failed: ' . $e->getMessage());

            return EXIT_ERROR;
        }

        CLI::write("Restored {$params[0]}. The situation before is kept as {$before}.");
        CLI::write('If the system is newer than the backup, now run: php spark migrate');

        return EXIT_SUCCESS;
    }
}
