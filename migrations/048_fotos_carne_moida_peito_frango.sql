UPDATE produtos p
JOIN categorias c ON c.id_categoria = p.id_categoria
SET p.imagem_url = CASE p.nome
    WHEN 'Carne moída' THEN '/assets/images/produto-acougue-patinho-moido.jpg'
    WHEN 'Peito de frango' THEN '/assets/images/produto-acougue-peito-frango-file.jpg'
END
WHERE c.slug = 'acougue'
  AND p.tipo_medida = 'KG'
  AND p.nome IN ('Carne moída', 'Peito de frango');
