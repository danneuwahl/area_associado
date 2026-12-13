<?php
declare(strict_types=1);

final class ContentAdminService
{
    private const TYPES = ['article', 'course', 'lesson', 'project', 'project_update', 'benefit', 'notice'];
    private const STATUSES = ['draft', 'scheduled', 'published', 'archived'];

    public static function save(array $input, int $actorId): array
    {
        if (demoMode()) {
            return ['ok' => false, 'message' => 'A demonstração é somente leitura; as alterações não são salvas.'];
        }

        $type = (string) ($input['type'] ?? '');
        $title = trim((string) ($input['title'] ?? ''));
        $summary = trim((string) ($input['summary'] ?? ''));
        $body = trim((string) ($input['body'] ?? ''));
        $category = trim((string) ($input['category'] ?? ''));
        $status = (string) ($input['status'] ?? 'draft');
        $slug = self::slug((string) ($input['slug'] ?? ''), $title);
        $id = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
        $parentId = filter_var($input['parent_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;

        if (!in_array($type, self::TYPES, true)) {
            return ['ok' => false, 'message' => 'Tipo de publicação inválido.'];
        }
        if (!in_array($status, self::STATUSES, true)) {
            return ['ok' => false, 'message' => 'Estado de publicação inválido.'];
        }
        if (mb_strlen($title) < 3 || mb_strlen($title) > 180 || mb_strlen($summary) > 500 || $body === '' || mb_strlen($category) > 80) {
            return ['ok' => false, 'message' => 'Revise título, resumo, categoria e conteúdo.'];
        }
        if ($slug === '' || strlen($slug) > 220) {
            return ['ok' => false, 'message' => 'Informe um título que gere um endereço válido.'];
        }
        if (in_array($type, ['lesson', 'project_update'], true) && $parentId === null) {
            return ['ok' => false, 'message' => 'Selecione o conteúdo principal relacionado.'];
        }

        $publishAt = self::localDateToUtc((string) ($input['publish_at'] ?? ''));
        $expiresAt = self::localDateToUtc((string) ($input['expires_at'] ?? ''));
        if ($status === 'published' && $publishAt === null) {
            $publishAt = gmdate('Y-m-d H:i:s');
        }
        if ($status === 'scheduled' && $publishAt === null) {
            return ['ok' => false, 'message' => 'Informe a data e a hora da publicação agendada.'];
        }
        if ($expiresAt !== null && $publishAt !== null && $expiresAt <= $publishAt) {
            return ['ok' => false, 'message' => 'A expiração deve ocorrer depois do início da publicação.'];
        }

        $metadata = [];
        foreach (['partner', 'coupon', 'benefit_url', 'project_status', 'video_url', 'duration'] as $field) {
            $value = trim((string) ($input[$field] ?? ''));
            if ($value !== '') {
                $metadata[$field] = $value;
            }
        }
        foreach (['benefit_url', 'video_url'] as $urlField) {
            if (isset($metadata[$urlField]) && !self::httpsUrl($metadata[$urlField])) {
                return ['ok' => false, 'message' => 'Links de benefício e vídeo devem usar HTTPS.'];
            }
        }

        $pdo = db();
        $pdo->beginTransaction();
        try {
            $values = [
                'type' => $type,
                'parent_id' => $parentId,
                'title' => $title,
                'slug' => $slug,
                'summary' => $summary,
                'body' => $body,
                'category' => $category,
                'metadata' => json_encode($metadata, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'status' => $status,
                'publish_at' => $publishAt,
                'expires_at' => $expiresAt,
            ];

            if ($id === null) {
                $values['created_by'] = $actorId;
                $values['updated_by'] = $actorId;
                $statement = $pdo->prepare('INSERT INTO publications (type, parent_id, title, slug, summary, body, category, metadata, status, publish_at, expires_at, created_by, updated_by) VALUES (:type, :parent_id, :title, :slug, :summary, :body, :category, :metadata, :status, :publish_at, :expires_at, :created_by, :updated_by)');
                $statement->execute($values);
                $id = (int) $pdo->lastInsertId();
                $action = 'publication_created';
            } else {
                $values['id'] = $id;
                $values['actor'] = $actorId;
                $statement = $pdo->prepare('UPDATE publications SET type = :type, parent_id = :parent_id, title = :title, slug = :slug, summary = :summary, body = :body, category = :category, metadata = :metadata, status = :status, publish_at = :publish_at, expires_at = :expires_at, updated_by = :actor, updated_at = UTC_TIMESTAMP() WHERE id = :id');
                $statement->execute($values);
                $action = 'publication_updated';
            }

            $audit = $pdo->prepare('INSERT INTO audit_log (actor_id, action, entity_type, entity_id, payload) VALUES (:actor, :action, \'publication\', :entity, JSON_OBJECT(\'type\', :type, \'status\', :status))');
            $audit->execute(['actor' => $actorId, 'action' => $action, 'entity' => $id, 'type' => $type, 'status' => $status]);
            $pdo->commit();
            return ['ok' => true, 'message' => 'Publicação salva.', 'id' => $id];
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($exception->getCode() === '23000') {
                return ['ok' => false, 'message' => 'Esse endereço já está em uso ou a relação selecionada não existe.'];
            }
            throw $exception;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }

    private static function slug(string $value, string $title): string
    {
        $source = trim($value) !== '' ? trim($value) : $title;
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $source);
        $ascii = is_string($ascii) ? strtolower($ascii) : strtolower($source);
        $slug = preg_replace('/[^a-z0-9]+/', '-', $ascii) ?? '';
        return trim($slug, '-');
    }

    private static function localDateToUtc(string $value): ?string
    {
        if (trim($value) === '') {
            return null;
        }
        $date = DateTimeImmutable::createFromFormat('Y-m-d\\TH:i', $value, new DateTimeZone(getenv('APP_TIMEZONE') ?: 'America/Sao_Paulo'));
        $errors = DateTimeImmutable::getLastErrors();
        if ($date === false || (is_array($errors) && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            return null;
        }
        return $date->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }

    private static function httpsUrl(string $value): bool
    {
        $validated = filter_var($value, FILTER_VALIDATE_URL);
        return $validated !== false && strtolower((string) parse_url($validated, PHP_URL_SCHEME)) === 'https';
    }
}
