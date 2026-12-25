<?php
/**
 * Карточка товара в каталоге и в "Дополнениях" (ТЗ, п. 19): фото, название,
 * короткое описание, цена и кнопка "Заказать", как на текущем immunitet.org.
 */
require_once __DIR__ . '/photos.php';
// короткое описание целыми предложениями, без обрыва на полуслове (ТЗ, п. 9)
$text = product_card_text($card['href'], $card['text']);
?>
<div class="product-thumb">
<div class="image"><a href="<?= e(with_base($card['href'])) ?>"><img alt="<?= e($card['name']) ?>" class="img-fluid" loading="lazy"<?= product_card_img($card['image']) ?> title="<?= e($card['name']) ?>"/></a></div>
<div class="content">
<div class="description">
<h4><a href="<?= e(with_base($card['href'])) ?>" title="<?= e($card['name']) ?>"><?= e($card['name']) ?></a></h4>
<?php if ($text !== ''): ?><p><?= e($text) ?></p><?php endif; ?>
<div class="imm-store-card__meta">
<?= $card['rating_html'] ?>
<div class="price">
<span class="price-new"><?= e($card['price']) ?></span><?= product_old_price_html(product_id_by_href($card['href']), $card['price'], 'price-old', 'price-off') ?>

</div>
</div>
</div>
<div class="imm-store-card__actions">
<a class="imm-store-card__details imm-store-card__order" href="<?= e(with_base($card['href'])) ?>">Заказать</a>
</div>
</div>
</div>
