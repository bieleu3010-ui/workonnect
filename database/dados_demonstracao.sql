USE workonnect;

DELETE s
FROM servicos s
INNER JOIN usuarios u ON u.id = s.usuario_id
WHERE u.email IN (
    'ana.martins@demo.workonnect.local',
    'bruno.rocha@demo.workonnect.local',
    'camila.nunes@demo.workonnect.local',
    'diego.alves@demo.workonnect.local',
    'elisa.ferreira@demo.workonnect.local',
    'felipe.costa@demo.workonnect.local',
    'gabriela.lima@demo.workonnect.local',
    'henrique.souza@demo.workonnect.local',
    'isabela.mendes@demo.workonnect.local',
    'joao.ribeiro@demo.workonnect.local'
);

INSERT INTO usuarios (nome, email, senha, tipo_conta) VALUES
    ('Ana Martins', 'ana.martins@demo.workonnect.local', '$2y$12$uNvx7aQdZYarUORVJozs8uDmJXhfTnLuZLaBgkwfQJltLfif.r4HG', 'freelancer'),
    ('Bruno Rocha', 'bruno.rocha@demo.workonnect.local', '$2y$12$uNvx7aQdZYarUORVJozs8uDmJXhfTnLuZLaBgkwfQJltLfif.r4HG', 'freelancer'),
    ('Camila Nunes', 'camila.nunes@demo.workonnect.local', '$2y$12$uNvx7aQdZYarUORVJozs8uDmJXhfTnLuZLaBgkwfQJltLfif.r4HG', 'freelancer'),
    ('Diego Alves', 'diego.alves@demo.workonnect.local', '$2y$12$uNvx7aQdZYarUORVJozs8uDmJXhfTnLuZLaBgkwfQJltLfif.r4HG', 'freelancer'),
    ('Elisa Ferreira', 'elisa.ferreira@demo.workonnect.local', '$2y$12$uNvx7aQdZYarUORVJozs8uDmJXhfTnLuZLaBgkwfQJltLfif.r4HG', 'freelancer'),
    ('Felipe Costa', 'felipe.costa@demo.workonnect.local', '$2y$12$uNvx7aQdZYarUORVJozs8uDmJXhfTnLuZLaBgkwfQJltLfif.r4HG', 'freelancer'),
    ('Gabriela Lima', 'gabriela.lima@demo.workonnect.local', '$2y$12$uNvx7aQdZYarUORVJozs8uDmJXhfTnLuZLaBgkwfQJltLfif.r4HG', 'freelancer'),
    ('Henrique Souza', 'henrique.souza@demo.workonnect.local', '$2y$12$uNvx7aQdZYarUORVJozs8uDmJXhfTnLuZLaBgkwfQJltLfif.r4HG', 'freelancer'),
    ('Isabela Mendes', 'isabela.mendes@demo.workonnect.local', '$2y$12$uNvx7aQdZYarUORVJozs8uDmJXhfTnLuZLaBgkwfQJltLfif.r4HG', 'freelancer'),
    ('Joao Ribeiro', 'joao.ribeiro@demo.workonnect.local', '$2y$12$uNvx7aQdZYarUORVJozs8uDmJXhfTnLuZLaBgkwfQJltLfif.r4HG', 'freelancer')
ON DUPLICATE KEY UPDATE
    nome = VALUES(nome),
    senha = VALUES(senha),
    tipo_conta = VALUES(tipo_conta);

INSERT INTO perfis_freelancer
    (usuario_id, cidade, telefone, descricao, formacao, habilidades, foto)
