-- Ofertas iniciais editáveis pelo painel administrativo.
INSERT INTO cupons (codigo,titulo,descricao,tipo,valor,pedido_minimo,validade,limite_usos)
VALUES
    ('ALVORADA5','R$ 5 de desconto','R$ 5 de desconto nos produtos em compras a partir de R$ 60.','fixo',5.00,60.00,DATE_ADD(CURRENT_DATE, INTERVAL 30 DAY),200),
    ('ALVORADA10','10% de desconto','10% de desconto nos produtos em compras a partir de R$ 120.','percentual',10.00,120.00,DATE_ADD(CURRENT_DATE, INTERVAL 30 DAY),100),
    ('COMPRA15','R$ 15 de desconto','R$ 15 de desconto nos produtos em compras a partir de R$ 180.','fixo',15.00,180.00,DATE_ADD(CURRENT_DATE, INTERVAL 30 DAY),100)
ON DUPLICATE KEY UPDATE id_cupom=id_cupom;
