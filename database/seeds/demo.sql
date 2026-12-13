-- Conteúdo editorial fictício para ambientes locais. Não contém usuários, recibos ou créditos.
-- O campo created_by permanece NULL e is_demo fica marcado para identificação na interface.
INSERT INTO publications (type, title, slug, summary, body, category, metadata, status, publish_at, expires_at, is_demo)
VALUES
('course', 'Informação com contexto', 'informacao-com-contexto', 'Percurso demonstrativo sobre pesquisa, leitura crítica e responsabilidade.', 'Conteúdo fictício de demonstração. Materiais oficiais serão publicados pela equipe ASTRAYA.', 'Educação', JSON_OBJECT('duration', '2 h 15 min'), 'published', UTC_TIMESTAMP(), NULL, 1),
('project', 'Pesquisa e educação', 'pesquisa-e-educacao', 'Iniciativa demonstrativa para organizar materiais com origem e contexto.', 'Conteúdo fictício; não representa iniciativa oficial em andamento.', 'Em planejamento', JSON_OBJECT('project_status', 'Em planejamento'), 'published', UTC_TIMESTAMP(), NULL, 1),
('benefit', 'Benefício de demonstração', 'beneficio-demo', 'Exemplo visual de parceiro e cupom; não é uma oferta válida.', 'Conteúdo fictício para demonstrar o catálogo.', 'Educação', JSON_OBJECT('partner', 'Parceiro demonstrativo', 'coupon', 'EXEMPLO10', 'benefit_url', 'https://example.com/'), 'published', UTC_TIMESTAMP(), NULL, 1),
('notice', 'Aviso demonstrativo', 'aviso-demo', 'Exemplo de aviso e estado de leitura.', 'Mensagem fictícia apenas para demonstrar a interface.', 'Informação', JSON_OBJECT(), 'published', UTC_TIMESTAMP(), NULL, 1) AS demo
ON DUPLICATE KEY UPDATE
    summary = demo.summary,
    body = demo.body,
    category = demo.category,
    metadata = demo.metadata,
    status = demo.status,
    publish_at = demo.publish_at,
    expires_at = demo.expires_at,
    is_demo = demo.is_demo;

INSERT INTO publications (type, parent_id, title, slug, summary, body, metadata, status, publish_at, expires_at, is_demo)
SELECT 'lesson', parent.id, 'Como avaliar uma fonte', 'como-avaliar-uma-fonte', 'Critérios de autoria, data e contexto.', 'Aula fictícia para demonstrar a navegação.', JSON_OBJECT(), 'published', UTC_TIMESTAMP(), NULL, 1
FROM publications AS parent WHERE parent.type = 'course' AND parent.slug = 'informacao-com-contexto'
ON DUPLICATE KEY UPDATE parent_id = VALUES(parent_id), summary = VALUES(summary), body = VALUES(body), status = VALUES(status), publish_at = VALUES(publish_at), is_demo = VALUES(is_demo);

INSERT INTO publications (type, parent_id, title, slug, summary, body, metadata, status, publish_at, expires_at, is_demo)
SELECT 'project_update', parent.id, 'Atualização demonstrativa', 'atualizacao-demo', 'Exemplo de atualização de projeto.', 'Atualização fictícia para demonstrar o mural.', JSON_OBJECT(), 'published', UTC_TIMESTAMP(), NULL, 1
FROM publications AS parent WHERE parent.type = 'project' AND parent.slug = 'pesquisa-e-educacao'
ON DUPLICATE KEY UPDATE parent_id = VALUES(parent_id), summary = VALUES(summary), body = VALUES(body), status = VALUES(status), publish_at = VALUES(publish_at), is_demo = VALUES(is_demo);
