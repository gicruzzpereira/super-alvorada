UPDATE banners_site
SET link_url = '/categoria.php?slug=pets'
WHERE categoria_slug = 'pets'
  AND SUBSTRING_INDEX(imagem_url, '?', 1) = '/assets/images/banner-saldao-pet.jpg';
