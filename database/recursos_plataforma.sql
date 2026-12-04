USE workonnect;

ALTER TABLE usuarios
    ADD COLUMN IF NOT EXISTS administrador TINYINT(1) NOT NULL DEFAULT 0 AFTER tipo_conta,
    ADD COLUMN IF NOT EXISTS status_conta ENUM('ativo', 'bloqueado') NOT NULL DEFAULT 'ativo' AFTER administrador;

ALTER TABLE servicos
    MODIFY COLUMN status ENUM('ativo', 'pausado', 'excluido') NOT NULL DEFAULT 'ativo',
    ADD COLUMN IF NOT EXISTS atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER criado_em;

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
