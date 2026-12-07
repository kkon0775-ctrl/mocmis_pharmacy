<?php

namespace App\Console\Commands;

use App\Services\Backup\BackupManifestService;
use App\Services\Backup\BackupVerificationService;
use App\Services\Backup\DatabaseBackupService;
use App\Services\Backup\FileBackupService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class OmcmisBackupCommand extends Command
{
    protected $signature = 'omcmis:backup
                            {--db-only : Back up only the MySQL database}
                            {--files-only : Back up only uploaded files}
                            {--no-verify : Skip post-backup verification}
                            {--force : Run even when OMCMIS_BACKUP_ENABLED=false}';

    protected $description = 'Create a verified, non-overwriting OMCMIS database and uploaded-files backup';

    public function handle(
        DatabaseBackupService $dbService,
        FileBackupService $fileService,
        BackupManifestService $manifestService,
        BackupVerificationService $verificationService
    ): int {
        if (!config('backup.enabled', true) && !$this->option('force')) {
            $this->warn('OMCMIS backups are disabled (OMCMIS_BACKUP_ENABLED=false). Pass --force to override.');
            Log::channel('backup')->info('Scheduled/manual backup skipped because OMCMIS_BACKUP_ENABLED=false.');

            return self::SUCCESS;
        }

        $runDb = !$this->option('files-only');
        $runFiles = !$this->option('db-only');
        $timestamp = now();

        $dbResult = $runDb ? $dbService->backup(timestamp: $timestamp) : null;
        $fileResult = $runFiles ? $fileService->backup(timestamp: $timestamp) : null;

        $dbOk = !$runDb || ($dbResult['status'] ?? '') === 'SUCCESS';
        $filesOk = !$runFiles || ($fileResult['status'] ?? '') === 'SUCCESS';

        $initialStatus = ($dbOk && $filesOk)
            ? (($runDb && $runFiles) ? BackupVerificationService::STATUS_SUCCESS : BackupVerificationService::STATUS_INCOMPLETE)
            : (($dbOk || $filesOk) ? BackupVerificationService::STATUS_INCOMPLETE : BackupVerificationService::STATUS_FAILED);

        $manifestInfo = $manifestService->create($dbResult, $fileResult, $initialStatus, timestamp: $timestamp);
        $finalStatus = $initialStatus;

        if ($runDb && $runFiles && $dbOk && $filesOk && !$this->option('no-verify')) {
            $verification = $verificationService->verifyManifest($manifestInfo['path']);
            $finalStatus = $verification['status'];
            if ($finalStatus !== $initialStatus) {
                $manifestService->updateStatus($manifestInfo['path'], $finalStatus, [
                    'verification_errors' => $verification['errors'],
                ]);
            }
        }

        $this->info("Backup ID: {$manifestInfo['payload']['backup_id']}");
        $this->line('Manifest:  ' . $manifestInfo['path']);
        if ($dbResult) {
            $this->line('Database:  ' . ($dbResult['filename'] ?? 'FAILED') . " ({$dbResult['size_bytes']} bytes)");
        }
        if ($fileResult) {
            $this->line('Files:     ' . ($fileResult['filename'] ?? 'FAILED') . " ({$fileResult['file_count']} files, {$fileResult['size_bytes']} bytes)");
        }
        $this->line("Status:    {$finalStatus}");

        return ($dbOk && $filesOk && $finalStatus !== BackupVerificationService::STATUS_VERIFICATION_FAILED && $finalStatus !== BackupVerificationService::STATUS_FAILED)
            ? self::SUCCESS
            : self::FAILURE;
    }
}
