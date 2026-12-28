<?php
/** Содержимое корзины: отдается целиком и при каждом изменении (route=checkout/cart.list). */
require_once ROOT . '/templates/commerce/icons.php';
$count = 0;
foreach ($items as $i) {
    $count += $i['quantity'];
}
$gaps = shop_delivery_gaps($items);
?>
<a class="imm-co-back" href="<?= B ?>/tovary_zdorovia"><?= co_icon('back', 18) ?><span>Вернуться к товарам</span></a>
<div class="imm-co-head"><h1>Корзина</h1><?php if ($count): ?><span class="imm-co-head__count"><?= $count ?> <?= blog_plural($count, 'товар', 'товара', 'товаров') ?></span><?php endif; ?></div>
<?php if (!$items): ?>
<div class="imm-co-empty"><span class="imm-co-empty__icon"><?= co_icon('bag', 32) ?></span><p class="imm-co-empty__title">В корзине пока ничего нет</p><p class="imm-co-empty__text">Аппараты Витафон и принадлежности к ним собраны в каталоге.</p><a class="imm-commerce-button" href="<?= B ?>/tovary_zdorovia"><span>Перейти в каталог</span></a></div>
<?php else: ?>
<div class="imm-co-layout">
  <section class="imm-co-panel imm-co-items" aria-label="Товары в корзине">
<?php foreach ($items as $i): $ozon = shop_pay_online() && $i['ozon_sku'] > 0; ?>
    <article class="imm-co-item" data-imm-cart-item>
      <a class="imm-co-item__image" href="<?= e($i['url']) ?>" tabindex="-1" aria-hidden="true"><img src="<?= e($i['image']) ?>" alt="" width="96" height="96"/></a>
      <div class="imm-co-item__body">
        <a class="imm-co-item__name" href="<?= e($i['url']) ?>"><?= e($i['name']) ?></a>
<?php foreach ($i['options'] as $o): ?>
        <p class="imm-co-item__option"><?= e($o) ?></p>
<?php endforeach; ?>
        <p class="imm-co-item__unit"><?= shop_money($i['price']) ?> за шт.</p>
        <p class="imm-co-badge<?= $ozon ? '' : ' imm-co-badge--manual' ?>"><?= co_icon('truck', 16) ?><span><?= $ozon ? 'Доставка Ozon' : 'Доставку согласуем' ?></span></p>
      </div>
      <form class="imm-co-item__qty" data-imm-cart-edit action="<?= B ?>/?route=checkout/cart.edit" method="post">
        <div class="imm-stepper" data-imm-stepper>
          <button type="button" data-imm-step="-1" aria-label="Уменьшить количество: <?= e($i['name']) ?>">−</button>
          <input type="number" name="quantity" value="<?= (int) $i['quantity'] ?>" min="1" max="999" step="1" required inputmode="numeric" aria-label="Количество: <?= e($i['name']) ?>"/>
          <button type="button" data-imm-step="1" aria-label="Увеличить количество: <?= e($i['name']) ?>">+</button>
        </div>
        <input type="hidden" name="key" value="<?= (int) $i['key'] ?>"/>
      </form>
      <strong class="imm-co-item__total"><?= shop_money($i['total']) ?></strong>
      <button type="button" class="imm-co-item__remove" data-imm-remove="<?= B ?>/?route=checkout/cart.remove&amp;key=<?= (int) $i['key'] ?>" aria-label="Удалить: <?= e($i['name']) ?>"><?= co_icon('close', 18) ?></button>
    </article>
<?php endforeach; ?>
  </section>
  <aside class="imm-co-summary" aria-labelledby="imm-cart-summary-title">
    <h2 id="imm-cart-summary-title">Ваш заказ</h2>
    <dl class="imm-co-totals">
      <div><dt>Товары, <?= $count ?> шт.</dt><dd><?= shop_money(shop_total($items)) ?></dd></div>
      <div><dt>Доставка</dt><dd class="imm-co-totals__muted"><?= $gaps || !shop_pay_online() ? 'по договоренности' : 'при оплате на Ozon' ?></dd></div>
      <div class="imm-co-totals__final"><dt>Итого</dt><dd><?= shop_money(shop_total($items)) ?></dd></div>
    </dl>
<?php if ($gaps && shop_pay_online()): ?>
    <div class="imm-co-note imm-co-note--warn" role="note"><?= co_icon('alert', 18) ?><p>Доставка Ozon недоступна для <?= count($gaps) === count($items) ? 'этого заказа' : 'части товаров' ?>. Оформить и оплатить заказ можно, доставку согласуем с вами по телефону.</p></div>
<?php endif; ?>
    <a class="imm-commerce-button imm-co-cta" href="<?= B ?>/?route=checkout/checkout"><span>Оформить заказ</span><?= co_icon('next', 20) ?></a>
    <ul class="imm-co-trust">
<?php if (!shop_pay_online()): ?>
      <li><?= co_icon('phone', 18) ?><span>Оператор подтвердит заказ по телефону</span></li>
<?php else: ?>
      <li><?= co_icon('lock', 18) ?><span>Оплата на защищенной странице Ozon&nbsp;Pay</span></li>
<?php if (!$gaps): ?>
      <li><?= co_icon('pin', 18) ?><span>Пункт выдачи Ozon выбираете при оплате</span></li>
<?php endif; ?>
<?php endif; ?>
    </ul>
  </aside>
</div>
<?php endif; ?>
<div class="imm-field-error" data-imm-cart-error role="alert"></div>
