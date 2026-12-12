#!/usr/bin/env php
<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

// This script stops after read-only preflight checks. It never runs migrations.
const MIGRATION_2_NAME = '2026_12_10_000002_add_claim_lease_to_telegram_notification_logs';
const MIGRATION_3_NAME = '2026_12_10_000003_create_pharmacy_cron_locks_table';
const MIGRATION_1_NAME = '2026_12_08_000001_create_telegram_notification_logs_table';

const PREFLIGHT_ARG = '--preflight';
const MAX_INPUT_LENGTH = 1024;
const STAGING_CLUSTER_ID = '10862488407193893891';
const STAGING_CLUSTER_NAME = 'omcmis-restore-test-20261210-sg';

// TiDB reports itself as MySQL 8.0.11 with a TiDB suffix, for example 8.0.11-TiDB-v8.5.8.
// Override the expected family with STAGING_TIDB_VERSION_FAMILY.
const DEFAULT_TIDB_VERSION_FAMILY = '-TiDB-v8.5.';

// Read-only call to the documented TiDB Cloud Starter and Essential API (v1beta1).
// https://docs.pingcap.com/tidbcloud/api/v1beta1/serverless
// Authentication is HTTP Digest with an API key pair. TiDB Cloud documents that API
// keys carry Organization Owner permissions, so the key is powerful: never print it,
// never log it, and use a key that exists only for this purpose.
// The instance ID is part of the path. The project ID is not part of the path for this
// API: it comes back in the response label "tidb.cloud/project".
// This call reaches an HTTP API, never a database server, and never Production.
const TIDB_CLOUD_API_HOST = 'https://serverless.tidbapi.com';
const TIDB_CLOUD_API_VERSION = '/v1beta1';
const EXPECTED_SERVICE_PLAN = 'Starter';

function isWindowsPlatform(): bool
{
    return PHP_OS_FAMILY === 'Windows' || strtoupper(substr(PHP_OS, 0, 3)) === 'WIN';
}

/**
 * Run a helper command with both output streams captured, so the helper never
 * writes to the terminal. Pass $inheritStdin = true when the helper must touch
 * the same terminal the user types in (stty).
 * Returns [exitCode, stdout]. Every failure is reported as a null exit code.
 */
function runSilentCommand(array $command, bool $inheritStdin = false): array
{
    $descriptors = [
        0 => $inheritStdin ? STDIN : ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];

    $process = @proc_open($command, $descriptors, $pipes);
    if (!is_resource($process)) {
        return [null, ''];
    }

    if (!$inheritStdin && isset($pipes[0]) && is_resource($pipes[0])) {
        fclose($pipes[0]);
    }

    $stdout = isset($pipes[1]) && is_resource($pipes[1]) ? (string) stream_get_contents($pipes[1]) : '';
    if (isset($pipes[2]) && is_resource($pipes[2])) {
        stream_get_contents($pipes[2]);
        fclose($pipes[2]);
    }
    if (isset($pipes[1]) && is_resource($pipes[1])) {
        fclose($pipes[1]);
    }

    return [proc_close($process), trim($stdout)];
}

function readLineFromStandardInput(): string|false
{
    $handle = fopen('php://stdin', 'r');
    if ($handle === false) {
        return false;
    }

    $input = fgets($handle, MAX_INPUT_LENGTH);
    fclose($handle);

    return $input === false ? false : $input;
}

/**
 * Stop without reading the value. A password is never typed on a visible line.
 */
function failHiddenInput(string $label): never
{
    fwrite(
        STDERR,
        "\nERROR: This terminal cannot hide typed input, so the script will not ask for {$label}.\n"
        . "It will not fall back to a visible password prompt.\n"
        . "Set the value in the environment, then run the script again:\n"
        . "  PowerShell:  \$env:STAGING_DB_PASSWORD = \"your value\"\n"
        . "  Bash:        export STAGING_DB_PASSWORD=\"your value\"\n"
        . "Use an interactive terminal (PowerShell, Windows Terminal, VS Code terminal,\n"
        . "or Git Bash) if you prefer the hidden prompt.\n"
    );
    exit(1);
}

/**
 * Terminal state that must be given back to the terminal while echo is off.
 * It holds an stty state string only, never a secret.
 */
$pendingSttyState = null;

const TERMINAL_RESTORE_WARNING = "WARNING: The terminal echo state could not be restored.\n"
    . "Wait for the next prompt, then run this command to fix the terminal:\n"
    . "  stty sane\n";

/**
 * Give the saved terminal state back. Safe to call more than once: the saved
 * state is cleared before the restore runs. The warning names no secret.
 */
function restorePendingSttyState(): void
{
    global $pendingSttyState;

    if (!is_string($pendingSttyState) || $pendingSttyState === '') {
        return;
    }

    $state = $pendingSttyState;
    $pendingSttyState = null;

    [$restoreCode] = runSilentCommand(['stty', $state], true);
    echo PHP_EOL;

    if ($restoreCode !== 0) {
        fwrite(STDERR, TERMINAL_RESTORE_WARNING);
    }
}

/**
 * Restore the terminal, then exit, when the process receives SIGINT or SIGTERM.
 * This needs the pcntl extension. Windows builds of PHP do not have pcntl, so
 * Ctrl+C there can still leave echo off; the recovery command is stty sane.
 */
