USE workonnect;

ALTER TABLE conversas
    ADD COLUMN IF NOT EXISTS status_pedido ENUM('em_conversa', 'aguardando_pagamento', 'pago') NOT NULL DEFAULT 'em_conversa' AFTER freelancer_id,
    ADD COLUMN IF NOT EXISTS valor_acordado DECIMAL(10, 2) NULL AFTER status_pedido,
    ADD COLUMN IF NOT EXISTS finalizado_em TIMESTAMP NULL AFTER valor_acordado,
    ADD COLUMN IF NOT EXISTS pago_em TIMESTAMP NULL AFTER finalizado_em;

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
