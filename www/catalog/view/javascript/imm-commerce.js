(function () {
  'use strict';
  function language() { return document.documentElement.dataset.language || 'ru-ru'; }
  function base() { return document.documentElement.dataset.base || ''; }
  async function refreshCount() {
    try {
      const r = await fetch(base() + '/?route=common/cart.count&language=' + encodeURIComponent(language()), {credentials: 'same-origin', cache: 'no-store'});
      if (!r.ok) return;
      const json = await r.json();
      document.querySelectorAll('[data-imm-cart-count]').forEach(el => { el.textContent = json.count; el.hidden = !json.count; });
    } catch (_) { /* The basket remains accessible even when a badge refresh fails. */ }
  }
  // Медленный интернет: "В корзину" нажали раньше, чем страница догрузилась. Нажатие запоминаем
  // и выполняем, как только кнопка готова (замечание Данила от 25.12).
  let purchaseReady = false, earlyAdd = false;
  document.addEventListener('click', function (event) {
    if (purchaseReady) return;
    const early = event.target.closest && event.target.closest('[data-imm-add-to-cart]');
    if (!early) return;
    earlyAdd = true;
    early.querySelector('[data-imm-purchase-label]').textContent = language() === 'en-gb' ? 'Adding…' : 'Добавляем…';
  }, true);
  document.addEventListener('DOMContentLoaded', function () {
    if (/(?:^|; )imm_cart=1/.test(document.cookie)) refreshCount();
    function updateStepper(stepper) {
      const input = stepper.querySelector('input');
      const value = Number(input.value);
      const locked = Boolean(stepper.closest('[aria-busy="true"]'));
      stepper.querySelector('[data-imm-step="-1"]').disabled = locked || value <= Number(input.min || 1);
      stepper.querySelector('[data-imm-step="1"]').disabled = locked || value >= Number(input.max || 999);
    }
    document.querySelectorAll('[data-imm-stepper]').forEach(updateStepper);
    async function cartMutation(form, removeUrl) {
      const cart = document.getElementById('shopping-cart');
      if (!cart || cart.dataset.busy) return;
      const input = form && form.querySelector('[name=quantity]');
      if (input && !input.reportValidity()) return;
      const body = form ? new URLSearchParams(new FormData(form)) : null;
      cart.dataset.busy = '1';
      cart.setAttribute('aria-busy', 'true');
      cart.querySelectorAll('button,input').forEach(el => el.disabled = true);
      try {
        const response = await fetch(removeUrl || form.action, {credentials: 'same-origin', method: removeUrl ? 'GET' : 'POST', ...(removeUrl ? {} : {body})});
        if (!response.ok) throw new Error('http');
        const json = await response.json();
        if (json.error) throw new Error('cart');
        const list = await fetch(base() + '/?route=checkout/cart.list&language=' + encodeURIComponent(language()), {credentials: 'same-origin', cache: 'no-store'});
        if (!list.ok) throw new Error('http');
        cart.innerHTML = await list.text();
        cart.querySelectorAll('[data-imm-stepper]').forEach(updateStepper);
        await refreshCount();
      } catch (_) {
        const error = cart.querySelector('[data-imm-cart-error]');
        if (error) error.textContent = language() === 'en-gb' ? 'Could not update your cart. Reload and try again.' : 'Не удалось обновить корзину. Обновите страницу и попробуйте ещё раз.';
      } finally {
        delete cart.dataset.busy;
        cart.removeAttribute('aria-busy');
        cart.querySelectorAll('button,input').forEach(el => el.disabled = false);
        cart.querySelectorAll('[data-imm-stepper]').forEach(updateStepper);
      }
    }
    document.addEventListener('click', function (event) {
      const step = event.target.closest('[data-imm-step]');
      if (step && !step.disabled) {
        const stepper = step.closest('[data-imm-stepper]');
        const input = stepper.querySelector('input');
        let next = Math.min(Number(input.max || 999), Math.max(Number(input.min || 1), (Number(input.value) || Number(input.min || 1)) + Number(step.dataset.immStep)));
        const purchaseMinimum = Number(input.dataset.immPurchaseMinimum || 0);
        if (next > 0 && next < purchaseMinimum) next = Number(step.dataset.immStep) < 0 ? 0 : purchaseMinimum;
        input.value = next;
        updateStepper(stepper);
        const form = step.closest('[data-imm-cart-edit]');
        if (form) cartMutation(form);
        else input.dispatchEvent(new Event('change', {bubbles:true}));
      }
      const remove = event.target.closest('[data-imm-remove]');
      if (remove && !remove.disabled) cartMutation(null, remove.dataset.immRemove);
    });
    document.addEventListener('change', function (event) {
      const stepper = event.target.closest('[data-imm-stepper]');
      if (!stepper) return;
      updateStepper(stepper);
      const form = stepper.closest('[data-imm-cart-edit]');
      if (form) cartMutation(form);
    });
    document.addEventListener('submit', function (event) {
      if (event.target.matches('[data-imm-cart-edit]')) { event.preventDefault(); cartMutation(event.target); }
    });
    const contact = document.getElementById('imm-contact-form');
    if (contact) {
      const english = language() === 'en-gb';
      const status = contact.querySelector('[data-imm-contact-status]');
      const retry = contact.querySelector('[data-imm-contact-retry]');
      let revision = 0, timer, saving = false, savedBody = '';
      function disablePayment() {
        document.querySelectorAll('#checkout-payment button,#checkout-payment input[type=submit]').forEach(el => el.disabled = true);
        const hint = document.querySelector('[data-imm-payment-hint]');
        if (hint) hint.textContent = english ? 'Fill in your contacts and accept the required consents.' : 'Заполните поля со звездочкой, и кнопка станет активной.';
        status.classList.remove('is-ready');
      }
      function ready() {
        const phone = contact.elements.namedItem('telephone');
        const digits = phone.value.replace(/\D/g, '');
        phone.setCustomValidity(digits.length >= 10 && digits.length <= 15 && /^[0-9+()\s.\-]+$/.test(phone.value) ? '' : (english ? 'Enter a phone number with country code.' : 'Введите телефон с кодом страны.'));
        return [...contact.querySelectorAll('input:not([type=hidden]),textarea')].every(input => input.validity.valid);
      }
      contact.addEventListener('focusout', function (event) {
        const input = event.target;
        if (!['firstname','lastname','email','telephone','comment'].includes(input.name)) return;
        ready();
        const messages = english ? {firstname:'Enter your first name.',lastname:'Use no more than 32 characters.',email:'Enter a valid email.',telephone:'Enter a phone number with country code.',comment:'Use no more than 2,000 characters.'} : {firstname:'Введите имя.',lastname:'Не более 32 символов.',email:'Введите корректную электронную почту.',telephone:'Введите телефон с кодом страны.',comment:'Не более 2000 символов.'};
        const error = contact.querySelector('[data-imm-error="' + input.name + '"]');
        if (error) error.textContent = input.validity.valid ? '' : messages[input.name];
        if (input.validity.valid) input.removeAttribute('aria-invalid'); else input.setAttribute('aria-invalid','true');
      });
      function markDirty() {
        revision++; savedBody = ''; clearTimeout(timer); disablePayment();
        status.textContent = ''; retry.hidden = true;
        timer = setTimeout(verify, 650);
      }
      // ошибку поля убираем, как только значение стало верным: иначе она пропадает на уходе с поля,
      // форма сдвигается вверх и клик по галочке ниже приходится мимо
      contact.addEventListener('input', function (event) {
        const input = event.target;
        if (input.getAttribute('aria-invalid') !== 'true') return;
        ready();
        if (input.validity.valid) {
          input.removeAttribute('aria-invalid');
          const error = contact.querySelector('[data-imm-error="' + input.name + '"]');
          if (error) error.textContent = '';
        }
      });
      contact.addEventListener('input', markDirty);
      contact.addEventListener('change', markDirty);
      contact.addEventListener('submit', function (event) { event.preventDefault(); clearTimeout(timer); verify(); });
      retry.addEventListener('click', function () { savedBody = ''; verify(); });
      async function verify() {
        if (saving || !ready()) { disablePayment(); return; }
        const body = new URLSearchParams(new FormData(contact));
        if (body.toString() === savedBody) return;
        saving = true; retry.hidden = true;
        const sentRevision = revision;
        contact.setAttribute('aria-busy', 'true');
        contact.querySelectorAll('[data-imm-error]').forEach(el => el.textContent = '');
        contact.querySelectorAll('[aria-invalid]').forEach(el => el.removeAttribute('aria-invalid'));
        status.textContent = english ? 'Checking details…' : 'Проверяем данные…';
        disablePayment();
        try {
          const response = await fetch(contact.action, {method:'POST', credentials:'same-origin', body,cache:'no-store'});
          const json = await response.json();
          if (sentRevision !== revision) return;
          if (json.error) {
            Object.entries(json.error).forEach(([key, text]) => {
              const error = contact.querySelector('[data-imm-error="' + key + '"]');
              if (error) error.textContent = text;
              const input = contact.elements.namedItem(key);
              if (input) input.setAttribute('aria-invalid','true');
            });
            status.textContent = '';
            return;
          }
          if (!json.success || !response.ok) throw new Error('response');
          const summary = document.getElementById('checkout-confirm');
          const refreshed = await fetch(summary.dataset.confirmUrl.replace(/&amp;/g, '&'), {credentials:'same-origin',cache:'no-store'});
          if (!refreshed.ok) throw new Error('http');
          const html = await refreshed.text();
          if (sentRevision !== revision) return;
          summary.innerHTML = html;
          const token = summary.querySelector('[name=imm_ozonpay_token]');
          if (!token) throw new Error('not-ready');
          savedBody = body.toString();
          status.textContent = english ? 'Details verified' : 'Данные проверены';
          status.classList.add('is-ready');
        } catch (_) {
          if (sentRevision !== revision) return;
          disablePayment(); retry.hidden = false;
          status.textContent = '';
          contact.querySelector('[data-imm-error=warning]').textContent = english ? 'Could not verify details. Please try again.' : 'Не удалось проверить данные. Повторите проверку.';
        } finally {
          saving = false; contact.removeAttribute('aria-busy');
          if (sentRevision !== revision) {clearTimeout(timer);timer=setTimeout(verify, 250);}
        }
      }
      // Оплата: ждем, пока сервер создаст заказ, ставим цель order-create и только потом уходим на Ozon.
      // Кнопка блокируется, второй заказ двойным нажатием не создать.
      document.getElementById('checkout-confirm').addEventListener('submit', async function (event) {
        const pay = event.target;
        if (!(pay.getAttribute('action') || '').includes('route=checkout/pay')) return;
        event.preventDefault();
        const submit = pay.querySelector('button[type=submit]');
        if (submit.disabled) return;
        const hint = document.querySelector('[data-imm-payment-hint]');
        const body = new URLSearchParams(new FormData(pay));
        body.set('ajax', '1');
        submit.disabled = true; pay.setAttribute('aria-busy', 'true');
        hint.setAttribute('role', 'status');
        // data-imm-request: оплаты на сайте нет, заказ уходит оператору
        const request = pay.hasAttribute('data-imm-request');
        hint.textContent = request ? (english ? 'Sending your order…' : 'Отправляем заказ…') : (english ? 'Opening the Ozon payment page…' : 'Открываем страницу оплаты Ozon…');
        try {
          const response = await fetch(pay.action, {method:'POST', credentials:'same-origin', body, cache:'no-store'});
          const json = await response.json();
          if (json.redirect) {
            const go = () => window.location.assign(json.redirect);
            if (json.order && window.immGoal) window.immGoal('order_create', {order_price: Number(json.total), currency: 'RUB'}, go);
            else go();
            return;
          }
          hint.textContent = json.error || (request ? (english ? 'Could not send your order.' : 'Не удалось отправить заказ.') : (english ? 'Could not open the payment page.' : 'Не удалось перейти к оплате.'));
        } catch (_) {
          hint.textContent = english ? 'No connection. Please try again.' : 'Нет связи. Проверьте интернет и нажмите еще раз.';
        }
        submit.disabled = false; pay.removeAttribute('aria-busy');
      });
      disablePayment(); timer = setTimeout(verify, 100);
    }
    const button = document.querySelector('[data-imm-add-to-cart]');
    if (button) {
      const form = button.closest('form');
      const feedback = form.querySelector('[data-imm-cart-feedback]');
      const purchase = button.closest('.imm-product-purchase');
      const controls = purchase.querySelector('.imm-product-purchase__controls');
      const quantity = purchase.querySelector('[name=quantity]');
      const stepper = quantity.closest('[data-imm-stepper]');
      const label = button.querySelector('[data-imm-purchase-label]');
      const english = language() === 'en-gb';
      let cartKey = 0, savedQuantity = 0, busy = false, selectionCheck = 0;
      const minimum = Math.max(1, Number(quantity.min) || 1);
      quantity.dataset.immPurchaseMinimum = String(minimum);
      quantity.required = true;
      function validateQuantity() {
        quantity.setCustomValidity('');
        const value = Number(quantity.value);
        if (value > 0 && value < minimum) {
          quantity.setCustomValidity(english ? 'Minimum quantity: ' + minimum : 'Минимальное количество: ' + minimum);
        }
        return quantity.validity.valid;
      }
      function updatePurchaseControls() {
        const valid = validateQuantity();
        updateStepper(stepper);
        if (busy) stepper.querySelectorAll('button').forEach(el => el.disabled = true);
        button.disabled = busy || (!cartKey && (!valid || Number(quantity.value) < minimum));
      }
      async function request(url, body) {
        const r = await fetch(url.replace(/&amp;/g, '&'), {method:'POST',credentials:'same-origin',cache:'no-store',body});
        if (!r.ok) throw new Error('http');
        const json = await r.json();
        if (body.has('product_id') && Number(json.product_id) !== Number(body.get('product_id'))) throw new Error('selection');
        return json;
      }
      function applyState(cart) {
        cartKey = Number(cart && cart.key) || 0;
        savedQuantity = Number(cart && cart.quantity) || 0;
        const added = cartKey > 0 && savedQuantity > 0;
        purchase.classList.toggle('is-in-cart', added);
        const cartLink = purchase.querySelector('[data-imm-cart-link]');
        if (cartLink) cartLink.hidden = !added;
        label.textContent = added ? button.dataset.cartLabel : button.dataset.addLabel;
        // правка клиента 24.12: счётчика у кнопки нет, количество меняют в корзине.
        quantity.min = added ? '0' : String(minimum);
        quantity.value = added ? savedQuantity : minimum;
        button.setAttribute('aria-label', added ? (english ? 'Open shopping cart' : 'Перейти в корзину') : button.dataset.addLabel);
        updatePurchaseControls();
      }
      function lock() {
        selectionCheck++; // ответ начатой раньше проверки уже не нужен
        busy = true; controls.setAttribute('aria-busy','true');
        const states = [...form.querySelectorAll('input,button,select,textarea')].map(el => [el,el.disabled]);
        states.forEach(([el]) => el.disabled = true);
        return function () {states.forEach(([el,disabled]) => el.disabled = disabled);busy = false;controls.removeAttribute('aria-busy');updatePurchaseControls();};
      }
      async function syncSelection() {
        if (busy) return;
        // Кнопку и выбор размера не блокируем: добавление само еще раз сверяется с корзиной
        const check = ++selectionCheck;
        const body = new URLSearchParams(new FormData(form));
        try {
          const cart = (await request(button.dataset.stateUrl, body)).cart;
          if (check === selectionCheck && !busy) applyState(cart);
        }
        catch (_) { /* Keep the last known state; the add action rechecks it before writing. */ }
      }
      async function updateQuantity() {
        if (busy || !cartKey) return;
        validateQuantity();
        if (!quantity.reportValidity()) return;
        const wanted = Number(quantity.value);
        const key = cartKey;
        const unlock = lock();
        feedback.textContent = '';
        try {
          const json = await request(button.dataset.editUrl, new URLSearchParams({key:String(key),quantity:String(wanted)}));
          if (json.error) throw new Error('cart');
          applyState(json.cart);
          feedback.textContent = '';
          await refreshCount();
        } catch (_) {
          quantity.value = savedQuantity;
          feedback.textContent = english ? 'Could not update quantity. Please try again.' : 'Не удалось изменить количество. Попробуйте ещё раз.';
        }
        finally { unlock(); if (!cartKey) button.focus({preventScroll:true}); }
      }
      quantity.addEventListener('input', function () {
        feedback.textContent = '';
        updatePurchaseControls();
      });
      form.addEventListener('change', function (event) {
        if (event.target === quantity) {
          feedback.textContent = '';
          updatePurchaseControls();
          updateQuantity();
        }
        else if (event.target.name && (event.target.name.startsWith('option[') || event.target.name === 'subscription_plan_id')) {
          feedback.textContent = '';
          if (cartKey) applyState(null); // другой вариант: пока сервер не ответил, это новый товар
          syncSelection();
        }
      });
      button.addEventListener('click', async function () {
        if (busy || button.disabled) return;
        if (cartKey && Number(quantity.value) !== savedQuantity) {
          if (!quantity.reportValidity()) return;
          const wanted = Number(quantity.value);
          await updateQuantity();
          if (!cartKey || savedQuantity !== wanted) return;
        }
        if (cartKey) { window.location.assign(button.dataset.cartUrl.replace(/&amp;/g, '&')); return; }
        if (!form.reportValidity()) return;
        const body = new URLSearchParams(new FormData(form));
        const unlock = lock();
        feedback.textContent = '';
        label.textContent = english ? 'Adding…' : 'Добавляем…';
        form.querySelectorAll('.imm-product__error').forEach(el => { el.textContent = ''; });
        try {
          const current = (await request(button.dataset.stateUrl, body)).cart;
          if (current && Number(current.key)) { applyState(current); feedback.textContent = ''; return; }
          const json = await request(button.dataset.url, body);
          if (json.error) {
            let shown = 0;
            if (typeof json.error === 'object') Object.entries(json.error).forEach(([key,text]) => {
              const el = document.getElementById('error-' + key.replace(/_/g,'-')); if (el) { el.textContent = text; shown++; }
            });
            const texts = typeof json.error === 'string' ? [json.error] : Object.values(json.error);
            feedback.textContent = shown === texts.length ? '' : texts.join(' '); return;
          }
          if (!json.success) throw new Error('response');
          applyState(json.cart);
          feedback.textContent = '';
          await refreshCount();
        } catch (_) {
          feedback.textContent = english ? 'Could not add the item. Please try again.' : 'Не удалось добавить товар. Попробуйте ещё раз.';
        } finally {
          label.textContent = cartKey ? button.dataset.cartLabel : button.dataset.addLabel;
          unlock();
        }
      });
      form.addEventListener('submit', function (event) { event.preventDefault(); button.click(); });
      window.addEventListener('pageshow', syncSelection);
      window.addEventListener('focus', syncSelection);
      document.addEventListener('visibilitychange', function () { if (!document.hidden) syncSelection(); });
      purchaseReady = true;
      if (earlyAdd) { label.textContent = button.dataset.addLabel; button.click(); }
      else syncSelection();
    }
    if (window.jQuery) {
      let countTimer;
      jQuery(document).on('ajaxComplete.immCommerce', function (_, xhr, options) {
        if (xhr.status === 200 && /route=checkout(?:\/|%2F)cart\.(?:add|edit|remove|list)/.test(options.url || '')) {
          clearTimeout(countTimer); countTimer = setTimeout(refreshCount, 80);
        }
      });
    }
  });
})();