function restorePendingSttyStateOnSignal(int $signal): void
{
    restorePendingSttyState();
    fwrite(STDERR, "Aborted by signal {$signal}. No password was shown.\n");
    exit(128 + $signal);
}

/**
 * Install the restore paths for the hidden prompt: a shutdown function for
 * exit() and fatal errors, plus signal handlers when pcntl is available.
 */
function installTerminalRestoreHandlers(): void
{
    static $installed = false;

    if ($installed) {
        return;
    }
    $installed = true;

    register_shutdown_function('restorePendingSttyState');

    if (function_exists('pcntl_async_signals') && function_exists('pcntl_signal')) {
        pcntl_async_signals(true);
        pcntl_signal(SIGINT, 'restorePendingSttyStateOnSignal');
        pcntl_signal(SIGTERM, 'restorePendingSttyStateOnSignal');
    }
}

/**
 * Read one secret line with the terminal echo off. The exact previous terminal
 * state comes back through restorePendingSttyState() after success, after a
 * read failure and after a signal where the platform allows it. The value is
 * never printed and is returned as typed, except for the line ending.
 */
function readSecretWithSttyState(string $previousState, string $label): string
{
    global $pendingSttyState;

    installTerminalRestoreHandlers();

    [$disableCode] = runSilentCommand(['stty', '-echo'], true);
    if ($disableCode !== 0) {
        failHiddenInput($label);
    }

    $pendingSttyState = $previousState;

    try {
        $input = readLineFromStandardInput();
    } finally {
        restorePendingSttyState();
    }

    if ($input === false) {
        fwrite(STDERR, "ERROR: Input read failed.\n");
        exit(1);
    }

    // Remove the line ending only. Spaces at both ends belong to the password.
    $secret = rtrim($input, "\r\n");

    if ($secret === '') {
        fwrite(STDERR, "ERROR: Input read failed. The hidden prompt received no value.\n");
        exit(1);
    }

    return $secret;
}

/**
 * Read one secret line on Windows through PowerShell Read-Host -AsSecureString.
 * The typed value stays inside the PowerShell process and leaves it only on the
 * captured stdout pipe of this process. The prompt is the string printed by
 * readSecretInput(), so nothing secret appears in the child command line.
 */
function readSecretWithPowerShell(string $label): string
{
    $script = '[Console]::OutputEncoding = [System.Text.UTF8Encoding]::new($false); '
        . '$s = Read-Host -AsSecureString; '
        . '$b = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($s); '
        . '[Runtime.InteropServices.Marshal]::PtrToStringBSTR($b); '
        . '[Runtime.InteropServices.Marshal]::ZeroFreeBSTR($b)';

    [$exitCode, $output] = runSilentCommand(
        ['powershell.exe', '-NoProfile', '-Command', $script],
        true
    );

    $value = rtrim($output, "\r\n");
    if ($exitCode !== 0 || $value === '') {
        failHiddenInput($label);
    }

    return $value;
}

function readSecretInput(string $label): string
{
    echo $label . ': ';

    // stty covers Linux, macOS and Git Bash on Windows.
    [$sttyCode, $sttyState] = runSilentCommand(['stty', '-g'], true);
    if ($sttyCode === 0 && $sttyState !== '') {
        return readSecretWithSttyState($sttyState, $label);
    }

    if (isWindowsPlatform()) {
        return readSecretWithPowerShell($label);
    }

    failHiddenInput($label);
}

function promptInput(string $label, bool $secret = false, string $default = ''): string
{
    if ($secret) {
        return readSecretInput($label);
    }

    $prompt = $default !== '' ? "{$label} [{$default}]: " : "{$label}: ";
    echo $prompt;

    $input = readLineFromStandardInput();
    if ($input === false) {
        fwrite(STDERR, "\nERROR: Input read failed.\n");
        exit(1);
    }

    return trim($input) !== '' ? trim($input) : $default;
}

function promptSecret(string $label): string
{
    return promptInput($label, true);
}

function firstEnvironmentValue(array $names): ?string
{
    foreach ($names as $name) {
        $value = getenv($name);
        if (is_string($value) && trim($value) !== '') {
            return trim($value);
        }
    }

    return null;
}

/**
 * Read a secret from the environment without trimming. A password may start or
 * end with a space, so those characters are kept. An empty value counts as
 * "not set", so the script never uses an empty password by accident.
 */
function firstEnvironmentSecret(array $names): ?string
{
    foreach ($names as $name) {
        $value = getenv($name);
        if (is_string($value) && $value !== '') {
            return $value;
        }
    }

    return null;
}

