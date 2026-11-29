UPDATE banners_site
SET link_url = '/categoria.php?slug=padaria'
WHERE categoria_slug = 'padaria'
  AND SUBSTRING_INDEX(imagem_url, '?', 1) = '/assets/images/banner-dia-do-pao.jpg';
