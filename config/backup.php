<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Automated Backup Toggle & Schedule (Phase 5.9)
    |--------------------------------------------------------------------------
    */
    'enabled' => filter_var(
        env('OMCMIS_BACKUP_ENABLED', true),
        FILTER_VALIDATE_BOOLEAN
    ),

    'schedule_time' => env('OMCMIS_BACKUP_SCHEDULE_TIME', '02:00'),

    /*
    |--------------------------------------------------------------------------
    | Retention Policy (Days)
    |--------------------------------------------------------------------------
    | Documented retention target. Automatic deletion is disabled until
    | retention policy is explicitly reviewed and approved by hospital IT.
    */
    'retention_days' => (int) env('OMCMIS_BACKUP_RETENTION_DAYS', 30),

    /*
    |--------------------------------------------------------------------------
    | Backup Storage Directories
    |--------------------------------------------------------------------------
    */
    'paths' => [
        'root'      => env('OMCMIS_BACKUP_ROOT', storage_path('backups')),
        'database'  => env('OMCMIS_BACKUP_DB_PATH', storage_path('backups/database')),
        'files'     => env('OMCMIS_BACKUP_FILES_PATH', storage_path('backups/files')),
        'manifests' => env('OMCMIS_BACKUP_MANIFESTS_PATH', storage_path('backups/manifests')),
        'logs'      => env('OMCMIS_BACKUP_LOGS_PATH', storage_path('backups/logs')),
    ],

    'source_files_path' => env('OMCMIS_BACKUP_SOURCE_FILES', storage_path('app/public')),

    /*
    |--------------------------------------------------------------------------
    | CLI Binaries
    |--------------------------------------------------------------------------
    */
    'mysqldump_binary' => env('OMCMIS_MYSQLDUMP_BIN', 'mysqldump'),
    'mysql_binary'     => env('OMCMIS_MYSQL_BIN', 'mysql'),

    /*
    |--------------------------------------------------------------------------
    | Restore Safety Controls
    |--------------------------------------------------------------------------
    | Production and system schemas can NEVER be restore targets. Test restores
    | require a database name clearly identified with "_test" or "_staging".
    */
    'protected_databases' => [
        'omcmis_pharmacy',
        'mysql',
        'information_schema',
        'performance_schema',
        'sys',
    ],

    'allowed_restore_suffixes' => [
        '_test',
        '_staging',
    ],

];
