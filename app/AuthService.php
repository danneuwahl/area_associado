<?php
declare(strict_types=1);

final class AuthService
{
    public static function register(string $fullName, string $email, string $password): array
    {
        $fullName = trim($fullName);
        $email = mb_strtolower(trim($email));

        if (mb_strlen($fullName) < 2 || mb_strlen($fullName) > 160) {
            return ['ok' => false, 'message' => 'Informe seu nome completo.'];
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            return ['ok' => false, 'message' => 'Informe um e-mail válido.'];
        }
        if (strlen($password) < 12 || strlen($password) > 72) {
            return ['ok' => false, 'message' => 'A senha deve ter entre 12 e 72 caracteres.'];
        }

        $pdo = db();
        $statement = $pdo->prepare("INSERT INTO users (full_name, email, password_hash, role, status) VALUES (:name, :email, :hash, 'member', 'pending')");
        try {
            $statement->execute([
                'name' => $fullName,
                'email' => $email,
                'hash' => password_hash($password, PASSWORD_DEFAULT),
            ]);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                return ['ok' => false, 'message' => 'Já existe um cadastro com esse e-mail.'];
            }
            throw $exception;
        }

        return ['ok' => true, 'message' => 'Cadastro recebido. Um administrador avaliará sua solicitação antes de liberar o acesso.'];
    }

    public static function login(string $email, string $password): array
    {
        $statement = db()->prepare('SELECT id, full_name, email, password_hash, role, status FROM users WHERE email = :email LIMIT 1');
        $statement->execute(['email' => mb_strtolower(trim($email))]);
        $user = $statement->fetch();

        if (!is_array($user) || !password_verify($password, (string) $user['password_hash'])) {
            return ['ok' => false, 'message' => 'E-mail ou senha inválidos.'];
        }
        if ($user['status'] !== 'active') {
            return ['ok' => false, 'message' => 'Seu cadastro ainda não está ativo. Entre em contato com a associação.'];
        }

        unset($user['password_hash']);
        session_regenerate_id(true);
        $_SESSION['user'] = $user;
        return ['ok' => true, 'message' => 'Acesso realizado.'];
    }

    public static function setStatus(int $targetId, string $status, int $actorId): bool
    {
        if (!in_array($status, ['active', 'rejected', 'disabled'], true)) {
            throw new InvalidArgumentException('Status de cadastro inválido.');
        }
        if ($targetId < 1 || $targetId === $actorId) {
            return false;
        }

        $pdo = db();
        $pdo->beginTransaction();
        try {
            $statement = $pdo->prepare("UPDATE users SET status = :status, approved_by = CASE WHEN :active_set = 'active' THEN :actor ELSE approved_by END, approved_at = CASE WHEN :active_date = 'active' THEN UTC_TIMESTAMP() ELSE approved_at END, updated_at = UTC_TIMESTAMP() WHERE id = :id AND role = 'member'");
            $statement->execute(['status' => $status, 'active_set' => $status, 'active_date' => $status, 'actor' => $actorId, 'id' => $targetId]);
            $changed = $statement->rowCount() > 0;

            if ($changed) {
                $audit = $pdo->prepare("INSERT INTO audit_log (actor_id, action, entity_type, entity_id, payload) VALUES (:actor, 'member_status_changed', 'user', :entity, JSON_OBJECT('status', :status))");
                $audit->execute(['actor' => $actorId, 'entity' => $targetId, 'status' => $status]);
            }
            $pdo->commit();
            return $changed;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }
}
