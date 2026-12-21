<?php
/** Карточка товара: блок "С этим товаром также смотрят". $card — данные карточки. */
?>
<div class="product-thumb">
<div class="image"><a href="<?= e(with_base($card['href'])) ?>"><img alt="<?= e($card['name']) ?>" class="img-fluid" loading="lazy" src="<?= e(with_base($card['image'])) ?>" title="<?= e($card['name']) ?>"/></a></div>
<div class="content">
<div class="description">
<h4><a href="<?= e(with_base($card['href'])) ?>" title="<?= e($card['name']) ?>"><?= e($card['name']) ?></a></h4>
<p><?= $card['text'] ?></p>
<div class="imm-store-card__meta">
<?= $card['rating_html'] ?>
<div class="price">
<span class="price-new"><?= e($card['price']) ?></span>
</div>
</div>
</div>
<div class="imm-store-card__actions">
<a class="imm-store-card__details" href="<?= e(with_base($card['href'])) ?>">Подробнее</a>
<?php if ($card['manufacturer_url'] !== ''): ?><a class="imm-store-card__manufacturer" href="<?= e($card['manufacturer_url']) ?>" rel="noopener" target="_blank">Заказать у производителя</a><?php endif; ?>
</div>
</div>
</div>
