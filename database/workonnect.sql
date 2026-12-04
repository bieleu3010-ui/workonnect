CREATE DATABASE IF NOT EXISTS workonnect
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE workonnect;

CREATE TABLE IF NOT EXISTS usuarios (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    senha VARCHAR(255) NOT NULL,
    tipo_conta ENUM('cliente', 'freelancer') NOT NULL DEFAULT 'cliente',
    administrador TINYINT(1) NOT NULL DEFAULT 0,
    status_conta ENUM('ativo', 'bloqueado') NOT NULL DEFAULT 'ativo',
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS perfis_freelancer (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT UNSIGNED NOT NULL UNIQUE,
    cidade VARCHAR(100) NULL,
    telefone VARCHAR(30) NULL,
    descricao TEXT NULL,
    formacao TEXT NULL,
    habilidades TEXT NULL,
    foto VARCHAR(255) NULL,
    atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_perfil_usuario
        FOREIGN KEY (usuario_id)
        REFERENCES usuarios(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS servicos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT UNSIGNED NOT NULL,
    titulo VARCHAR(150) NOT NULL,
    descricao TEXT NOT NULL,
    categoria VARCHAR(80) NOT NULL,
    preco DECIMAL(10, 2) NOT NULL,
    prazo_dias SMALLINT UNSIGNED NOT NULL DEFAULT 7,
    habilidades VARCHAR(500) NULL,
    imagem VARCHAR(255) NULL,
    status ENUM('ativo', 'pausado', 'excluido') NOT NULL DEFAULT 'ativo',
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_servico_usuario
        FOREIGN KEY (usuario_id)
        REFERENCES usuarios(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS conversas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    servico_id INT UNSIGNED NOT NULL,
    cliente_id INT UNSIGNED NOT NULL,
    freelancer_id INT UNSIGNED NOT NULL,
    status_pedido ENUM('em_conversa', 'aguardando_pagamento', 'pago') NOT NULL DEFAULT 'em_conversa',
    valor_acordado DECIMAL(10, 2) NULL,
    finalizado_em TIMESTAMP NULL,
    pago_em TIMESTAMP NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    atualizada_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY conversa_unica (servico_id, cliente_id, freelancer_id),
    INDEX idx_conversa_cliente (cliente_id),
    INDEX idx_conversa_freelancer (freelancer_id),

    CONSTRAINT fk_conversa_servico
        FOREIGN KEY (servico_id)
        REFERENCES servicos(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_conversa_cliente
        FOREIGN KEY (cliente_id)
        REFERENCES usuarios(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_conversa_freelancer
        FOREIGN KEY (freelancer_id)
        REFERENCES usuarios(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS mensagens (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    conversa_id INT UNSIGNED NOT NULL,
    remetente_id INT UNSIGNED NOT NULL,
    mensagem TEXT NOT NULL,
    lida_em TIMESTAMP NULL,
    enviada_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_mensagem_conversa (conversa_id, id),
    INDEX idx_mensagem_nao_lida (conversa_id, lida_em),

    CONSTRAINT fk_mensagem_conversa
        FOREIGN KEY (conversa_id)
        REFERENCES conversas(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_mensagem_remetente
        FOREIGN KEY (remetente_id)
        REFERENCES usuarios(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS pagamentos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    conversa_id INT UNSIGNED NOT NULL UNIQUE,
    cliente_id INT UNSIGNED NOT NULL,
    valor DECIMAL(10, 2) NOT NULL,
    metodo ENUM('pix', 'credito', 'debito') NOT NULL,
    bandeira VARCHAR(30) NULL,
    ultimos_quatro CHAR(4) NULL,
    codigo_referencia VARCHAR(40) NOT NULL UNIQUE,
    status ENUM('aprovado') NOT NULL DEFAULT 'aprovado',
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_pagamento_conversa
        FOREIGN KEY (conversa_id)
        REFERENCES conversas(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_pagamento_cliente
        FOREIGN KEY (cliente_id)
        REFERENCES usuarios(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS avaliacoes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    conversa_id INT UNSIGNED NOT NULL UNIQUE,
    servico_id INT UNSIGNED NOT NULL,
    cliente_id INT UNSIGNED NOT NULL,
    freelancer_id INT UNSIGNED NOT NULL,
    nota TINYINT UNSIGNED NOT NULL,
    comentario VARCHAR(1000) NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_avaliacao_servico (servico_id),
    INDEX idx_avaliacao_freelancer (freelancer_id),
    CONSTRAINT fk_avaliacao_conversa FOREIGN KEY (conversa_id) REFERENCES conversas(id) ON DELETE CASCADE,
    CONSTRAINT fk_avaliacao_servico FOREIGN KEY (servico_id) REFERENCES servicos(id) ON DELETE CASCADE,
    CONSTRAINT fk_avaliacao_cliente FOREIGN KEY (cliente_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    CONSTRAINT fk_avaliacao_freelancer FOREIGN KEY (freelancer_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS favoritos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT UNSIGNED NOT NULL,
    servico_id INT UNSIGNED NOT NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY favorito_unico (usuario_id, servico_id),
    CONSTRAINT fk_favorito_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    CONSTRAINT fk_favorito_servico FOREIGN KEY (servico_id) REFERENCES servicos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notificacoes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT UNSIGNED NOT NULL,
    tipo VARCHAR(40) NOT NULL,
    titulo VARCHAR(120) NOT NULL,
    mensagem VARCHAR(500) NOT NULL,
    link VARCHAR(255) NULL,
    lida_em TIMESTAMP NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_notificacao_usuario (usuario_id, lida_em, criado_em),
    CONSTRAINT fk_notificacao_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS recuperacoes_senha (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT UNSIGNED NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expira_em DATETIME NOT NULL,
    usado_em DATETIME NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_recuperacao_usuario (usuario_id, expira_em),
    CONSTRAINT fk_recuperacao_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS denuncias (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    denunciante_id INT UNSIGNED NOT NULL,
    servico_id INT UNSIGNED NULL,
    usuario_denunciado_id INT UNSIGNED NOT NULL,
    motivo ENUM('conteudo_inadequado', 'fraude', 'spam', 'outro') NOT NULL,
    descricao VARCHAR(1000) NOT NULL,
    status ENUM('aberta', 'resolvida', 'arquivada') NOT NULL DEFAULT 'aberta',
    observacao_admin VARCHAR(1000) NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    resolvida_em TIMESTAMP NULL,
    INDEX idx_denuncia_status (status, criado_em),
    CONSTRAINT fk_denuncia_denunciante FOREIGN KEY (denunciante_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    CONSTRAINT fk_denuncia_servico FOREIGN KEY (servico_id) REFERENCES servicos(id) ON DELETE SET NULL,
    CONSTRAINT fk_denuncia_usuario FOREIGN KEY (usuario_denunciado_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;
