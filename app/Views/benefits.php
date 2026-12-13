<section class="page-heading page-heading-filter">
    <div><div class="eyebrow"><span class="eyebrow-rule"></span> PARCERIAS</div><h1>Clube de Descontos</h1><p>Benefícios publicados e mantidos pela equipe da associação.</p></div>
    <form class="filter-form" method="get" action="<?= e(url('descontos')) ?>">
        <label for="categoria">Categoria</label>
        <select id="categoria" name="categoria" data-auto-submit>
            <option value="">Todas</option>
            <?php foreach ($categories as $option): ?><option value="<?= e($option) ?>"<?= $category === $option ? ' selected' : '' ?>><?= e($option) ?></option><?php endforeach; ?>
        </select>
    </form>
</section>
<section class="catalog-grid benefit-grid" aria-label="Benefícios publicados">
    <?php foreach ($benefits as $benefit): ?>
        <?php $meta = contentMetadata($benefit); $benefitUrl = $meta['benefit_url'] ?? ''; $safeBenefitUrl = safeVideoUrl($benefitUrl); ?>
        <article class="content-card benefit-card">
            <div class="card-meta-row"><span class="content-tag"><?= e($benefit['category'] ?? 'PARCERIA') ?></span><span class="small-meta"><?= e($meta['partner'] ?? 'Parceiro') ?></span></div>
            <h2><?= e($benefit['title']) ?><?= isDemoRecord($benefit) ? ' <small class="demo-label">DEMO</small>' : '' ?></h2>
            <p><?= e($benefit['summary'] ?? '') ?></p>
            <?php if (!empty($meta['coupon'])): ?><div class="coupon-code"><span><?= e($meta['coupon']) ?></span><button class="copy-button" type="button" data-copy="<?= e($meta['coupon']) ?>">Copiar cupom</button></div><?php endif; ?>
            <?php if ($safeBenefitUrl): ?><a class="button button-primary button-small" href="<?= e($safeBenefitUrl) ?>" target="_blank" rel="noopener noreferrer">Acessar benefício <span aria-hidden="true">↗</span></a><?php else: ?><span class="small-meta">Link ainda não informado</span><?php endif; ?>
        </article>
    <?php endforeach; ?>
    <?php if ($benefits === []): ?><div class="empty-panel"><div class="section-kicker">CLUBE DE DESCONTOS</div><h2>Nenhum benefício nesta categoria</h2><p>Experimente outra categoria ou volte mais tarde.</p></div><?php endif; ?>
</section>
