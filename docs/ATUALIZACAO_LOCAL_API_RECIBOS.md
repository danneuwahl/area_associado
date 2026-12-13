# Runbook de atualização local — integração da API de Recibos

**Escopo:** atualizar uma cópia local da Área do Associado baseada exatamente no ZIP de origem confirmado `arquivo_final.zip`. Este procedimento não é de produção: não transfira o pacote para a VPS, não execute comandos remotos e não aplique migrations. O teste funcional contra a API usa a URL pública HTTPS configurada localmente; não conecte redes Docker da VPS.

Execute todos os blocos deste runbook no terminal **Zsh do computador local**, nunca na VPS. Não use a opção Bash `read -p`; para entrada interativa, use `printf` e `IFS= read -r`.

Este é **o passo 2 de 2**: aplique este pacote somente depois de o operador concluir manualmente a primeira atualização do Recibos na VPS com `astraya-recibos-api-print-html-2026-11-24-r1.zip` e os smoke tests da API passarem. Esta etapa atualiza apenas a Área local; não aplique este ZIP na VPS.

## Garantias e limites

- O pacote `astraya-area-recibos-api-localtest-20261124-r3.zip` é a release derivada da base r2 confirmada, junto ao sidecar `.zip.sha256`. Confirme sempre o hash recebido antes de extrair.
- O `.env` real não está no pacote. Preserve o `.env` que já existe na cópia local; nunca o substitua por `.env.example`, copie para o staging, anexe ou compartilhe.
- Não há migration nem mudança de schema da Área nesta integração. Preserve os volumes `database_data` e `app_storage`.
- A lista de arquivos a atualizar está em `docs/UPDATE_FILES_API_RECIBOS.txt`. O `rsync` abaixo usa somente essa allowlist, sem `--delete`.
- A porta HTTP original permanece `127.0.0.1:8081:8080`.

## 1. Preparar e conferir o pacote

No computador local — **não na VPS** — coloque o ZIP e o sidecar `.sha256` ao lado do `compose.yaml` da cópia da Área. Abra um terminal nessa raiz local confirmada (onde também está o `.env` local) e use:

```zsh
set -eu
AREA_DIR="$(pwd -P)"
PACKAGE="$AREA_DIR/astraya-area-recibos-api-localtest-20261124-r3.zip"
STAGE="$HOME/astraya-area-api-stage-$(date +%Y%m%d-%H%M%S)"
BACKUP_DIR="${AREA_DIR%/}-backup-$(date +%Y%m%d-%H%M%S)"

cd "$(dirname -- "$PACKAGE")"
sha256sum -c "$(basename -- "$PACKAGE").sha256"
unzip -t "$PACKAGE"
command -v rsync >/dev/null
mkdir "$STAGE"
unzip -q "$PACKAGE" -d "$STAGE"
SOURCE="$STAGE/astraya-area-recibos-api-localtest-20261124-r3"
MANIFEST="$SOURCE/docs/UPDATE_FILES_API_RECIBOS.txt"
test -f "$SOURCE/compose.yaml"
test -f "$SOURCE/.env.example"
test ! -e "$SOURCE/.env"
cat "$MANIFEST"
```

Se o hash falhar, a estrutura do ZIP divergir ou o staging contiver `.env`, pare. Não use o ZIP original recebido no lugar deste pacote limpo. O procedimento requer `rsync`; se ele não estiver disponível localmente, pare e instale/prepare a ferramenta antes da cópia seletiva.

## 2. Confirmar a cópia local e revisar as diferenças

Confirme que `AREA_DIR` é a raiz correta e que existe um `.env` local protegido. O teste de existência não mostra seu conteúdo:

```zsh
test -f "$AREA_DIR/compose.yaml"
test -f "$AREA_DIR/.env"
test -f "$AREA_DIR/app/Integration/Receipts/ReceiptsProvider.php"
test -f "$AREA_DIR/app/Integration/Receipts/ReceiptsApiClient.php"
```

Revise localmente as diferenças dos arquivos listados no manifesto. Não compartilhe saídas que possam conter dados particulares do projeto. Se a cópia local não corresponder à base esperada ou tiver alterações próprias nos mesmos arquivos, pare e reconcilie antes de sobrescrever.

```zsh
while IFS= read -r rel; do
  [ -n "$rel" ] || continue
  if [ -f "$AREA_DIR/$rel" ]; then
    diff -u "$AREA_DIR/$rel" "$SOURCE/$rel" || true
  fi
done < "$MANIFEST"
```

## 3. Fazer backup seletivo e simular a atualização

