UPDATE banners_site
SET link_url = '/categoria.php?slug=acougue'
WHERE categoria_slug = 'acougue'
  AND SUBSTRING_INDEX(imagem_url, '?', 1) = '/assets/images/banner-churrasco.jpg';