function getStagingConfig(): array
{
    $host = firstEnvironmentValue(['STAGING_DB_HOST', 'STAGING_TIDB_HOST']);
    $database = firstEnvironmentValue(['STAGING_DB_DATABASE', 'STAGING_TIDB_DATABASE']);
    $username = firstEnvironmentValue(['STAGING_DB_USERNAME', 'STAGING_TIDB_USERNAME']);
    $password = firstEnvironmentSecret(['STAGING_DB_PASSWORD', 'STAGING_TIDB_PASSWORD']);
    $caCertPath = firstEnvironmentValue(['STAGING_DB_SSL_CA', 'STAGING_TIDB_CA_CERT']);
    $portValue = firstEnvironmentValue(['STAGING_DB_PORT', 'STAGING_TIDB_PORT']);
    // TiDB Cloud Starter instances authenticate as "<userPrefix>.<user>". The prefix is
    // read from the control-plane response of the verified instance, so the optional
    // STAGING_DB_EXPECTED_USER_PREFIX only has to agree with that value when it is set.
    $expectedUserPrefix = firstEnvironmentValue(['STAGING_DB_EXPECTED_USER_PREFIX']);
    $productionUserPrefix = firstEnvironmentValue(['PRODUCTION_DB_EXPECTED_USER_PREFIX']);
    $productionClusterId = firstEnvironmentValue(['PRODUCTION_TIDB_CLUSTER_ID', 'PRODUCTION_DB_CLUSTER_ID']);
    $apiPublicKey = firstEnvironmentValue(['STAGING_TIDB_CLOUD_API_PUBLIC_KEY']);
    $apiPrivateKey = firstEnvironmentValue(['STAGING_TIDB_CLOUD_API_PRIVATE_KEY']);
    $apiProjectId = firstEnvironmentValue(['STAGING_TIDB_CLOUD_PROJECT_ID']);
    $apiCaFile = firstEnvironmentValue(['STAGING_TIDB_CLOUD_CA']);
    $versionFamily = firstEnvironmentValue(['STAGING_TIDB_VERSION_FAMILY']) ?? DEFAULT_TIDB_VERSION_FAMILY;

    $host = $host ?? promptInput('Staging TiDB host');
    $database = $database ?? promptInput('Staging database name');
    $username = $username ?? promptInput('Staging database username');
    $password = $password ?? promptSecret('Staging database password');
    $caCertPath = $caCertPath ?? promptInput('Staging CA certificate path');
    $port = $portValue !== null ? filter_var($portValue, FILTER_VALIDATE_INT) : 4000;

    if ($host === '' || $database === '' || $username === '' || $password === '' || $caCertPath === '') {
        fwrite(STDERR, "ERROR: Staging connection details and the TLS CA certificate are required.\n");
        exit(1);
    }
    if ($expectedUserPrefix !== null && (strpos($expectedUserPrefix, '.') !== false || strpos($expectedUserPrefix, '@') !== false)) {
        fwrite(STDERR, "ERROR: The expected TiDB Cloud username prefix must be the prefix only.\n");
        exit(1);
    }
    if ($productionUserPrefix !== null && $productionUserPrefix === $expectedUserPrefix) {
        fwrite(STDERR, "ERROR: Staging and Production TiDB Cloud username prefixes must differ.\n");
        exit(1);
    }
    if ($productionClusterId !== null && $productionClusterId === STAGING_CLUSTER_ID) {
        fwrite(STDERR, "ERROR: The configured Production cluster ID equals the staging cluster ID " . STAGING_CLUSTER_ID . ". Aborting.\n");
        exit(1);
    }
    if ($apiPublicKey === null || $apiPrivateKey === null) {
        fwrite(
            STDERR,
            "ERROR: STAGING_TIDB_CLOUD_API_PUBLIC_KEY and STAGING_TIDB_CLOUD_API_PRIVATE_KEY are required.\n"
            . "Cluster identity must be proven by the control plane. Aborting.\n"
        );
        exit(1);
    }
    if ($apiProjectId === null || preg_match('/^\\d+$/', $apiProjectId) !== 1) {
        fwrite(STDERR, "ERROR: STAGING_TIDB_CLOUD_PROJECT_ID must be the numeric TiDB Cloud project ID. Aborting.\n");
        exit(1);
    }
    if (preg_match('/^-TiDB-v\\d+\\.\\d+\\.$/', $versionFamily) !== 1) {
        fwrite(STDERR, "ERROR: STAGING_TIDB_VERSION_FAMILY must be a family prefix such as -TiDB-v8.5.\n");
        exit(1);
    }
    if (!is_int($port) || $port < 1 || $port > 65535) {
        fwrite(STDERR, "ERROR: Invalid staging database port.\n");
        exit(1);
    }
    $allowlist = firstEnvironmentValue(['STAGING_DB_HOST_ALLOWLIST', 'STAGING_TIDB_HOST_ALLOWLIST']);
    if ($allowlist !== null) {
        $allowedHosts = array_filter(array_map('trim', explode(',', $allowlist)));
        if (!in_array(strtolower($host), array_map('strtolower', $allowedHosts), true)) {
            fwrite(STDERR, "ERROR: Staging host is not in the configured host allowlist. Aborting.\n");
            exit(1);
        }
    }

    return [
        'host' => $host,
        'port' => $port,
        'database' => $database,
        'username' => $username,
        'password' => $password,
        'ca_cert_path' => $caCertPath,
        'expected_user_prefix' => $expectedUserPrefix,
        'production_user_prefix' => $productionUserPrefix,
        'production_cluster_id' => $productionClusterId,
        'version_family' => $versionFamily,
        'api_public_key' => $apiPublicKey,
        'api_private_key' => $apiPrivateKey,
        'api_project_id' => $apiProjectId,
        'api_ca_file' => $apiCaFile,
    ];
}

