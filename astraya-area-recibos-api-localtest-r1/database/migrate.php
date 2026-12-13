<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$host = getenv('DB_HOST') ?: '';
$name = getenv('DB_NAME') ?: '';
$user = getenv('DB_USER') ?: '';
$password = getenv('DB_PASSWORD') ?: '';
$port = getenv('DB_PORT') ?: '3306';
if ($host === '' || $name === '' || $user === '' || $password === '') {
    fwrite(STDERR, "Migration DB environment is incomplete.\n");
    exit(2);
}

try {
    $pdo = new PDO(sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $name), $user, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_TIMEOUT => 5,
    ]);

    $pdo->exec("CREATE TABLE IF NOT EXISTS schema_migrations (
        migration VARCHAR(190) NOT NULL PRIMARY KEY,
        checksum CHAR(64) NOT NULL,
        applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci");

    $files = glob(__DIR__ . '/migrations/[0-9]*_*.sql') ?: [];
    sort($files, SORT_STRING);
    foreach ($files as $file) {
        $migration = basename($file);
        $sql = file_get_contents($file);
        if (!is_string($sql)) {
            throw new RuntimeException('Não foi possível ler a migration.');
        }
        $checksum = hash('sha256', $sql);
        $check = $pdo->prepare('SELECT checksum FROM schema_migrations WHERE migration = :migration');
        $check->execute(['migration' => $migration]);
        $applied = $check->fetchColumn();

        if (is_string($applied)) {
            if (!hash_equals($applied, $checksum)) {
                throw new RuntimeException("Checksum diferente para migration já registrada: {$migration}. Inspecione o schema antes de agir.");
            }
            fwrite(STDOUT, "Já aplicada e íntegra: {$migration}\n");
            continue;
        }

        fwrite(STDOUT, "Aplicando: {$migration}\n");
        $pdo->exec($sql);
        $insert = $pdo->prepare('INSERT INTO schema_migrations (migration, checksum) VALUES (:migration, :checksum)');
        $insert->execute(['migration' => $migration, 'checksum' => $checksum]);
        fwrite(STDOUT, "Concluída: {$migration}\n");
    }
} catch (Throwable $exception) {
    fwrite(STDERR, "Migration interrompida: " . $exception->getMessage() . "\n");
    fwrite(STDERR, "DDL MySQL pode ter sido parcialmente confirmado. Inspecione schema e checksum antes de tentar novamente.\n");
    exit(1);
}
