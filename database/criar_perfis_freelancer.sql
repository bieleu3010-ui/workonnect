USE workonnect;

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
