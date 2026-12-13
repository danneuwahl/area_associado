<?php
declare(strict_types=1);

putenv('APP_ENV=test');
putenv('APP_DEMO_MODE=true');
require_once __DIR__ . '/../app/bootstrap.php';
$_SESSION['user'] = ['id' => 0, 'full_name' => 'Associado Demo', 'email' => 'demo@example.invalid', 'role' => 'member', 'status' => 'active', 'demo' => true];

$courses = demoContent('course');
foreach ($courses as &$course) {
    $course['progress_percent'] = (int) $course['progress'];
}
unset($course);
$projects = demoContent('project');
$benefits = demoContent('benefit');
$notices = demoContent('notice');
$articles = demoContent('article');
$unreadCount = 1;

ob_start();
renderPage('dashboard', compact('courses', 'projects', 'benefits', 'notices', 'articles', 'unreadCount'), false);
$dashboardHtml = (string) ob_get_clean();

$dashboardRequired = ['Cursos', 'Projetos', 'Clube de Descontos', 'Meus Recibos', 'Avisos', 'Consulta na API do Recibos', 'Modo demonstração'];
foreach ($dashboardRequired as $fragment) {
    if (!str_contains($dashboardHtml, $fragment)) {
        fwrite(STDERR, "Missing dashboard fragment: {$fragment}\n");
        exit(1);
    }
}
if (str_contains($dashboardHtml, 'EXAMPLE-RECEIPT') || str_contains($dashboardHtml, 'R$ 350,00')) {
    fwrite(STDERR, "A financial demo value was rendered on the dashboard.\n");
    exit(1);
}

$renderReceipts = static function (array $receiptSummary) use ($unreadCount): string {
    ob_start();
    renderPage('receipts', compact('receiptSummary', 'unreadCount'), false);
    return (string) ob_get_clean();
};

$unavailableHtml = $renderReceipts([
    'available' => false,
    'credits' => null,
    'receipts' => [],
    'message' => 'A integração com o Sistema de Recibos ainda não está configurada.',
]);
foreach (['INTEGRAÇÃO PENDENTE', 'Não há dados financeiros disponíveis', 'impressão para salvar uma cópia em PDF'] as $fragment) {
    if (!str_contains($unavailableHtml, $fragment)) {
        fwrite(STDERR, "Missing unavailable receipts fragment: {$fragment}\n");
        exit(1);
    }
}
if (str_contains($unavailableHtml, 'R$ ') || str_contains($unavailableHtml, 'EXAMPLE-RECEIPT')) {
    fwrite(STDERR, "Unavailable receipts view rendered fabricated financial data.\n");
    exit(1);
}

$activeHtml = $renderReceipts([
    'available' => true,
    'credits' => 11,
    'receipts' => [[
        'id' => 7,
        'date' => '2026-01-15',
        'status' => 'Entregue',
        'total_cents' => 12345,
        'credits' => 3,
    ]],
    'message' => '',
]);
foreach (['INTEGRAÇÃO ATIVA', '11', '15/01/2026', 'R$ 123,45', 'Entregue', 'Abrir impressão / salvar PDF', '/area_associado/recibos/7/imprimir'] as $fragment) {
    if (!str_contains($activeHtml, $fragment)) {
        fwrite(STDERR, "Missing active receipts fragment: {$fragment}\n");
        exit(1);
    }
}
if (str_contains($activeHtml, 'RECEIPTS_API_TOKEN') || preg_match('/<a\b[^>]*href=["\'][^"\']*astraya-associacao\.org/i', $activeHtml)) {
    fwrite(STDERR, "The receipts view must use an internal route and never expose API credentials/URLs.\n");
    exit(1);
}

fwrite(STDOUT, "Dashboard and receipts views rendered; unavailable state has no fabricated financial data.\n");
