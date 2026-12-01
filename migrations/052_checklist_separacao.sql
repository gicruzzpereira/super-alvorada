ALTER TABLE itens_pedido ADD COLUMN conferido TINYINT(1) NOT NULL DEFAULT 0;

UPDATE itens_pedido SET conferido = 1 WHERE qtd_separada IS NOT NULL;