function buildPdoOptions(string $caCertPath): array
{
    if (!is_file($caCertPath) || !is_readable($caCertPath)) {
        fwrite(STDERR, "ERROR: TLS CA certificate file not found or unreadable: {$caCertPath}\n");
        exit(1);
    }

    if (!defined('PDO::MYSQL_ATTR_SSL_CA') || !defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
        fwrite(STDERR, "ERROR: The PDO MySQL driver does not support the required TLS options.\n");
        exit(1);
    }

    return [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::MYSQL_ATTR_SSL_CA => $caCertPath,
        PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT => true,
    ];
}

function verifyTlsIdentity(string $host, int $port, string $caCertPath): void
{
    $context = stream_context_create([
        'ssl' => [
            'cafile' => $caCertPath,
            'verify_peer' => true,
            'verify_peer_name' => true,
            'allow_self_signed' => false,
            'peer_name' => $host,
            'SNI_enabled' => true,
            'capture_peer_cert' => true,
        ],
    ]);

    $client = @stream_socket_client(
        sprintf('ssl://%s:%d', $host, $port),
        $errorCode,
        $errorMessage,
        15,
        STREAM_CLIENT_CONNECT,
        $context
    );

    if ($client === false) {
        fwrite(
            STDERR,
            "ERROR: TLS identity check failed for {$host}:{$port} ({$errorCode}: {$errorMessage}). Aborting.\n"
        );
        exit(1);
    }

    $options = stream_context_get_options($context);
    $certificate = $options['ssl']['peer_certificate'] ?? null;
    fclose($client);

    if ($certificate === null || $certificate === false) {
        fwrite(STDERR, "ERROR: No TLS certificate was presented by {$host}:{$port}. Aborting.\n");
        exit(1);
    }

    $parsed = openssl_x509_parse($certificate);
    $subject = is_array($parsed) && isset($parsed['subject']['CN']) ? (string) $parsed['subject']['CN'] : '(unknown)';
    echo "  [OK] TLS identity verified: {$host}:{$port} presented certificate CN={$subject}." . PHP_EOL;
}

function controlPlaneUrl(string $clusterId): string
{
    return TIDB_CLOUD_API_HOST . TIDB_CLOUD_API_VERSION . '/clusters/' . rawurlencode($clusterId)
        . '?view=FULL';
}

/**
 * Derive the control-plane version prefix from the configured database version
 * family, for example '-TiDB-v8.5.' becomes '8.5.'. Every failure aborts.
 */
function controlPlaneVersionFamily(string $versionFamily): string
{
    if (preg_match('/-TiDB-v(\d+\.\d+)\.$/', $versionFamily, $matches) !== 1) {
        fwrite(
            STDERR,
            "ERROR: STAGING_TIDB_VERSION_FAMILY must be a family prefix such as -TiDB-v8.5. Aborting.\n"
        );
        exit(1);
    }

    return $matches[1] . '.';
}

/**
 * Read one instance from the documented TiDB Cloud Starter and Essential API (v1beta1).
 * Every failure aborts: no API problem may authorize a migration.
 */
function requestClusterMetadata(string $url, string $publicKey, string $privateKey, ?string $caFile): array
{
    if (!function_exists('curl_init')) {
        fwrite(STDERR, "ERROR: The PHP curl extension is required for the control-plane check. Aborting.\n");
        exit(1);
    }

    if (!defined('CURLAUTH_DIGEST')) {
        fwrite(STDERR, "ERROR: The PHP curl extension has no digest authentication support. Aborting.\n");
        exit(1);
    }

    $handle = curl_init($url);
    if ($handle === false) {
        fwrite(STDERR, "ERROR: The TiDB Cloud API request could not start. Aborting.\n");
        exit(1);
    }

    $options = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_HTTPAUTH => CURLAUTH_DIGEST,
        CURLOPT_USERPWD => $publicKey . ':' . $privateKey,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_HTTPHEADER => ['Accept: application/json'],
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
    ];

    if ($caFile !== null) {
        if (!is_file($caFile) || !is_readable($caFile)) {
            fwrite(STDERR, "ERROR: TiDB Cloud API CA certificate file not found or unreadable: {$caFile}\n");
            exit(1);
        }
        $options[CURLOPT_CAINFO] = $caFile;
    }

    curl_setopt_array($handle, $options);
    $body = curl_exec($handle);
    $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
    $curlError = curl_error($handle);
    curl_close($handle);

    if ($body === false || $body === '') {
        fwrite(
            STDERR,
            "ERROR: The TiDB Cloud API call failed ({$curlError}). Cluster identity is unproven. Aborting.\n"
        );
        exit(1);
    }

    if ($status !== 200) {
        fwrite(
            STDERR,
            "ERROR: The TiDB Cloud API returned HTTP {$status}. Cluster identity is unproven. Aborting.\n"
        );
        exit(1);
    }

    $payload = json_decode((string) $body, true);
    if (!is_array($payload)) {
        fwrite(
            STDERR,
            "ERROR: The TiDB Cloud API response was not valid JSON. Cluster identity is unproven. Aborting.\n"
        );
        exit(1);
    }

    return $payload;
}

function scalarString(array $payload, string $key): string
{
    return isset($payload[$key]) && is_scalar($payload[$key]) ? trim((string) $payload[$key]) : '';
}

