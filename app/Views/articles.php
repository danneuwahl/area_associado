<section class="page-heading">
    <div><div class="eyebrow"><span class="eyebrow-rule"></span> LEITURA COM CONTEXTO</div><h1>Matérias e artigos</h1><p>Conteúdos publicados com autoria e contexto institucional.</p></div>
</section>
<section class="article-list" aria-label="Matérias e artigos">
    <?php foreach ($articles as $article): ?>
        <article class="article-card"><span class="content-tag"><?= e($article['category'] ?? 'ARTIGO') ?></span><span class="small-meta"><?= e(formatDate($article['publish_at'] ?? null)) ?><?= isDemoRecord($article) ? ' · DEMONSTRAÇÃO' : '' ?></span><h2><?= e($article['title']) ?></h2><p><?= e($article['summary'] ?? '') ?></p><details><summary>Continuar leitura</summary><div class="reading-copy"><?= nl2br(e($article['body'] ?? '')) ?></div></details></article>
    <?php endforeach; ?>
    <?php if ($articles === []): ?><div class="empty-panel"><div class="section-kicker">MATERIAIS</div><h2>Nenhuma matéria publicada</h2><p>Os conteúdos serão apresentados aqui após revisão editorial.</p></div><?php endif; ?>
</section>
