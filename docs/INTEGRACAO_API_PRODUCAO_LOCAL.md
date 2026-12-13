# Teste local da Área com a API de produção do Recibos

Este é um teste temporário, autenticado e somente leitura. O container `app` local da Área chama `https://astraya-associacao.org/astraya-recibos/` por HTTPS. Não conecte a Área a redes Docker da VPS, não use o override `compose.integration.yaml` desta área e não compartilhe bancos.

## Pré-requisitos e configuração

- O operador habilitou temporariamente a API no Recibos com `APP_ENV=production`, `RECEIPTS_ASSOCIATE_API_ENABLED=1` e um token Bearer privado.
- A atualização foi aplicada à cópia local da Área e validada; o Compose normal mantém intactos database e volumes.
- Há um associado fictício local e, para testar a impressão, um cliente e recibo fictícios não cancelados no Recibos. Nunca use cliente real para validar este fluxo.

Edite somente o `.env` privado local, sem substituí-lo nem compartilhar seu conteúdo:

```text
APP_ENV=local
RECEIPTS_API_BASE_URL=https://astraya-associacao.org/astraya-recibos/
RECEIPTS_API_TOKEN=<token temporário recebido por canal aprovado>
```

A URL não pode conter query string; o cliente rejeita hosts, caminhos, HTTP externo e portas não permitidas. Mantenha validação de certificado TLS ativada. Recrie somente o serviço local `app` para carregar variáveis; não recrie o banco nem conecte redes da Área à VPS.

## Verificação funcional

1. Confirme health local e execute lint, testes unitários, testes estáticos e testes de renderização definidos no runbook de atualização.
2. Entre como associado fictício e abra `/area_associado/recibos`. Sem vínculo, não deve haver saldo nem lista de recibos.
3. Depois que o operador confirmar o vínculo fictício no admin do Recibos, valide saldo e resumos. Em um recibo fictício não cancelado, clique “Abrir impressão / salvar PDF”.
4. A rota `/area_associado/recibos/{id}/imprimir` exige GET e uma sessão de associado. O backend da Área faz proxy autenticado; o Bearer nunca é enviado ao navegador. A API verifica que aquele recibo pertence ao cliente vinculado ao ID do associado da sessão e retorna HTML, não PDF binário.
5. No navegador, valide a página de impressão e, se desejar, use “Imprimir” ou “Salvar como PDF”. O servidor não gera nem armazena um PDF; nenhum dado do Recibos é alterado.
6. Confirme com fixtures que IDs de outro associado e recibos cancelados não abrem e retornam erro genérico. Não teste com registros reais.

Se a chamada falhar, não publique token ou logs completos; reporte somente status HTTP, mensagem genérica e estado do health HTTPS.

## Encerramento

Depois do teste, remova `RECEIPTS_API_TOKEN` e `RECEIPTS_API_BASE_URL` do `.env` local e recrie somente `app`. O operador responsável deve desligar a flag da API, recriar somente `recibos-web` e invalidar/rotacionar o token. Não remova a migration de vínculo como rollback automático.
