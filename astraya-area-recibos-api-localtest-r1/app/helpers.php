<?php
declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    $suffix = ltrim($path, '/');
    return BASE_PATH . '/' . $suffix;
}

function requestPath(): string
{
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $path = is_string($path) && $path !== '' ? $path : '/';

    if (BASE_PATH !== '' && ($path === BASE_PATH || str_starts_with($path, BASE_PATH . '/'))) {
        $path = substr($path, strlen(BASE_PATH)) ?: '/';
    }

    return '/' . ltrim($path, '/');
}

function redirectTo(string $path): never
{
    header('Location: ' . url($path), true, 303);
    exit;
}

function csrfToken(): string
{
    if (!isset($_SESSION['_csrf']) || !is_string($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['_csrf'];
}

function verifyCsrf(): void
{
    $submitted = $_POST['_csrf'] ?? '';
    if (!is_string($submitted) || !hash_equals(csrfToken(), $submitted)) {
        http_response_code(419);
        renderPage('error', ['title' => 'Sessão expirada', 'message' => 'Atualize a página e tente novamente.']);
        exit;
    }
}

function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['_flash'][$key] = $message;
        return null;
    }

    $value = $_SESSION['_flash'][$key] ?? null;
    unset($_SESSION['_flash'][$key]);
    return is_string($value) ? $value : null;
}

function currentUser(): ?array
{
    $user = $_SESSION['user'] ?? null;
    return is_array($user) ? $user : null;
}

function isAdmin(): bool
{
    return (currentUser()['role'] ?? null) === 'admin';
}

function requireMember(): void
{
    $user = currentUser();
    if ($user === null) {
        redirectTo('login');
    }
    if (($user['status'] ?? 'active') !== 'active') {
        $_SESSION = [];
        session_regenerate_id(true);
        redirectTo('login?reason=pending');
    }
}

function requireAdmin(): void
{
    requireMember();
    if (!isAdmin()) {
        http_response_code(403);
        renderPage('error', ['title' => 'Acesso restrito', 'message' => 'Esta área está disponível somente para administradores.']);
        exit;
    }
}

function renderPage(string $view, array $data = [], bool $isPublic = false): void
{
    $viewFile = __DIR__ . '/Views/' . $view . '.php';
    if (!is_file($viewFile)) {
        throw new RuntimeException('View não encontrada.');
    }

    extract($data, EXTR_SKIP);
    $publicLayout = $isPublic;
    require __DIR__ . '/Views/layout.php';
}

function safeVideoUrl(?string $value): ?string
{
    if ($value === null || trim($value) === '') {
        return null;
    }

    $url = filter_var(trim($value), FILTER_VALIDATE_URL);
    if ($url === false || strtolower((string) parse_url($url, PHP_URL_SCHEME)) !== 'https') {
        return null;
    }

    return $url;
}

function formatDate(?string $value, string $format = 'd/m/Y'): string
{
    if ($value === null || $value === '') {
        return '—';
    }

    try {
        return (new DateTimeImmutable($value, new DateTimeZone('UTC')))
            ->setTimezone(new DateTimeZone(getenv('APP_TIMEZONE') ?: 'America/Sao_Paulo'))
            ->format($format);
    } catch (Throwable) {
        return '—';
    }
}

function publicationDisplayStatus(array $publication): string
{
    $status = (string) ($publication['status'] ?? 'draft');
    if ($status === 'archived' || $status === 'draft') {
        return $status;
    }

    $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    try {
        if (!empty($publication['expires_at']) && new DateTimeImmutable((string) $publication['expires_at'], new DateTimeZone('UTC')) <= $now) {
            return 'expired';
        }
        if (!empty($publication['publish_at']) && new DateTimeImmutable((string) $publication['publish_at'], new DateTimeZone('UTC')) > $now) {
            return 'scheduled';
        }
    } catch (Throwable) {
        return $status;
    }

    return 'published';
}

