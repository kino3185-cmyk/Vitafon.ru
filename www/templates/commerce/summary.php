<?php
/** Правая колонка оформления: состав заказа и кнопка оплаты (активна после проверки контактов). */
require_once ROOT . '/templates/commerce/icons.php';
$gaps = shop_delivery_gaps($items);
$online = shop_pay_online(); // без рабочего ключа Ozon заказ уходит оператору
$cta = !$online ? 'Отправить заказ' : ($gaps ? 'К оплате' : 'К доставке и оплате');
$count = 0;
foreach ($items as $i) {
    $count += $i['quantity'];
}
?>
<h2 id="imm-checkout-summary-title">Ваш заказ</h2>
<ul class="imm-co-lines">
<?php foreach ($items as $i): ?>
  <li class="imm-co-line"><span class="imm-co-line__image"><img src="<?= e($i['image']) ?>" alt="" width="56" height="56"/><?php if ($i['quantity'] > 1): ?><span class="imm-co-line__qty" aria-hidden="true"><?= (int) $i['quantity'] ?></span><?php endif; ?></span><span class="imm-co-line__body"><a href="<?= e($i['url']) ?>"><?= e($i['name']) ?></a><?php if ($i['options']): ?><small><?= e(implode(', ', $i['options'])) ?></small><?php endif; ?><small><?= (int) $i['quantity'] ?> шт.</small></span><strong><?= shop_money($i['total']) ?></strong></li>
<?php endforeach; ?>
</ul>
<dl class="imm-co-totals">
  <div><dt>Товары, <?= $count ?> шт.</dt><dd><?= shop_money(shop_total($items)) ?></dd></div>
  <div><dt>Доставка</dt><dd class="imm-co-totals__muted"><?= $gaps || !$online ? 'по договоренности' : 'при оплате на Ozon' ?></dd></div>
  <div class="imm-co-totals__final"><dt>Итого</dt><dd><?= shop_money(shop_total($items)) ?></dd></div>
</dl>
<div id="checkout-payment">
<?php if ($ready): ?>
  <form action="<?= B ?>/?route=checkout/pay" method="post"<?= $online ? '' : ' data-imm-request' ?>><input type="hidden" name="imm_ozonpay_token" value="<?= e($token) ?>"/><button type="submit" class="imm-commerce-button imm-co-cta"><span><?= $cta ?></span><?= co_icon('next', 20) ?></button></form>
<?php else: ?>
  <button type="button" class="imm-commerce-button imm-co-cta" disabled><span><?= $cta ?></span><?= co_icon('next', 20) ?></button>
<?php endif; ?>
</div>
<p class="imm-co-hint" data-imm-payment-hint><?= $ready ? (!$online ? 'Оператор позвонит вам и согласует доставку и оплату.' : ($gaps ? 'После оплаты свяжемся с вами и согласуем доставку.' : 'На странице Ozon выберете пункт выдачи и оплатите заказ.')) : 'Заполните поля со звездочкой, и кнопка станет активной.' ?></p>
<ul class="imm-co-trust">
<?php if (!$online): ?>
  <li><?= co_icon('phone', 18) ?><span>Оператор подтвердит заказ по телефону</span></li>
<?php else: ?>
  <li><?= co_icon('lock', 18) ?><span>Оплата на защищенной странице Ozon&nbsp;Pay</span></li>
<?php if (!$gaps): ?>
  <li><?= co_icon('pin', 18) ?><span>Пункт выдачи Ozon выбираете при оплате</span></li>
<?php endif; ?>
<?php endif; ?>
</ul>
