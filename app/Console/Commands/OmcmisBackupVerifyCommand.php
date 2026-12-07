<?php

namespace App\Console\Commands;

use App\Services\Backup\BackupManifestService;
use App\Services\Backup\BackupVerificationService;
use Illuminate\Console\Command;

class OmcmisBackupVerifyCommand extends Command
{
    protected $signature = 'omcmis:backup-verify
                            {manifest? : Path to the backup manifest JSON (defaults to latest)}
                            {--latest : Verify the most recent manifest}';

    protected $description = 'Verify backup files, sizes, SHA256 checksums, SQL structure, and ZIP integrity';

    public function handle(
        BackupManifestService $manifestService,
        BackupVerificationService $verificationService
    ): int {
        $manifestPath = $this->argument('manifest') ?: $manifestService->latestPath();

        if (!$manifestPath) {
            $this->error('No backup manifest found.');

            return self::FAILURE;
        }

        $result = $verificationService->verifyManifest($manifestPath);

        $this->info("Manifest: {$result['manifest_path']}");
        foreach ($result['checks'] as $check => $passed) {
            $this->line(sprintf('  %-24s : %s', $check, $passed ? 'PASS' : 'FAIL'));
        }

        if (!empty($result['errors'])) {
            foreach ($result['errors'] as $error) {
                $this->error("  - {$error}");
            }
        }

        $this->line("Final Status: {$result['status']}");

        return $result['status'] === BackupVerificationService::STATUS_SUCCESS
            ? self::SUCCESS
            : self::FAILURE;
    }
}
