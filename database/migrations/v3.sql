-- Add support details to databases already upgraded with v2.
-- Back up the database first. Run once in phpMyAdmin.
USE magicmerch_db;

ALTER TABLE mensagens_suporte
    ADD COLUMN assunto VARCHAR(120) NOT NULL DEFAULT 'Atendimento' AFTER email,
    ADD CONSTRAINT fk_suporte_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL;

UPDATE mensagens_suporte m
JOIN respostas_suporte r ON r.chamado_id = m.id
SET m.status = 'respondido'
WHERE m.status = 'aberto';
