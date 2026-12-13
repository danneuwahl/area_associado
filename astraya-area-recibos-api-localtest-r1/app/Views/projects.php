<section class="page-heading">
    <div><div class="eyebrow"><span class="eyebrow-rule"></span> INICIATIVAS ASTRAYA</div><h1>Projetos</h1><p>Acompanhe iniciativas e atualizações publicadas pela associação.</p></div>
</section>
<section class="project-list" aria-label="Projetos da associação">
    <?php foreach ($projects as $project): ?>
        <?php $meta = contentMetadata($project); ?>
        <article class="project-card">
            <div class="project-card-rail"><span class="project-index">P<?= sprintf('%02d', (int) $project['id'] % 100) ?></span><span class="project-status"><?= e($meta['project_status'] ?? $project['category'] ?? 'Publicado') ?></span></div>
            <div class="project-card-content"><span class="small-meta"><?= e(formatDate($project['publish_at'] ?? null)) ?><?= isDemoRecord($project) ? ' · DEMONSTRAÇÃO' : '' ?></span><h2><?= e($project['title']) ?></h2><p><?= e($project['summary'] ?? '') ?></p>
                <?php if (($project['updates'] ?? []) !== []): ?><div class="project-updates"><h3>Atualizações</h3><?php foreach ($project['updates'] as $update): ?><article><span class="small-meta"><?= e(formatDate($update['publish_at'] ?? null)) ?></span><strong><?= e($update['title']) ?></strong><p><?= e($update['summary'] ?? '') ?></p></article><?php endforeach; ?></div><?php else: ?><span class="muted small-meta">Nenhuma atualização publicada.</span><?php endif; ?>
            </div>
        </article>
    <?php endforeach; ?>
    <?php if ($projects === []): ?><div class="empty-panel"><div class="section-kicker">ACOMPANHAMENTO</div><h2>Projetos em preparação</h2><p>As iniciativas aparecerão aqui quando houver atualização aprovada para publicação.</p></div><?php endif; ?>
</section>
