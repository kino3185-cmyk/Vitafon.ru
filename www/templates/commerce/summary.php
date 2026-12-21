<?php /** Правая колонка оформления: состав заказа и кнопка оплаты (активна после проверки контактов). */ ?>
<h2 id="imm-checkout-summary-title">Ваш заказ</h2>
<div class="imm-summary-items">
<?php foreach ($items as $i): ?>
  <div class="imm-summary-item"><a class="imm-summary-item__image" href="<?= e($i['url']) ?>" tabindex="-1" aria-hidden="true"><img src="<?= e($i['image']) ?>" alt="" width="64" height="64"/></a><div class="imm-summary-item__body"><a href="<?= e($i['url']) ?>"><?= e($i['name']) ?></a><?php if ($i['options']): ?><small><?= e(implode(', ', $i['options'])) ?></small><?php endif; ?><div class="imm-summary-item__meta"><span><?= (int) $i['quantity'] ?> шт.</span><strong><?= shop_money($i['total']) ?></strong></div></div></div>
<?php endforeach; ?>
</div>
<dl class="imm-totals"><div class="imm-totals__final"><dt>Итого за товары</dt><dd><?= shop_money(shop_total($items)) ?></dd></div></dl>
<p class="imm-commerce__shipping-disclosure">Доставка не включена. Выберите пункт выдачи и уточните стоимость на странице Ozon до оплаты.</p>
<div id="checkout-payment">
<?php if ($ready): ?>
  <form action="<?= B ?>/?route=checkout/pay" method="post"><input type="hidden" name="imm_ozonpay_token" value="<?= e($token) ?>"/><button type="submit" class="imm-commerce-button">К доставке и оплате <span aria-hidden="true">→</span></button></form>
<?php else: ?>
  <button type="button" class="imm-commerce-button" disabled>К доставке и оплате <span aria-hidden="true">→</span></button>
<?php endif; ?>
</div>
<p class="imm-commerce__fineprint" data-imm-payment-hint><?= $ready ? 'Откроется защищенная страница Ozon: там выбор пункта выдачи и оплата.' : 'Заполните контакты и отметьте обязательные согласия.' ?></p>
