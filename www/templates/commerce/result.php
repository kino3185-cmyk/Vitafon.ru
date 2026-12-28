<?php
/** Страница после оплаты на Ozon (успех, ожидание или отказ). */
require_once ROOT . '/templates/commerce/icons.php';
$paid = $order && in_array($order['status'], array('STATUS_PAID', 'STATUS_CONFIRMED', 'STATUS_HOLD', 'STATUS_AUTHORIZED'), true);
$number = '';
if ($message !== '') {
    $state = 'fail';
    $title = 'Не получилось';
    $text = $message;
} elseif ($order && $order['status'] === 'REQUEST') {
    $state = 'ok';
    $title = 'Спасибо, заказ принят';
    $number = $order['id'];
    $text = 'Оператор позвонит вам, подтвердит заказ и согласует доставку и оплату.';
} elseif ($paid) {
    $state = 'ok';
    $title = 'Спасибо, заказ оплачен';
    $number = $order['id'];
    $text = ($order['contact']['email'] !== '' ? 'Чек придет на ' . $order['contact']['email'] : 'Чек придет на контакты, указанные в заказе') . '. ' . (!empty($order['delivery_ozon'])
        ? 'Когда заказ поступит в пункт выдачи, Ozon пришлет уведомление.'
        : 'Скоро позвоним и согласуем доставку.');
} elseif ($order && $success) {
    $state = 'wait';
    $title = 'Проверяем оплату';
    $number = $order['id'];
    $text = 'Ozon еще не подтвердил оплату. Обычно это занимает пару минут, обновите страницу чуть позже.';
} else {
    $state = 'fail';
    $title = 'Оплата не прошла';
    $text = 'Деньги не списаны. Можно попробовать еще раз или позвонить нам, поможем оформить заказ.';
}
$icons = array('ok' => 'check', 'wait' => 'clock', 'fail' => 'alert');
$cart = shop_cart_count() > 0;
?>
<main id="checkout-result" class="container imm-commerce imm-co"><div id="content">
  <section class="imm-co-result imm-co-result--<?= $state ?>">
    <span class="imm-co-result__icon"><?= co_icon($icons[$state], 36) ?></span>
    <h1><?= e($title) ?></h1>
<?php if ($number !== ''): ?>
    <p class="imm-co-result__order">Заказ № <?= e($number) ?></p>
<?php endif; ?>
    <p class="imm-co-result__text"><?= e($text) ?></p>
    <div class="imm-co-result__actions">
<?php if ($state === 'fail' && $order && !empty($order['pay_link']) && $order['status'] === 'STATUS_PAYMENT_PENDING'): ?>
      <a class="imm-commerce-button" href="<?= e($order['pay_link']) ?>"><span>Вернуться к оплате</span></a>
<?php elseif ($state === 'fail' && $cart): ?>
      <a class="imm-commerce-button" href="<?= B ?>/?route=checkout/cart"><span>Вернуться в корзину</span></a>
<?php elseif ($state === 'wait'): ?>
      <a class="imm-commerce-button" href=""><span>Обновить страницу</span></a>
<?php endif; ?>
<?php if ($state === 'fail'): ?>
      <button class="imm-co-result__link mmr-callback-trigger" type="button"><?= co_icon('phone', 18) ?><span>Связаться с нами</span></button>
<?php endif; ?>
      <a class="<?= $state === 'ok' || ($state === 'fail' && !$cart && !($order && !empty($order['pay_link']))) ? 'imm-commerce-button' : 'imm-co-result__link' ?>" href="<?= B ?>/tovary_zdorovia"><span>В каталог</span></a>
    </div>
  </section>
</div></main>
