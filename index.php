<?php
declare(strict_types=1);

require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/ContentAdminService.php';
require_once __DIR__ . '/app/Integration/Receipts/ReceiptsProvider.php';
require_once __DIR__ . '/app/Integration/Receipts/ReceiptsApiClient.php';

set_exception_handler(static function (Throwable $exception): void {
    error_log('Área do Associado exception: ' . get_class($exception));
    if (!headers_sent()) {
        http_response_code(500);
    }
    try {
        renderPage('error', ['title' => 'Não foi possível concluir', 'message' => 'Ocorreu um erro. Tente novamente mais tarde.']);
    } catch (Throwable) {
        echo 'Erro interno.';
    }
});

$path = requestPath();
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

if ($path === '/health') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['status' => 'ok', 'service' => 'area-associado'], JSON_UNESCAPED_SLASHES);
    exit;
}

if ($path === '/login' && $method === 'POST') {
    verifyCsrf();
    if (demoMode() && isset($_POST['demo_role'])) {
        $role = $_POST['demo_role'] === 'admin' ? 'admin' : 'member';
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => 0,
            'full_name' => $role === 'admin' ? 'Administração demonstrativa' : 'Associado demonstrativo',
            'email' => $role === 'admin' ? 'admin-demo@example.invalid' : 'associado-demo@example.invalid',
            'role' => $role,
            'status' => 'active',
            'demo' => true,
        ];
        redirectTo($role === 'admin' ? 'admin' : '');
    }

    try {
        $result = AuthService::login((string) ($_POST['email'] ?? ''), (string) ($_POST['password'] ?? ''));
        flash($result['ok'] ? 'success' : 'error', $result['message']);
        if ($result['ok']) {
            redirectTo('');
        }
    } catch (Throwable) {
        flash('error', 'O serviço de autenticação está temporariamente indisponível.');
    }
    redirectTo('login');
}

if ($path === '/cadastro' && $method === 'POST') {
    verifyCsrf();
    try {
        $result = AuthService::register(
            (string) ($_POST['full_name'] ?? ''),
            (string) ($_POST['email'] ?? ''),
            (string) ($_POST['password'] ?? '')
        );
        flash($result['ok'] ? 'success' : 'error', $result['message']);
    } catch (Throwable) {
        flash('error', 'O serviço de cadastro está temporariamente indisponível.');
    }
    redirectTo('cadastro');
}

if ($path === '/logout' && $method === 'POST') {
    verifyCsrf();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'] ?? 'Lax',
        ]);
    }
    session_destroy();
    redirectTo('login');
}

if ($path === '/login') {
    renderPage('login', ['pageTitle' => 'Entrar'], true);
    exit;
}

if ($path === '/cadastro') {
    renderPage('register', ['pageTitle' => 'Criar cadastro'], true);
    exit;
}

if (preg_match('#^/admin/associados/(\d+)/status$#', $path, $matches) && $method === 'POST') {
    requireAdmin();
    verifyCsrf();
    $targetId = (int) $matches[1];
    $status = (string) ($_POST['status'] ?? '');
    try {
        $updated = AuthService::setStatus($targetId, $status, (int) currentUser()['id']);
        flash($updated ? 'success' : 'error', $updated ? 'Cadastro atualizado.' : 'Nenhum cadastro foi alterado.');
    } catch (Throwable) {
        flash('error', 'Não foi possível atualizar o cadastro.');
    }
    redirectTo('admin/associados');
}

if ($path === '/admin/publicacoes' && $method === 'POST') {
    requireAdmin();
    verifyCsrf();
    try {
        $result = ContentAdminService::save($_POST, (int) currentUser()['id']);
        flash($result['ok'] ? 'success' : 'error', $result['message']);
	} catch (Throwable $exception) {
    error_log(sprintf(
        '[publication-save] %s code=%s message=%s at=%s:%d',
        get_class($exception),
        (string) $exception->getCode(),
        $exception->getMessage(),
        basename($exception->getFile()),
        $exception->getLine()
    ));
    flash('error', 'Não foi possível salvar a publicação. Revise os campos e tente novamente.');
}
    redirectTo('admin/conteudos');
}

