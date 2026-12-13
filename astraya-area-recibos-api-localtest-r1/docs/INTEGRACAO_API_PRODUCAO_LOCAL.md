# Teste local da Área com a API de produção do Recibos

Este é um teste temporário, autenticado e somente leitura. O container `app` local da Área chama `https://astraya-associacao.org/astraya-recibos/` por HTTPS. Não conecte a Área a redes Docker da VPS, não use o override `compose.integration.yaml` desta área e não compartilhe bancos.

## Pré-requisitos

- O operador habilitou temporariamente a API no Recibos de produção com `APP_ENV=production`, `RECEIPTS_ASSOCIATE_API_ENABLED=1` e um token Bearer privado.
- A atualização deste cliente foi aplicada à cópia local da Área.
- Existe um associado fictício de teste no database local da Área. Para conferir dados, também deve haver um cliente e recibos fictícios correspondentes no Recibos; não use clientes reais.

## Configuração local

Edite somente o `.env` privado local, sem substituí-lo e sem enviar seu conteúdo:

```text
APP_ENV=local
RECEIPTS_API_BASE_URL=https://astraya-associacao.org/astraya-recibos/
RECEIPTS_API_TOKEN=<token temporário recebido por canal aprovado>
```

A URL deve ser exatamente o domínio e subcaminho acima, sem query string. O cliente rejeita outros hosts, caminhos, HTTP externo e portas não padronizadas. Mantenha validação de certificado TLS ativada.

Use o Compose local normal da Área e recrie somente o serviço da aplicação para carregar as variáveis privadas. Não conecte o database local da Área à rede do Recibos e não aplique migration na Área para esta integração.

## Verificação

1. Na raiz do projeto, confirme o health local com `curl --fail http://127.0.0.1:8081/health` e rode os testes do pacote.
2. Entre como associado fictício e abra `/area_associado/recibos`.
3. Antes de vincular o ID local no Recibos, a tela deve informar que não há vínculo e não mostrar valores financeiros.
4. Após o operador confirmar o vínculo único com o cliente fictício de Recibos, confira saldo e recibos não cancelados da conta de teste. PDFs não fazem parte do contrato.
5. Se a chamada falhar, não publique token nem logs completos; reporte apenas código HTTP, mensagem genérica e se o health HTTPS responde.

## Encerramento

Depois do teste, remova `RECEIPTS_API_TOKEN` e `RECEIPTS_API_BASE_URL` do `.env` local, recrie o serviço local da Área e peça ao operador para desligar a flag da API e rotacionar/inutilizar o token de produção. Não deixe uma credencial de produção armazenada no ambiente de desenvolvimento.
