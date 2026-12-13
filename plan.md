# Plano — Área do Associado ASTRAYA

## Objetivo e limites

Construir e validar uma plataforma de membros ASTRAYA em PHP 8.3 e MySQL 8.4, preparada para o subcaminho público `/area_associado/` e para teste local via Docker Compose. O workspace Manus serve para editar e revisar o código; nenhum domínio público será publicado nem a VPS será acessada nesta etapa.

O Sistema de Recibos é a fonte de verdade para recibos e créditos. A Área consulta o resumo permitido por API HTTPS autenticada, somente leitura e chamada pelo backend, usando o ID do usuário autenticado; não acessa diretamente o banco do Recibos nem inventa saldos. A rota e a view estão preparadas nesta release; o teste funcional local com Compose e a API remota ainda depende do operador.

## Abordagem de implementação

A aplicação será PHP sem framework, renderizada no servidor, com PDO/MySQL, JavaScript sem framework para interações locais e CSS responsivo. A autenticação local terá papéis `admin` e `member`; novos cadastros permanecerão pendentes até decisão de administrador. Cada rota e operação administrativa fará a verificação de papel no servidor. Formulários POST usarão CSRF, as consultas serão parametrizadas, as saídas HTML escapadas e os arquivos privados ficarão fora do alcance HTTP.

O Docker Compose de desenvolvimento terá PHP-FPM, Nginx não-root e MySQL 8.4, em redes separadas. O banco não terá porta publicada no host; o HTTP local será vinculado a `127.0.0.1`. O Dockerfile será multi-stage, instalará somente dependências necessárias e executará PHP-FPM como usuário não-root. Serão incluídos healthchecks, `.dockerignore`, `.env.example` sem segredos reais, volume local de banco e comandos explícitos para migrations e testes. Credenciais padrão não serão criadas. O primeiro administrador será provisionado por comando interativo, sem senha embutida. O Compose serve ao desenvolvimento; detalhes de rede/grants e publicação ficam para um runbook separado após confirmação dos dados reais da VPS.

A publicação e expiração de conteúdo serão governadas pelos campos de agenda no banco. A aplicação mostrará somente itens publicados cujo `publish_at` já chegou e cujo `expires_at` ainda não passou; `expires_at` nulo significa sem expiração. O painel terá calendário e estados de rascunho, agendado, publicado e expirado. Fuso padrão de interface: `America/Sao_Paulo`; timestamps persistidos em UTC.

Os avisos serão conteúdo direcionado a associados ativos, com leitura individual e indicador de não lidos. O painel administrativo poderá redigir, agendar, editar e expirar avisos. Cursos/aulas, matérias/artigos, projetos/atualizações e benefícios seguirão o mesmo ciclo de publicação.

## Estrutura do projeto

```text
area_associado/
├── index.php                    # front controller e roteamento sob BASE_PATH
├── .htaccess                    # bloqueio de arquivos/diretórios internos
├── Dockerfile                   # build multi-stage PHP-FPM
├── compose.yaml                 # app, MySQL e rede/volume de desenvolvimento
├── .dockerignore
├── .env.example                 # somente placeholders de configuração local
├── manus-routes.json            # manifesto de rotas para o Preview
├── app/
│   ├── bootstrap.php            # configuração, sessão segura, PDO e helpers
│   ├── Auth/                    # login, cadastro, sessão e autorização por papel
│   ├── Controllers/             # fluxos de associado e administração
│   ├── Integration/Receipts/    # cliente API de recibos server-to-server
│   ├── Services/                # agenda, avisos, cursos, projetos e benefícios
│   └── Views/                   # layouts e páginas PHP com escape HTML
├── assets/
│   ├── app.css
│   ├── login.css
│   └── app.js
├── database/
│   ├── migrations/              # DDL aditivo e versionado
│   └── seeds/demo.sql           # conteúdo exclusivamente fictício para testes
├── storage/
│   ├── .htaccess
│   ├── logs/
│   └── private/
├── tests/                       # regras puras, views e contratos estáticos
└── docs/
    ├── LOCAL_DOCKER.md
    └── RECEIPTS_INTEGRATION.md
```

## Direção visual

**Movimento:** interface editorial institucional leve, alinhada ao tom público atual da ASTRAYA — “ciência, informação e cuidado responsável”, consultado em [astraya-associacao.org](https://astraya-associacao.org/).

**Princípios:** leitura clara antes de densidade; informação financeira sem simulação; navegação previsível entre área do associado e administração; estados e permissões sempre explícitos; acessibilidade e foco visível.

**Cores:** fundos claros (`#f5f8f5`), verde institucional (`#143b32`), verde profundo (`#0c2922`), verde de ação (`#39b995`), verde claro (`#e3f6ef`), texto secundário (`#62736d`) e bordas suaves (`#e1e9e4`). Contraste será conferido para texto e controles.

**Layout:** sidebar persistente em desktop e gaveta acessível em telas pequenas; área principal com cabeçalho contextual, indicadores e conteúdo em blocos arejados. Tabelas financeiras terão rolagem confinada e controles utilizáveis no celular.

**Assinaturas visuais:** pequenos marcadores editoriais numerados para seções; badges de estado consistentes; linhas divisórias finas e superfícies em verde suave, sem gradientes agressivos ou fotos decorativas genéricas.

**Interação e movimento:** transições breves para menus, filtros e feedback de cópia; movimento reduzido respeita `prefers-reduced-motion`; teclado e foco visível funcionam em todos os controles.

**Tipografia:** títulos Manrope e interface DM Sans, com fallbacks Arial/sans-serif; fontes externas serão opcionais, nunca requisito de funcionamento.

**Essência e voz:** “Um espaço confiável para acompanhar aprendizado, iniciativas e informações associativas.” Personalidade: responsável, acolhedora, clara. Exemplos: “Seu espaço de aprendizado e participação.” / “Informação clara, participação com propósito.”

**Marca:** wordmark tipográfico ASTRAYA acompanhado de um símbolo geométrico simples de pesquisa/conexão, sem reproduzir um logotipo oficial não fornecido. Verde institucional como cor proprietária.

## Entregas e pendências

A entrega desta etapa é código-fonte PHP, Dockerfile/Compose local, migrations, conteúdo de demonstração identificado, testes possíveis neste ambiente e instruções locais. A integração de leitura de saldo e recibos está implementada; o endpoint autenticado de impressão retorna HTML autocontido e o navegador pode imprimir/salvar em PDF. Não há geração ou armazenamento de PDF no servidor. Ainda faltam validação do Compose pelo engine e teste funcional pelo operador com dados fictícios. Nenhuma operação na VPS foi executada.
