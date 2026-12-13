<section class="auth-layout auth-layout-register">
    <div class="auth-story">
        <div class="eyebrow"><span class="eyebrow-rule"></span> ÁREA DO ASSOCIADO</div>
        <h1>Solicite seu acesso.</h1>
        <p>O cadastro será analisado pela equipe. O envio do formulário não ativa automaticamente uma conta nem garante acesso a serviços.</p>
        <div class="auth-note"><span class="auth-note-index">02</span><span>Após a análise, a associação informará os próximos passos pelos canais oficiais.</span></div>
    </div>
    <div class="auth-card">
        <div class="section-kicker">NOVO CADASTRO</div>
        <h2>Seus dados de acesso</h2>
        <form class="form-stack" method="post" action="<?= e(url('cadastro')) ?>">
            <input type="hidden" name="_csrf" value="<?= e(csrfToken()) ?>">
            <label for="full_name">Nome completo</label>
            <input id="full_name" name="full_name" autocomplete="name" required minlength="2" maxlength="160">
            <label for="email">E-mail</label>
            <input id="email" name="email" type="email" autocomplete="email" required maxlength="190">
            <label for="password">Crie uma senha</label>
            <input id="password" name="password" type="password" autocomplete="new-password" required minlength="12" maxlength="72" aria-describedby="password-help">
            <small id="password-help" class="field-help">Use pelo menos 12 caracteres. O acesso só será liberado após avaliação administrativa.</small>
            <button class="button button-primary button-wide" type="submit">Enviar solicitação <span aria-hidden="true">→</span></button>
        </form>
        <p class="auth-footnote">Já possui conta? <a href="<?= e(url('login')) ?>">Voltar ao login</a>.</p>
    </div>
</section>
