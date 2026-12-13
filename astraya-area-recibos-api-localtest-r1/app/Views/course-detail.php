<?php $courseDemo = isDemoRecord($course); ?>
<section class="page-heading page-heading-back">
    <a class="back-link" href="<?= e(url('cursos')) ?>">← Cursos</a>
    <div class="eyebrow"><span class="eyebrow-rule"></span> <?= e($course['category'] ?? 'APRENDIZAGEM') ?></div>
    <h1><?= e($course['title']) ?><?= $courseDemo ? ' <small class="demo-label">DEMONSTRAÇÃO</small>' : '' ?></h1>
    <p><?= e($course['summary'] ?? '') ?></p>
    <div class="course-progress-summary"><div class="progress-line" role="progressbar" aria-label="Progresso do curso" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= (int) $progressPercent ?>"><span style="width: <?= (int) $progressPercent ?>%"></span></div><span><?= (int) $progressPercent ?>% concluído</span></div>
</section>
<section class="lesson-list" aria-label="Aulas do curso">
    <?php foreach ($lessons as $index => $lesson): ?>
        <?php $videoUrl = safeVideoUrl(contentMetadata($lesson)['video_url'] ?? null); ?>
        <article class="lesson-card">
            <div class="lesson-number"><?= sprintf('%02d', $index + 1) ?></div>
            <div class="lesson-body"><div class="section-kicker"><?= $videoUrl ? 'VÍDEO E TEXTO' : 'AULA EM TEXTO' ?><?= isDemoRecord($lesson) ? ' · DEMONSTRAÇÃO' : '' ?></div><h2><?= e($lesson['title']) ?></h2><p><?= e($lesson['summary'] ?? '') ?></p>
                <?php if ($videoUrl): ?><p><a class="text-link" href="<?= e($videoUrl) ?>" target="_blank" rel="noopener noreferrer">Abrir vídeo em nova aba <span aria-hidden="true">↗</span></a></p><?php endif; ?>
                <details class="lesson-reading"><summary>Ler conteúdo da aula</summary><div class="reading-copy"><?= nl2br(e($lesson['body'] ?? '')) ?></div></details>
            </div>
            <form method="post" action="<?= e(url('aulas/' . (int) $lesson['id'] . '/concluir')) ?>">
                <input type="hidden" name="_csrf" value="<?= e(csrfToken()) ?>">
                <button class="button button-small button-secondary" type="submit">Marcar como concluída</button>
            </form>
        </article>
    <?php endforeach; ?>
    <?php if ($lessons === []): ?><div class="empty-panel"><h2>Aulas em preparação</h2><p>As aulas deste curso serão publicadas pela equipe.</p></div><?php endif; ?>
</section>
