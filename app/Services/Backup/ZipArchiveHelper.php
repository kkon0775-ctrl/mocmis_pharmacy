<?php

namespace App\Services\Backup;

use Illuminate\Support\Facades\File;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;

/**
 * Standards-compliant ZIP archive writer, CRC32 integrity verifier, and safe extractor.
 * Uses ext-zip when available and falls back to pure-PHP PKZIP (zlib) when ext-zip is disabled.
 */
class ZipArchiveHelper
{
    /**
     * Archive a source directory into a ZIP file atomically, returning the archived file count.
     *
     * @param  array<int, string>  $excludePatterns
     */
    public function createZip(string $sourceDir, string $zipPath, array $excludePatterns = []): int
    {
        if (!is_dir($sourceDir)) {
            throw new RuntimeException("Source directory does not exist: {$sourceDir}");
        }

        File::ensureDirectoryExists(dirname($zipPath));
        $tmpPath = $zipPath . '.tmp.' . bin2hex(random_bytes(4));
        $files = $this->collectFiles($sourceDir, $excludePatterns);

        try {
            if (class_exists(\ZipArchive::class)) {
                $this->writeWithZipArchive($tmpPath, $files);
            } else {
                $this->writePurePhpZip($tmpPath, $files);
            }

            $check = $this->verifyZip($tmpPath);
            if (!$check['valid']) {
                throw new RuntimeException('Generated ZIP failed self-verification: ' . ($check['error'] ?? 'Unknown error'));
            }

            if (!@rename($tmpPath, $zipPath)) {
                throw new RuntimeException("Failed moving temporary ZIP archive into {$zipPath}");
            }

            return count($files);
        } catch (\Throwable $e) {
            BackupPathHelper::cleanupTempFile($tmpPath);
            throw $e;
        }
    }

    /**
     * Verify ZIP container structure and CRC32/uncompressed sizes of every entry.
     *
     * @return array{valid: bool, file_count: int, error: ?string}
     */
    public function verifyZip(string $zipPath): array
    {
        if (!is_file($zipPath) || filesize($zipPath) === 0) {
            return ['valid' => false, 'file_count' => 0, 'error' => 'ZIP file missing or empty.'];
        }

        $raw = @file_get_contents($zipPath);
        if ($raw === false) {
            return ['valid' => false, 'file_count' => 0, 'error' => 'Unable to read ZIP file.'];
        }

        try {
            $entries = $this->parsePurePhpZip($raw);
            return ['valid' => true, 'file_count' => count($entries), 'error' => null];
        } catch (\Throwable $e) {
            return ['valid' => false, 'file_count' => 0, 'error' => $e->getMessage()];
        }
    }

    /**
     * Safely extract a verified ZIP archive into $destDir (blocking path traversal).
     */
    public function extractZip(string $zipPath, string $destDir): int
    {
        $verification = $this->verifyZip($zipPath);
        if (!$verification['valid']) {
            throw new RuntimeException('Cannot extract invalid ZIP archive: ' . ($verification['error'] ?? 'Unknown'));
        }

        $raw = file_get_contents($zipPath);
        $entries = $this->parsePurePhpZip($raw);
        File::ensureDirectoryExists($destDir);
        $realDest = realpath($destDir);

        foreach ($entries as $entry) {
            $relative = str_replace('\\', '/', $entry['name']);
            if ($relative === '' || str_contains($relative, '../') || str_starts_with($relative, '/')) {
                throw new RuntimeException("Unsafe ZIP entry path rejected: {$relative}");
            }

            $targetPath = $realDest . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
            File::ensureDirectoryExists(dirname($targetPath));
            file_put_contents($targetPath, $entry['content']);
        }

        return count($entries);
    }