/**
 * Mandatory identity proof, read from the documented Starter (v1beta1) response.
 * The response must carry the exact instance ID, resource name, display name, the
 * Starter service plan, the ACTIVE state, the configured project label and the
 * documented endpoint with its port. A shared gateway host is accepted only
 * together with that exact cluster ID, its region and its documented port.
 * The API key values are never printed or logged.
 */
function verifyClusterInControlPlane(array $config): array
{
    $clusterId = STAGING_CLUSTER_ID;
    $projectId = (string) $config['api_project_id'];
    $databaseHost = strtolower((string) $config['host']);
    $databasePort = (int) $config['port'];

    $payload = requestClusterMetadata(
        controlPlaneUrl($clusterId),
        (string) $config['api_public_key'],
        (string) $config['api_private_key'],
        $config['api_ca_file']
    );

    $reportedId = scalarString($payload, 'clusterId');
    if ($reportedId === '' || !hash_equals($clusterId, $reportedId)) {
        fwrite(
            STDERR,
            "ERROR: The TiDB Cloud API returned cluster ID '"
            . ($reportedId !== '' ? $reportedId : '(missing)')
            . "', expected '{$clusterId}'. Aborting.\n"
        );
        exit(1);
    }

    // The API names the resource clusters/{clusterId}. Another name means the path
    // and the body disagree, so the response is not trusted.
    $expectedResourceName = 'clusters/' . $clusterId;
    $reportedResourceName = scalarString($payload, 'name');
    if (!hash_equals($expectedResourceName, $reportedResourceName)) {
        fwrite(
            STDERR,
            "ERROR: The TiDB Cloud API returned resource name '"
            . ($reportedResourceName !== '' ? $reportedResourceName : '(missing)')
            . "', expected '{$expectedResourceName}'. Aborting.\n"
        );
        exit(1);
    }

    $reportedName = scalarString($payload, 'displayName');
    if ($reportedName === '' || !hash_equals(STAGING_CLUSTER_NAME, $reportedName)) {
        fwrite(
            STDERR,
            "ERROR: The TiDB Cloud API returned instance name '"
            . ($reportedName !== '' ? $reportedName : '(missing)')
            . "', expected '" . STAGING_CLUSTER_NAME . "'. Aborting.\n"
        );
        exit(1);
    }

    // The Starter API has no cluster_type field. The plan field is servicePlan.
    $servicePlan = scalarString($payload, 'servicePlan');
    if ($servicePlan === '' || strcasecmp($servicePlan, EXPECTED_SERVICE_PLAN) !== 0) {
        fwrite(
            STDERR,
            "ERROR: Instance {$clusterId} service plan is '"
            . ($servicePlan !== '' ? $servicePlan : '(missing)')
            . "', expected '" . EXPECTED_SERVICE_PLAN . "'. Aborting.\n"
        );
        exit(1);
    }

    $instanceState = strtoupper(scalarString($payload, 'state'));
    if ($instanceState !== 'ACTIVE') {
        fwrite(
            STDERR,
            "ERROR: Instance {$clusterId} state is '"
            . ($instanceState !== '' ? $instanceState : '(missing)')
            . "', expected ACTIVE. Aborting.\n"
        );
        exit(1);
    }

    $reportedVersion = scalarString($payload, 'version');
    $expectedVersionFamily = controlPlaneVersionFamily((string) $config['version_family']);
    $normalizedVersion = strtolower(ltrim($reportedVersion, 'vV'));
    if ($normalizedVersion === '' || strncmp($normalizedVersion, $expectedVersionFamily, strlen($expectedVersionFamily)) !== 0) {
        fwrite(
            STDERR,
            "ERROR: Instance {$clusterId} version is '"
            . ($reportedVersion !== '' ? $reportedVersion : '(missing)')
            . "', expected the {$expectedVersionFamily}x family. Aborting.\n"
        );
        exit(1);
    }

    // The SQL user prefix is unique to the instance and is documented as read-only.
    $userPrefix = scalarString($payload, 'userPrefix');
    if ($userPrefix === '' || strpos($userPrefix, '.') !== false || strpos($userPrefix, '@') !== false) {
        fwrite(
            STDERR,
            "ERROR: The TiDB Cloud API returned no usable SQL user prefix for instance {$clusterId}. Aborting.\n"
        );
        exit(1);
    }

    // This API has no top-level project_id. The project is the documented label
    // tidb.cloud/project, so the configured project ID is checked against it.
    $labels = isset($payload['labels']) && is_array($payload['labels']) ? $payload['labels'] : [];
    $reportedProjectId = isset($labels['tidb.cloud/project']) && is_scalar($labels['tidb.cloud/project'])
        ? trim((string) $labels['tidb.cloud/project'])
        : '';
    if ($reportedProjectId === '' || !hash_equals($projectId, $reportedProjectId)) {
        fwrite(
            STDERR,
            "ERROR: Instance {$clusterId} belongs to project '"
            . ($reportedProjectId !== '' ? $reportedProjectId : '(missing)')
            . "', expected '{$projectId}'. Aborting.\n"
        );
        exit(1);
    }

    $reportedOrganizationId = isset($labels['tidb.cloud/organization']) && is_scalar($labels['tidb.cloud/organization'])
        ? trim((string) $labels['tidb.cloud/organization'])
        : '';
    if ($reportedOrganizationId === '') {
        fwrite(
            STDERR,
            "ERROR: The TiDB Cloud API returned no organization label for instance {$clusterId}. Aborting.\n"
        );
        exit(1);
    }

    $regionBlock = isset($payload['region']) && is_array($payload['region']) ? $payload['region'] : [];
    $regionName = strtolower(scalarString($regionBlock, 'name'));
    if (preg_match('#^regions/([a-z]+)-([a-z0-9-]+)$#', $regionName, $regionMatch) !== 1) {
        fwrite(
            STDERR,
            "ERROR: Instance {$clusterId} reports region '"
            . ($regionName !== '' ? $regionName : '(missing)')
            . "', expected the form regions/{provider}-{region}. Aborting.\n"
        );
        exit(1);
    }
    $cloudProvider = $regionMatch[1];
    $regionCode = $regionMatch[2];
    $reportedRegionId = strtolower(scalarString($regionBlock, 'regionId'));
    if ($reportedRegionId !== '' && !hash_equals($cloudProvider . '-' . $regionCode, $reportedRegionId)) {
        fwrite(STDERR, "ERROR: Instance {$clusterId} reports inconsistent region fields. Aborting.\n");
        exit(1);
    }

    // Endpoints come from endpoints.public and endpoints.private. Each one carries
    // host and port, and the public one also carries disabled. The gateway host is
    // not an identity, so the exact cluster ID above stays the proof.
    $endpoints = [];
    foreach (['public', 'private'] as $endpointName) {
        if (!isset($payload['endpoints'][$endpointName]) || !is_array($payload['endpoints'][$endpointName])) {
            continue;
        }
        $endpointBlock = $payload['endpoints'][$endpointName];
        $endpoints[] = [
            'name' => $endpointName,
            'host' => strtolower(scalarString($endpointBlock, 'host')),
            'port' => isset($endpointBlock['port']) && is_numeric($endpointBlock['port'])
                ? (int) $endpointBlock['port']
                : null,
            'disabled' => isset($endpointBlock['disabled'])
                ? (bool) filter_var($endpointBlock['disabled'], FILTER_VALIDATE_BOOLEAN)
                : false,
        ];
    }

    if ($endpoints === []) {
        fwrite(
            STDERR,
            "ERROR: The TiDB Cloud API response carries no endpoint. Instance identity is unproven. Aborting.\n"
        );
        exit(1);
    }

    if (
        isset($config['expected_user_prefix'])
        && $config['expected_user_prefix'] !== null
        && !hash_equals((string) $config['expected_user_prefix'], $userPrefix)
    ) {
        fwrite(
            STDERR,
            "ERROR: STAGING_DB_EXPECTED_USER_PREFIX differs from the instance user prefix. Aborting.\n"
        );
        exit(1);
    }

    $verified = ['api_user_prefix' => $userPrefix];

    foreach ($endpoints as $endpoint) {
        if ($endpoint['host'] === '' || $endpoint['host'] !== $databaseHost) {
            continue;
        }

        if ($endpoint['disabled']) {
            fwrite(
                STDERR,
                "ERROR: Instance {$clusterId} reports the {$endpoint['name']} endpoint as disabled. Aborting.\n"
            );
            exit(1);
        }

        if ($endpoint['port'] === null || $endpoint['port'] < 1) {
            fwrite(
                STDERR,
                "ERROR: Instance {$clusterId} reports no port for the {$endpoint['name']} endpoint. Aborting.\n"
            );
            exit(1);
        }

        if ($endpoint['port'] !== $databasePort) {
            fwrite(
                STDERR,
                "ERROR: Instance {$clusterId} publishes port {$endpoint['port']} for {$databaseHost}, "
                . "but the script targets port {$databasePort}. Aborting.\n"
            );
            exit(1);
        }

        echo "  [OK] TiDB Cloud control plane confirms Starter instance {$clusterId} ({$reportedName})"
            . " publishes endpoint {$databaseHost}:{$databasePort}." . PHP_EOL;

        return $verified;
    }

    // The documented public endpoint can be the shared regional gateway. Accept it
    // only with the exact cluster ID, the same region and the documented port.
    $publicEndpoint = null;
    foreach ($endpoints as $endpoint) {
        if ($endpoint['name'] === 'public') {
            $publicEndpoint = $endpoint;
            break;
        }
    }

    if ($publicEndpoint === null) {
        fwrite(STDERR, "ERROR: Instance {$clusterId} reports no public endpoint. Aborting.\n");
        exit(1);
    }

    if ($publicEndpoint['disabled']) {
        fwrite(STDERR, "ERROR: Instance {$clusterId} reports the public endpoint as disabled. Aborting.\n");
        exit(1);
    }

    if ($publicEndpoint['port'] === null || $publicEndpoint['port'] < 1) {
        fwrite(STDERR, "ERROR: Instance {$clusterId} reports no public port. Aborting.\n");
        exit(1);
    }

    if ($publicEndpoint['port'] !== $databasePort) {
        fwrite(
            STDERR,
            "ERROR: Instance {$clusterId} publishes public port {$publicEndpoint['port']}, "
            . "but the script targets port {$databasePort}. Aborting.\n"
        );
        exit(1);
    }

    $gatewayPattern = '/^gateway\d+\.' . preg_quote($regionCode, '/')
        . '\.prod\.' . preg_quote($cloudProvider, '/') . '\.tidbcloud\.com$/';
    if (preg_match($gatewayPattern, $databaseHost) === 1) {
        echo "  [OK] TiDB Cloud control plane confirms Starter instance {$clusterId} ({$reportedName})"
            . " in region {$cloudProvider}-{$regionCode} with documented port {$databasePort}." . PHP_EOL;
        echo "  [NOTE] {$databaseHost} is the shared gateway for that region."
            . " Identity comes from the cluster ID, not from the hostname." . PHP_EOL;

        return $verified;
    }

    $pairs = array_map(
        static fn (array $endpoint): string => $endpoint['port'] === null
            ? $endpoint['host']
            : $endpoint['host'] . ':' . $endpoint['port'],
        $endpoints
    );
    fwrite(
        STDERR,
        "ERROR: Instance {$clusterId} does not publish the configured endpoint '{$databaseHost}'"
        . " (API endpoints: " . implode(', ', $pairs) . "). Aborting.\n"
    );
    exit(1);
}

