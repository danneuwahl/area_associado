<section class="page-heading">
    <div><div class="eyebrow"><span class="eyebrow-rule"></span> INFORMAÇÃO OFICIAL</div><h1>Avisos</h1><p>Comunicados publicados pela equipe da associação.</p></div>
    <?php if (($unreadCount ?? 0) > 0): ?><span class="status-pill status-unread"><?= (int) $unreadCount ?> não lido<?= $unreadCount === 1 ? '' : 's' ?></span><?php endif; ?>
</section>
<section class="notice-list" aria-label="Avisos publicados">
    <?php foreach ($notices as $notice): ?>
        <?php $isRead = in_array((int) $notice['id'], $readIds, true); ?>
        <article class="notice-card<?= $isRead ? ' is-read' : ' is-unread' ?>">
            <div class="notice-card-mark" aria-hidden="true"><span><?= $isRead ? '✓' : '!' ?></span></div>
            <div class="notice-card-content"><div class="card-meta-row"><span class="content-tag"><?= e($notice['category'] ?? 'AVISO') ?></span><span class="small-meta"><?= e(formatDate($notice['publish_at'] ?? null)) ?><?= isDemoRecord($notice) ? ' · DEMONSTRAÇÃO' : '' ?></span></div><h2><?= e($notice['title']) ?></h2><p><?= e($notice['summary'] ?? '') ?></p><details class="notice-reading"><summary>Ler aviso completo</summary><div class="reading-copy"><?= nl2br(e($notice['body'] ?? '')) ?></div></details></div>
            <?php if (!$isRead): ?><form method="post" action="<?= e(url('avisos/' . (int) $notice['id'] . '/ler')) ?>"><input type="hidden" name="_csrf" value="<?= e(csrfToken()) ?>"><button class="button button-small button-secondary" type="submit">Marcar como lido</button></form><?php else: ?><span class="small-meta">LIDO</span><?php endif; ?>
        </article>
    <?php endforeach; ?>
    <?php if ($notices === []): ?><div class="empty-panel"><div class="section-kicker">AVISOS</div><h2>Nenhum aviso publicado</h2><p>Quando houver um comunicado oficial, ele aparecerá nesta seção.</p></div><?php endif; ?>
</section>