function demoContent(string $type): array
{
    if (!demoMode()) {
        return [];
    }

    $fixtures = [
        'course' => [
            ['id' => 901, 'type' => 'course', 'title' => 'Informação com contexto', 'slug' => 'informacao-com-contexto', 'summary' => 'Um percurso demonstrativo sobre pesquisa, leitura crítica e responsabilidade.', 'body' => 'Conteúdo demonstrativo. Materiais oficiais serão publicados pela equipe ASTRAYA.', 'category' => 'Educação', 'metadata' => ['duration' => '2 h 15 min'], 'status' => 'published', 'progress' => 42, 'is_demo' => true],
        ],
        'lesson' => [
            ['id' => 911, 'type' => 'lesson', 'parent_id' => 901, 'title' => 'Como avaliar uma fonte', 'slug' => 'como-avaliar-uma-fonte', 'summary' => 'Critérios de autoria, data e contexto.', 'body' => 'Este texto é apenas uma demonstração da página de aula. Não substitui orientação profissional nem conteúdo institucional aprovado.', 'metadata' => ['video_url' => null], 'status' => 'published', 'is_demo' => true],
            ['id' => 912, 'type' => 'lesson', 'parent_id' => 901, 'title' => 'Leitura crítica de materiais', 'slug' => 'leitura-critica-de-materiais', 'summary' => 'Uma aula de texto para demonstrar a navegação.', 'body' => 'Compare autoria, data de publicação e fontes antes de compartilhar um material.', 'metadata' => ['video_url' => null], 'status' => 'published', 'is_demo' => true],
        ],
        'project' => [
            ['id' => 921, 'type' => 'project', 'title' => 'Pesquisa e educação', 'slug' => 'pesquisa-e-educacao', 'summary' => 'Iniciativa demonstrativa para organizar materiais com origem e contexto.', 'body' => 'Conteúdo fictício de demonstração, não representa uma iniciativa oficial em andamento.', 'category' => 'Em planejamento', 'metadata' => ['project_status' => 'Em planejamento'], 'status' => 'published', 'is_demo' => true],
        ],
        'project_update' => [
            ['id' => 922, 'type' => 'project_update', 'parent_id' => 921, 'title' => 'Página de atualização demonstrativa', 'slug' => 'atualizacao-demo', 'summary' => 'Exemplo de atualização de projeto.', 'body' => 'Esta atualização fictícia demonstra como o mural pode apresentar novidades.', 'metadata' => [], 'status' => 'published', 'is_demo' => true],
        ],
        'benefit' => [
            ['id' => 931, 'type' => 'benefit', 'title' => 'Benefício de demonstração', 'slug' => 'beneficio-demo', 'summary' => 'Exemplo visual de parceiro e cupom; não é uma oferta válida.', 'body' => 'Conteúdo fictício para demonstrar a interface do catálogo.', 'category' => 'Educação', 'metadata' => ['partner' => 'Parceiro demonstrativo', 'coupon' => 'EXEMPLO10', 'benefit_url' => 'https://example.com/'], 'status' => 'published', 'is_demo' => true],
        ],
        'notice' => [
            ['id' => 941, 'type' => 'notice', 'title' => 'Aviso demonstrativo', 'slug' => 'aviso-demo', 'summary' => 'Exemplo de aviso e estado de leitura.', 'body' => 'Esta mensagem é fictícia e serve apenas para demonstrar o comportamento de avisos.', 'category' => 'Informação', 'metadata' => [], 'status' => 'published', 'is_demo' => true],
        ],
        'article' => [
            ['id' => 951, 'type' => 'article', 'title' => 'Matéria demonstrativa', 'slug' => 'materia-demo', 'summary' => 'Prévia do fluxo editorial.', 'body' => 'Texto demonstrativo para a administração de publicações.', 'category' => 'Pesquisa', 'metadata' => [], 'status' => 'published', 'is_demo' => true],
        ],
    ];

    return $fixtures[$type] ?? [];
}

function contentMetadata(array $publication): array
{
    $metadata = $publication['metadata'] ?? [];
    if (is_string($metadata)) {
        $decoded = json_decode($metadata, true);
        return is_array($decoded) ? $decoded : [];
    }

    return is_array($metadata) ? $metadata : [];
}

function isDemoRecord(array $record): bool
{
    return (bool) ($record['is_demo'] ?? false);
}