O backup contém apenas os arquivos da allowlist que já existiam; o `.env`, o banco e os volumes não são copiados nem alterados por estes comandos.

```zsh
mkdir "$BACKUP_DIR"
while IFS= read -r rel; do
  [ -n "$rel" ] || continue
  if [ -f "$AREA_DIR/$rel" ]; then
    mkdir -p "$BACKUP_DIR/$(dirname -- "$rel")"
    cp -a "$AREA_DIR/$rel" "$BACKUP_DIR/$rel"
  fi
done < "$MANIFEST"

rsync -a --dry-run --itemize-changes --relative \
  --files-from="$MANIFEST" "$SOURCE/" "$AREA_DIR/"
```

Leia a simulação. Ela deve listar somente caminhos do manifesto. Se aparecer `.env`, `database/`, `storage/`, migration, arquivo fora da allowlist ou destino inesperado, pare. Não prossiga até entender a diferença.

## 4. Aplicar somente a allowlist

Depois da revisão humana da simulação, execute a cópia local:

```zsh
rsync -a --itemize-changes --relative \
  --files-from="$MANIFEST" "$SOURCE/" "$AREA_DIR/"
```

Não use `--delete`, não substitua a pasta inteira do projeto e não copie `.env.example` sobre `.env`. Nenhuma migration deve ser executada.

## 5. Configurar a chamada HTTPS sem exibir o token

Edite o `.env` **já existente** no projeto local, preservando as demais variáveis. Defina ou atualize somente estas entradas com a URL exata e o token temporário recebido por canal aprovado:

```text
APP_ENV=local
RECEIPTS_API_BASE_URL=https://astraya-associacao.org/astraya-recibos/
RECEIPTS_API_TOKEN=<token temporário privado>
```

Depois de salvar localmente, aplique `chmod 600 "$AREA_DIR/.env"`.

Não cole o token em terminal, URL, log, chamado ou conversa. A aplicação chama a API somente no backend; a URL deve permanecer exatamente no domínio e subcaminho HTTPS allowlisted.

## 6. Validar e recriar somente o serviço PHP local

Execute da raiz `AREA_DIR`. A validação `config --quiet` evita imprimir a configuração expandida, que pode conter segredos. O código é montado do host, então não há alteração de Dockerfile nem necessidade de recriar banco ou serviço web.

```zsh
cd "$AREA_DIR"
docker compose -f compose.yaml config --quiet
docker compose -f compose.yaml up -d --no-deps --force-recreate app
docker compose -f compose.yaml ps app
curl --fail http://127.0.0.1:8081/health
docker compose -f compose.yaml exec app sh tests/lint-all.sh
docker compose -f compose.yaml exec app php tests/run.php
docker compose -f compose.yaml exec app php tests/schema_static.php
docker compose -f compose.yaml exec app php tests/render_views.php
```

Não use `docker compose down`, `down -v`, `volume rm` ou `prune`. Não recrie `db` nem altere as redes/volumes. A porta publicada continua em `127.0.0.1:8081`.

## 7. Teste funcional e encerramento

Entre na Área local com uma conta autorizada e abra `/area_associado/recibos`. Para teste de ponta a ponta, use somente conta, vínculo, cliente e recibos fictícios. Sem vínculo, indisponibilidade ou erro, a tela não deve exibir valores financeiros. Com resposta válida, deve mostrar resumo e recibos autorizados. Clique “Abrir impressão / salvar PDF” em um recibo fictício não cancelado: a rota local protegida abre HTML em nova aba e o backend faz a chamada autenticada server-to-server. Confirme que um recibo de outro associado e um recibo cancelado não são entregues. No navegador, valide Imprimir/“Salvar como PDF”; a API não gera PDF binário, não grava arquivo e não altera o recibo.

Ao encerrar, remova as duas variáveis da API do `.env` local e recrie somente `app` com `--no-deps --force-recreate`. O operador responsável pelo Sistema de Recibos deve desativar a janela da API e invalidar o token temporário pelo procedimento apropriado; este runbook não contém nem executa comandos de VPS.

## Rollback local

Se a validação falhar, restaure os arquivos preexistentes a partir do backup seletivo e recrie somente `app`:

```zsh
rsync -a "$BACKUP_DIR/" "$AREA_DIR/"
cd "$AREA_DIR"
docker compose -f compose.yaml up -d --no-deps --force-recreate app
```

O rollback restaura código/documentação copiados, não altera `.env`, schema, database ou volumes. Se o problema envolver credencial, resposta remota ou schema do Recibos, interrompa o teste e reporte somente status/mensagem genérica, sem token ou dados pessoais.
