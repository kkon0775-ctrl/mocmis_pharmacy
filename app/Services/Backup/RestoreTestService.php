<?php

namespace App\Services\Backup;

use Closure;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use InvalidArgumentException;
use PDO;
use RuntimeException;

/**
 * Safely restores backups ONLY into an isolated test/staging MySQL database and staging file directory.
 * Strictly refuses any protected or non-test target database (including omcmis_pharmacy).
 */
class RestoreTestService
{
    private ?Closure $sqlRunner;

    public function __construct(
        private readonly BackupVerificationService $verificationService = new BackupVerificationService(),
        private readonly ZipArchiveHelper $zipHelper = new ZipArchiveHelper(),
        ?Closure $sqlRunner = null,
    ) {
        $this->sqlRunner = $sqlRunner;
    }

    /**
     * Validate that $targetDb is strictly an isolated test/staging schema, never production.
     */
    public function assertSafeTestDatabaseName(string $targetDb): void
    {
        $normalized = strtolower(trim($targetDb));

        if ($normalized === '' || !preg_match('/^[a-z0-9_]+$/', $normalized)) {
            throw new InvalidArgumentException("Invalid target database identifier: '{$targetDb}'.");
        }

        $protected = array_map(
            'strtolower',
            array_filter([
                ...config('backup.protected_databases', ['omcmis_pharmacy', 'mysql', 'information_schema', 'performance_schema', 'sys']),
                (string) config('database.connections.mysql.database', 'omcmis_pharmacy'),
            ])
        );

        if (in_array($normalized, $protected, true)) {
            throw new InvalidArgumentException("ABORT RESTORE: Target database '{$targetDb}' is protected / original database.");
        }

        $suffixes = config('backup.allowed_restore_suffixes', ['_test', '_staging']);
        $matchesSuffix = false;
        foreach ($suffixes as $suffix) {
            if (str_ends_with($normalized, strtolower($suffix)) || str_contains($normalized, strtolower($suffix) . '_')) {
                $matchesSuffix = true;
                break;
            }
        }

        if (!$matchesSuffix) {
            throw new InvalidArgumentException(
                "ABORT RESTORE: Target database '{$targetDb}' must clearly indicate a test/staging database (_test or _staging)."
            );
        }
    }

