USE workonnect;

INSERT INTO usuarios (nome, email, senha, tipo_conta)
VALUES (
    'Mariana Oliveira',
    'cliente.demo@workonnect.local',
    '$2y$12$uNvx7aQdZYarUORVJozs8uDmJXhfTnLuZLaBgkwfQJltLfif.r4HG',
    'cliente'
)
ON DUPLICATE KEY UPDATE
    nome = VALUES(nome),
    senha = VALUES(senha),
    tipo_conta = VALUES(tipo_conta);

INSERT INTO conversas (servico_id, cliente_id, freelancer_id)
SELECT s.id, cliente.id, s.usuario_id
FROM servicos s
INNER JOIN usuarios cliente ON cliente.email = 'cliente.demo@workonnect.local'
WHERE s.titulo = 'Crio uma landing page responsiva para seu negocio'
ON DUPLICATE KEY UPDATE conversas.servico_id = VALUES(servico_id);

INSERT INTO conversas (servico_id, cliente_id, freelancer_id)
SELECT s.id, cliente.id, s.usuario_id
FROM servicos s
INNER JOIN usuarios cliente ON cliente.email = 'cliente.demo@workonnect.local'
WHERE s.titulo = 'Crio uma identidade visual completa para sua marca'
ON DUPLICATE KEY UPDATE conversas.servico_id = VALUES(servico_id);

INSERT INTO conversas (servico_id, cliente_id, freelancer_id)
SELECT s.id, cliente.id, s.usuario_id
FROM servicos s
INNER JOIN usuarios cliente ON cliente.email = 'cliente.demo@workonnect.local'
WHERE s.titulo = 'Crio um planejamento mensal para suas redes sociais'
ON DUPLICATE KEY UPDATE conversas.servico_id = VALUES(servico_id);

DELETE p
FROM pagamentos p
INNER JOIN conversas c ON c.id = p.conversa_id
INNER JOIN usuarios cliente ON cliente.id = c.cliente_id
INNER JOIN usuarios freelancer ON freelancer.id = c.freelancer_id
WHERE cliente.email = 'cliente.demo@workonnect.local'
  AND freelancer.email IN (
      'bruno.rocha@demo.workonnect.local',
      'ana.martins@demo.workonnect.local',
      'camila.nunes@demo.workonnect.local'
  );

UPDATE conversas c
INNER JOIN usuarios cliente ON cliente.id = c.cliente_id
INNER JOIN usuarios freelancer ON freelancer.id = c.freelancer_id
SET c.status_pedido = 'em_conversa',
    c.valor_acordado = NULL,
    c.finalizado_em = NULL,
    c.pago_em = NULL
WHERE cliente.email = 'cliente.demo@workonnect.local'
  AND freelancer.email IN (
      'bruno.rocha@demo.workonnect.local',
      'ana.martins@demo.workonnect.local',
      'camila.nunes@demo.workonnect.local'
  );

DELETE m
FROM mensagens m
INNER JOIN conversas c ON c.id = m.conversa_id
INNER JOIN usuarios cliente ON cliente.id = c.cliente_id
INNER JOIN usuarios freelancer ON freelancer.id = c.freelancer_id
WHERE cliente.email = 'cliente.demo@workonnect.local'
  AND freelancer.email IN (
      'bruno.rocha@demo.workonnect.local',
      'ana.martins@demo.workonnect.local',
      'camila.nunes@demo.workonnect.local'
  );

