<?php
$typeLabels = ['article' => 'Matéria / artigo', 'course' => 'Curso', 'lesson' => 'Aula', 'project' => 'Projeto', 'project_update' => 'Atualização de projeto', 'benefit' => 'Benefício', 'notice' => 'Aviso'];
$statusLabels = ['draft' => 'Rascunho', 'scheduled' => 'Agendado', 'published' => 'Publicado', 'archived' => 'Arquivado'];
?>
<section class="page-heading">
    <div><div class="eyebrow"><span class="eyebrow-rule"></span> PUBLICAÇÃO E AGENDA</div><h1><?= e($pageTitle ?? 'Publicações') ?></h1><p>Edite matérias, cursos, projetos, benefícios e avisos. Datas e expiração são avaliadas no servidor.</p></div>
    <?php if (($type ?? null) !== null): ?><a class="button button-secondary" href="<?= e(url('admin/conteudos')) ?>">Ver todos os tipos</a><?php endif; ?>
</section>
<section class="admin-content-grid">
    <article class="panel publication-form-panel">
        <div class="panel-heading"><div><div class="section-kicker">EDITOR</div><h2 id="publication-form-title">Nova publicação</h2></div><span class="small-meta">Campos de conteúdo escapados ao exibir</span></div>
        <form id="publication-form" class="form-stack admin-form" method="post" action="<?= e(url('admin/publicacoes')) ?>">
            <input type="hidden" name="_csrf" value="<?= e(csrfToken()) ?>">
            <input type="hidden" id="publication-id" name="id" value="">
            <div class="form-row"><div><label for="publication-type">Tipo</label><select id="publication-type" name="type" required><?php foreach ($typeLabels as $value => $label): ?><option value="<?= e($value) ?>"<?= (($type ?? '') === $value) ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div><div><label for="publication-status">Estado</label><select id="publication-status" name="status"><option value="draft">Rascunho</option><option value="scheduled">Agendado</option><option value="published">Publicado</option><option value="archived">Arquivado</option></select></div></div>
            <label for="publication-title">Título</label><input id="publication-title" name="title" required maxlength="180">
            <label for="publication-slug">Endereço amigável (opcional)</label><input id="publication-slug" name="slug" maxlength="220" placeholder="gerado-a-partir-do-titulo">
            <label for="publication-summary">Resumo</label><textarea id="publication-summary" name="summary" rows="2" maxlength="500"></textarea>
            <label for="publication-body">Conteúdo</label><textarea id="publication-body" name="body" rows="6" required></textarea>
            <div class="form-row"><div><label for="publication-category">Categoria</label><input id="publication-category" name="category" maxlength="80"></div><div><label for="publication-parent">ID do conteúdo principal (aula/atualização)</label><input id="publication-parent" name="parent_id" type="number" min="1"></div></div>
            <div class="form-row"><div><label for="publication-date">Publicar em</label><input id="publication-date" name="publish_at" type="datetime-local"></div><div><label for="publication-expiration">Expirar em</label><input id="publication-expiration" name="expires_at" type="datetime-local"></div></div>
            <details class="metadata-fields"><summary>Dados opcionais por tipo</summary>
                <label for="metadata-partner">Parceiro</label><input id="metadata-partner" name="partner" maxlength="160">
                <label for="metadata-coupon">Cupom</label><input id="metadata-coupon" name="coupon" maxlength="80">
                <label for="metadata-benefit-url">Link de benefício (HTTPS)</label><input id="metadata-benefit-url" name="benefit_url" type="url" inputmode="url">
                <label for="metadata-project-status">Status do projeto</label><input id="metadata-project-status" name="project_status" maxlength="80">
                <label for="metadata-video-url">URL do vídeo (HTTPS)</label><input id="metadata-video-url" name="video_url" type="url" inputmode="url">
                <label for="metadata-duration">Duração</label><input id="metadata-duration" name="duration" maxlength="80">
            </details>
            <div class="form-actions"><button class="button button-primary" type="submit">Salvar publicação <span aria-hidden="true">→</span></button><button class="button button-secondary" type="reset" data-reset-publication>Limpar formulário</button></div>
        </form>
    </article>
    <section class="panel publication-list-panel">
        <div class="panel-heading"><div><div class="section-kicker"><?= $path === '/admin/calendario' ? 'AGENDA EDITORIAL' : 'CONTEÚDOS' ?></div><h2><?= count($publications) ?> registro<?= count($publications) === 1 ? '' : 's' ?></h2></div></div>
        <?php if ($path !== '/admin/avisos'): ?><form class="filter-form admin-filter" method="get" action="<?= e(url('admin/conteudos')) ?>"><label for="type-filter">Filtrar por tipo</label><select id="type-filter" name="type" data-auto-submit><option value="">Todos</option><?php foreach ($typeLabels as $value => $label): ?><option value="<?= e($value) ?>"<?= ($type ?? '') === $value ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></form><?php endif; ?>
        <div class="publication-list">
            <?php foreach ($publications as $publication): ?>
                <?php $metadata = contentMetadata($publication); $displayStatus = $publication['display_status'] ?? publicationDisplayStatus($publication); $editPayload = json_encode(['id' => (int) $publication['id'], 'type' => $publication['type'], 'title' => $publication['title'], 'slug' => $publication['slug'] ?? '', 'summary' => $publication['summary'] ?? '', 'body' => $publication['body'] ?? '', 'category' => $publication['category'] ?? '', 'parent_id' => $publication['parent_id'] ?? '', 'status' => $publication['status'] ?? 'draft', 'publish_at' => $publication['publish_at'] ?? '', 'expires_at' => $publication['expires_at'] ?? '', 'metadata' => $metadata], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE); ?>
                <article class="publication-row"><div class="publication-row-main"><div class="card-meta-row"><span class="content-tag"><?= e($typeLabels[$publication['type']] ?? $publication['type']) ?></span><span class="status-pill status-<?= e($displayStatus) ?>"><?= e($statusLabels[$displayStatus] ?? 'Expirado') ?></span></div><h3><?= e($publication['title']) ?><?= isDemoRecord($publication) ? ' · DEMO' : '' ?></h3><p><?= e($publication['summary'] ?? '') ?></p><span class="small-meta">Publicação: <?= e(formatDate($publication['publish_at'] ?? null, 'd/m/Y H:i')) ?> · Expiração: <?= e(formatDate($publication['expires_at'] ?? null, 'd/m/Y H:i')) ?></span></div><button class="button button-small button-secondary" type="button" data-edit-publication="<?= e($editPayload ?: '{}') ?>">Editar</button></article>
            <?php endforeach; ?>
            <?php if ($publications === []): ?><div class="empty-state"><span class="empty-index">01</span><p>Nenhuma publicação neste filtro. Use o editor para criar uma.</p></div><?php endif; ?>
        </div>
    </section>
</section>
