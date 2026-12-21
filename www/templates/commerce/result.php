<?php
/** Страница после оплаты на Ozon (успех или отказ). */
$paid = $order && in_array($order['status'], array('STATUS_PAID', 'STATUS_CONFIRMED', 'STATUS_HOLD', 'STATUS_AUTHORIZED'), true);
if ($message !== '') {
    $title = 'Не получилось';
    $text = $message;
} elseif ($paid) {
    $title = 'Спасибо, заказ оплачен';
    $text = 'Номер заказа: ' . $order['id'] . '. Чек придет на ' . $order['contact']['email'] . '. Когда заказ поступит в пункт выдачи, Ozon пришлет уведомление.';
} elseif ($order && $success) {
    $title = 'Проверяем оплату';
    $text = 'Номер заказа: ' . $order['id'] . '. Ozon еще не подтвердил оплату. Обычно это занимает пару минут: обновите страницу чуть позже.';
} else {
    $title = 'Оплата не прошла';
    $text = 'Деньги не списаны. Можно попробовать еще раз' . ($order ? ' по ссылке ниже' : '') . ' или позвонить нам.';
}
?>
<main class="container imm-commerce imm-commerce--result"><div id="content">
  <div class="imm-commerce__heading"><h1><?= e($title) ?></h1></div>
  <div class="imm-commerce-panel imm-order-result">
    <p><?= e($text) ?></p>
<?php if (!$paid && $message === '' && $order && !empty($order['pay_link']) && $order['status'] === 'STATUS_PAYMENT_PENDING'): ?>
    <a class="imm-commerce-button" href="<?= e($order['pay_link']) ?>"><span>Вернуться к оплате</span></a>
<?php endif; ?>
    <a class="imm-commerce-button imm-commerce-button--outline" href="<?= B ?>/tovary_zdorovia"><span>В каталог</span></a>
  </div>
</div></main>