INSERT INTO mensagens (conversa_id, remetente_id, mensagem, lida_em, enviada_em)
VALUES
    (
        (SELECT c.id FROM conversas c INNER JOIN servicos s ON s.id = c.servico_id INNER JOIN usuarios u ON u.id = c.cliente_id WHERE u.email = 'cliente.demo@workonnect.local' AND s.titulo = 'Crio uma landing page responsiva para seu negocio'),
        (SELECT id FROM usuarios WHERE email = 'cliente.demo@workonnect.local'),
        'Oi Bruno, preciso de uma pagina para apresentar minha confeitaria. Voce consegue incluir um formulario de orcamento?',
        DATE_SUB(NOW(), INTERVAL 2 DAY),
        DATE_SUB(NOW(), INTERVAL 2 DAY)
    ),
    (
        (SELECT c.id FROM conversas c INNER JOIN servicos s ON s.id = c.servico_id INNER JOIN usuarios u ON u.id = c.cliente_id WHERE u.email = 'cliente.demo@workonnect.local' AND s.titulo = 'Crio uma landing page responsiva para seu negocio'),
        (SELECT id FROM usuarios WHERE email = 'bruno.rocha@demo.workonnect.local'),
        'Consigo sim. O formulario pode enviar os pedidos diretamente para o seu e-mail.',
        DATE_SUB(NOW(), INTERVAL 2 DAY),
        DATE_SUB(NOW(), INTERVAL 2 DAY)
    ),
    (
        (SELECT c.id FROM conversas c INNER JOIN servicos s ON s.id = c.servico_id INNER JOIN usuarios u ON u.id = c.cliente_id WHERE u.email = 'cliente.demo@workonnect.local' AND s.titulo = 'Crio uma landing page responsiva para seu negocio'),
        (SELECT id FROM usuarios WHERE email = 'cliente.demo@workonnect.local'),
        'Perfeito. Tambem tenho fotos dos produtos e a identidade visual pronta.',
        DATE_SUB(NOW(), INTERVAL 1 DAY),
        DATE_SUB(NOW(), INTERVAL 1 DAY)
    ),
    (
        (SELECT c.id FROM conversas c INNER JOIN servicos s ON s.id = c.servico_id INNER JOIN usuarios u ON u.id = c.cliente_id WHERE u.email = 'cliente.demo@workonnect.local' AND s.titulo = 'Crio uma landing page responsiva para seu negocio'),
        (SELECT id FROM usuarios WHERE email = 'bruno.rocha@demo.workonnect.local'),
        'Otimo, com esse material consigo iniciar. Posso preparar a primeira versao em cerca de cinco dias.',
        NULL,
        DATE_SUB(NOW(), INTERVAL 2 HOUR)
    ),

    (
        (SELECT c.id FROM conversas c INNER JOIN servicos s ON s.id = c.servico_id INNER JOIN usuarios u ON u.id = c.cliente_id WHERE u.email = 'cliente.demo@workonnect.local' AND s.titulo = 'Crio uma identidade visual completa para sua marca'),
        (SELECT id FROM usuarios WHERE email = 'cliente.demo@workonnect.local'),
        'Olá, Ana! Estou lançando uma loja de produtos artesanais e gostei do seu trabalho.',
        DATE_SUB(NOW(), INTERVAL 3 DAY),
        DATE_SUB(NOW(), INTERVAL 3 DAY)
    ),
    (
        (SELECT c.id FROM conversas c INNER JOIN servicos s ON s.id = c.servico_id INNER JOIN usuarios u ON u.id = c.cliente_id WHERE u.email = 'cliente.demo@workonnect.local' AND s.titulo = 'Crio uma identidade visual completa para sua marca'),
        (SELECT id FROM usuarios WHERE email = 'ana.martins@demo.workonnect.local'),
        'Obrigada, Mariana. Você já definiu o nome da loja e o público que deseja atingir?',
        DATE_SUB(NOW(), INTERVAL 3 DAY),
        DATE_SUB(NOW(), INTERVAL 3 DAY)
    ),
    (
        (SELECT c.id FROM conversas c INNER JOIN servicos s ON s.id = c.servico_id INNER JOIN usuarios u ON u.id = c.cliente_id WHERE u.email = 'cliente.demo@workonnect.local' AND s.titulo = 'Crio uma identidade visual completa para sua marca'),
        (SELECT id FROM usuarios WHERE email = 'cliente.demo@workonnect.local'),
        'Sim, vou enviar um resumo com essas informações e algumas referências de estilo.',
        DATE_SUB(NOW(), INTERVAL 1 DAY),
        DATE_SUB(NOW(), INTERVAL 1 DAY)
    ),
    (
        (SELECT c.id FROM conversas c INNER JOIN servicos s ON s.id = c.servico_id INNER JOIN usuarios u ON u.id = c.cliente_id WHERE u.email = 'cliente.demo@workonnect.local' AND s.titulo = 'Crio uma identidade visual completa para sua marca'),
        (SELECT id FROM usuarios WHERE email = 'ana.martins@demo.workonnect.local'),
        'Perfeito. Assim que receber, preparo duas direções visuais para escolhermos juntas.',
        NULL,
        DATE_SUB(NOW(), INTERVAL 35 MINUTE)
    ),

    (
        (SELECT c.id FROM conversas c INNER JOIN servicos s ON s.id = c.servico_id INNER JOIN usuarios u ON u.id = c.cliente_id WHERE u.email = 'cliente.demo@workonnect.local' AND s.titulo = 'Crio um planejamento mensal para suas redes sociais'),
        (SELECT id FROM usuarios WHERE email = 'cliente.demo@workonnect.local'),
        'Oi Camila, preciso organizar o Instagram da minha empresa para o proximo mes.',
        DATE_SUB(NOW(), INTERVAL 4 DAY),
        DATE_SUB(NOW(), INTERVAL 4 DAY)
    ),
    (
        (SELECT c.id FROM conversas c INNER JOIN servicos s ON s.id = c.servico_id INNER JOIN usuarios u ON u.id = c.cliente_id WHERE u.email = 'cliente.demo@workonnect.local' AND s.titulo = 'Crio um planejamento mensal para suas redes sociais'),
        (SELECT id FROM usuarios WHERE email = 'camila.nunes@demo.workonnect.local'),
        'Posso montar o calendario. Quantas publicacoes por semana voce imagina?',
        DATE_SUB(NOW(), INTERVAL 4 DAY),
        DATE_SUB(NOW(), INTERVAL 4 DAY)
    ),
    (
        (SELECT c.id FROM conversas c INNER JOIN servicos s ON s.id = c.servico_id INNER JOIN usuarios u ON u.id = c.cliente_id WHERE u.email = 'cliente.demo@workonnect.local' AND s.titulo = 'Crio um planejamento mensal para suas redes sociais'),
        (SELECT id FROM usuarios WHERE email = 'cliente.demo@workonnect.local'),
        'Pensei em tres publicacoes por semana, misturando produtos e conteudo educativo.',
        DATE_SUB(NOW(), INTERVAL 3 DAY),
        DATE_SUB(NOW(), INTERVAL 3 DAY)
    ),
    (
        (SELECT c.id FROM conversas c INNER JOIN servicos s ON s.id = c.servico_id INNER JOIN usuarios u ON u.id = c.cliente_id WHERE u.email = 'cliente.demo@workonnect.local' AND s.titulo = 'Crio um planejamento mensal para suas redes sociais'),
        (SELECT id FROM usuarios WHERE email = 'camila.nunes@demo.workonnect.local'),
        'Essa frequencia funciona bem. Vou incluir ideias para feed, stories e chamadas para contato.',
        NULL,
        DATE_SUB(NOW(), INTERVAL 10 MINUTE)
    );

UPDATE conversas c
INNER JOIN usuarios cliente ON cliente.id = c.cliente_id
INNER JOIN usuarios freelancer ON freelancer.id = c.freelancer_id
SET c.atualizada_em = (
    SELECT MAX(m.enviada_em)
    FROM mensagens m
    WHERE m.conversa_id = c.id
)
WHERE cliente.email = 'cliente.demo@workonnect.local'
  AND freelancer.email IN (
      'bruno.rocha@demo.workonnect.local',
      'ana.martins@demo.workonnect.local',
      'camila.nunes@demo.workonnect.local'
  );
