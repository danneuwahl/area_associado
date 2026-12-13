<?php
$firstCourse = $courses[0] ?? null;
$firstProject = $projects[0] ?? null;
$firstNotice = $notices[0] ?? null;
?>
<section class="page-heading page-heading-dashboard">
    <div>
        <div class="eyebrow"><span class="eyebrow-rule"></span> SEU ESPAÇO ASTRAYA</div>
        <h1>Olá, <?= e(explode(' ', (string) (currentUser()['full_name'] ?? 'associado'))[0]) ?>.</h1>
        <p>Acompanhe seus conteúdos, iniciativas e informações da associação.</p>
    </div>
    <a class="button button-secondary" href="<?= e(url('cursos')) ?>">Explorar cursos <span aria-hidden="true">→</span></a>
</section>

<section class="metric-grid" aria-label="Resumo da área">
    <article class="metric-card metric-card-primary"><span class="metric-label">CURSOS DISPONÍVEIS</span><strong><?= count($courses) ?></strong><span class="metric-caption">Percursos de aprendizagem</span></article>
    <article class="metric-card"><span class="metric-label">INICIATIVAS</span><strong><?= count($projects) ?></strong><span class="metric-caption">Projetos acompanhados</span></article>
    <article class="metric-card"><span class="metric-label">AVISOS NÃO LIDOS</span><strong><?= (int) $unreadCount ?></strong><span class="metric-caption">Informações recentes</span></article>
    <article class="metric-card metric-card-muted"><span class="metric-label">CRÉDITOS</span><strong class="metric-dash">—</strong><span class="metric-caption">Aguardando integração com Recibos</span></article>
</section>

<div class="dashboard-grid">
    <section class="panel panel-course">
        <div class="panel-heading"><div><div class="section-kicker">CONTINUE DE ONDE PAROU</div><h2>Aprendizado</h2></div><a class="text-link" href="<?= e(url('cursos')) ?>">Ver cursos <span aria-hidden="true">↗</span></a></div>
        <?php if ($firstCourse): ?>
            <article class="featured-course">
                <div class="featured-course-top"><span class="content-tag"><?= e($firstCourse['category'] ?? 'CURSO') ?></span><span class="small-meta"><?= e(contentMetadata($firstCourse)['duration'] ?? 'Percurso formativo') ?></span></div>
                <h3><?= e($firstCourse['title']) ?></h3>
                <p><?= e($firstCourse['summary'] ?? '') ?></p>
                <div class="progress-line" role="progressbar" aria-label="Progresso do curso" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= (int) ($firstCourse['progress_percent'] ?? 0) ?>"><span style="width: <?= (int) ($firstCourse['progress_percent'] ?? 0) ?>%"></span></div>
                <div class="progress-meta"><span><?= (int) ($firstCourse['progress_percent'] ?? 0) ?>% concluído</span><a class="button button-small button-primary" href="<?= e(url('cursos/' . $firstCourse['slug'])) ?>">Continuar <span aria-hidden="true">→</span></a></div>
            </article>
        <?php else: ?>
            <div class="empty-state"><span class="empty-index">01</span><p>Os cursos serão exibidos aqui quando houver publicações ativas.</p></div>
        <?php endif; ?>
    </section>

    <section class="panel panel-notice">
        <div class="panel-heading"><div><div class="section-kicker">COMUNICADOS</div><h2>Avisos</h2></div><a class="text-link" href="<?= e(url('avisos')) ?>">Ver todos <span aria-hidden="true">↗</span></a></div>
        <?php if ($firstNotice): ?>
            <article class="notice-preview"><span class="notice-dot<?= $unreadCount > 0 ? ' is-unread' : '' ?>" aria-hidden="true"></span><div><span class="small-meta"><?= e(formatDate($firstNotice['publish_at'] ?? null)) ?><?= isDemoRecord($firstNotice) ? ' · DEMONSTRAÇÃO' : '' ?></span><h3><?= e($firstNotice['title']) ?></h3><p><?= e($firstNotice['summary'] ?? '') ?></p></div></article>
        <?php else: ?>
            <div class="empty-state"><span class="empty-index">02</span><p>Não há avisos publicados neste momento.</p></div>
        <?php endif; ?>
    </section>

    <section class="panel panel-projects">
        <div class="panel-heading"><div><div class="section-kicker">INICIATIVAS</div><h2>Projetos da associação</h2></div><a class="text-link" href="<?= e(url('projetos')) ?>">Acompanhar <span aria-hidden="true">↗</span></a></div>
        <?php if ($firstProject): ?>
            <article class="project-preview"><div class="project-status"><?= e(contentMetadata($firstProject)['project_status'] ?? $firstProject['category'] ?? 'Em andamento') ?></div><h3><?= e($firstProject['title']) ?></h3><p><?= e($firstProject['summary'] ?? '') ?></p></article>
        <?php else: ?>
            <div class="empty-state"><span class="empty-index">03</span><p>As iniciativas aparecerão aqui após publicação.</p></div>
        <?php endif; ?>
    </section>

    <section class="panel panel-benefits">
        <div class="panel-heading"><div><div class="section-kicker">PARCERIAS</div><h2>Clube de Descontos</h2></div><a class="text-link" href="<?= e(url('descontos')) ?>">Explorar <span aria-hidden="true">↗</span></a></div>
        <?php if ($benefits !== []): ?>
            <p class="benefit-count"><strong><?= count($benefits) ?></strong> benefício<?= count($benefits) === 1 ? '' : 's' ?> publicado<?= count($benefits) === 1 ? '' : 's' ?></p>
            <a class="button button-secondary button-small" href="<?= e(url('descontos')) ?>">Ver parceiros <span aria-hidden="true">→</span></a>
        <?php else: ?>
            <div class="empty-state"><span class="empty-index">04</span><p>Os benefícios serão exibidos quando publicados pela equipe.</p></div>
        <?php endif; ?>
    </section>

    <section class="panel panel-receipts">
        <div class="panel-heading"><div><div class="section-kicker">TRANSPARÊNCIA</div><h2>Meus Recibos</h2></div><a class="text-link" href="<?= e(url('recibos')) ?>">Acessar <span aria-hidden="true">↗</span></a></div>
        <div class="integration-status"><span class="status-marker" aria-hidden="true"></span><div><strong>Consulta na API do Recibos</strong><p>O saldo e o histórico são consultados na tela Meus Recibos, conforme o vínculo e a disponibilidade do serviço.</p></div></div>
    </section>

    <?php if ($articles !== []): ?>
        <section class="panel panel-articles">
            <div class="panel-heading"><div><div class="section-kicker">LEITURAS</div><h2>Matérias e artigos</h2></div><a class="text-link" href="<?= e(url('materiais')) ?>">Ver materiais <span aria-hidden="true">↗</span></a></div>
            <div class="article-mini-list"><?php foreach (array_slice($articles, 0, 2) as $article): ?><article><span class="small-meta"><?= e($article['category'] ?? 'ARTIGO') ?><?= isDemoRecord($article) ? ' · DEMONSTRAÇÃO' : '' ?></span><h3><?= e($article['title']) ?></h3><p><?= e($article['summary'] ?? '') ?></p></article><?php endforeach; ?></div>
        </section>
    <?php endif; ?>
</div>
