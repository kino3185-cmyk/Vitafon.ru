<?php
/** Содержимое корзины: отдается целиком и при каждом изменении (route=checkout/cart.list). */
$back = '<svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5m5-5-5 5 5 5"/></svg>';
$count = 0;
foreach ($items as $i) {
    $count += $i['quantity'];
}
?>
<a class="imm-cart-back" href="<?= B ?>/tovary_zdorovia"><?= $back ?><span>Вернуться к товарам</span></a>
<div class="imm-commerce__heading imm-cart-heading"><h1>Корзина<?php if ($count): ?><span class="imm-cart-heading__count" aria-label="Товаров в корзине: <?= $count ?>"><?= $count ?></span><?php endif; ?></h1></div>
<?php if (!$items): ?>
<div class="imm-cart-empty"><i class="fa-solid fa-bag-shopping" aria-hidden="true"></i><p>В корзине пока ничего нет.</p><a class="imm-commerce-button" href="<?= B ?>/tovary_zdorovia"><span>Перейти в каталог</span></a></div>
<?php else: ?>
<div class="imm-commerce__layout">
  <section class="imm-cart-items" aria-label="Товары в корзине">
    <div class="imm-cart-columns" aria-hidden="true"><span>Товар</span><span>Количество</span><span>Сумма</span></div>
<?php foreach ($items as $i): ?>
    <article class="imm-cart-item" data-imm-cart-item>
      <a class="imm-cart-item__image" href="<?= e($i['url']) ?>" tabindex="-1" aria-hidden="true"><img src="<?= e($i['image']) ?>" alt="" width="160" height="160"/></a>
      <div class="imm-cart-item__body">
        <a class="imm-cart-item__name" href="<?= e($i['url']) ?>"><?= e($i['name']) ?></a>
<?php foreach ($i['options'] as $o): ?>
        <p class="imm-cart-item__option"><?= e($o) ?></p>
<?php endforeach; ?>
        <p class="imm-cart-item__unit"><?= shop_money($i['price']) ?> <span>/ шт.</span></p>
      </div>
      <form class="imm-cart-item__controls" data-imm-cart-edit action="<?= B ?>/?route=checkout/cart.edit" method="post">
        <div class="imm-stepper" data-imm-stepper>
          <button type="button" data-imm-step="-1" aria-label="Уменьшить количество: <?= e($i['name']) ?>">−</button>
          <input type="number" name="quantity" value="<?= (int) $i['quantity'] ?>" min="1" max="999" step="1" required inputmode="numeric" aria-label="Количество: <?= e($i['name']) ?>"/>
          <button type="button" data-imm-step="1" aria-label="Увеличить количество: <?= e($i['name']) ?>">+</button>
        </div>
        <input type="hidden" name="key" value="<?= (int) $i['key'] ?>"/>
      </form>
      <strong class="imm-cart-item__total"><?= shop_money($i['total']) ?></strong>
      <button type="button" class="imm-cart-item__remove" data-imm-remove="<?= B ?>/?route=checkout/cart.remove&amp;key=<?= (int) $i['key'] ?>" title="Удалить" aria-label="Удалить: <?= e($i['name']) ?>"><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M6 6l12 12M18 6 6 18"/></svg></button>
    </article>
<?php endforeach; ?>
    <a class="imm-cart-back imm-cart-back--bottom" href="<?= B ?>/tovary_zdorovia"><?= $back ?><span>Продолжить покупки</span></a>
  </section>
  <aside class="imm-order-summary" aria-labelledby="imm-cart-summary-title">
    <h2 id="imm-cart-summary-title">Ваш заказ</h2>
    <div class="imm-cart-order-details"><span>Товаров<strong><?= $count ?></strong></span></div>
    <dl class="imm-totals"><div class="imm-totals__final"><dt>Итого</dt><dd><?= shop_money(shop_total($items)) ?></dd></div></dl>
    <p class="imm-commerce__shipping-disclosure">Доставка не включена. Ее стоимость будет указана на странице Ozon до оплаты.</p>
    <a class="imm-commerce-button imm-cart-checkout" href="<?= B ?>/?route=checkout/checkout"><span>Оформить заказ</span><svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14m-5-5 5 5-5 5"/></svg></a>
  </aside>
</div>
<?php endif; ?>
<div class="imm-field-error" data-imm-cart-error role="alert"></div>
