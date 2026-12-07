<?php

namespace App\Services\Backup;

use Carbon\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

/**
 * Backs up uploaded application files (storage/app/public) into verified timestamped ZIP archives.
 */
class FileBackupService
{
    public function __construct(private readonly ZipArchiveHelper $zipHelper = new ZipArchiveHelper())
    {
    }

    /**
     * @return array{
     *   status: string,
     *   source: string,
     *   filename: ?string,
     *   path: ?string,
     *   size_bytes: int,
     *   sha256: ?string,
     *   file_count: int,
     *   created_at: string,
     *   error: ?string
     * }
     */
    public function backup(?string $sourceDir = null, ?string $targetDir = null, ?Carbon $timestamp = null): array
    {
        $source = $sourceDir ?? config('backup.source_files_path', storage_path('app/public'));
        $dir = $targetDir ?? config('backup.paths.files', storage_path('backups/files'));
        $createdAt = ($timestamp ?? now())->toIso8601String();

        if (!is_dir($source)) {
            $err = "Uploaded files directory does not exist: {$source}";
            Log::channel('backup')->error('File backup failed', ['source' => $source, 'error' => $err]);
            return $this->failedResult($source, $createdAt, $err);
        }

        File::ensureDirectoryExists($dir);
        $finalPath = BackupPathHelper::uniqueTimestampedPath($dir, 'omcmis_files', 'zip', $timestamp);

        $excludes = [
            '.gitignore',
            '.env',
            '.env.*',
            '*.tmp',
            '*.temp',
            '*.log',
            '*.zip',
            '*.sql',
            'cache',
            'logs',
            'backups',
            'tmp',
        ];

        try {
            $fileCount = $this->zipHelper->createZip($source, $finalPath, $excludes);
            $sizeBytes = (int) filesize($finalPath);
            $sha256 = strtoupper((string) hash_file('sha256', $finalPath));

            Log::channel('backup')->info('Uploaded files backup created', [
                'filename'   => basename($finalPath),
                'file_count' => $fileCount,
                'size_bytes' => $sizeBytes,
                'sha256'     => $sha256,
            ]);

            return [
                'status'     => 'SUCCESS',
                'source'     => $source,
                'filename'   => basename($finalPath),
                'path'       => $finalPath,
                'size_bytes' => $sizeBytes,
                'sha256'     => $sha256,
                'file_count' => $fileCount,
                'created_at' => $createdAt,
                'error'      => null,
            ];
        } catch (\Throwable $e) {
            Log::channel('backup')->error('File backup failed', [
                'source' => $source,
                'error'  => $e->getMessage(),
            ]);

            return $this->failedResult($source, $createdAt, $e->getMessage());
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function failedResult(string $source, string $createdAt, string $error): array
    {
        return [
            'status'     => 'FAILED',
            'source'     => $source,
            'filename'   => null,
            'path'       => null,
            'size_bytes' => 0,
            'sha256'     => null,
            'file_count' => 0,
            'created_at' => $createdAt,
            'error'      => $error,
        ];
    }
}
