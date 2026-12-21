<?php
/** Оформление заказа: контакты покупателя, затем переход на оплату Ozon. */
$c = $contact;
$fields = array(
    array('firstname', 'Имя', 'text', 'given-name', 32),
    array('lastname', 'Фамилия', 'text', 'family-name', 32),
    array('email', 'Электронная почта', 'email', 'email', 96),
    array('telephone', 'Телефон', 'tel', 'tel', 32),
);
?>
<main id="checkout-checkout" class="container imm-commerce imm-commerce--checkout">
  <div id="content">
    <a class="imm-checkout-back" href="<?= B ?>/?route=checkout/cart"><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5m5-5-5 5 5 5"/></svg><span>Вернуться в корзину</span></a>
    <div class="imm-commerce__heading"><h1>Оформление заказа</h1>
      <p class="imm-checkout-lead">Оставьте контакты. Затем выберите пункт выдачи и оплатите заказ на защищенной странице Ozon. Стоимость доставки будет известна до оплаты.</p>
    </div>
    <div class="imm-commerce__layout">
      <div class="imm-checkout-details">
        <section class="imm-commerce-panel" aria-labelledby="imm-checkout-contact-title"><h2 id="imm-checkout-contact-title">Ваши контакты</h2><p class="imm-commerce__muted">Для подтверждения заказа и уведомлений о получении. Все четыре поля обязательны.</p>
<form id="imm-contact-form" action="<?= B ?>/?route=checkout/imm_contact.save" method="post">
  <input type="hidden" name="token" value="<?= e($token) ?>"/>
  <div class="imm-contact-grid">
<?php foreach ($fields as $f): ?>
    <div class="imm-contact-field"><label for="imm-<?= $f[0] ?>"><?= $f[1] ?></label><input id="imm-<?= $f[0] ?>" name="<?= $f[0] ?>" type="<?= $f[2] ?>" autocomplete="<?= $f[3] ?>" value="<?= e($c[$f[0]]) ?>" required maxlength="<?= $f[4] ?>" aria-describedby="imm-error-<?= $f[0] ?>"<?= $f[0] === 'telephone' ? ' inputmode="tel"' : '' ?><?= $f[0] === 'email' ? ' spellcheck="false"' : '' ?>/><span class="imm-field-error" id="imm-error-<?= $f[0] ?>" data-imm-error="<?= $f[0] ?>"></span></div>
<?php endforeach; ?>
  </div>
  <details class="imm-contact-comment"<?= $c['comment'] !== '' ? ' open' : '' ?>><summary>Добавить комментарий (необязательно)</summary><label class="visually-hidden" for="imm-comment">Комментарий к заказу</label><textarea id="imm-comment" name="comment" maxlength="2000" rows="3"><?= e($c['comment']) ?></textarea><span class="imm-field-error" data-imm-error="comment"></span></details>
  <div class="imm-contact-consents">
    <label class="imm-contact-agreement"><input type="checkbox" name="agree" value="1" required aria-describedby="imm-error-agree"/> <span>Принимаю <a href="<?= B ?>/purchase-terms" target="_blank" rel="noopener">Условия покупки, доставки и возврата</a></span></label><span class="imm-field-error" id="imm-error-agree" data-imm-error="agree"></span>
    <label class="imm-contact-agreement"><input type="checkbox" name="privacy_agree" value="1" required aria-describedby="imm-error-privacy"/><span>Даю <a href="<?= B ?>/order-consent" target="_blank" rel="noopener">согласие на обработку персональных данных для заказа</a>.</span></label><span class="imm-field-error" id="imm-error-privacy" data-imm-error="privacy_agree"></span>
    <p class="imm-contact-documents"><a href="<?= B ?>/policy" target="_blank" rel="noopener">Политика обработки персональных данных</a></p>
  </div>
  <p class="imm-field-error" data-imm-error="warning" role="alert"></p>
  <div class="imm-contact-actions"><span class="imm-contact-status" data-imm-contact-status role="status" aria-live="polite"></span><button class="imm-contact-retry" type="button" data-imm-contact-retry hidden>Повторить проверку</button></div>
  <noscript><p class="imm-commerce__notice">Включите JavaScript для проверки контактов и перехода к доставке и оплате.</p></noscript>
</form>
        </section>
      </div>
      <aside class="imm-order-summary" id="checkout-confirm" aria-labelledby="imm-checkout-summary-title" data-confirm-url="<?= B ?>/?route=checkout/confirm.confirm">
<?php render('commerce/summary', array('items' => $items, 'ready' => false, 'token' => $token)); ?>
      </aside>
    </div>
  </div>
</main>
