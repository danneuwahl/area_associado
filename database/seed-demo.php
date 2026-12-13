<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli' || (getenv('APP_ENV') ?: '') !== 'local') {
    fwrite(STDERR, "Demo seed is restricted to APP_ENV=local and CLI.\n");
    exit(2);
}

require_once __DIR__ . '/../app/bootstrap.php';

$sql = file_get_contents(__DIR__ . '/seeds/demo.sql');
if (!is_string($sql)) {
    fwrite(STDERR, "Demo seed file unavailable.\n");
    exit(2);
}

$sql = preg_replace('/^\s*--.*$/m', '', $sql) ?? $sql;
$statements = array_filter(array_map('trim', explode(';', $sql)), static fn (string $statement): bool => $statement !== '');
$pdo = db();
foreach ($statements as $statement) {
    $pdo->exec($statement);
}
fwrite(STDOUT, "Fictional editorial demo content inserted. No users, receipts, or credits were created.\n");