function createStagingPdo(
    string $host,
    int $port,
    string $database,
    string $username,
    string $password,
    string $caCertPath
): \PDO {
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        $host,
        $port,
        $database
    );

    $options = buildPdoOptions($caCertPath);

    return new \PDO($dsn, $username, $password, $options);
}

/**
 * Database-side identity gate. Every check fails closed. No check treats the
 * hostname as the cluster identity: TiDB Cloud Starter instances in one region
 * share a gateway hostname such as gateway01.ap-southeast-1.prod.aws.tidbcloud.com.
 * The control-plane proof of the instance already ran before this connection.
 */
function validateStagingIdentity(\PDO $pdo, array $config): void
{
    $expectedHost = (string) $config['host'];
    $expectedDatabase = (string) $config['database'];
    $configuredUsername = (string) $config['username'];
    $expectedUserPrefix = $config['expected_user_prefix'];
    $productionUserPrefix = $config['production_user_prefix'];

    $stmt = $pdo->query(
        'SELECT DATABASE() AS current_db, VERSION() AS version, CURRENT_USER() AS authenticated_user'
    );
    $row = $stmt !== false ? $stmt->fetch() : false;
    if ($row === false) {
        fwrite(STDERR, "ERROR: TiDB connection metadata could not be read. Aborting.\n");
        exit(1);
    }

    if ((string) $row['current_db'] !== $expectedDatabase) {
        fwrite(STDERR, "ERROR: Connected to unexpected database. Aborting.\n");
        exit(1);
    }

    $version = (string) ($row['version'] ?? '');
    $tidbVersion = '';
    try {
        $tidbStmt = $pdo->query('SELECT TIDB_VERSION() AS tidb_version');
        $tidbRow = $tidbStmt !== false ? $tidbStmt->fetch() : false;
        if (is_array($tidbRow)) {
            $tidbVersion = trim((string) ($tidbRow['tidb_version'] ?? ''));
        }
    } catch (\PDOException $e) {
        $tidbVersion = '';
    }

    if ($tidbVersion === '' || stripos($version, '-TiDB-') === false) {
        fwrite(STDERR, "ERROR: Target is not a TiDB cluster. Aborting.\n");
        exit(1);
    }

    $versionFamily = (string) $config['version_family'];
    if (stripos($version, $versionFamily) === false) {
        fwrite(
            STDERR,
            "ERROR: Target TiDB version is '{$version}', expected the configured family '{$versionFamily}'"
            . " (for example 8.0.11-TiDB-v8.5.8). Aborting.\n"
        );
        exit(1);
    }

    // The account proves which credentials are in use, not which instance they reach.
    // A Starter account is "{userPrefix}.{username}", and the prefix comes from the
    // control-plane response of the exact cluster ID.
    $authenticatedUser = (string) ($row['authenticated_user'] ?? '');
    $authenticatedAccount = explode('@', $authenticatedUser, 2)[0];
    $apiUserPrefix = isset($config['api_user_prefix']) && is_string($config['api_user_prefix'])
        ? $config['api_user_prefix']
        : '';

    if ($authenticatedAccount === '' || $apiUserPrefix === '') {
        fwrite(STDERR, "ERROR: The authenticated TiDB Cloud account or its verified prefix is missing. Aborting.\n");
        exit(1);
    }

    $instancePrefix = $apiUserPrefix . '.';
    if (strncmp($authenticatedAccount, $instancePrefix, strlen($instancePrefix)) !== 0) {
        fwrite(
            STDERR,
            "ERROR: Authenticated account does not carry the prefix of the verified staging instance. Aborting.\n"
        );
        exit(1);
    }

    if ($authenticatedAccount !== $configuredUsername && $authenticatedAccount !== $instancePrefix . $configuredUsername) {
        fwrite(STDERR, "ERROR: Authenticated TiDB Cloud account does not match the configured staging username. Aborting.\n");
        exit(1);
    }

    if ($expectedUserPrefix !== null) {
        $requiredPrefix = $expectedUserPrefix . '.';
        if (strncmp($authenticatedAccount, $requiredPrefix, strlen($requiredPrefix)) !== 0) {
            fwrite(STDERR, "ERROR: Authenticated account does not carry the expected staging instance prefix. Aborting.\n");
            exit(1);
        }
    }

    if (
        $productionUserPrefix !== null
        && strncmp($authenticatedAccount, $productionUserPrefix . '.', strlen($productionUserPrefix) + 1) === 0
    ) {
        fwrite(STDERR, "ERROR: Authenticated account matches the configured Production cluster prefix. Aborting.\n");
        exit(1);
    }

    echo "  [OK] Target is TiDB {$version} at {$expectedHost}, database {$expectedDatabase}." . PHP_EOL;
}

