<section class="auth-layout">
    <div class="auth-story">
        <div class="eyebrow"><span class="eyebrow-rule"></span> PESQUISA · EDUCAÇÃO · ASSOCIAÇÃO</div>
        <h1>Um espaço para acompanhar sua jornada.</h1>
        <p>Conteúdos, iniciativas e informações associativas reunidos com clareza e responsabilidade.</p>
        <div class="auth-note"><span class="auth-note-index">01</span><span>Seu acesso é individual e depende da validação do cadastro pela equipe.</span></div>
    </div>
    <div class="auth-card">
        <div class="section-kicker">ACESSO DO ASSOCIADO</div>
        <h2>Entrar na sua conta</h2>
        <p class="muted">Use o e-mail cadastrado na associação.</p>
        <form class="form-stack" method="post" action="<?= e(url('login')) ?>">
            <input type="hidden" name="_csrf" value="<?= e(csrfToken()) ?>">
            <label for="email">E-mail</label>
            <input id="email" name="email" type="email" autocomplete="email" required maxlength="190" placeholder="voce@exemplo.com">
            <label for="password">Senha</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required minlength="12">
            <button class="button button-primary button-wide" type="submit">Entrar <span aria-hidden="true">→</span></button>
        </form>
        <div class="auth-divider"><span>AINDA NÃO TEM ACESSO?</span></div>
        <a class="button button-secondary button-wide" href="<?= e(url('cadastro')) ?>">Solicitar cadastro</a>
        <p class="auth-footnote">Novos cadastros passam por avaliação administrativa antes da ativação.</p>
        <?php if (demoMode()): ?>
            <div class="demo-access">
                <span class="section-kicker">PRÉVIA FICTÍCIA</span>
                <form method="post" action="<?= e(url('login')) ?>" class="demo-access-actions">
                    <input type="hidden" name="_csrf" value="<?= e(csrfToken()) ?>">
                    <button class="button button-tertiary" name="demo_role" value="member" type="submit">Prévia de associado</button>
                    <button class="button button-tertiary" name="demo_role" value="admin" type="submit">Prévia de administrador</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</section>
