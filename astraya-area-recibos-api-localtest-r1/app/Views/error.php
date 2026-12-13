<section class="error-panel">
    <div class="section-kicker">ASTRAYA · ÁREA DO ASSOCIADO</div>
    <div class="error-code">!</div>
    <h1><?= e($title ?? 'Algo não saiu como esperado') ?></h1>
    <p><?= e($message ?? 'Tente novamente mais tarde.') ?></p>
    <a class="button button-primary" href="<?= e(url(currentUser() ? '' : 'login')) ?>">Voltar <span aria-hidden="true">→</span></a>
</section>
