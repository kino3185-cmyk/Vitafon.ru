<?php
/**
 * Карточка товара в каталоге и в "Дополнениях" (ТЗ, п. 19): фото, название,
 * короткое описание, цена и кнопка "Заказать", как на текущем immunitet.org.
 */
$text = trim(strip_tags($card['text']));
if (preg_match('/(\.\.|…)$/u', $text)) {
    // описание обрезано: заканчиваем на целом слове (ТЗ, п. 9)
    $text = preg_replace('/[.…]+$/u', '', $text);
    $text = preg_replace('/[\s,;:—-]+$/u', '', preg_replace('/\s+\S*$/u', '', $text)) . '…';
}
?>
<div class="product-thumb">
<div class="image"><a href="<?= e(with_base($card['href'])) ?>"><img alt="<?= e($card['name']) ?>" class="img-fluid" loading="lazy" src="<?= e(with_base($card['image'])) ?>" title="<?= e($card['name']) ?>"/></a></div>
<div class="content">
<div class="description">
<h4><a href="<?= e(with_base($card['href'])) ?>" title="<?= e($card['name']) ?>"><?= e($card['name']) ?></a></h4>
<?php if ($text !== ''): ?><p><?= e($text) ?></p><?php endif; ?>
<div class="imm-store-card__meta">
<?= $card['rating_html'] ?>
<div class="price">
<span class="price-new"><?= e($card['price']) ?></span>
</div>
</div>
</div>
<div class="imm-store-card__actions">
<a class="imm-store-card__details imm-store-card__order" href="<?= e(with_base($card['href'])) ?>">Заказать</a>
</div>
</div>
</div>
