<?php
declare(strict_types=1);

final class PublicationRepository
{
    private const PUBLICATION_TYPES = ['article', 'course', 'lesson', 'project', 'project_update', 'benefit', 'notice'];

    public static function visible(string $type, ?int $parentId = null): array
    {
        if (!in_array($type, self::PUBLICATION_TYPES, true)) {
            return [];
        }
        if (demoMode()) {
            $records = demoContent($type);
            if ($parentId !== null) {
                $records = array_values(array_filter($records, static fn (array $row): bool => (int) ($row['parent_id'] ?? 0) === $parentId));
            }
            return $records;
        }

        $sql = "SELECT id, type, parent_id, title, slug, summary, body, category, metadata, status, publish_at, expires_at, created_at, updated_at, is_demo
                FROM publications
                WHERE type = :type
                  AND status IN ('published', 'scheduled')
                  AND publish_at IS NOT NULL
                  AND publish_at <= UTC_TIMESTAMP()
                  AND (expires_at IS NULL OR expires_at > UTC_TIMESTAMP())";
        $parameters = ['type' => $type];
        if ($parentId !== null) {
            $sql .= ' AND parent_id = :parent_id';
            $parameters['parent_id'] = $parentId;
        } elseif (in_array($type, ['lesson', 'project_update'], true)) {
            $sql .= ' AND parent_id IS NOT NULL';
        }
        $sql .= ' ORDER BY sort_order ASC, publish_at DESC, id DESC';

        $statement = db()->prepare($sql);
        $statement->execute($parameters);
        return $statement->fetchAll();
    }

    public static function findVisible(string $type, string $slug): ?array
    {
        foreach (self::visible($type) as $publication) {
            if (($publication['slug'] ?? '') === $slug) {
                return $publication;
            }
        }

        if (demoMode() && $type === 'lesson') {
            foreach (demoContent('lesson') as $lesson) {
                if (($lesson['slug'] ?? '') === $slug) {
                    return $lesson;
                }
            }
        }

        $sql = "SELECT id, type, parent_id, title, slug, summary, body, category, metadata, status, publish_at, expires_at, created_at, updated_at, is_demo
                FROM publications
                WHERE type = :type AND slug = :slug
                  AND status IN ('published', 'scheduled')
                  AND publish_at IS NOT NULL
                  AND publish_at <= UTC_TIMESTAMP()
                  AND (expires_at IS NULL OR expires_at > UTC_TIMESTAMP())
                LIMIT 1";
        $statement = db()->prepare($sql);
        $statement->execute(['type' => $type, 'slug' => $slug]);
        $result = $statement->fetch();
        return is_array($result) ? $result : null;
    }

    public static function adminList(?string $type = null): array
    {
        if (demoMode()) {
            $types = $type ? [$type] : self::PUBLICATION_TYPES;
            $items = [];
            foreach ($types as $itemType) {
                $items = [...$items, ...demoContent($itemType)];
            }
            return $items;
        }

        $sql = 'SELECT id, type, parent_id, title, slug, summary, body, category, metadata, status, publish_at, expires_at, is_demo, created_at FROM publications';
        $parameters = [];
        if ($type !== null && in_array($type, self::PUBLICATION_TYPES, true)) {
            $sql .= ' WHERE type = :type';
            $parameters['type'] = $type;
        }
        $sql .= ' ORDER BY COALESCE(publish_at, created_at) DESC, id DESC LIMIT 200';
        $statement = db()->prepare($sql);
        $statement->execute($parameters);
        return array_map(static function (array $publication): array {
            $publication['display_status'] = publicationDisplayStatus($publication);
            return $publication;
        }, $statement->fetchAll());
    }

    public static function unreadNoticeIds(int $userId): array
    {
        if (demoMode()) {
            return [941];
        }
        $sql = "SELECT p.id FROM publications p
                LEFT JOIN notice_reads nr ON nr.publication_id = p.id AND nr.user_id = :user
                WHERE p.type = 'notice' AND nr.publication_id IS NULL
                  AND p.status IN ('published', 'scheduled')
                  AND p.publish_at IS NOT NULL AND p.publish_at <= UTC_TIMESTAMP()
                  AND (p.expires_at IS NULL OR p.expires_at > UTC_TIMESTAMP())";
        $statement = db()->prepare($sql);
        $statement->execute(['user' => $userId]);
        return array_map('intval', array_column($statement->fetchAll(), 'id'));
    }

    public static function markNoticeRead(int $userId, int $noticeId): void
    {
        if (demoMode()) {
            return;
        }
        $statement = db()->prepare("INSERT INTO notice_reads (user_id, publication_id, read_at)
                                    SELECT :user, p.id, UTC_TIMESTAMP()
                                    FROM publications p
                                    WHERE p.id = :notice AND p.type = 'notice'
                                      AND p.status IN ('published', 'scheduled')
                                      AND p.publish_at <= UTC_TIMESTAMP()
                                      AND (p.expires_at IS NULL OR p.expires_at > UTC_TIMESTAMP())
                                    ON DUPLICATE KEY UPDATE read_at = VALUES(read_at)");
        $statement->execute(['user' => $userId, 'notice' => $noticeId]);
    }

    public static function lessonProgress(int $userId, int $courseId): array
    {
        if (demoMode()) {
            return ['completed' => 1, 'total' => 2, 'percent' => 50];
        }
        $sql = "SELECT COUNT(*) AS total,
                       SUM(CASE WHEN lp.completed_at IS NOT NULL THEN 1 ELSE 0 END) AS completed
                FROM publications lesson
                LEFT JOIN lesson_progress lp ON lp.lesson_id = lesson.id AND lp.user_id = :user
                WHERE lesson.type = 'lesson' AND lesson.parent_id = :course
                  AND lesson.status IN ('published', 'scheduled')
                  AND lesson.publish_at IS NOT NULL AND lesson.publish_at <= UTC_TIMESTAMP()
                  AND (lesson.expires_at IS NULL OR lesson.expires_at > UTC_TIMESTAMP())";
        $statement = db()->prepare($sql);
        $statement->execute(['user' => $userId, 'course' => $courseId]);
        $row = $statement->fetch() ?: ['total' => 0, 'completed' => 0];
        $total = (int) $row['total'];
        $completed = (int) ($row['completed'] ?? 0);
        return ['completed' => $completed, 'total' => $total, 'percent' => $total > 0 ? (int) round($completed * 100 / $total) : 0];
    }

    public static function markLessonComplete(int $userId, int $lessonId): void
    {
        if (demoMode()) {
            return;
        }
        $statement = db()->prepare("INSERT INTO lesson_progress (user_id, lesson_id, watched_seconds, completed_at)
                                    SELECT :user, p.id, 0, UTC_TIMESTAMP()
                                    FROM publications p
                                    WHERE p.id = :lesson AND p.type = 'lesson'
                                      AND p.status IN ('published', 'scheduled')
                                      AND p.publish_at <= UTC_TIMESTAMP()
                                      AND (p.expires_at IS NULL OR p.expires_at > UTC_TIMESTAMP())
                                    ON DUPLICATE KEY UPDATE completed_at = UTC_TIMESTAMP()");
        $statement->execute(['user' => $userId, 'lesson' => $lessonId]);
    }
}