if (preg_match('#^/avisos/(\d+)/ler$#', $path, $matches) && $method === 'POST') {
    requireMember();
    verifyCsrf();
    PublicationRepository::markNoticeRead((int) currentUser()['id'], (int) $matches[1]);
    flash('success', 'Aviso marcado como lido.');
    redirectTo('avisos');
}

if (preg_match('#^/aulas/(\d+)/concluir$#', $path, $matches) && $method === 'POST') {
    requireMember();
    verifyCsrf();
    PublicationRepository::markLessonComplete((int) currentUser()['id'], (int) $matches[1]);
    flash('success', demoMode() ? 'Prévia de conclusão. Não foi gravada.' : 'Aula marcada como concluída.');
    redirectTo('cursos');
}

if ($path === '/admin' || str_starts_with($path, '/admin/')) {
    requireAdmin();

    if ($path === '/admin') {
        $pendingCount = 0;
        $scheduledCount = 0;
        if (demoMode()) {
            $pendingCount = 1;
            $scheduledCount = 2;
        } else {
            $pendingCount = (int) db()->query("SELECT COUNT(*) FROM users WHERE role = 'member' AND status = 'pending'")->fetchColumn();
            $scheduledCount = (int) db()->query("SELECT COUNT(*) FROM publications WHERE status = 'scheduled'")->fetchColumn();
        }
        renderPage('admin-dashboard', compact('pendingCount', 'scheduledCount'), false);
        exit;
    }

    if ($path === '/admin/associados') {
        if (demoMode()) {
            $members = [['id' => 0, 'full_name' => 'Cadastro demonstrativo', 'email' => 'associado-demo@example.invalid', 'status' => 'pending', 'created_at' => gmdate('Y-m-d H:i:s')]];
        } else {
            $statement = db()->query("SELECT id, full_name, email, status, created_at FROM users WHERE role = 'member' ORDER BY FIELD(status, 'pending', 'active', 'disabled', 'rejected'), created_at DESC LIMIT 200");
            $members = $statement->fetchAll();
        }
        renderPage('admin-members', compact('members'), false);
        exit;
    }

    if (in_array($path, ['/admin/conteudos', '/admin/avisos', '/admin/calendario'], true)) {
        $type = $path === '/admin/avisos' ? 'notice' : (string) ($_GET['type'] ?? '');
        $type = $type !== '' ? $type : null;
        $publications = PublicationRepository::adminList($type);
        $pageTitle = $path === '/admin/calendario' ? 'Calendário editorial' : ($path === '/admin/avisos' ? 'Gestão de avisos' : 'Publicações');
        renderPage('admin-content', compact('publications', 'type', 'pageTitle'), false);
        exit;
    }
}

requireMember();
$user = currentUser();
$unreadNoticeIds = PublicationRepository::unreadNoticeIds((int) $user['id']);
$unreadCount = count($unreadNoticeIds);

if ($path === '/' || $path === '') {
    $courses = PublicationRepository::visible('course');
    foreach ($courses as &$course) {
        $progress = isset($course['progress'])
            ? ['percent' => (int) $course['progress']]
            : PublicationRepository::lessonProgress((int) $user['id'], (int) $course['id']);
        $course['progress_percent'] = $progress['percent'];
    }
    unset($course);
    $projects = PublicationRepository::visible('project');
    $benefits = PublicationRepository::visible('benefit');
    $notices = PublicationRepository::visible('notice');
    $articles = PublicationRepository::visible('article');
    renderPage('dashboard', compact('courses', 'projects', 'benefits', 'notices', 'articles', 'unreadCount'), false);
    exit;
}

if ($path === '/cursos') {
    $courses = PublicationRepository::visible('course');
    foreach ($courses as &$course) {
        $progress = isset($course['progress'])
            ? ['percent' => (int) $course['progress']]
            : PublicationRepository::lessonProgress((int) $user['id'], (int) $course['id']);
        $course['progress_percent'] = $progress['percent'];
    }
    unset($course);
    renderPage('courses', compact('courses', 'unreadCount'), false);
    exit;
}