VALUES
    ((SELECT id FROM usuarios WHERE email = 'ana.martins@demo.workonnect.local'), 'Curitiba, PR', NULL, 'Designer focada em identidades visuais claras e materiais digitais consistentes para pequenas empresas.', 'Design Grafico e especializacao em Branding', 'Branding, Illustrator, Photoshop, Canva, Design editorial', NULL),
    ((SELECT id FROM usuarios WHERE email = 'bruno.rocha@demo.workonnect.local'), 'Sao Paulo, SP', NULL, 'Desenvolvedor web com experiencia em sites responsivos, WordPress e sistemas PHP.', 'Analise e Desenvolvimento de Sistemas', 'PHP, MySQL, JavaScript, WordPress, HTML, CSS', NULL),
    ((SELECT id FROM usuarios WHERE email = 'camila.nunes@demo.workonnect.local'), 'Recife, PE', NULL, 'Especialista em marketing digital orientado por dados, conteudo e crescimento sustentavel.', 'Publicidade e Propaganda', 'Social Media, Google Ads, SEO, Meta Ads, Planejamento', NULL),
    ((SELECT id FROM usuarios WHERE email = 'diego.alves@demo.workonnect.local'), 'Belo Horizonte, MG', NULL, 'Editor de video e motion designer para marcas, criadores de conteudo e empresas.', 'Producao Audiovisual', 'Premiere, After Effects, Motion Design, Reels, Colorizacao', NULL),
    ((SELECT id FROM usuarios WHERE email = 'elisa.ferreira@demo.workonnect.local'), 'Florianopolis, SC', NULL, 'Redatora e revisora com foco em textos naturais, organizados e preparados para mecanismos de busca.', 'Letras Portugues e Ingles', 'Redacao SEO, Revisao, Copywriting, Traducao, Pesquisa', NULL),
    ((SELECT id FROM usuarios WHERE email = 'felipe.costa@demo.workonnect.local'), 'Salvador, BA', NULL, 'Produtor de audio especializado em podcasts, trilhas curtas e tratamento profissional de voz.', 'Producao Fonografica', 'Audition, Pro Tools, Mixagem, Podcast, Sound Design', NULL),
    ((SELECT id FROM usuarios WHERE email = 'gabriela.lima@demo.workonnect.local'), 'Goiania, GO', NULL, 'Consultora de negocios e assistente virtual para organizar processos e rotinas administrativas.', 'Administracao de Empresas', 'Excel, Processos, Atendimento, Planejamento, Gestao', NULL),
    ((SELECT id FROM usuarios WHERE email = 'henrique.souza@demo.workonnect.local'), 'Campinas, SP', NULL, 'Analista de dados que transforma planilhas e bases de dados em informacoes praticas para decisao.', 'Ciencia de Dados', 'Power BI, Python, SQL, Excel, Automacao', NULL),
    ((SELECT id FROM usuarios WHERE email = 'isabela.mendes@demo.workonnect.local'), 'Porto Alegre, RS', NULL, 'Product designer dedicada a criar interfaces simples, acessiveis e faceis de usar.', 'Design Digital e UX', 'Figma, UX Research, UI Design, Prototipagem, Design System', NULL),
    ((SELECT id FROM usuarios WHERE email = 'joao.ribeiro@demo.workonnect.local'), 'Fortaleza, CE', NULL, 'Desenvolvedor mobile e backend para aplicativos, APIs e integracoes entre sistemas.', 'Engenharia de Software', 'Flutter, Dart, PHP, APIs REST, Firebase', NULL)
ON DUPLICATE KEY UPDATE
    cidade = VALUES(cidade),
    descricao = VALUES(descricao),
    formacao = VALUES(formacao),
    habilidades = VALUES(habilidades);

INSERT INTO servicos
    (usuario_id, titulo, descricao, categoria, preco, prazo_dias, habilidades, imagem, status, criado_em)
