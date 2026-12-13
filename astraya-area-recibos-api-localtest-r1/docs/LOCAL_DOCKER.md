# Teste local da Área do Associado

Este Compose é apenas para desenvolvimento local. Não o execute na VPS compartilhada sem revisão e autorização. Use dados fictícios por padrão. O MySQL não publica porta no host; o HTTP local fica restrito a `127.0.0.1:8081`.

## Pré-requisitos

Instale Docker Engine 20.10 ou superior com Docker Compose V2 e OpenSSL. A máquina deve conseguir baixar imagens Docker oficiais. Não use o projeto com dados pessoais ou financeiros reais sem autorização organizacional explícita.

## Preparar e executar

Na raiz do projeto, gere um `.env` local protegido:

```sh
./scripts/init-local-env.sh
```

O script cria segredos aleatórios exclusivos de desenvolvimento, aplica modo `0600` e não imprime os valores. O arquivo `.env` está ignorado por Git/Docker. Não o copie para produção nem o envie em anexo.

O Compose monta o código-fonte em diretórios específicos e mantém `/var/www/html/storage` em volume nomeado. Não substitua esses mounts por um bind mount da raiz do projeto: isso mascara o diretório `storage` criado na imagem e pode impedir que o Docker prepare o ponto de montagem do volume, especialmente com o contêiner em modo somente leitura.

Valide a configuração e construa os contêineres:

```sh
docker compose -f compose.yaml config --quiet
docker compose -f compose.yaml up -d --build --wait
```

Aplique a migration usando a conta separada de DDL:

```sh
docker compose -f compose.yaml --profile maintenance run --rm migrate
```

Crie o primeiro administrador interativamente, sem credenciais padrão:

```sh
docker compose -f compose.yaml exec app php database/create-admin.php
```

Para inserir conteúdo estritamente demonstrativo, sem associados/recibos/créditos fictícios:

```sh
docker compose -f compose.yaml exec app php database/seed-demo.php
```

Abra `http://127.0.0.1:8081/area_associado/`. O primeiro cadastro de associado fica pendente e precisa ser aprovado por administrador. O seed só cria matérias, aulas, projetos, benefícios e avisos marcados como demonstração.

## API do Sistema de Recibos

A Área chama somente a URL pública HTTPS allowlisted `https://astraya-associacao.org/astraya-recibos/` a partir do backend. Para um teste temporário autorizado, preencha `RECEIPTS_API_BASE_URL` e `RECEIPTS_API_TOKEN` no `.env` privado local; o Compose encaminha esses valores ao serviço `app`. A URL HTTP interna de qualquer rede Docker não é usada neste roteiro. Não altere database, volumes ou redes da Área para esta integração. Consulte `INTEGRACAO_API_PRODUCAO_LOCAL.md` para os pré-requisitos e o encerramento seguro.

## Verificações locais e encerramento

```sh
docker compose -f compose.yaml ps
curl --fail http://127.0.0.1:8081/health
docker compose -f compose.yaml exec app php tests/run.php
docker compose -f compose.yaml exec app php tests/schema_static.php
docker compose -f compose.yaml exec app php tests/render_views.php
docker compose -f compose.yaml down
```

`docker compose down` preserva o volume de banco. Não use `down -v`, `volume rm` ou `system prune` se quiser manter os dados locais. Para apagar o banco de teste, confirme primeiro que o ambiente e o volume pertencem exclusivamente a este projeto e faça backup se houver dados que devam ser mantidos.

## Limites conhecidos

Os testes de PHP não comprovam a configuração Docker, o login real, a conectividade HTTPS, o vínculo com clientes ou a resposta do serviço remoto. Execute a validação de Compose e o teste funcional somente na máquina local que hospeda este projeto. Nada neste runbook instrui ou executa operação na VPS.
