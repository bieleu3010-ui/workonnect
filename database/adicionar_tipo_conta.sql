USE workonnect;

ALTER TABLE usuarios
ADD COLUMN IF NOT EXISTS tipo_conta ENUM('cliente', 'freelancer')
NOT NULL DEFAULT 'cliente' AFTER senha;