VALUES
    ((SELECT id FROM usuarios WHERE email = 'ana.martins@demo.workonnect.local'), 'Crio uma identidade visual completa para sua marca', 'Desenvolvo uma identidade visual alinhada ao posicionamento do seu negocio, incluindo logotipo, paleta de cores, tipografia e guia de aplicacao.', 'Design', 680.00, 12, 'Branding, Illustrator, Logotipo', NULL, 'ativo', DATE_SUB(NOW(), INTERVAL 1 DAY)),
    ((SELECT id FROM usuarios WHERE email = 'ana.martins@demo.workonnect.local'), 'Desenvolvo artes profissionais para redes sociais', 'Crio um conjunto de pecas digitais consistentes com a sua marca para campanhas, posts e comunicados nas redes sociais.', 'Design', 180.00, 4, 'Canva, Photoshop, Social Media', NULL, 'ativo', DATE_SUB(NOW(), INTERVAL 11 DAY)),
    ((SELECT id FROM usuarios WHERE email = 'ana.martins@demo.workonnect.local'), 'Diagramo seu ebook ou apresentacao comercial', 'Organizo textos, imagens e graficos em um material digital elegante, legivel e pronto para apresentacao ou distribuicao.', 'Design', 320.00, 7, 'Design editorial, InDesign, Apresentacoes', NULL, 'ativo', DATE_SUB(NOW(), INTERVAL 21 DAY)),

    ((SELECT id FROM usuarios WHERE email = 'bruno.rocha@demo.workonnect.local'), 'Crio uma landing page responsiva para seu negocio', 'Desenvolvo uma pagina rapida e responsiva com secoes comerciais, formulario de contato e adaptacao para celulares.', 'Programacao e Tecnologia', 750.00, 10, 'HTML, CSS, JavaScript, PHP', NULL, 'ativo', DATE_SUB(NOW(), INTERVAL 2 DAY)),
    ((SELECT id FROM usuarios WHERE email = 'bruno.rocha@demo.workonnect.local'), 'Monto um site WordPress profissional e administravel', 'Configuro um site WordPress completo para que voce consiga atualizar textos e imagens com facilidade depois da entrega.', 'Programacao e Tecnologia', 980.00, 14, 'WordPress, Elementor, SEO tecnico', NULL, 'ativo', DATE_SUB(NOW(), INTERVAL 12 DAY)),
    ((SELECT id FROM usuarios WHERE email = 'bruno.rocha@demo.workonnect.local'), 'Corrijo erros e problemas no seu site PHP', 'Analiso falhas de funcionamento, problemas de banco de dados e erros de exibicao em sistemas PHP existentes.', 'Programacao e Tecnologia', 220.00, 3, 'PHP, MySQL, Debug, JavaScript', NULL, 'ativo', DATE_SUB(NOW(), INTERVAL 22 DAY)),

    ((SELECT id FROM usuarios WHERE email = 'camila.nunes@demo.workonnect.local'), 'Crio um planejamento mensal para suas redes sociais', 'Entrego calendario editorial, ideias de conteudo, direcionamento de formatos e temas alinhados aos objetivos da marca.', 'Marketing Digital', 390.00, 6, 'Social Media, Conteudo, Planejamento', NULL, 'ativo', DATE_SUB(NOW(), INTERVAL 3 DAY)),
    ((SELECT id FROM usuarios WHERE email = 'camila.nunes@demo.workonnect.local'), 'Configuro e otimizo sua campanha no Google Ads', 'Estruturo campanhas de pesquisa com palavras-chave, anuncios, extensoes e configuracoes para acompanhar resultados.', 'Marketing Digital', 520.00, 7, 'Google Ads, Analytics, Conversao', NULL, 'ativo', DATE_SUB(NOW(), INTERVAL 13 DAY)),
    ((SELECT id FROM usuarios WHERE email = 'camila.nunes@demo.workonnect.local'), 'Faco uma auditoria de SEO do seu site', 'Avalio estrutura, conteudo, velocidade e oportunidades de palavras-chave, entregando um plano pratico de melhorias.', 'Marketing Digital', 350.00, 5, 'SEO, Search Console, Palavras-chave', NULL, 'ativo', DATE_SUB(NOW(), INTERVAL 23 DAY)),

    ((SELECT id FROM usuarios WHERE email = 'diego.alves@demo.workonnect.local'), 'Edito videos curtos para Reels e TikTok', 'Transformo seu material bruto em videos dinamicos com cortes, legendas, trilha e elementos visuais para redes sociais.', 'Video e Animacao', 160.00, 3, 'Premiere, Reels, Legendas', NULL, 'ativo', DATE_SUB(NOW(), INTERVAL 4 DAY)),
    ((SELECT id FROM usuarios WHERE email = 'diego.alves@demo.workonnect.local'), 'Produzo a edicao do seu video institucional', 'Realizo montagem, tratamento de cor, trilha e finalizacao de video empresarial com ate cinco minutos.', 'Video e Animacao', 720.00, 10, 'Premiere, Colorizacao, Audio', NULL, 'ativo', DATE_SUB(NOW(), INTERVAL 14 DAY)),
    ((SELECT id FROM usuarios WHERE email = 'diego.alves@demo.workonnect.local'), 'Crio uma animacao de logotipo para sua marca', 'Animo seu logotipo em uma vinheta curta para abertura e encerramento de videos, com entrega em alta resolucao.', 'Video e Animacao', 280.00, 5, 'After Effects, Motion Design, Logotipo', NULL, 'ativo', DATE_SUB(NOW(), INTERVAL 24 DAY)),

    ((SELECT id FROM usuarios WHERE email = 'elisa.ferreira@demo.workonnect.local'), 'Escrevo artigos otimizados para SEO', 'Produzo artigos originais, bem pesquisados e estruturados para blog, com titulos, subtitulos e palavras-chave naturais.', 'Escrita e Traducao', 140.00, 4, 'Redacao SEO, Pesquisa, Blog', NULL, 'ativo', DATE_SUB(NOW(), INTERVAL 5 DAY)),
    ((SELECT id FROM usuarios WHERE email = 'elisa.ferreira@demo.workonnect.local'), 'Reviso seu TCC, artigo ou texto profissional', 'Corrijo ortografia, gramatica, clareza e coerencia, preservando o sentido e o estilo original do texto.', 'Escrita e Traducao', 120.00, 4, 'Revisao, Portugues, Texto academico', NULL, 'ativo', DATE_SUB(NOW(), INTERVAL 15 DAY)),
    ((SELECT id FROM usuarios WHERE email = 'elisa.ferreira@demo.workonnect.local'), 'Traduzo textos do ingles para o portugues', 'Faco traducao natural e revisada de paginas, artigos, materiais comerciais e documentos nao juramentados.', 'Escrita e Traducao', 170.00, 5, 'Traducao, Ingles, Portugues, Revisao', NULL, 'ativo', DATE_SUB(NOW(), INTERVAL 25 DAY)),

    ((SELECT id FROM usuarios WHERE email = 'felipe.costa@demo.workonnect.local'), 'Edito e finalizo seu episodio de podcast', 'Removo pausas e ruidos, equilibro volumes, adiciono trilha e entrego o episodio pronto para publicacao.', 'Musica e Audio', 190.00, 3, 'Podcast, Audition, Mixagem', NULL, 'ativo', DATE_SUB(NOW(), INTERVAL 6 DAY)),
    ((SELECT id FROM usuarios WHERE email = 'felipe.costa@demo.workonnect.local'), 'Crio um jingle curto e original para sua empresa', 'Componho e produzo uma assinatura sonora personalizada para anuncios, videos e redes sociais.', 'Musica e Audio', 450.00, 9, 'Jingle, Producao musical, Sound Design', NULL, 'ativo', DATE_SUB(NOW(), INTERVAL 16 DAY)),
    ((SELECT id FROM usuarios WHERE email = 'felipe.costa@demo.workonnect.local'), 'Limpo e melhoro a qualidade da sua gravacao', 'Reduzo ruido, eco e variacoes de volume em gravacoes de voz para aulas, entrevistas ou videos.', 'Musica e Audio', 110.00, 2, 'Tratamento de audio, Voz, Audition', NULL, 'ativo', DATE_SUB(NOW(), INTERVAL 26 DAY)),

    ((SELECT id FROM usuarios WHERE email = 'gabriela.lima@demo.workonnect.local'), 'Organizo sua rotina como assistente virtual', 'Apoio tarefas administrativas, organizacao de agenda, e-mails, cadastros e acompanhamento de demandas.', 'Negocios', 300.00, 5, 'Assistencia virtual, Organizacao, Atendimento', NULL, 'ativo', DATE_SUB(NOW(), INTERVAL 7 DAY)),
    ((SELECT id FROM usuarios WHERE email = 'gabriela.lima@demo.workonnect.local'), 'Crio uma planilha de controle personalizada', 'Desenvolvo uma planilha clara com formulas, validacoes e painel de indicadores para sua rotina ou empresa.', 'Negocios', 260.00, 5, 'Excel, Planilhas, Dashboard', NULL, 'ativo', DATE_SUB(NOW(), INTERVAL 17 DAY)),
    ((SELECT id FROM usuarios WHERE email = 'gabriela.lima@demo.workonnect.local'), 'Estruturo um plano de negocios para sua ideia', 'Organizo proposta de valor, publico, operacao, custos e metas iniciais em um documento pratico de planejamento.', 'Negocios', 590.00, 12, 'Plano de negocios, Estrategia, Financas', NULL, 'ativo', DATE_SUB(NOW(), INTERVAL 27 DAY)),

    ((SELECT id FROM usuarios WHERE email = 'henrique.souza@demo.workonnect.local'), 'Crio um dashboard interativo no Power BI', 'Conecto seus dados e construo um painel visual com indicadores, filtros e paginas para acompanhamento do negocio.', 'Programacao e Tecnologia', 650.00, 10, 'Power BI, Dashboard, Dados', NULL, 'ativo', DATE_SUB(NOW(), INTERVAL 8 DAY)),
    ((SELECT id FROM usuarios WHERE email = 'henrique.souza@demo.workonnect.local'), 'Analiso seus dados e entrego um relatorio objetivo', 'Trato a base, identifico padroes e apresento conclusoes em um relatorio visual com recomendacoes.', 'Negocios', 480.00, 8, 'Analise de dados, Excel, Estatistica', NULL, 'ativo', DATE_SUB(NOW(), INTERVAL 18 DAY)),
    ((SELECT id FROM usuarios WHERE email = 'henrique.souza@demo.workonnect.local'), 'Automatizo tarefas repetitivas com Python', 'Crio uma automacao para organizar arquivos, tratar planilhas ou reduzir etapas manuais do seu processo.', 'Programacao e Tecnologia', 540.00, 9, 'Python, Automacao, Excel, Scripts', NULL, 'ativo', DATE_SUB(NOW(), INTERVAL 28 DAY)),

    ((SELECT id FROM usuarios WHERE email = 'isabela.mendes@demo.workonnect.local'), 'Desenho a interface completa do seu aplicativo', 'Crio telas modernas e consistentes no Figma, com componentes reutilizaveis e navegacao pensada para o usuario.', 'Design', 850.00, 12, 'Figma, UI Design, Aplicativos', NULL, 'ativo', DATE_SUB(NOW(), INTERVAL 9 DAY)),
    ((SELECT id FROM usuarios WHERE email = 'isabela.mendes@demo.workonnect.local'), 'Faco uma auditoria de experiencia do usuario', 'Avalio fluxos, clareza das telas e pontos de dificuldade, entregando prioridades e propostas de melhoria.', 'Design', 420.00, 6, 'UX Audit, Usabilidade, Pesquisa', NULL, 'ativo', DATE_SUB(NOW(), INTERVAL 19 DAY)),
    ((SELECT id FROM usuarios WHERE email = 'isabela.mendes@demo.workonnect.local'), 'Crio um prototipo navegavel no Figma', 'Transformo sua ideia ou wireframe em um prototipo clicavel para apresentar, validar e orientar o desenvolvimento.', 'Design', 560.00, 8, 'Figma, Prototipagem, UX', NULL, 'ativo', DATE_SUB(NOW(), INTERVAL 29 DAY)),

    ((SELECT id FROM usuarios WHERE email = 'joao.ribeiro@demo.workonnect.local'), 'Desenvolvo um aplicativo Android e iOS em Flutter', 'Crio um aplicativo multiplataforma com telas responsivas, navegacao e integracao inicial com seus dados.', 'Programacao e Tecnologia', 1800.00, 25, 'Flutter, Dart, Android, iOS', NULL, 'ativo', DATE_SUB(NOW(), INTERVAL 10 DAY)),
    ((SELECT id FROM usuarios WHERE email = 'joao.ribeiro@demo.workonnect.local'), 'Crio uma API REST segura em PHP e MySQL', 'Desenvolvo endpoints organizados para cadastro, consulta e atualizacao de dados com autenticacao e documentacao.', 'Programacao e Tecnologia', 900.00, 14, 'PHP, MySQL, API REST, JSON', NULL, 'ativo', DATE_SUB(NOW(), INTERVAL 20 DAY)),
    ((SELECT id FROM usuarios WHERE email = 'joao.ribeiro@demo.workonnect.local'), 'Integro seu sistema com APIs e servicos externos', 'Conecto pagamentos, mapas, e-mails ou outras plataformas ao seu sistema existente e testo todo o fluxo.', 'Programacao e Tecnologia', 620.00, 10, 'APIs, PHP, Firebase, Integracoes', NULL, 'ativo', DATE_SUB(NOW(), INTERVAL 30 DAY));