    /**
     * Verify manifest + restore into isolated staging DB & staging files dir + verify integrity.
     *
     * @return array<string, mixed>
     */
    public function restoreToStaging(
        string $manifestPath,
        string $targetDb = 'omcmis_restore_test',
        ?string $filesTargetDir = null,
        bool $allowOverwriteExisting = false,
        ?string $dbDir = null,
        ?string $filesDir = null,
    ): array {
        $this->assertSafeTestDatabaseName($targetDb);

        $dbDir ??= config('backup.paths.database', storage_path('backups/database'));
        $filesDir ??= config('backup.paths.files', storage_path('backups/files'));
        $filesTargetDir ??= config('backup.paths.root', storage_path('backups')) . DIRECTORY_SEPARATOR . 'restore_staging_' . now()->format('Y-m-d_H-i-s');

        $verification = $this->verificationService->verifyManifest($manifestPath, $dbDir, $filesDir);
        if ($verification['status'] !== BackupVerificationService::STATUS_SUCCESS) {
            throw new RuntimeException(
                'Restore aborted: backup verification failed (' . $verification['status'] . '): ' . implode('; ', $verification['errors'])
            );
        }

        $manifest = $verification['manifest'];
        $sqlPath = $dbDir . DIRECTORY_SEPARATOR . basename((string) $manifest['database_backup']);
        $zipPath = $filesDir . DIRECTORY_SEPARATOR . basename((string) $manifest['files_backup']);

        $connConfig = config('database.connections.mysql', []);
        $defaultsFile = null;

        try {
            $pdo = $this->connectMysqlServer($connConfig);

            $exists = (bool) $pdo->query(
                'SELECT COUNT(*) FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = ' . $pdo->quote($targetDb)
            )->fetchColumn();

            if ($exists && !$allowOverwriteExisting) {
                throw new RuntimeException(
                    "Staging database '{$targetDb}' already exists. Pass --force-staging-overwrite to refresh the isolated staging schema."
                );
            }

            if ($exists && $allowOverwriteExisting) {
                $pdo->exec("DROP DATABASE `{$targetDb}`");
            }

            $pdo->exec("CREATE DATABASE `{$targetDb}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

            $defaultsFile = BackupPathHelper::createMysqlDefaultsFile($connConfig);
            $mysqlBin = (string) config('backup.mysql_binary', 'mysql');

            $this->importSql($mysqlBin, $defaultsFile, $targetDb, $sqlPath);

            // Inspect restored staging DB
            $pdo->exec("USE `{$targetDb}`");
            $tables = $pdo->query("SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = " . $pdo->quote($targetDb) . " ORDER BY TABLE_NAME")->fetchAll(PDO::FETCH_COLUMN);

            $counts = [];
            foreach (['medicines', 'medicine_categories', 'medicine_batches', 'stock_movements', 'stock_receivings', 'stock_issuings', 'users', 'roles', 'permissions', 'audit_logs'] as $tbl) {
                if (in_array($tbl, $tables, true)) {
                    $counts[$tbl] = (int) $pdo->query("SELECT COUNT(*) FROM `{$tbl}`")->fetchColumn();
                }
            }

            $orphanBatches = (int) $pdo->query('SELECT COUNT(*) FROM medicine_batches b LEFT JOIN medicines m ON b.medicine_id = m.id WHERE m.id IS NULL')->fetchColumn();
            $orphanRoleUsers = (int) $pdo->query('SELECT COUNT(*) FROM role_user ru LEFT JOIN users u ON ru.user_id = u.id LEFT JOIN roles r ON ru.role_id = r.id WHERE u.id IS NULL OR r.id IS NULL')->fetchColumn();

            // Extract & verify uploaded files in isolated staging path
            $extractedCount = $this->zipHelper->extractZip($zipPath, $filesTargetDir);

            $report = [
                'status'                   => 'SUCCESS',
                'target_database'          => $targetDb,
                'files_target_dir'         => $filesTargetDir,
                'manifest_id'              => $manifest['backup_id'],
                'database_sha256_verified' => $verification['checks']['database_sha256_match'],
                'files_sha256_verified'    => $verification['checks']['files_sha256_match'],
                'restored_table_count'     => count($tables),
                'restored_counts'          => $counts,
                'orphan_batches'           => $orphanBatches,
                'orphan_role_users'        => $orphanRoleUsers,
                'extracted_files_count'    => $extractedCount,
                'original_db_untouched'    => true,
            ];

            Log::channel('backup')->info('Isolated staging restore verification passed', $report);

            return $report;
        } finally {
            BackupPathHelper::cleanupTempFile($defaultsFile);
        }
    }

    private function connectMysqlServer(array $connConfig): PDO
    {
        $host = (string) ($connConfig['host'] ?? '127.0.0.1');
        $port = (int) ($connConfig['port'] ?? 3306);
        $user = (string) ($connConfig['username'] ?? 'root');
        $pass = (string) ($connConfig['password'] ?? '');

        return new PDO(
            "mysql:host={$host};port={$port};charset=utf8mb4",
            $user,
            $pass,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
    }

    private function importSql(string $mysqlBin, string $defaultsFile, string $targetDb, string $sqlPath): void
    {
        if ($this->sqlRunner !== null) {
            ($this->sqlRunner)($mysqlBin, $defaultsFile, $targetDb, $sqlPath);
            return;
        }

        $sqlStream = fopen($sqlPath, 'rb');
        if ($sqlStream === false) {
            throw new RuntimeException("Unable to open SQL dump for restore: {$sqlPath}");
        }

        try {
            $process = Process::timeout(300)
                ->input($sqlStream)
                ->run([
                    $mysqlBin,
                    "--defaults-extra-file={$defaultsFile}",
                    $targetDb,
                ]);

            if (!$process->successful()) {
                throw new RuntimeException('MySQL restore failed: ' . trim($process->errorOutput() ?: $process->output()));
            }
        } finally {
            fclose($sqlStream);
        }
    }
}
