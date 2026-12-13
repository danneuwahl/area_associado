<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../app/bootstrap.php';

function readHiddenPassword(): string
{
    if (!function_exists('shell_exec') || !is_resource($tty = @fopen('/dev/tty', 'r+'))) {
        throw new RuntimeException('Execute este comando em um terminal interativo para digitar a senha sem exibi-la.');
    }

    fwrite(STDOUT, 'Senha do novo administrador (12 a 72 caracteres): ');
    shell_exec('stty -echo < /dev/tty');
    try {
        $password = fgets($tty);
    } finally {
        shell_exec('stty echo < /dev/tty');
        fwrite(STDOUT, PHP_EOL);
        fclose($tty);
    }

    return trim((string) $password);
}

try {
    fwrite(STDOUT, "Provisionar administrador da Área do Associado\n");
    fwrite(STDOUT, 'Nome completo: ');
    $name = trim((string) fgets(STDIN));
    fwrite(STDOUT, 'E-mail: ');
    $email = strtolower(trim((string) fgets(STDIN)));
    $password = readHiddenPassword();

    if (mb_strlen($name) < 2 || mb_strlen($name) > 160 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 12 || strlen($password) > 72) {
        throw new InvalidArgumentException('Nome, e-mail ou senha não atendem às regras.');
    }

    $statement = db()->prepare("INSERT INTO users (full_name, email, password_hash, role, status) VALUES (:name, :email, :hash, 'admin', 'active')");
    $statement->execute(['name' => $name, 'email' => $email, 'hash' => password_hash($password, PASSWORD_DEFAULT)]);
    fwrite(STDOUT, "Administrador criado. A senha não foi exibida nem armazenada em texto simples.\n");
} catch (Throwable $exception) {
    fwrite(STDERR, 'Falha ao criar administrador: ' . $exception->getMessage() . "\n");
    exit(1);
}
