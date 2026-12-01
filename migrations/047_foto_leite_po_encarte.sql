UPDATE produtos p
JOIN itens_encarte_site e ON e.id_produto = p.id_produto
SET p.imagem_url = '/assets/images/produto-frios-leite-po-itambe.jpg'
WHERE e.slug = 'leite-po-integral-400g';
