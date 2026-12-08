<?php

namespace App\Services\Backup;

use Carbon\Carbon;
use Closure;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use RuntimeException;

/**
 * Safely creates non-overwriting MySQL backups using mysqldump and temporary option files.
 */
class DatabaseBackupService
{
    private ?Closure $runner;

    public function __construct(?Closure $runner = null)
    {
        $this->runner = $runner;
    }

    /**
     * Generate a verified MySQL dump in the configured database backup folder.
     *
     * @return array{
     *   status: string,
     *   database: string,
     *   filename: ?string,
     *   path: ?string,
     *   size_bytes: int,
     *   sha256: ?string,
     *   created_at: string,
     *   error: ?string
     * }
     */
    public function backup(?string $connectionName = null, ?string $targetDir = null, ?Carbon $timestamp = null): array
    {
        $connectionName ??= config('database.default', 'mysql');
        $connConfig = config("database.connections.{$connectionName}", []);
        $databaseName = (string) ($connConfig['database'] ?? 'omcmis_pharmacy');
        $dir = $targetDir ?? config('backup.paths.database', storage_path('backups/database'));
        $createdAt = ($timestamp ?? now())->toIso8601String();

        if (($connConfig['driver'] ?? 'mysql') !== 'mysql') {
            return $this->failedResult($databaseName, $createdAt, "Unsupported database driver for mysqldump: " . ($connConfig['driver'] ?? 'unknown'));
        }

        $finalPath = BackupPathHelper::uniqueTimestampedPath($dir, 'omcmis_db', 'sql', $timestamp);
        $tmpDir = $dir . DIRECTORY_SEPARATOR . '.tmp';
        File::ensureDirectoryExists($tmpDir);
        $tmpSqlPath = $tmpDir . DIRECTORY_SEPARATOR . basename($finalPath) . '.tmp.' . bin2hex(random_bytes(4));
        $defaultsFile = null;

        try {
            $defaultsFile = BackupPathHelper::createMysqlDefaultsFile($connConfig);
            $mysqldumpBin = (string) config('backup.mysqldump_binary', 'mysqldump');

            $command = [
                $mysqldumpBin,
                "--defaults-extra-file={$defaultsFile}",
                '--single-transaction',
                '--routines',
                '--triggers',
                '--quick',
                '--hex-blob',
                '--set-gtid-purged=OFF',
                "--result-file={$tmpSqlPath}",
                $databaseName,
            ];

            $result = $this->executeDump($command, $tmpSqlPath, $databaseName);

            if (!$result['successful']) {
                throw new RuntimeException($result['error'] ?: 'mysqldump command exited with non-zero status.');
            }

            if (!is_file($tmpSqlPath) || filesize($tmpSqlPath) === 0) {
                throw new RuntimeException('mysqldump completed but produced an empty or missing SQL file.');
            }

            $head = @file_get_contents($tmpSqlPath, false, null, 0, 16384);
            if ($head === false || (!str_contains($head, 'CREATE TABLE') && !str_contains($head, 'MySQL dump'))) {
                throw new RuntimeException('Generated SQL dump lacks recognizable schema/header content.');
            }

            if (file_exists($finalPath)) {
                throw new RuntimeException("Refusing to overwrite existing backup file: {$finalPath}");
            }

            if (!@rename($tmpSqlPath, $finalPath)) {
                throw new RuntimeException("Unable to finalize database backup file at {$finalPath}");
            }

            $sizeBytes = (int) filesize($finalPath);
            $sha256 = strtoupper((string) hash_file('sha256', $finalPath));

            Log::channel('backup')->info('Database backup created', [
                'database' => $databaseName,
                'filename' => basename($finalPath),
                'size_bytes' => $sizeBytes,
                'sha256' => $sha256,
            ]);

            return [
                'status'     => 'SUCCESS',
                'database'   => $databaseName,
                'filename'   => basename($finalPath),
                'path'       => $finalPath,
                'size_bytes' => $sizeBytes,
                'sha256'     => $sha256,
                'created_at' => $createdAt,
                'error'      => null,
            ];
        } catch (\Throwable $e) {
            BackupPathHelper::cleanupTempFile($tmpSqlPath);

            Log::channel('backup')->error('Database backup failed', [
                'database' => $databaseName,
                'error'    => $e->getMessage(),
            ]);

            return $this->failedResult($databaseName, $createdAt, $e->getMessage());
        } finally {
            BackupPathHelper::cleanupTempFile($defaultsFile);
        }
    }

    /**
     * @param  array<int, string>  $command
     * @return array{successful: bool, error: ?string}
     */
    private function executeDump(array $command, string $tmpSqlPath, string $databaseName): array
    {
        if ($this->runner !== null) {
            return ($this->runner)($command, $tmpSqlPath, $databaseName);
        }

        $process = Process::timeout(300)->run($command);

        return [
            'successful' => $process->successful(),
            'error'      => $process->successful() ? null : trim($process->errorOutput() ?: $process->output()),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function failedResult(string $databaseName, string $createdAt, string $error): array
    {
        return [
            'status'     => 'FAILED',
            'database'   => $databaseName,
            'filename'   => null,
            'path'       => null,
            'size_bytes' => 0,
            'sha256'     => null,
            'created_at' => $createdAt,
            'error'      => $error,
        ];
    }
}
