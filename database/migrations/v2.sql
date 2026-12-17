-- Upgrade existing MagicMerch databases to schema v2.
-- Back up magicmerch_db before importing. Run once in phpMyAdmin.
USE magicmerch_db;

ALTER TABLE produtos ADD COLUMN ativo TINYINT(1) NOT NULL DEFAULT 1 AFTER destaque;
ALTER TABLE carrinho
    ADD COLUMN tamanho_selecionado VARCHAR(20) NOT NULL DEFAULT '' AFTER produto_id,
    DROP INDEX carrinho_unico,
    ADD UNIQUE KEY carrinho_unico (usuario_id, produto_id, tamanho_selecionado);
ALTER TABLE pedidos
    MODIFY status ENUM('aguardando_pagamento','pagamento_confirmado','em_producao_separacao','enviado','disponivel_retirada','concluido','cancelado') NOT NULL DEFAULT 'aguardando_pagamento',
    ADD COLUMN desconto DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER frete;
ALTER TABLE itens_pedido
    ADD COLUMN tamanho VARCHAR(20) NOT NULL DEFAULT '' AFTER produto_id,
    ADD COLUMN nome_produto VARCHAR(150) NOT NULL DEFAULT '' AFTER tamanho,
    ADD COLUMN imagem_produto VARCHAR(255) NULL AFTER nome_produto;
UPDATE itens_pedido i JOIN produtos p ON p.id = i.produto_id
SET i.nome_produto = p.nome, i.imagem_produto = p.imagem;
ALTER TABLE mensagens_suporte
    ADD COLUMN usuario_id INT NULL AFTER id,
    ADD COLUMN status ENUM('aberto','respondido','encerrado') NOT NULL DEFAULT 'aberto' AFTER mensagem,
    ADD INDEX idx_suporte_usuario_status (usuario_id, status);
ALTER TABLE respostas_suporte
    ADD CONSTRAINT fk_resposta_chamado FOREIGN KEY (chamado_id) REFERENCES mensagens_suporte(id) ON DELETE CASCADE;
UPDATE mensagens_suporte m JOIN respostas_suporte r ON r.chamado_id=m.id SET m.status='respondido' WHERE m.status='aberto';
CREATE INDEX idx_pedidos_usuario_data ON pedidos (usuario_id, data_pedido);
CREATE INDEX idx_pedidos_status_data ON pedidos (status, data_pedido);
CREATE INDEX idx_itens_pedido_pedido ON itens_pedido (pedido_id);
CREATE INDEX idx_enderecos_usuario_principal ON enderecos (usuario_id, principal);
