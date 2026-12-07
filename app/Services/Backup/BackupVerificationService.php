<?php

namespace App\Services\Backup;

use Illuminate\Support\Facades\Log;

/**
 * Verifies backup manifests, file sizes, SHA256 checksums, SQL structure, and ZIP CRC32 integrity.
 */
class BackupVerificationService
{
    public const STATUS_SUCCESS = 'SUCCESS';
    public const STATUS_FAILED = 'FAILED';
    public const STATUS_INCOMPLETE = 'INCOMPLETE';
    public const STATUS_VERIFICATION_FAILED = 'VERIFICATION_FAILED';

    public function __construct(
        private readonly BackupManifestService $manifestService = new BackupManifestService(),
        private readonly ZipArchiveHelper $zipHelper = new ZipArchiveHelper(),
    ) {
    }

    /**
     * @return array{
     *   status: string,
     *   manifest_path: string,
     *   checks: array<string, bool>,
     *   errors: array<int, string>,
     *   manifest: array<string, mixed>
     * }
     */
    public function verifyManifest(
        string $manifestPath,
        ?string $dbDir = null,
        ?string $filesDir = null
    ): array {
        $dbDir ??= config('backup.paths.database', storage_path('backups/database'));
        $filesDir ??= config('backup.paths.files', storage_path('backups/files'));

        $checks = [
            'manifest_valid'       => false,
            'database_exists'      => false,
            'database_non_empty'   => false,
            'database_size_match'  => false,
            'database_sha256_match'=> false,
            'database_sql_valid'   => false,
            'files_exists'         => false,
            'files_non_empty'      => false,
            'files_size_match'     => false,
            'files_sha256_match'   => false,
            'files_zip_integrity'  => false,
        ];
        $errors = [];

        try {
            $manifest = $this->manifestService->read($manifestPath);
            $checks['manifest_valid'] = !empty($manifest['backup_id']);
        } catch (\Throwable $e) {
            return [
                'status'        => self::STATUS_VERIFICATION_FAILED,
                'manifest_path' => $manifestPath,
                'checks'        => $checks,
                'errors'        => [$e->getMessage()],
                'manifest'      => [],
            ];
        }

        if (empty($manifest['database_backup']) || empty($manifest['files_backup'])) {
            $errors[] = 'Manifest is missing database_backup or files_backup reference.';
            return $this->finalize($manifestPath, $manifest, $checks, $errors, self::STATUS_INCOMPLETE);
        }

        // 1. Verify database SQL dump
        $sqlPath = $dbDir . DIRECTORY_SEPARATOR . basename((string) $manifest['database_backup']);
        if (is_file($sqlPath)) {
            $checks['database_exists'] = true;
            $actualSize = (int) filesize($sqlPath);
            $checks['database_non_empty'] = $actualSize > 0;
            $checks['database_size_match'] = $actualSize === (int) ($manifest['database_size_bytes'] ?? -1);

            $actualSha = strtoupper((string) hash_file('sha256', $sqlPath));
            $checks['database_sha256_match'] = hash_equals(
                strtoupper((string) ($manifest['database_sha256'] ?? '')),
                $actualSha
            );

            $checks['database_sql_valid'] = $this->isSqlStructureValid($sqlPath);
            if (!$checks['database_non_empty']) {
                $errors[] = 'Database backup file is empty.';
            }
            if (!$checks['database_size_match']) {
                $errors[] = 'Database backup byte size differs from manifest.';
            }
            if (!$checks['database_sha256_match']) {
                $errors[] = 'Database backup SHA256 checksum mismatch.';
            }
            if (!$checks['database_sql_valid']) {
                $errors[] = 'Database backup file lacks valid SQL table structure.';
            }
        } else {
            $errors[] = "Database backup file missing: {$sqlPath}";
        }

        // 2. Verify uploaded files ZIP archive
        $zipPath = $filesDir . DIRECTORY_SEPARATOR . basename((string) $manifest['files_backup']);
        if (is_file($zipPath)) {
            $checks['files_exists'] = true;
            $zipSize = (int) filesize($zipPath);
            $checks['files_non_empty'] = $zipSize > 0;
            $checks['files_size_match'] = $zipSize === (int) ($manifest['files_size_bytes'] ?? -1);

            $zipSha = strtoupper((string) hash_file('sha256', $zipPath));
            $checks['files_sha256_match'] = hash_equals(
                strtoupper((string) ($manifest['files_sha256'] ?? '')),
                $zipSha
            );

            $zipCheck = $this->zipHelper->verifyZip($zipPath);
            $checks['files_zip_integrity'] = $zipCheck['valid']
                && $zipCheck['file_count'] === (int) ($manifest['files_count'] ?? $zipCheck['file_count']);

            if (!$checks['files_non_empty']) {
                $errors[] = 'Uploaded files ZIP archive is empty.';
            }
            if (!$checks['files_size_match']) {
                $errors[] = 'Uploaded files ZIP byte size differs from manifest.';
            }
            if (!$checks['files_sha256_match']) {
                $errors[] = 'Uploaded files ZIP SHA256 checksum mismatch.';
            }
            if (!$checks['files_zip_integrity']) {
                $errors[] = 'ZIP archive integrity check failed: ' . ($zipCheck['error'] ?? 'entry count mismatch');
            }
        } else {
            $errors[] = "Uploaded files ZIP archive missing: {$zipPath}";
        }

        $allPassed = !in_array(false, $checks, true);
        $status = $allPassed
            ? self::STATUS_SUCCESS
            : ((!$checks['database_exists'] || !$checks['files_exists']) ? self::STATUS_INCOMPLETE : self::STATUS_VERIFICATION_FAILED);

        return $this->finalize($manifestPath, $manifest, $checks, $errors, $status);
    }

    private function isSqlStructureValid(string $sqlPath): bool
    {
        $handle = @fopen($sqlPath, 'rb');
        if ($handle === false) {
            return false;
        }

        $hasCreate = false;
        while (!feof($handle)) {
            $chunk = fread($handle, 65536);
            if ($chunk === false) {
                break;
            }
            if (str_contains($chunk, 'CREATE TABLE')) {
                $hasCreate = true;
                break;
            }
        }
        fclose($handle);

        return $hasCreate;
    }

    /**
     * @param  array<string, mixed>  $manifest
     * @param  array<string, bool>  $checks
     * @param  array<int, string>  $errors
     * @return array<string, mixed>
     */
    private function finalize(string $manifestPath, array $manifest, array $checks, array $errors, string $status): array
    {
        Log::channel('backup')->info('Backup verification completed', [
            'manifest' => basename($manifestPath),
            'status'   => $status,
            'errors'   => $errors,
        ]);

        return [
            'status'        => $status,
            'manifest_path' => $manifestPath,
            'checks'        => $checks,
            'errors'        => $errors,
            'manifest'      => $manifest,
        ];
    }
}
