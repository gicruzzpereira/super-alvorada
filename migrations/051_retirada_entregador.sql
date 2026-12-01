ALTER TABLE pedidos ADD COLUMN coleta_confirmada_em DATETIME NULL;
ALTER TABLE itens_pedido ADD COLUMN preco_substituicao DECIMAL(10,2) NULL;

UPDATE pedidos SET coleta_confirmada_em = CURRENT_TIMESTAMP
WHERE modalidade_entrega <> 'retirada' AND status = 'em_transito' AND id_entregador IS NOT NULL;
