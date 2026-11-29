ALTER TABLE itens_encarte_site ADD COLUMN id_produto INT NULL,
  ADD CONSTRAINT fk_encarte_produto FOREIGN KEY (id_produto) REFERENCES produtos(id_produto) ON DELETE SET NULL;

INSERT INTO produtos (id_categoria,nome,descricao,tipo_medida,preco_unitario,estoque_qtd,ativo)
SELECT c.id_categoria,LEFT(e.nome,100),CONCAT('Produto do encarte (',e.slug,')'),e.tipo_medida,e.preco,20,1
FROM itens_encarte_site e
JOIN categorias c ON c.slug=CASE
    WHEN e.slug IN ('multiuso-limpeza-500ml','lava-roupas-liquido-3l') THEN 'limpeza'
    WHEN e.slug='papel-higienico-folha-dupla-12' THEN 'higiene-perfumaria'
    WHEN e.slug='pao-frances-500g' THEN 'padaria'
    WHEN e.slug IN ('leite-po-integral-400g','leite-condensado-395g') THEN 'frios-laticinios'
    ELSE 'mercearia-graos' END
WHERE e.ativo=1 AND NOT EXISTS (
    SELECT 1 FROM produtos p WHERE p.nome=e.nome AND p.tipo_medida=e.tipo_medida
);

UPDATE itens_encarte_site e
SET e.id_produto=(SELECT MIN(p.id_produto) FROM produtos p WHERE p.nome=e.nome AND p.tipo_medida=e.tipo_medida)
WHERE e.id_produto IS NULL AND e.ativo=1;