if (preg_match('#^/cursos/([a-z0-9-]+)$#', $path, $matches)) {
    $course = PublicationRepository::findVisible('course', $matches[1]);
    if ($course === null) {
        http_response_code(404);
        renderPage('error', ['title' => 'Curso não encontrado', 'message' => 'Esse curso não está disponível.'], false);
        exit;
    }
    $lessons = PublicationRepository::visible('lesson', (int) $course['id']);
    $progress = isset($course['progress'])
        ? ['percent' => (int) $course['progress']]
        : PublicationRepository::lessonProgress((int) $user['id'], (int) $course['id']);
    $progressPercent = $progress['percent'];
    renderPage('course-detail', compact('course', 'lessons', 'progressPercent', 'unreadCount'), false);
    exit;
}

if ($path === '/projetos') {
    $projects = PublicationRepository::visible('project');
    foreach ($projects as &$project) {
        $project['updates'] = PublicationRepository::visible('project_update', (int) $project['id']);
    }
    unset($project);
    renderPage('projects', compact('projects', 'unreadCount'), false);
    exit;
}

if ($path === '/descontos') {
    $benefits = PublicationRepository::visible('benefit');
    $category = trim((string) ($_GET['categoria'] ?? ''));
    if ($category !== '') {
        $benefits = array_values(array_filter($benefits, static fn (array $benefit): bool => ($benefit['category'] ?? '') === $category));
    }
    $categories = array_values(array_unique(array_filter(array_map(static fn (array $item): string => (string) ($item['category'] ?? ''), PublicationRepository::visible('benefit')))));
    renderPage('benefits', compact('benefits', 'categories', 'category', 'unreadCount'), false);
    exit;
}

if ($path === '/recibos') {
    if (($user['role'] ?? null) !== 'member') {
        http_response_code(403);
        renderPage('error', ['title' => 'Acesso restrito', 'message' => 'Esta consulta está disponível somente para a conta do associado.']);
        exit;
    }
    $receiptsProvider = new ReceiptsApiClient();
    $receiptSummary = $receiptsProvider->memberSummary((int) $user['id']);
    renderPage('receipts', compact('receiptSummary', 'unreadCount'), false);
    exit;
}
if (preg_match('#^/recibos/([1-9][0-9]{0,18})/imprimir$#D', $path, $matches)) {
    if ($method !== 'GET') {
        header('Allow: GET');
        http_response_code(405);
        exit('Método não permitido.');
    }
    if (($user['role'] ?? null) !== 'member' || (int) ($user['id'] ?? 0) < 1) {
        http_response_code(403);
        exit('Acesso restrito.');
    }
    $receiptId = filter_var($matches[1], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($receiptId === false) {
        http_response_code(404);
        exit('Recibo não encontrado.');
    }
    (new ReceiptsApiClient())->receiptPrint((int) $user['id'], (int) $receiptId);
}


if ($path === '/avisos') {
    $notices = PublicationRepository::visible('notice');
    $readIds = [];
    if (!demoMode() && $notices !== []) {
        $ids = array_map(static fn (array $notice): int => (int) $notice['id'], $notices);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $statement = db()->prepare("SELECT publication_id FROM notice_reads WHERE user_id = ? AND publication_id IN ({$placeholders})");
        $statement->execute([(int) $user['id'], ...$ids]);
        $readIds = array_map('intval', array_column($statement->fetchAll(), 'publication_id'));
    }
    renderPage('notices', compact('notices', 'readIds', 'unreadCount'), false);
    exit;
}

if ($path === '/materiais') {
    $articles = PublicationRepository::visible('article');
    renderPage('articles', compact('articles', 'unreadCount'), false);
    exit;
}

http_response_code(404);
renderPage('error', ['title' => 'Página não encontrada', 'message' => 'Não encontramos essa página.'], false);
