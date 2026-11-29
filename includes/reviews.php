<?php
$reviews = [
    ['Mariana S.', 'Vila Mariana, SP', 'O melhor mercado online da região! Os produtos de hortifrúti chegam sempre fresquinhos e a entrega no mesmo dia é impecável.'],
    ['Carlos R.', 'Moema, SP', 'Desde os pães artesanais da padaria até os cortes do açougue, tudo vem bem embalado e no peso exato. Recomendo muito!'],
    ['Fernanda L.', 'Pinheiros, SP', 'Atendimento nota 10! Quando um item faltou, o separador sugeriu uma troca ótima pelo app na hora. Super prático.'],
    ['Paula M.', 'Saúde, SP', 'Gosto de montar a compra da semana pelo celular. Encontrei as marcas que costumo comprar e consegui revisar o carrinho com calma.'],
    ['Rafael A.', 'Ipiranga, SP', 'Pedi ingredientes para o almoço de domingo. Os frios vieram bem embalados, e as folhas chegaram frescas.'],
    ['Beatriz C.', 'Brooklin, SP', 'Encontrei a ração e a areia da minha gata na mesma compra. As fotos e os tamanhos das embalagens ajudaram a escolher.'],
    ['André F.', 'Perdizes, SP', 'Consultei o frete pelo CEP antes de fechar o pedido. Foi fácil escolher um horário que funcionava para mim.'],
    ['Juliana P.', 'Vila Madalena, SP', 'O pão de queijo e o bolo de cenoura fizeram sucesso no café da tarde. Gostei de poder conferir as opções da padaria com antecedência.'],
    ['Lucas T.', 'Santana, SP', 'Salvei meus produtos de sempre nos favoritos e encontrei tudo rapidinho na compra seguinte.'],
];
?>
<section class="customer-reviews" aria-labelledby="customer-reviews-title" data-reviews>
    <div class="container">
        <header class="customer-reviews-heading">
            <p>O que nossos clientes dizem <small class="customer-reviews-label">Exemplos</small></p>
            <h2 id="customer-reviews-title">Experiências que fazem parte do seu dia</h2>
            <div class="customer-reviews-ornament" aria-hidden="true">
                <svg viewBox="0 0 32 28" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false">
                    <path d="M16 24c-5-6-5-13 0-20 5 7 5 14 0 20Zm0 0C9 24 4 20 3 13c6 0 11 4 13 11Zm0 0c7 0 12-4 13-11-6 0-11 4-13 11Z"/>
                </svg>
            </div>
        </header>
        <div class="customer-reviews-grid" id="customer-reviews-track" tabindex="0" aria-label="Avaliações de clientes">
            <?php foreach ($reviews as $index => [$name, $location, $quote]): ?>
                <figure class="customer-review">
                    <blockquote><p><?=h($quote)?></p></blockquote>
                    <figcaption>
                        <?php if ($index < 3): ?>
                            <span class="customer-review-avatar" aria-hidden="true"></span>
                        <?php else: ?>
                            <span class="customer-review-avatar customer-review-initials" aria-hidden="true"><?=h($name[0].substr(strrchr($name, ' '), 1, 1))?></span>
                        <?php endif; ?>
                        <span><strong><?=h($name)?></strong><small><?=h($location)?></small></span>
                        <span class="customer-review-rating" role="img" aria-label="5 de 5 estrelas">★★★★★</span>
                    </figcaption>
                </figure>
            <?php endforeach; ?>
        </div>
        <div class="customer-reviews-controls" hidden>
            <button type="button" data-reviews-prev aria-label="Avaliações anteriores" aria-controls="customer-reviews-track">‹</button>
            <div class="customer-reviews-pages" aria-label="Páginas de avaliações"></div>
            <button type="button" data-reviews-next aria-label="Próximas avaliações" aria-controls="customer-reviews-track">›</button>
        </div>
    </div>
</section>
<script src="/assets/js/reviews.js?v=2" defer></script>
