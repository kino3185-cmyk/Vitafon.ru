<?php
/**
 * Оформление заказа: сначала проверка доставки Ozon по корзине (п. 30),
 * затем контакты покупателя (имя и телефон обязательны, фамилия и почта по желанию, п. 31) и переход на оплату Ozon.
 */
require_once ROOT . '/templates/commerce/icons.php';
$c = $contact;
$gaps = shop_delivery_gaps($items);
$fields = array(
    array('firstname', 'Имя', 'text', 'given-name', 32, 'Иван'),
    array('lastname', 'Фамилия', 'text', 'family-name', 32, 'Петров', true),
    array('telephone', 'Телефон', 'tel', 'tel', 32, '+7 900 000-00-00'),
    array('email', 'Электронная почта', 'email', 'email', 96, 'name@mail.ru', true),
);
$star = '<span class="imm-co-req" aria-hidden="true">*</span>';
?>
<main id="checkout-checkout" class="container imm-commerce imm-co">
  <div id="content">
    <a class="imm-co-back" href="<?= B ?>/?route=checkout/cart"><?= co_icon('back', 18) ?><span>Вернуться в корзину</span></a>
    <div class="imm-co-head"><h1>Оформление заказа</h1></div>
    <ol class="imm-co-steps" aria-label="Шаги оформления">
      <li class="is-current" aria-current="step"><span class="imm-co-steps__num">1</span><span>Контакты</span></li>
      <li><span class="imm-co-steps__num">2</span><span><?= !shop_pay_online() ? 'Звонок оператора' : ($gaps ? 'Оплата на Ozon' : 'Пункт выдачи и оплата на Ozon') ?></span></li>
    </ol>
    <div class="imm-co-layout">
      <div class="imm-co-main">
<?php if (!shop_pay_online()): ?>
        <div class="imm-co-note imm-co-note--ok" role="status"><?= co_icon('phone', 22) ?><div><p class="imm-co-note__title">Заказ подтвердит оператор</p><p>Оставьте контакты, оператор позвонит вам и согласует доставку и оплату.</p></div></div>
<?php elseif (!$gaps): ?>
        <div class="imm-co-note imm-co-note--ok" role="status"><?= co_icon('check', 22) ?><div><p class="imm-co-note__title">Доставка Ozon доступна для всего заказа</p><p>Пункт выдачи выберете на странице оплаты, там же увидите стоимость доставки.</p></div></div>
<?php else: ?>
        <div class="imm-co-note imm-co-note--warn" role="alert"><?= co_icon('alert', 22) ?><div>
          <p class="imm-co-note__title">Доставка Ozon недоступна для <?= count($gaps) === count($items) ? 'этого заказа' : 'части заказа' ?></p>
          <p><?= count($gaps) === 1 ? 'Товар' : 'Товары' ?>: <?= e(implode(', ', $gaps)) ?>. Заказ можно оформить и оплатить, доставку согласуем с вами по телефону.</p>
          <p class="imm-co-note__links"><a href="<?= B ?>/?route=checkout/cart"><?= co_icon('back', 16) ?><span>Вернуться в корзину</span></a><button class="mmr-callback-trigger" type="button"><?= co_icon('phone', 16) ?><span>Связаться с нами</span></button></p>
        </div></div>
<?php endif; ?>
        <section class="imm-co-panel imm-co-contact" aria-labelledby="imm-checkout-contact-title">
          <div class="imm-co-contact__head"><h2 id="imm-checkout-contact-title">Ваши контакты</h2><p class="imm-co-legend"><?= $star ?> Обязательные поля</p></div>
          <p class="imm-co-muted">По этим контактам свяжемся с вами, если появятся вопросы по заказу.</p>
<form id="imm-contact-form" action="<?= B ?>/?route=checkout/imm_contact.save" method="post" novalidate>
  <input type="hidden" name="token" value="<?= e($token) ?>"/>
  <div class="imm-co-fields">
<?php foreach ($fields as $f): ?>
    <div class="imm-co-field"><label for="imm-<?= $f[0] ?>"><?= $f[1] ?> <?= empty($f[6]) ? $star : '<span class="imm-co-optional">по желанию</span>' ?></label><input id="imm-<?= $f[0] ?>" name="<?= $f[0] ?>" type="<?= $f[2] ?>" autocomplete="<?= $f[3] ?>" value="<?= e($c[$f[0]]) ?>" placeholder="<?= e($f[5]) ?>"<?= empty($f[6]) ? ' required aria-required="true"' : '' ?> maxlength="<?= $f[4] ?>" aria-describedby="imm-error-<?= $f[0] ?>"<?= $f[0] === 'telephone' ? ' inputmode="tel"' : '' ?><?= $f[0] === 'email' ? ' spellcheck="false" autocapitalize="off"' : '' ?>/><span class="imm-co-error" id="imm-error-<?= $f[0] ?>" data-imm-error="<?= $f[0] ?>"></span></div>
<?php endforeach; ?>
  </div>
  <details class="imm-co-comment"<?= $c['comment'] !== '' ? ' open' : '' ?>><summary><span>Добавить комментарий к заказу</span></summary><label class="visually-hidden" for="imm-comment">Комментарий к заказу</label><textarea id="imm-comment" name="comment" maxlength="2000" rows="3" placeholder="Например, удобное время для звонка"><?= e($c['comment']) ?></textarea><span class="imm-co-error" data-imm-error="comment"></span></details>
  <div class="imm-co-consents">
    <label class="imm-co-check"><input type="checkbox" name="agree" value="1" required aria-required="true" aria-describedby="imm-error-agree"/><span class="imm-co-check__box" aria-hidden="true"></span><span>Принимаю <a href="<?= B ?>/purchase-terms" target="_blank" rel="noopener">условия покупки, доставки и возврата</a> <?= $star ?></span></label><span class="imm-co-error" id="imm-error-agree" data-imm-error="agree"></span>
    <label class="imm-co-check"><input type="checkbox" name="privacy_agree" value="1" required aria-required="true" aria-describedby="imm-error-privacy"/><span class="imm-co-check__box" aria-hidden="true"></span><span>Даю <a href="<?= B ?>/order-consent" target="_blank" rel="noopener">согласие на обработку персональных данных для заказа</a> <?= $star ?></span></label><span class="imm-co-error" id="imm-error-privacy" data-imm-error="privacy_agree"></span>
    <p class="imm-co-docs"><a href="<?= B ?>/policy" target="_blank" rel="noopener">Политика обработки персональных данных</a></p>
  </div>
  <p class="imm-co-error" data-imm-error="warning" role="alert"></p>
  <div class="imm-co-status"><span class="imm-contact-status" data-imm-contact-status role="status" aria-live="polite"></span><button class="imm-co-retry" type="button" data-imm-contact-retry hidden>Повторить проверку</button></div>
  <noscript><p class="imm-co-muted">Включите JavaScript для проверки контактов и отправки заказа.</p></noscript>
</form>
        </section>
      </div>
      <aside class="imm-co-summary" id="checkout-confirm" aria-labelledby="imm-checkout-summary-title" data-confirm-url="<?= B ?>/?route=checkout/confirm.confirm">
<?php render('commerce/summary', array('items' => $items, 'ready' => false, 'token' => $token)); ?>
      </aside>
    </div>
  </div>
</main>
