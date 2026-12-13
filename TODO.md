# Entregas da Área do Associado ASTRAYA

## Autenticação e área administrativa de cadastros — pendente

- O sistema terá tela de login e cadastro.
- O associado autenticado verá seu dashboard; rotas de administração não poderão ser acessadas por associado.
- Controle administrativo dos cadastros será somente para administrador: revisar, aprovar, ativar, desativar e consultar os cadastros.
- Novos registros feitos pelo formulário público permanecerão pendentes até ação administrativa.
- Todas as páginas e operações administrativas verificarão a permissão no servidor; ações de escrita exigirão CSRF e deixarão auditoria.
- Não haverá usuário ou senha administrativa padrão; o primeiro administrador será criado por procedimento interativo.

## Cursos e aulas — pendente

- A área terá uma vitrine com lista de cursos e barra de progresso.
- Haverá páginas de aulas com conteúdo em vídeo e/ou texto.
- Cursos e aulas poderão ser administrados com rascunho, data/hora de publicação e data/hora de expiração.

## Projetos da associação — pendente

- A área terá um mural exibindo iniciativas da associação, status e atualizações.
- Administradores poderão publicar e agendar projetos e atualizações, com data de expiração quando aplicável.

## Clube de Descontos — pendente

- A área terá catálogo de parceiros com filtros por categoria.
- Cada benefício oferecerá ação para copiar o cupom ou acessar o link do benefício.
- Administradores poderão manter benefícios em rascunho, agendar sua publicação e definir expiração.

## Meus Recibos e créditos — cliente integrado; teste local pendente

- A rota `/recibos` consulta pelo backend o saldo e os recibos autorizados do `users.id` autenticado, usando Bearer token e HTTPS allowlisted; o papel de associado é validado no servidor.
- O Compose encaminha `RECEIPTS_API_BASE_URL` e `RECEIPTS_API_TOKEN` somente ao serviço PHP. O segredo não é entregue ao navegador nem incluído no pacote.
- A view distingue conexão ativa, conta sem vínculo e indisponibilidade; valores só aparecem quando retornados e validados pela API. O banco e as regras financeiras do Recibos não são replicados.
- O link autenticado abre HTML autocontido de impressão, com o PDF criado somente se o associado escolher “Salvar como PDF” no navegador; a API não gera nem armazena PDF binário. Faltam validação de Compose/Docker e teste funcional local pelo operador com conta, vínculo e recibos fictícios.

## Avisos — pendente

- O menu do associado incluirá a seção Avisos.
- Os associados poderão consultar avisos publicados e válidos, ver quais ainda não foram lidos e marcar avisos como lidos.
- Administradores poderão redigir avisos, agendá-los pelo calendário, definir sua expiração e consultar seu estado de publicação.

## Administração de publicações — pendente

- Somente administradores poderão publicar e editar matérias, artigos, cursos/aulas, projetos/atualizações, benefícios e avisos.
- As publicações terão calendário e estados de rascunho, agendado, publicado e expirado.
- Publicações agendadas só serão visíveis aos associados após o horário previsto; publicações expiradas deixarão de aparecer após a data final.

## Interface, identidade e navegação — pendente

- A plataforma apresentará um design limpo, moderno, responsivo e intuitivo.
- O dashboard do associado terá menu lateral com as quatro seções originais Cursos, Projetos, Clube de Descontos e Meus Recibos, acrescidas de Avisos conforme requisito posterior do usuário.
- As páginas funcionarão em desktop, tablet e celular, mantendo controles, menus, tabelas e formulários utilizáveis.
- A linguagem visual seguirá a referência institucional ASTRAYA, sem promessas de serviços ou benefícios que não estejam publicados.

## Desenvolvimento e teste local em Docker — pendente

- O projeto será containerizado em Docker Compose para teste local inicial, antes de qualquer aprovação de implantação.
- As imagens serão enxutas e seguras; Compose terá serviços isolados, healthchecks e volume de dados de teste; o MySQL não terá porta publicada no host.
- Segredos ficarão apenas no `.env` local e não serão incluídos no pacote/repositório. Testes usarão somente dados fictícios.
- O pacote terá instruções de build, subida, migrações, testes e encerramento seguro; a execução local real deverá ser validada em ambiente com Docker Engine/Compose.
- Nenhuma publicação na VPS ou aplicação de migrations em ambiente real está autorizada por esta aprovação.
