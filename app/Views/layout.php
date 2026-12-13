<?php
$pageTitle = isset($pageTitle) ? (string) $pageTitle : 'Área do Associado';
$actor = currentUser();
$successMessage = flash('success');
$errorMessage = flash('error');
$isAdminLayout = $actor !== null && ($actor['role'] ?? '') === 'admin';
$activePath = requestPath();
$memberNavigation = [
    ['path' => '/', 'label' => 'Visão geral', 'index' => '01'],
    ['path' => '/cursos', 'label' => 'Cursos', 'index' => '02'],
    ['path' => '/projetos', 'label' => 'Projetos', 'index' => '03'],
    ['path' => '/descontos', 'label' => 'Clube de Descontos', 'index' => '04'],
    ['path' => '/recibos', 'label' => 'Meus Recibos', 'index' => '05'],
    ['path' => '/avisos', 'label' => 'Avisos', 'index' => '06'],
];
$adminNavigation = [
    ['path' => '/admin', 'label' => 'Painel', 'index' => '01'],
    ['path' => '/admin/associados', 'label' => 'Cadastros', 'index' => '02'],
    ['path' => '/admin/conteudos', 'label' => 'Publicações', 'index' => '03'],
    ['path' => '/admin/calendario', 'label' => 'Calendário', 'index' => '04'],
    ['path' => '/admin/avisos', 'label' => 'Avisos', 'index' => '05'],
];
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#143b32">
    <title><?= e($pageTitle) ?> · ASTRAYA</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('assets/app.css')) ?>">
    <?php if ($publicLayout): ?>
        <link rel="stylesheet" href="<?= e(url('assets/login.css')) ?>">
    <?php endif; ?>
    <script defer src="<?= e(url('assets/app.js')) ?>"></script>
</head>
<body class="<?= $publicLayout ? 'public-page' : 'member-page' ?><?= $isAdminLayout ? ' admin-page' : '' ?>">
<?php if ($publicLayout): ?>
    <div class="public-topbar">
        <a class="brand-lockup" href="<?= e(url('login')) ?>" aria-label="ASTRAYA, área do associado">
            <span class="brand-mark" aria-hidden="true"><i></i><i></i><i></i></span>
            <span class="brand-word">ASTRAYA<span>ASSOCIAÇÃO</span></span>
        </a>
        <span class="public-context">ÁREA DO ASSOCIADO</span>
    </div>
    <main id="main-content" class="public-main">
        <?php if (demoMode()): ?><div class="demo-banner" role="status">Modo demonstração: dados fictícios; nenhuma alteração é persistida.</div><?php endif; ?>
        <?php if ($successMessage): ?><div class="flash flash-success" role="status"><?= e($successMessage) ?></div><?php endif; ?>
        <?php if ($errorMessage): ?><div class="flash flash-error" role="alert"><?= e($errorMessage) ?></div><?php endif; ?>
        <?php require $viewFile; ?>
    </main>
    <footer class="public-footer"><span>ASTRAYA · Informação com responsabilidade</span><span>Área de acesso associativo</span></footer>
<?php else: ?>
    <div class="app-shell">
        <aside class="sidebar" id="sidebar" aria-label="Navegação principal">
            <div class="sidebar-brand">
                <a class="brand-lockup" href="<?= e(url($isAdminLayout ? 'admin' : '')) ?>">
                    <span class="brand-mark" aria-hidden="true"><i></i><i></i><i></i></span>
                    <span class="brand-word">ASTRAYA<span><?= $isAdminLayout ? 'ADMINISTRAÇÃO' : 'ASSOCIADO' ?></span></span>
                </a>
                <button class="icon-button sidebar-close" type="button" data-menu-close aria-label="Fechar navegação">×</button>
            </div>
            <div class="sidebar-caption"><?= $isAdminLayout ? 'GESTÃO' : 'SEU ESPAÇO' ?></div>
            <nav class="side-nav">
                <?php foreach (($isAdminLayout ? $adminNavigation : $memberNavigation) as $item): ?>
                    <?php $isCurrent = $activePath === $item['path'] || ($item['path'] !== '/' && str_starts_with($activePath, $item['path'] . '/')); ?>
                    <a class="nav-link<?= $isCurrent ? ' is-current' : '' ?>" href="<?= e(url(ltrim($item['path'], '/'))) ?>"<?= $isCurrent ? ' aria-current="page"' : '' ?>>
                        <span class="nav-index" aria-hidden="true"><?= e($item['index']) ?></span>
                        <span><?= e($item['label']) ?></span>
                        <?php if ($item['path'] === '/avisos' && !$isAdminLayout && ($unreadCount ?? 0) > 0): ?><span class="nav-count" aria-label="<?= (int) $unreadCount ?> não lidos"><?= (int) $unreadCount ?></span><?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </nav>
            <?php if ($isAdminLayout): ?>
                <a class="sidebar-return" href="<?= e(url('')) ?>">Voltar à área do associado</a>
            <?php elseif ($actor['role'] === 'admin'): ?>
                <a class="sidebar-return" href="<?= e(url('admin')) ?>">Abrir administração</a>
            <?php endif; ?>
            <div class="sidebar-bottom">
                <span class="sidebar-privacy">Acesso individual<br>e informação responsável</span>
                <form method="post" action="<?= e(url('logout')) ?>">
                    <input type="hidden" name="_csrf" value="<?= e(csrfToken()) ?>">
                    <button class="logout-button" type="submit">Sair da conta <span aria-hidden="true">↗</span></button>
                </form>
            </div>
        </aside>
        <div class="sidebar-scrim" data-menu-close></div>
        <div class="main-column">
            <header class="member-topbar">
                <button class="icon-button menu-toggle" type="button" data-menu-toggle aria-label="Abrir navegação">☰</button>
                <div class="topbar-context"><span>ASTRAYA</span><b>/</b><span><?= $isAdminLayout ? 'ADMINISTRAÇÃO' : 'ÁREA DO ASSOCIADO' ?></span></div>
                <div class="topbar-user"><span class="avatar-initial" aria-hidden="true"><?= e(mb_strtoupper(mb_substr((string) ($actor['full_name'] ?? 'A'), 0, 1))) ?></span><span class="topbar-name"><?= e($actor['full_name'] ?? 'Associado') ?></span></div>
            </header>
            <main id="main-content" class="page-content">
                <?php if (demoMode()): ?><div class="demo-banner" role="status">Modo demonstração · conteúdo fictício · alterações não persistidas</div><?php endif; ?>
                <?php if ($successMessage): ?><div class="flash flash-success" role="status"><?= e($successMessage) ?></div><?php endif; ?>
                <?php if ($errorMessage): ?><div class="flash flash-error" role="alert"><?= e($errorMessage) ?></div><?php endif; ?>
                <?php require $viewFile; ?>
            </main>
        </div>
    </div>
<?php endif; ?>
</body>
</html>
