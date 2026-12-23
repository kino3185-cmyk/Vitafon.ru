<?php /** Блок "Поможем выбрать аппарат" (ТЗ, п. 76): стоит перед подвалом, на каких страницах, решает layout.php. */ ?>
<link href="<?= B ?>/catalog/view/stylesheet/lead-choose.css" rel="stylesheet"/>
<section aria-labelledby="imm-choose-title" class="imm-choose">
<div class="imm-choose__panel">
<div class="imm-choose__intro">
<h2 class="imm-choose__title" id="imm-choose-title">Поможем выбрать аппарат</h2>
<p class="imm-choose__lead">Оставьте телефон. Мы перезвоним, расспросим, для чего нужен аппарат, и подскажем подходящую модель.</p>
<a class="imm-choose__catalog" href="<?= B ?>/tovary_zdorovia"><span>Посмотреть каталог</span><svg aria-hidden="true" focusable="false" height="20" viewBox="0 0 24 24" width="20"><path d="M5 12h14M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"/></svg></a>
</div>
<form action="<?= B ?>/?route=common/lead&amp;type=choose" class="imm-choose__form" data-lead-form="choose" data-success="Спасибо! Мы перезвоним вам как можно скорее." method="post" novalidate>
<div class="imm-choose__fields">
<div class="imm-choose__field">
<label for="imm-choose-name">Имя</label>
<input aria-describedby="imm-choose-name-error" autocomplete="name" id="imm-choose-name" maxlength="100" name="name" type="text"/>
<p class="imm-choose__error" data-lead-error="name" id="imm-choose-name-error"></p>
</div>
<div class="imm-choose__field">
<label for="imm-choose-phone">Телефон<span aria-hidden="true" class="imm-choose__required"> *</span></label>
<input aria-describedby="imm-choose-phone-error" aria-required="true" autocomplete="tel" id="imm-choose-phone" inputmode="tel" maxlength="30" name="phone" type="tel"/>
<p class="imm-choose__error" data-lead-error="phone" id="imm-choose-phone-error"></p>
</div>
</div>
<div aria-hidden="true" class="imm-choose__trap"><label for="imm-choose-website">Не заполняйте это поле</label><input autocomplete="off" id="imm-choose-website" name="website" tabindex="-1" type="text"/></div>
<label class="imm-choose__consent">
<input aria-describedby="imm-choose-consent-error" aria-required="true" name="privacy_consent" type="checkbox" value="1"/>
<span>Нажимая кнопку «Перезвоните мне», я даю своё согласие на <a href="<?= B ?>/soglasie-na-obrabotku-personalnyh-dannyh" rel="noopener" target="_blank">обработку персональных данных</a> и принимаю <a href="<?= B ?>/policy" rel="noopener" target="_blank">политику конфиденциальности</a>.</span>
</label>
<p class="imm-choose__error" data-lead-error="privacy_consent" id="imm-choose-consent-error"></p>
<div class="imm-choose__actions">
<button class="imm-choose__submit" type="submit">Перезвоните мне</button>
<div aria-live="polite" class="imm-choose__result" data-lead-result></div>
</div>
</form>
</div>
</section>
<script src="<?= B ?>/catalog/view/javascript/imm-forms.js"></script>
