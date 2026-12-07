<?php

namespace App\Services\Backup;

use Carbon\Carbon;
use Illuminate\Support\Facades\File;
use RuntimeException;

/**
 * Shared filesystem, unique-naming, and credential-file helpers for backup/restore services.
 */
class BackupPathHelper
{
    /**
     * Generate a guaranteed non-colliding file path in $directory for a timestamped artifact.
     */
    public static function uniqueTimestampedPath(string $directory, string $prefix, string $extension, ?Carbon $timestamp = null): string
    {
        File::ensureDirectoryExists($directory);
        $stamp = ($timestamp ?? now())->format('Y-m-d_H-i-s');
        $ext = ltrim($extension, '.');

        $candidate = $directory . DIRECTORY_SEPARATOR . "{$prefix}_{$stamp}.{$ext}";
        $suffix = 1;

        while (file_exists($candidate)) {
            $candidate = sprintf('%s%s%s_%s_%02d.%s', $directory, DIRECTORY_SEPARATOR, $prefix, $stamp, $suffix, $ext);
            $suffix++;
        }

        return $candidate;
    }

    /**
     * Create a temporary MySQL option file (--defaults-extra-file) so credentials
     * are never passed in process command lines or exposed in logs.
     */
    public static function createMysqlDefaultsFile(array $connectionConfig): string
    {
        $tmpDir = sys_get_temp_dir();
        $tmpFile = tempnam($tmpDir, 'omcmis_my_');

        if ($tmpFile === false) {
            throw new RuntimeException('Unable to allocate temporary MySQL option file.');
        }

        $escapeIni = static fn (string $val): string => '"' . str_replace(['\\', '"', "\n", "\r"], ['\\\\', '\\"', '', ''], $val) . '"';

        $lines = [
            '[client]',
            'host=' . $escapeIni((string) ($connectionConfig['host'] ?? '127.0.0.1')),
            'port=' . (int) ($connectionConfig['port'] ?? 3306),
            'user=' . $escapeIni((string) ($connectionConfig['username'] ?? '')),
        ];

        $password = (string) ($connectionConfig['password'] ?? '');
        if ($password !== '') {
            $lines[] = 'password=' . $escapeIni($password);
        }

        file_put_contents($tmpFile, implode(PHP_EOL, $lines) . PHP_EOL);
        @chmod($tmpFile, 0600);

        return $tmpFile;
    }

    /**
     * Remove a temporary file cleanly if it exists.
     */
    public static function cleanupTempFile(?string $path): void
    {
        if ($path !== null && $path !== '' && is_file($path)) {
            @unlink($path);
        }
    }
}
