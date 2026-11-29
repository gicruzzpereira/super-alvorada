UPDATE banners_site
SET link_url = '/categoria.php?slug=hortifruti'
WHERE categoria_slug = 'hortifruti'
  AND SUBSTRING_INDEX(imagem_url, '?', 1) = '/assets/images/banner-hortifruti-alvorada.webp';
