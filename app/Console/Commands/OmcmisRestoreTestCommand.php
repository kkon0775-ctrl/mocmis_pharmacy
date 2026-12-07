<?php

namespace App\Console\Commands;

use App\Services\Backup\BackupManifestService;
use App\Services\Backup\RestoreTestService;
use Illuminate\Console\Command;

class OmcmisRestoreTestCommand extends Command
{
    protected $signature = 'omcmis:restore-test
                            {manifest? : Manifest JSON path (defaults to latest)}
                            {--target=omcmis_restore_test : Isolated test/staging MySQL database name}
                            {--files-target= : Isolated target directory for restored files}
                            {--force-staging-overwrite : Allow overwriting an existing isolated staging database}';

    protected $description = 'Restore a verified backup into an isolated staging/test database and verify integrity';

    public function handle(
        BackupManifestService $manifestService,
        RestoreTestService $restoreService
    ): int {
        $targetDb = (string) $this->option('target');

        try {
            $restoreService->assertSafeTestDatabaseName($targetDb);

            $manifestPath = $this->argument('manifest') ?: $manifestService->latestPath();
            if (!$manifestPath) {
                $this->error('No backup manifest found for restore testing.');

                return self::FAILURE;
            }

            $report = $restoreService->restoreToStaging(
                manifestPath: $manifestPath,
                targetDb: $targetDb,
                filesTargetDir: $this->option('files-target') ?: null,
                allowOverwriteExisting: (bool) $this->option('force-staging-overwrite'),
            );

            $this->info("Staging Restore Status : {$report['status']}");
            $this->line("Target Database        : {$report['target_database']}");
            $this->line("Restored Tables        : {$report['restored_table_count']}");
            $this->line("Extracted Files        : {$report['extracted_files_count']} -> {$report['files_target_dir']}");
            $this->line('Record Counts          : ' . json_encode($report['restored_counts']));
            $this->line("Orphan Batches / Roles : {$report['orphan_batches']} / {$report['orphan_role_users']}");

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }
}
