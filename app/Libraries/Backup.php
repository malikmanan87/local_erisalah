<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use Config\Backup as BackupConfig;
use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;

/**
 * Copies of the database, and one shared copy of the uploaded files. An uploaded file never changes,
 * so it is copied only once, however many copies of the database there are.
 *
 *     <directory>/database/20261231-023000.sql.gz    The database
 *     <directory>/database/20261231-023000.json      Written last, so without it the copy is not complete
 *     <directory>/uploads/                           The files
 */
class Backup
{
    private const CHUNK = 1024 * 1024;

    private readonly string $directory;

    public function __construct(
        private readonly BaseConnection $db,
        private readonly BackupConfig $config,
        private readonly string $uploads = WRITEPATH . 'uploads/',
    ) {
        $this->directory = rtrim($config->directory, '/\\') . '/';
    }

    /**
     * @param bool $prune Also remove the oldest copies beyond the number to keep
     *
     * @return string Name of the new copy
     */
    public function create(bool $prune = true): string
    {
        $this->makeFolder($this->directory . 'database');
        $lock = fopen($this->directory . '.lock', 'c');

        if ($lock === false || ! flock($lock, LOCK_EX | LOCK_NB)) {
            throw new RuntimeException('Another backup is still running.');
        }

        try {
            $name = date('Ymd-His');

            if (is_file($this->path($name, 'json'))) {
                throw new RuntimeException("Backup {$name} already exists.");
            }

            // The database first: every file it mentions is then already on disk.
            $this->dump($this->path($name, 'sql.gz'));
            $manifest = [
                'created_at' => date('Y-m-d H:i:s'),
                'database'   => $this->db->getDatabase(),
                'sql_sha256' => hash_file('sha256', $this->path($name, 'sql.gz')),
                'files'      => $this->copyFiles($this->uploads, $this->directory . 'uploads/'),
            ];
            $this->write($this->path($name, 'json'), json_encode($manifest, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            if ($prune) {
                foreach (array_slice($this->names(), max(1, $this->config->keep)) as $old) {
                    unlink($this->path($old, 'json'));
                    unlink($this->path($old, 'sql.gz'));
                }
            }

            return $name;
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /**
     * @return list<string> Complete copies, newest first
     */
    public function names(): array
    {
        $names = array_map(static fn (string $path): string => basename($path, '.json'), glob($this->directory . 'database/*.json') ?: []);
        rsort($names);

        return $names;
    }

    /**
     * Really loads the copy, into a temporary database, and compares every PDF with its checksum.
     *
     * @return array{letters: int, attachments: int, problems: list<string>}
     */
    public function verify(string $name): array
    {
        $this->manifest($name);
        $check = $this->db->getDatabase() . '_backup_check';
        $id    = $this->db->escapeIdentifier($check);

        $this->db->query("DROP DATABASE IF EXISTS {$id}");
        $this->db->query("CREATE DATABASE {$id} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

        try {
            $this->import($name, $check);
            $attachments = $this->db->query("SELECT stored_name, sha256 FROM {$id}.attachments")->getResultArray();
            $logo        = $this->db->query("SELECT logo_file FROM {$id}.system_settings")->getRowArray()['logo_file'] ?? '';
            $problems    = [];

            foreach ($attachments as $file) {
                $path = $this->directory . 'uploads/letters/' . $file['stored_name'];

                if (! is_file($path)) {
                    $problems[] = "Missing file: {$file['stored_name']}";
                } elseif (hash_file('sha256', $path) !== $file['sha256']) {
                    $problems[] = "Damaged file: {$file['stored_name']}";
                }
            }

            if ($logo !== '' && ! is_file($this->directory . 'uploads/logo/' . $logo)) {
                $problems[] = "Missing file: {$logo}";
            }

            return [
                'letters'     => (int) $this->db->query("SELECT COUNT(*) AS total FROM {$id}.letters")->getRowArray()['total'],
                'attachments' => count($attachments),
                'problems'    => $problems,
            ];
        } finally {
            $this->db->query("DROP DATABASE IF EXISTS {$id}");
        }
    }

    /**
     * Replaces the whole database. Files that are not in the copy are left alone.
     *
     * @return string Name of the copy made of the situation just before
     */
    public function restore(string $name): string
    {
        $manifest = $this->manifest($name);
        $problems = $this->verify($name)['problems'];

        if ($problems !== []) {
            throw new RuntimeException("Backup {$name} is not complete. " . implode('. ', $problems));
        }

        // Without pruning, which could remove the very copy that is needed now.
        $before = $this->create(false);

        $this->copyFiles($this->directory . 'uploads/', $this->uploads, $manifest['files']);
        // Otherwise a remembered list of tables could miss one.
        $this->db->resetDataCache();
        $this->db->query('SET FOREIGN_KEY_CHECKS = 0');

        foreach ($this->db->listTables() as $table) {
            $this->db->query('DROP TABLE ' . $this->db->escapeIdentifier($table));
        }

        $this->db->query('SET FOREIGN_KEY_CHECKS = 1');
        $this->import($name, $this->db->getDatabase());
        $this->db->resetDataCache();

        return $before;
    }

    /**
     * @return array{created_at: string, database: string, sql_sha256: string, files: array<string, int>}
     */
    private function manifest(string $name): array
    {
        if (! in_array($name, $this->names(), true)) {
            throw new RuntimeException("There is no complete backup named \"{$name}\".");
        }

        $manifest = json_decode((string) file_get_contents($this->path($name, 'json')), true, 512, JSON_THROW_ON_ERROR);

        if (! is_file($this->path($name, 'sql.gz')) || hash_file('sha256', $this->path($name, 'sql.gz')) !== $manifest['sql_sha256']) {
            throw new RuntimeException("The database file of backup {$name} is damaged.");
        }

        return $manifest;
    }

    private function dump(string $target): void
    {
        $partial = $target . '.partial';
        $zip     = gzopen($partial, 'wb6');

        if ($zip === false) {
            throw new RuntimeException("Cannot write {$partial}.");
        }

        $last = '';

        try {
            $this->client('mysqldump', [
                '--single-transaction', '--quick', '--hex-blob', '--no-tablespaces', '--set-gtid-purged=OFF', '--default-character-set=utf8mb4', $this->db->getDatabase(),
            ], static function ($input, $output) use ($zip, &$last): void {
                fclose($input);

                while (! feof($output)) {
                    $chunk = (string) fread($output, self::CHUNK);

                    // For example when the disk is full.
                    if (gzwrite($zip, $chunk) !== strlen($chunk)) {
                        throw new RuntimeException('The database copy could not be written.');
                    }

                    $last = substr($last . $chunk, -200);
                }
            });

            if (! str_contains($last, 'Dump completed')) {
                throw new RuntimeException('The database copy is not complete.');
            }

            gzclose($zip);
            $zip = null;

            if (! rename($partial, $target)) {
                throw new RuntimeException("Cannot write {$target}.");
            }
        } finally {
            if ($zip !== null) {
                gzclose($zip);
            }

            if (is_file($partial)) {
                unlink($partial);
            }
        }
    }

    private function import(string $name, string $database): void
    {
        $this->client('mysql', ['--default-character-set=utf8mb4', $database], function ($input) use ($name): void {
            $zip = gzopen($this->path($name, 'sql.gz'), 'rb');

            while (! gzeof($zip)) {
                $chunk = (string) gzread($zip, self::CHUNK);

                // Fails when mysql stopped because of an error; client() then reports what it said.
                if (@fwrite($input, $chunk) !== strlen($chunk)) {
                    break;
                }
            }

            gzclose($zip);
            fclose($input);
        });
    }

    /**
     * Runs a MySQL program. The password goes through a private file, because everyone on the
     * server can see the arguments of a running program.
     *
     * @param list<string>                       $arguments
     * @param callable(resource, resource): void $work      Gets what the program reads and what it writes
     */
    private function client(string $program, array $arguments, callable $work): void
    {
        $folder = rtrim($this->config->binaries, '/\\');
        $login  = $this->temporaryFile();
        $errors = $this->temporaryFile();
        $quote  = static fn (int|string $value): string => '"' . addcslashes((string) $value, '\\"') . '"';

        try {
            file_put_contents($login, "[client]\nhost={$quote($this->db->hostname)}\nport={$quote($this->db->port ?: 3306)}\nuser={$quote($this->db->username)}\npassword={$quote($this->db->password)}\n");
            $process = @proc_open(
                [($folder === '' ? '' : $folder . '/') . $program, "--defaults-extra-file={$login}", ...$arguments],
                [['pipe', 'r'], ['pipe', 'w'], ['file', $errors, 'w']],
                $pipes,
            );

            if ($process === false) {
                throw new RuntimeException("{$program} could not be started. Check backup.binaries in .env.");
            }

            try {
                $work($pipes[0], $pipes[1]);
            } finally {
                foreach ($pipes as $pipe) {
                    if (is_resource($pipe)) {
                        fclose($pipe);
                    }
                }

                $code = proc_close($process);
            }

            if ($code !== 0) {
                throw new RuntimeException("{$program} failed: " . trim((string) file_get_contents($errors)));
            }
        } finally {
            unlink($login);
            unlink($errors);
        }
    }

    /**
     * @param array<string, int>|null $only Sizes by path; null for every file
     *
     * @return array<string, int> Size of every file that was asked for, by path
     */
    private function copyFiles(string $from, string $to, ?array $only = null): array
    {
        $files = $only ?? $this->sizes($from);

        foreach ($files as $path => $size) {
            $target = $to . $path;

            if (is_file($target) && filesize($target) === $size) {
                continue;
            }

            // An upload that was refused, or an old logo, may have been removed in the meantime.
            if ($only === null && ! is_file($from . $path)) {
                unset($files[$path]);

                continue;
            }

            $this->makeFolder(dirname($target));

            // A copy that is cut short never gets the real name.
            if (! copy($from . $path, $target . '.partial') || hash_file('sha256', $from . $path) !== hash_file('sha256', $target . '.partial') || ! rename($target . '.partial', $target)) {
                throw new RuntimeException("{$path} could not be copied.");
            }
        }

        return $files;
    }

    /**
     * @return array<string, int>
     */
    private function sizes(string $folder): array
    {
        $sizes = [];

        if (is_dir($folder)) {
            foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS)) as $file) {
                if ($file->isFile() && $file->getFilename() !== 'index.html') {
                    $sizes[str_replace('\\', '/', substr($file->getPathname(), strlen($folder)))] = $file->getSize();
                }
            }
        }

        ksort($sizes);

        return $sizes;
    }

    private function path(string $name, string $extension): string
    {
        return "{$this->directory}database/{$name}.{$extension}";
    }

    private function write(string $path, string $content): void
    {
        if (file_put_contents($path . '.partial', $content) !== strlen($content) || ! rename($path . '.partial', $path)) {
            throw new RuntimeException("Cannot write {$path}.");
        }
    }

    /**
     * Only for the account that runs the backup: the copies contain confidential letters.
     */
    private function makeFolder(string $folder): void
    {
        if (! is_dir($folder) && ! mkdir($folder, str_starts_with($folder, $this->directory) ? 0700 : 0755, true) && ! is_dir($folder)) {
            throw new RuntimeException("Cannot create {$folder}.");
        }
    }

    private function temporaryFile(): string
    {
        // tempnam() makes the file readable for its owner only.
        return tempnam(sys_get_temp_dir(), 'erisalah') ?: throw new RuntimeException('Cannot create a temporary file.');
    }
}
