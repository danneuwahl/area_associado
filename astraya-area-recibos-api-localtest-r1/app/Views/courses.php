<section class="page-heading">
    <div><div class="eyebrow"><span class="eyebrow-rule"></span> APRENDER COM CONTEXTO</div><h1>Cursos</h1><p>Percursos de aprendizagem publicados pela associação.</p></div>
</section>
<section class="catalog-grid" aria-label="Cursos disponíveis">
    <?php foreach ($courses as $course): ?>
        <article class="content-card course-card">
            <div class="card-meta-row"><span class="content-tag"><?= e($course['category'] ?? 'CURSO') ?></span><span class="small-meta"><?= e(contentMetadata($course)['duration'] ?? 'Percurso') ?></span></div>
            <h2><?= e($course['title']) ?><?= isDemoRecord($course) ? ' <small class="demo-label">DEMO</small>' : '' ?></h2>
            <p><?= e($course['summary'] ?? '') ?></p>
            <div class="progress-line" role="progressbar" aria-label="Progresso em <?= e($course['title']) ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= (int) ($course['progress_percent'] ?? 0) ?>"><span style="width: <?= (int) ($course['progress_percent'] ?? 0) ?>%"></span></div>
            <div class="progress-meta"><span><?= (int) ($course['progress_percent'] ?? 0) ?>% concluído</span><a class="text-link" href="<?= e(url('cursos/' . $course['slug'])) ?>">Abrir curso <span aria-hidden="true">→</span></a></div>
        </article>
    <?php endforeach; ?>
    <?php if ($courses === []): ?><div class="empty-panel"><div class="section-kicker">EM BREVE</div><h2>Nenhum curso publicado</h2><p>Novos percursos aparecerão aqui quando estiverem disponíveis.</p></div><?php endif; ?>
</section>
