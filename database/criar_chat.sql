USE workonnect;

CREATE TABLE IF NOT EXISTS conversas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    servico_id INT UNSIGNED NOT NULL,
    cliente_id INT UNSIGNED NOT NULL,
    freelancer_id INT UNSIGNED NOT NULL,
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