function tableExists(\PDO $pdo, string $table): bool
{
    $stmt = $pdo->prepare("SHOW TABLES LIKE :table");
    $stmt->execute(['table' => $table]);
    return $stmt->fetch() !== false;
}

function columnExists(\PDO $pdo, string $table, string $column): bool
{
    $stmt = $pdo->prepare("SHOW COLUMNS FROM `{$table}` LIKE :column");
    $stmt->execute(['column' => $column]);
    return $stmt->fetch() !== false;
}

function getRanMigrations(\PDO $pdo): array
{
    if (!tableExists($pdo, 'migrations')) {
        return [];
    }
    $stmt = $pdo->query("SELECT migration FROM migrations ORDER BY batch ASC, migration ASC");
    return $stmt !== false ? $stmt->fetchAll(\PDO::FETCH_COLUMN) : [];
}

function runPreflight(\PDO $pdo): void
{
    echo "Running preflight checks..." . PHP_EOL;

    if (!tableExists($pdo, 'migrations')) {
        fwrite(STDERR, "ERROR: Migrations table does not exist on staging.\n");
        exit(1);
    }

    $ranMigrations = getRanMigrations($pdo);
    $migration1Recorded = in_array(MIGRATION_1_NAME, $ranMigrations, true);
    if (!$migration1Recorded) {
        fwrite(STDERR, "ERROR: Migration #1 (" . MIGRATION_1_NAME . ") is not recorded. Cannot proceed safely.\n");
        exit(1);
    }
    echo "  [OK] Migration #1 (" . MIGRATION_1_NAME . ") is recorded." . PHP_EOL;

    if (in_array(MIGRATION_2_NAME, $ranMigrations, true)) {
        fwrite(STDERR, "ERROR: Migration #2 (" . MIGRATION_2_NAME . ") is already recorded. Aborting.\n");
        exit(1);
    }
    if (in_array(MIGRATION_3_NAME, $ranMigrations, true)) {
        fwrite(STDERR, "ERROR: Migration #3 (" . MIGRATION_3_NAME . ") is already recorded. Aborting.\n");
        exit(1);
    }
    echo "  [OK] Migration #2 (" . MIGRATION_2_NAME . ") is pending." . PHP_EOL;
    echo "  [OK] Migration #3 (" . MIGRATION_3_NAME . ") is pending." . PHP_EOL;

    foreach (['medicines', 'medicine_batches'] as $table) {
        if (!tableExists($pdo, $table)) {
            fwrite(STDERR, "ERROR: Required table '{$table}' does not exist on staging.\n");
            exit(1);
        }
    }
    echo "  [OK] Prerequisite tables (medicines, medicine_batches) exist." . PHP_EOL;

    foreach (['claim_token', 'claimed_at'] as $column) {
        if (columnExists($pdo, 'telegram_notification_logs', $column)) {
            fwrite(STDERR, "ERROR: Column '{$column}' already exists on telegram_notification_logs.\n");
            exit(1);
        }
    }
    echo "  [OK] Claim lease columns (claim_token, claimed_at) do not exist yet." . PHP_EOL;

    if (tableExists($pdo, 'pharmacy_cron_locks')) {
        fwrite(STDERR, "ERROR: Table 'pharmacy_cron_locks' already exists.\n");
        exit(1);
    }
    echo "  [OK] Table 'pharmacy_cron_locks' does not exist yet." . PHP_EOL;

    echo PHP_EOL;
    echo "Preflight-only mode: all checks passed. No DDL was executed." . PHP_EOL;
}

