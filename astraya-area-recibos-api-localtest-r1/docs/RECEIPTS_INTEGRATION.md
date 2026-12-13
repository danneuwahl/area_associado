# Integração com o Sistema de Recibos

A Área do Associado consulta o Sistema de Recibos por uma API HTTPS autenticada, somente leitura e chamada exclusivamente pelo backend PHP. O Sistema de Recibos permanece como fonte de verdade para créditos, recibos, estados e valores. A Área não consulta diretamente o banco de Recibos, não grava dados financeiros, não recalcula créditos e não oferece download de PDF nesta etapa.

## Escopo implementado

A rota autenticada `/recibos` envia ao cliente API somente o `users.id` da sessão atual; o navegador não escolhe a identidade consultada. A autorização de papel `member` é verificada no servidor. O cliente aceita apenas a URL pública HTTPS allowlisted `https://astraya-associacao.org/astraya-recibos/`, usa `RECEIPTS_API_TOKEN` somente no cabeçalho Bearer, verifica TLS, aplica timeout e limite de resposta, valida a estrutura e os tipos do JSON, e retorna uma mensagem genérica em caso de indisponibilidade.

A resposta da API pode conter o saldo de créditos e até 50 recibos permitidos e não cancelados. Quando não há vínculo administrativo, a tela permanece sem valores. A Área não recebe nome/telefone do cliente nem PDF. A referência do recibo não libera acesso a arquivos: a rota de PDF responde como indisponível até existir contrato autenticado próprio.

## Configuração e teste local

Use `docs/INTEGRACAO_API_PRODUCAO_LOCAL.md` para configurar a URL HTTPS e o token temporário no `.env` privado local. O Compose encaminha essas variáveis somente ao serviço `app`; os campos permanecem vazios por padrão no `.env.example`. Nunca coloque o token no frontend, em URL, logs ou controle de versão, e nunca compartilhe o `.env`.

A API deve permanecer desativada por padrão no Sistema de Recibos. O teste local deve usar um associado local e vínculo/recibos fictícios no serviço de origem, salvo autorização organizacional explícita para outro cenário. Antes do vínculo, a view não deve mostrar saldo nem registros. Após o teste, remova as variáveis locais e solicite ao operador responsável pela API a desativação do acesso e invalidação do token temporário.

## Limites de validação

Os testes automatizados desta cópia cobrem o cliente, os contratos estáticos e a renderização com fixtures sintéticas. Eles não comprovam conectividade HTTPS, credenciais, vínculo no banco real, login no navegador, nem comportamento do ambiente de produção. Não foi feito acesso ou operação na VPS.
