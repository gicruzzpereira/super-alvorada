<?php

function flyerPhotoSpriteStyle(string $slug): ?string {
    $imageUrl = match ($slug) {
        'leite-po-integral-400g' => '/assets/images/produto-frios-leite-po-itambe.jpg',
        'cuscuz-flocao-500g', 'acucar-cristal-1kg', 'biscoito-agua-sal-350g',
        'cafe-torrado-moido-500g', 'arroz-branco-tipo1-5kg', 'feijao-carioca-1kg' => "/assets/images/encarte-produto-{$slug}.webp",
        default => null,
    };
    if ($imageUrl !== null) {
        return "background-image:url('{$imageUrl}');background-size:contain;background-position:center;background-repeat:no-repeat";
    }

    $flyerPhotoCrops = [
        'multiuso-limpeza-500ml'=>[82,605,118], 'papel-higienico-folha-dupla-12'=>[292,606,132], 'lava-roupas-liquido-3l'=>[519,603,126],
        'pao-frances-500g'=>[80,768,131], 'leite-condensado-395g'=>[294,768,133]
    ];
    if (!isset($flyerPhotoCrops[$slug])) return null;
    [$x,$y,$side] = $flyerPhotoCrops[$slug];
    $size = number_format(765 / $side * 100, 4, '.', '');
    $left = number_format($x / (765 - $side) * 100, 4, '.', '');
    $top = number_format($y / (1024 - $side) * 100, 4, '.', '');
    return "background-image:url('/assets/images/encarte-ofertas-do-dia.webp?v=1');background-size:{$size}% auto;background-position:{$left}% {$top}%";
}