function main(array $argv): int
{
    $arguments = array_slice($argv, 1);

    foreach ($arguments as $argument) {
        if ($argument !== PREFLIGHT_ARG) {
            fwrite(STDERR, "ERROR: Unknown argument '{$argument}'.\n");
            return 1;
        }
    }

    // Step 1: load and validate the staging configuration.
    $config = getStagingConfig();

    // Steps 2 and 3: control-plane proof of the exact instance ID, resource name,
    // name, plan, state, version, project label, endpoint and port. No database
    // socket exists at this point. The verified SQL user prefix is added to $config.
    $config = array_merge($config, verifyClusterInControlPlane($config));

    // Step 4: TLS peer and host-name probe of the verified staging endpoint.
    verifyTlsIdentity($config['host'], $config['port'], $config['ca_cert_path']);

    // Step 5: connect to the verified staging endpoint only.
    $pdo = createStagingPdo(
        $config['host'],
        $config['port'],
        $config['database'],
        $config['username'],
        $config['password'],
        $config['ca_cert_path']
    );

    // Read-only database-side identity checks.
    validateStagingIdentity($pdo, $config);

    // Step 6: read-only preflight.
    runPreflight($pdo);

    // Step 7: stop. This script never executes migrations or DDL.
    echo PHP_EOL;
    echo "Stopped after preflight. No migration and no DDL was executed." . PHP_EOL;

    return 0;
}

exit(main($argv));
