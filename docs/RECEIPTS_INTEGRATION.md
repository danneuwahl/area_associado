# Integração com o Sistema de Recibos

A Área do Associado consulta o Sistema de Recibos por uma API HTTPS autenticada, somente leitura e chamada exclusivamente pelo backend PHP. O Sistema de Recibos permanece como fonte de verdade para créditos, recibos, estados e valores. A Área não acessa diretamente o banco do Recibos, não grava dados financeiros e não recalcula créditos.

## Contratos

A rota autenticada `/recibos` envia ao cliente API somente o `users.id` da sessão atual; o navegador não escolhe a identidade consultada. O papel `member` é validado no servidor. A API usa Bearer apenas no backend, verifica TLS, aplica timeout e limites de resposta, valida os tipos e usa mensagens genéricas para falhas.

A ação `associate-summary` retorna o saldo e até 50 resumos de recibos não cancelados. A nova ação `associate-receipt-print` recebe `member_id` e `receipt_id` por POST autenticado e retorna `text/html` autocontido somente se o recibo selecionado pertencer ao cliente ligado àquele associado e não estiver cancelado. Ela não retorna PDF binário, não cria arquivo no servidor e não altera banco ou recibo.

Na lista, cada recibo tem um link para a rota protegida local `/area_associado/recibos/{id}/imprimir`. O backend da Área faz a chamada server-to-server; o token não aparece no navegador. A resposta HTML é aberta em nova aba. O usuário pode então imprimir ou selecionar “Salvar como PDF” no navegador. Essa ação do navegador é a única etapa que cria o arquivo localmente.

## Autorização e privacidade

A identidade usada na API vem da sessão autenticada da Área; não aceitar `member_id` do visitante nem confiar somente no ID do recibo. O Recibos deve confirmar, na mesma consulta, o vínculo `recibos_clientes.area_member_id`, o ID solicitado e o estado não cancelado. Nome/telefone servem à conferência administrativa do vínculo, nunca a uma associação automática. Não usar um vínculo de teste para expor recibos reais.

A Área permite somente o domínio HTTPS de produção allowlisted ou o serviço Docker local dedicado já configurado para teste. O Bearer não vai para URL, HTML, JS ou logs. As respostas de impressão são privadas, sem cache, com limite de tamanho e CSP sem scripts, imagens, formulários ou recursos externos.

## Configuração e teste local

Use `docs/INTEGRACAO_API_PRODUCAO_LOCAL.md` para configurar a URL HTTPS e o token temporário no `.env` privado local. O Compose encaminha essas variáveis somente ao serviço `app`; os campos permanecem vazios por padrão. Nunca coloque o token no frontend, URL, logs ou controle de versão, e nunca compartilhe o `.env`.

Mantenha a API desativada por padrão e habilite-a somente durante a janela de teste. Use conta de associado, vínculo, cliente e recibo fictícios. Antes do vínculo, a tela não deve mostrar dados financeiros. Valide que o recibo correto abre como HTML, que outro associado e recibos cancelados não são autorizados, e que imprimir/salvar em PDF depende da ação do navegador. Ao terminar, remova as variáveis locais e solicite ao operador responsável que desative a API e invalide o token temporário.

## Limites de validação

Os testes automatizados desta cópia cobrem o cliente, os contratos estáticos e a renderização com fixtures sintéticas. Eles não comprovam conectividade HTTPS, credenciais, vínculo no banco real, login no navegador, Docker, nem comportamento de produção. Não foi feito acesso ou operação na VPS.
