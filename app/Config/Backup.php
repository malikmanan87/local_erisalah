<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Set these in .env, for example: backup.directory = /var/backups/erisalah
 */
class Backup extends BaseConfig
{
    /**
     * Preferably on another disk. Must never be inside the public folder.
     */
    public string $directory = WRITEPATH . 'backups';

    /**
     * Folder with mysql and mysqldump; empty when the system finds them by itself.
     */
    public string $binaries = '';

    /**
     * How many copies of the database are kept.
     */
    public int $keep = 30;
}
