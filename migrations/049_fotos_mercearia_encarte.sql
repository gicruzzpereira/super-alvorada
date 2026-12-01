UPDATE produtos p
JOIN itens_encarte_site e ON e.id_produto = p.id_produto
SET p.imagem_url = CONCAT('/assets/images/encarte-produto-', e.slug, '.webp')
WHERE e.slug IN (
    'cuscuz-flocao-500g', 'acucar-cristal-1kg', 'biscoito-agua-sal-350g',
    'cafe-torrado-moido-500g', 'arroz-branco-tipo1-5kg', 'feijao-carioca-1kg'
);
