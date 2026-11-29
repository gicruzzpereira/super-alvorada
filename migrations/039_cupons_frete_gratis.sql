ALTER TABLE cupons MODIFY tipo ENUM('percentual','fixo','frete_gratis') NOT NULL;

INSERT INTO cupons (codigo,titulo,descricao,tipo,valor,pedido_minimo,validade,limite_usos)
VALUES
    ('FRETEGRATIS100','Frete grátis a partir de R$ 100','Frete grátis em entregas agendadas ou expressas em compras a partir de R$ 100.','frete_gratis',0.00,100.00,DATE_ADD(CURRENT_DATE, INTERVAL 30 DAY),NULL),
    ('FRETEGRATIS50','Frete grátis sem pedido mínimo','Frete grátis em entregas agendadas ou expressas. Oferta limitada aos primeiros 50 usos.','frete_gratis',0.00,0.00,DATE_ADD(CURRENT_DATE, INTERVAL 30 DAY),50)
ON DUPLICATE KEY UPDATE id_cupom=id_cupom;
