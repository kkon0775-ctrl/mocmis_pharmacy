<?php

namespace App\Services\Backup;

use Carbon\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Generates and reads JSON backup manifests without storing secrets or credentials.
 */
class BackupManifestService
{
    /**
     * Write a JSON manifest for a backup run and return its file path and decoded payload.
     *
     * @param  array<string, mixed>|null  $dbResult
     * @param  array<string, mixed>|null  $fileResult
     * @return array{path: string, payload: array<string, mixed>}
     */
    public function create(
        ?array $dbResult,
        ?array $fileResult,
        string $status,
        ?string $manifestDir = null,
        ?Carbon $timestamp = null
    ): array {
        $dir = $manifestDir ?? config('backup.paths.manifests', storage_path('backups/manifests'));
        File::ensureDirectoryExists($dir);

        $now = $timestamp ?? now();
        $backupId = 'bkp_' . $now->format('Ymd_His') . '_' . Str::lower(Str::random(6));
        $path = BackupPathHelper::uniqueTimestampedPath($dir, 'omcmis_manifest', 'json', $now);

        $payload = [
            'backup_id'           => $backupId,
            'created_at'          => $now->toIso8601String(),
            'database'            => $dbResult['database'] ?? config('database.connections.mysql.database', 'omcmis_pharmacy'),
            'database_backup'     => $dbResult['filename'] ?? null,
            'database_size_bytes' => (int) ($dbResult['size_bytes'] ?? 0),
            'database_sha256'     => $dbResult['sha256'] ?? null,
            'files_backup'        => $fileResult['filename'] ?? null,
            'files_size_bytes'    => (int) ($fileResult['size_bytes'] ?? 0),
            'files_sha256'        => $fileResult['sha256'] ?? null,
            'files_count'         => (int) ($fileResult['file_count'] ?? 0),
            'status'              => $status,
        ];

        if (!empty($dbResult['error']) || !empty($fileResult['error'])) {
            $payload['errors'] = array_values(array_filter([
                $dbResult['error'] ?? null,
                $fileResult['error'] ?? null,
            ]));
        }

        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($json === false || file_put_contents($path, $json . PHP_EOL) === false) {
            throw new RuntimeException("Unable to write backup manifest at {$path}");
        }

        return ['path' => $path, 'payload' => $payload];
    }

    /**
     * Load and decode an existing manifest JSON file.
     *
     * @return array<string, mixed>
     */
    public function read(string $manifestPath): array
    {
        if (!is_file($manifestPath)) {
            throw new RuntimeException("Manifest file not found: {$manifestPath}");
        }

        $raw = file_get_contents($manifestPath);
        $decoded = $raw !== false ? json_decode($raw, true) : null;

        if (!is_array($decoded)) {
            throw new RuntimeException("Invalid JSON inside manifest: {$manifestPath}");
        }

        return $decoded;
    }

    /**
     * Find the newest manifest file in the manifests directory.
     */
    public function latestPath(?string $manifestDir = null): ?string
    {
        $dir = $manifestDir ?? config('backup.paths.manifests', storage_path('backups/manifests'));
        if (!is_dir($dir)) {
            return null;
        }

        $files = glob($dir . DIRECTORY_SEPARATOR . 'omcmis_manifest_*.json') ?: [];
        if (empty($files)) {
            return null;
        }

        rsort($files);

        return $files[0];
    }

    /**
     * Persist updated verification status onto an existing manifest.
     *
     * @param  array<string, mixed>  $updates
     * @return array<string, mixed>
     */
    public function updateStatus(string $manifestPath, string $status, array $updates = []): array
    {
        $payload = $this->read($manifestPath);
        $payload['status'] = $status;
        $payload = array_merge($payload, $updates);

        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        file_put_contents($manifestPath, $json . PHP_EOL);

        return $payload;
    }
}