    /**
     * @param  array<int, string>  $excludePatterns
     * @return array<int, array{absolute: string, relative: string}>
     */
    private function collectFiles(string $sourceDir, array $excludePatterns): array
    {
        $base = rtrim(realpath($sourceDir) ?: $sourceDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($base, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::LEAVES_ONLY
        );

        $collected = [];
        foreach ($iterator as $file) {
            if (!$file->isFile()) {
                continue;
            }

            $abs = $file->getRealPath() ?: $file->getPathname();
            $rel = str_replace('\\', '/', substr($abs, strlen($base)));

            if ($this->shouldExclude($rel, $file->getFilename(), $excludePatterns)) {
                continue;
            }

            $collected[] = ['absolute' => $abs, 'relative' => $rel];
        }

        usort($collected, static fn (array $a, array $b): int => strcmp($a['relative'], $b['relative']));

        return $collected;
    }

    /**
     * @param  array<int, string>  $patterns
     */
    private function shouldExclude(string $relativePath, string $filename, array $patterns): bool
    {
        foreach ($patterns as $pattern) {
            if (fnmatch($pattern, $filename) || fnmatch($pattern, $relativePath)) {
                return true;
            }
            foreach (explode('/', $relativePath) as $segment) {
                if (fnmatch($pattern, $segment)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param  array<int, array{absolute: string, relative: string}>  $files
     */
    private function writeWithZipArchive(string $zipPath, array $files): void
    {
        $zip = new \ZipArchive();
        $res = $zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        if ($res !== true) {
            throw new RuntimeException("ZipArchive failed to open {$zipPath} (code {$res}).");
        }

        foreach ($files as $file) {
            if (!$zip->addFile($file['absolute'], $file['relative'])) {
                $zip->close();
                throw new RuntimeException("Failed adding {$file['relative']} to ZIP archive.");
            }
        }

        if (!$zip->close()) {
            throw new RuntimeException("Failed finalizing ZIP archive {$zipPath}.");
        }
    }

    /**
     * Write a standard PKZIP archive using PHP zlib deflate + CRC32.
     *
     * @param  array<int, array{absolute: string, relative: string}>  $files
     */
    private function writePurePhpZip(string $zipPath, array $files): void
    {
        $handle = @fopen($zipPath, 'wb');
        if ($handle === false) {
            throw new RuntimeException("Unable to open temporary ZIP path: {$zipPath}");
        }

        $centralDir = '';
        $offset = 0;
        $entryCount = 0;

        try {
            foreach ($files as $file) {
                $data = @file_get_contents($file['absolute']);
                if ($data === false) {
                    throw new RuntimeException("Unable to read source file: {$file['absolute']}");
                }

                $name = $file['relative'];
                $nameLen = strlen($name);
                $uncompressedSize = strlen($data);
                $crc = crc32($data) & 0xFFFFFFFF;
                $compressed = gzdeflate($data, 6);
                $method = 8;

                if ($compressed === false || strlen($compressed) >= $uncompressedSize) {
                    $compressed = $data;
                    $method = 0;
                }
                $compressedSize = strlen($compressed);

                [$dosTime, $dosDate] = $this->toDosDateTime(@filemtime($file['absolute']) ?: time());
                $flags = 0x0800; // UTF-8 filename flag

                $localHeader = pack(
                    'VvvvvvVVVvv',
                    0x04034B50, // Local file header signature
                    20,         // Version needed (2.0)
                    $flags,
                    $method,
                    $dosTime,
                    $dosDate,
                    $crc,
                    $compressedSize,
                    $uncompressedSize,
                    $nameLen,
                    0           // Extra field length
                );

                fwrite($handle, $localHeader . $name . $compressed);

                $centralDir .= pack(
                    'VvvvvvvVVVvvvvvVV',
                    0x02014B50, // Central file header signature
                    20,         // Version made by
                    20,         // Version needed
                    $flags,
                    $method,
                    $dosTime,
                    $dosDate,
                    $crc,
                    $compressedSize,
                    $uncompressedSize,
                    $nameLen,
                    0,          // Extra length
                    0,          // Comment length
                    0,          // Disk start
                    0,          // Internal attrs
                    0,          // External attrs
                    $offset
                ) . $name;

                $offset += strlen($localHeader) + $nameLen + $compressedSize;
                $entryCount++;
            }

            $cdOffset = $offset;
            $cdSize = strlen($centralDir);
            fwrite($handle, $centralDir);

            $eocd = pack(
                'VvvvvVVv',
                0x06054B50, // End of central directory signature
                0,
                0,
                $entryCount,
                $entryCount,
                $cdSize,
                $cdOffset,
                0
            );
            fwrite($handle, $eocd);
        } finally {
            fclose($handle);
        }
    }

    /**
     * Parse and verify every Central Directory + Local Header + CRC32 entry in a ZIP buffer.
     *
     * @return array<int, array{name: string, content: string}>
     */
    private function parsePurePhpZip(string $raw): array
    {
        $eocdPos = strrpos($raw, "\x50\x4B\x05\x06");
        if ($eocdPos === false || strlen($raw) < $eocdPos + 22) {
            throw new RuntimeException('Corrupt ZIP: missing End of Central Directory record.');
        }

        $eocd = unpack('Vsig/vdisk/vcdDisk/vdiskEntries/vtotalEntries/VcdSize/VcdOffset/vcommentLen', substr($raw, $eocdPos, 22));
        if ($eocd['cdOffset'] + $eocd['cdSize'] > $eocdPos) {
            throw new RuntimeException('Corrupt ZIP: central directory bounds exceed file length.');
        }

        $entries = [];
        $pos = $eocd['cdOffset'];

        for ($i = 0; $i < $eocd['totalEntries']; $i++) {
            if ($pos + 46 > strlen($raw)) {
                throw new RuntimeException('Corrupt ZIP: truncated central directory entry.');
            }

            $cd = unpack('Vsig/vmadeBy/vneeded/vflags/vmethod/vmtime/vmdate/Vcrc/VcompSize/VuncompSize/vnameLen/vextraLen/vcommentLen/vdisk/vintAttr/VextAttr/VlocalOffset', substr($raw, $pos, 46));
            if ($cd['sig'] !== 0x02014B50) {
                throw new RuntimeException('Corrupt ZIP: invalid central directory signature.');
            }

            $name = substr($raw, $pos + 46, $cd['nameLen']);
            $pos += 46 + $cd['nameLen'] + $cd['extraLen'] + $cd['commentLen'];

            if (str_ends_with($name, '/')) {
                continue; // Directory placeholder entry
            }

            $lPos = $cd['localOffset'];
            if ($lPos + 30 > strlen($raw)) {
                throw new RuntimeException("Corrupt ZIP: truncated local header for {$name}.");
            }

            $lh = unpack('Vsig/vneeded/vflags/vmethod/vmtime/vmdate/Vcrc/VcompSize/VuncompSize/vnameLen/vextraLen', substr($raw, $lPos, 30));
            if ($lh['sig'] !== 0x04034B50) {
                throw new RuntimeException("Corrupt ZIP: invalid local file header for {$name}.");
            }

            $lhName = substr($raw, $lPos + 30, $lh['nameLen']);
            if ($lhName !== $name) {
                throw new RuntimeException("Corrupt ZIP: central directory and local header filename mismatch ({$name}).");
            }

            // Support data descriptor mode (bit 3) by using CD sizes
            $compSize = $lh['compSize'] > 0 ? $lh['compSize'] : $cd['compSize'];
            $uncompSize = $lh['uncompSize'] > 0 ? $lh['uncompSize'] : $cd['uncompSize'];
            $expectedCrc = ($lh['crc'] !== 0 || $uncompSize === 0) ? $lh['crc'] : $cd['crc'];

            $dataStart = $lPos + 30 + $lh['nameLen'] + $lh['extraLen'];
            if ($dataStart + $compSize > strlen($raw)) {
                throw new RuntimeException("Corrupt ZIP: truncated payload for {$name}.");
            }

            $payload = substr($raw, $dataStart, $compSize);
            if ($cd['method'] === 0) {
                $content = $payload;
            } elseif ($cd['method'] === 8) {
                $content = @gzinflate($payload);
                if ($content === false) {
                    throw new RuntimeException("Corrupt ZIP: inflate failed for {$name}.");
                }
            } else {
                throw new RuntimeException("Unsupported ZIP compression method {$cd['method']} for {$name}.");
            }

            if (strlen($content) !== $uncompSize) {
                throw new RuntimeException("Corrupt ZIP: uncompressed size mismatch for {$name}.");
            }

            $actualCrc = crc32($content) & 0xFFFFFFFF;
            if ($actualCrc !== $expectedCrc) {
                throw new RuntimeException("Corrupt ZIP: CRC32 mismatch for {$name}.");
            }

            $entries[] = ['name' => $name, 'content' => $content];
        }

        return $entries;
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function toDosDateTime(int $timestamp): array
    {
        $dt = getdate($timestamp);
        $year = max(1980, $dt['year']) - 1980;
        $dosTime = ($dt['hours'] << 11) | ($dt['minutes'] << 5) | ($dt['seconds'] >> 1);
        $dosDate = ($year << 9) | ($dt['mon'] << 5) | $dt['mday'];

        return [$dosTime, $dosDate];
    }
}
