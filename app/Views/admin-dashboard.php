<section class="page-heading">
    <div><div class="eyebrow"><span class="eyebrow-rule"></span> CONTROLE ADMINISTRATIVO</div><h1>Administração</h1><p>Gestão restrita de cadastros e publicações da Área do Associado.</p></div>
    <a class="button button-primary" href="<?= e(url('admin/conteudos')) ?>">Nova publicação <span aria-hidden="true">→</span></a>
</section>
<section class="metric-grid admin-metric-grid" aria-label="Resumo administrativo">
    <article class="metric-card metric-card-primary"><span class="metric-label">CADASTROS PENDENTES</span><strong><?= (int) $pendingCount ?></strong><span class="metric-caption">Aguardam decisão do administrador</span><a class="metric-action" href="<?= e(url('admin/associados')) ?>">Revisar cadastros →</a></article>
    <article class="metric-card"><span class="metric-label">PUBLICAÇÕES AGENDADAS</span><strong><?= (int) $scheduledCount ?></strong><span class="metric-caption">Serão exibidas na data programada</span><a class="metric-action" href="<?= e(url('admin/calendario')) ?>">Abrir calendário →</a></article>
    <article class="metric-card"><span class="metric-label">GESTÃO EDITORIAL</span><strong class="metric-word">Conteúdos</strong><span class="metric-caption">Cursos, artigos, projetos e benefícios</span><a class="metric-action" href="<?= e(url('admin/conteudos')) ?>">Gerenciar →</a></article>
    <article class="metric-card"><span class="metric-label">COMUNICADOS</span><strong class="metric-word">Avisos</strong><span class="metric-caption">Agendamento e expiração de avisos</span><a class="metric-action" href="<?= e(url('admin/avisos')) ?>">Gerenciar avisos →</a></article>
</section>
<section class="panel admin-guidance"><div class="section-kicker">ACESSO RESPONSÁVEL</div><h2>Permissões administrativas</h2><p>Somente administradores podem revisar cadastros ou publicar conteúdo. Toda decisão sobre acesso e alteração editorial é validada no servidor.</p></section>
