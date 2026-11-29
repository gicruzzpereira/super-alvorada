UPDATE banners_site
SET link_url = '/categoria.php?slug=farmacia'
WHERE categoria_slug = 'farmacia'
  AND SUBSTRING_INDEX(imagem_url, '?', 1) = '/assets/images/banner-farmacia-alvorada.webp';
