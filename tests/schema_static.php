<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$sql = file_get_contents($root . '/database/migrations/001_initial_schema.sql');
$required = [
    'CREATE TABLE IF NOT EXISTS users',
    "ENUM('admin', 'member')",
    "ENUM('pending', 'active', 'rejected', 'disabled')",
    'CREATE TABLE IF NOT EXISTS publications',
    'publish_at DATETIME',
    'expires_at DATETIME',
    'CREATE TABLE IF NOT EXISTS notice_reads',
    'CREATE TABLE IF NOT EXISTS lesson_progress',
    'CREATE TABLE IF NOT EXISTS audit_log',
];
foreach ($required as $fragment) {
    if (!is_string($sql) || !str_contains($sql, $fragment)) {
        fwrite(STDERR, "Schema contract missing: {$fragment}\n");
        exit(1);
    }
}
if (preg_match('/CREATE TABLE[^;]*(?:receipts|credits)/i', (string) $sql)) {
    fwrite(STDERR, "The associate app must not create shadow receipt/credit tables.\n");
    exit(1);
}

$frontController = file_get_contents($root . '/index.php');
$compose = file_get_contents($root . '/compose.yaml');
$apiClient = file_get_contents($root . '/app/Integration/Receipts/ReceiptsApiClient.php');
$routeExpectation = "if (\$path === '/recibos')";
$roleExpectation = "if ((\$user['role'] ?? null) !== 'member')";
$summaryExpectation = "\$receiptSummary = \$receiptsProvider->memberSummary((int) \$user['id']);";
$contracts = [
    'member-only server-side route' => is_string($frontController)
        && str_contains($frontController, $routeExpectation)
        && str_contains($frontController, $roleExpectation)
        && str_contains($frontController, '$receiptsProvider = new ReceiptsApiClient();'),
    'summary bound to authenticated local user id' => is_string($frontController) && str_contains($frontController, $summaryExpectation),
    'API base URL passed to app container' => is_string($compose) && str_contains($compose, 'RECEIPTS_API_BASE_URL: ${RECEIPTS_API_BASE_URL:-}'),
    'Bearer token passed privately to app container' => is_string($compose) && str_contains($compose, 'RECEIPTS_API_TOKEN: ${RECEIPTS_API_TOKEN:-}'),
    'original local web port preserved' => is_string($compose) && str_contains($compose, '127.0.0.1:8081:8080'),
    'production API HTTPS allowlist present' => is_string($apiClient)
        && str_contains($apiClient, "'https'")
        && str_contains($apiClient, "'astraya-associacao.org'")
        && str_contains($apiClient, "'/astraya-recibos/'"),
    'internal print route calls the server-side API proxy' => is_string($frontController)
        && str_contains($frontController, '/imprimir$#D')
        && str_contains($frontController, 'receiptPrint((int) $user[\'id\']'),
    'print API uses its dedicated authenticated action and bounds HTML response' => is_string($apiClient)
        && str_contains($apiClient, '?action=associate-receipt-print')
        && str_contains($apiClient, 'MAX_PRINT_RESPONSE_BYTES')
        && str_contains($apiClient, 'Authorization: Bearer {$token}'),
    'print response is no-store and blocks active content' => is_string($apiClient)
        && str_contains($apiClient, 'Cache-Control: no-store, private')
        && str_contains($apiClient, "script-src 'none'"),
];
foreach ($contracts as $label => $passed) {
    if (!$passed) {
        fwrite(STDERR, "Integration contract missing: {$label}\n");
        exit(1);
    }
}

fwrite(STDOUT, "Schema and integration static checks passed.\n");
