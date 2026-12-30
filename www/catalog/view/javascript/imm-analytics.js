/**
 * Яндекс Метрика и цели (ТЗ, п. 33).
 *
 * Код счётчиков тот же, что стоял на immunitet.org до переноса: счётчик
 * 86695380 (второй, 48782735, снят по решению заказчика 23.12.2026), грузится при первом действии посетителя или через 15 секунд, пока посетитель
 * не нажал "Отказаться" в плашке cookie (imm-consent.js). Работает только на immunitet.org,
 * со стенда в Метрику ничего не уходит.
 *
 * Цель ставится одной функцией: immGoal('lead_callback'). Название внутри сайта слева,
 * цели в Метрике в списке GOALS (таблица Данила "Архитектура целей" от 24.12.2026):
 *   lead_callback "Обратный звонок", lead_question "Задать вопрос", lead_product "Заказ через
 *   оператора", lead_choose "Поможем выбрать аппарат", lead_contact "Написать нам":
 *   все это одна цель zayavka-formaim, только после успешной отправки;
 *   order_create    order-create, когда сервер создал заказ (imm-commerce.js), а не по нажатию кнопки;
 *   order_paid      order-paid, когда Ozon подтвердил оплату. Если в config/secrets.php есть токен
 *                   Метрики, цель шлет сервер (shop_metrika_paid), и страница ее не повторяет;
 *   go_manufacturer go-manufacturer, lead_subscribe, lead_comment, lead_review.
 * Кроме новых кодов через дефис отправляется и название с подчеркиванием: в таблице цели записаны
 * двумя способами. Код, которого нет в счетчике, Метрика просто не считает.
 */
(function () {
  'use strict';

  var COUNTERS = [86695380];
  var GOALS = {
    lead_callback: ['zayavka-formaim'],
    lead_question: ['zayavka-formaim'],
    lead_product: ['zayavka-formaim'],
    lead_choose: ['zayavka-formaim'],
    lead_contact: ['zayavka-formaim'],
    lead_subscribe: ['lead-subscribe'],
    lead_comment: ['lead-comment'],
    lead_review: ['lead-review'],
    order_create: ['order-create'],
    order_paid: ['order-paid'],
    // manufacturer_order_click: цель старого сайта, чтобы не оборвалась статистика
    go_manufacturer: ['go-manufacturer', 'manufacturer_order_click']
  };
  var LIVE = location.hostname.replace(/^www\./, '') === 'immunitet.org';
  var script = document.currentScript;

  // Метрика разрешена: боевой сайт и посетитель не отказался от cookie.
  function canTrack() { return LIVE && window.immConsent.counting(); }

  function loadMetrika() {
    if (!canTrack() || window.mmrMetrikaLoaded) return;
    window.mmrMetrikaLoaded = true;
    (function (m, e, t, r, i, k, a) {
      m[i] = m[i] || function () { (m[i].a = m[i].a || []).push(arguments); };
      m[i].l = 1 * new Date();
      k = e.createElement(t);
      a = e.getElementsByTagName(t)[0];
      k.async = 1;
      k.src = r;
      a.parentNode.insertBefore(k, a);
    })(window, document, 'script', 'https://mc.yandex.ru/metrika/tag.js', 'ym');

    window.ym(86695380, 'init', {
      clickmap: true, trackLinks: true, accurateTrackBounce: true, webvisor: true, ecommerce: 'dataLayer'
    });
  }

  // done: что сделать, когда цель ушла (например, уйти на оплату). Дольше секунды не ждем.
  function goal(name, params, done) {
    var finish = function () { if (done) { var next = done; done = null; next(); } };
    // событие видно и на стенде: по нему проверяем, что цель сработала
    document.dispatchEvent(new CustomEvent('imm:goal', { detail: { name: name, codes: GOALS[name] || [], params: params || {} } }));
    if (!canTrack()) { finish(); return; }
    loadMetrika();
    COUNTERS.forEach(function (id) {
      (GOALS[name] || []).forEach(function (code) { window.ym(id, 'reachGoal', code, params, finish); });
      window.ym(id, 'reachGoal', name, params);
    });
    if (done) setTimeout(finish, 1000);
  }
  window.immGoal = goal;

  if (LIVE) {
    var startMetrika = function () { window.immConsent.whenIdle(loadMetrika, 15000); };
    if (window.immConsent.counting()) startMetrika();
    else window.immConsent.onAllow(startMetrika);
  }

  /*
   * Ссылки в статьях и описаниях товаров вызывают цели прямо в onclick:
   * ga(...); yaCounter29549115.reachGoal(...); yaCounter48782735.reachGoal(...).
   * Google Analytics, Top.Mail.Ru и этих счётчиков на сайте уже нет, и первая же
   * строка роняла весь обработчик. Пустышки убирают ошибку, цели из ссылок идут
   * в действующий счётчик 86695380.
   */
  window.ga = window.ga || function () {};
  window._tmr = window._tmr || [];
  window.yaCounter29549115 = window.yaCounter29549115 || { reachGoal: function () {} };
  window.yaCounter48782735 = window.yaCounter48782735 || {
    reachGoal: function (name) {
      if (!canTrack()) return;
      loadMetrika();
      window.ym(COUNTERS[0], 'reachGoal', name);
    }
  };

  // "Заказать у производителя" на карточке товара: ссылка на vitafon-market.ru.
  document.addEventListener('click', function (event) {
    if (event.target.closest('a.imm-product__order')) goal('go_manufacturer');
  });

  // Заказ оплачен: номер и сумму передаёт сервер, повторное открытие страницы цель не повторяет.
  if (script && script.dataset.order) {
    var key = 'imm_goal_order_' + script.dataset.order;
    var sent = false;
    if (window.immConsent.counting()) {
      try { sent = localStorage.getItem(key) === '1'; localStorage.setItem(key, '1'); } catch (e) {}
    }
    if (!sent) goal('order_paid', { order_price: Number(script.dataset.total), currency: 'RUB' });
  }

  // "Заказ через оператора" (templates/product/page.php): форма сама показывает сообщение об успехе.
  var productResult = document.getElementById('product_order_result');
  if (productResult) {
    new MutationObserver(function () {
      if (productResult.querySelector('.alert-success')) goal('lead_product');
    }).observe(productResult, { childList: true });
  }

  // Подписка, комментарий и отзыв: их скрипты показывают сообщение с классом is-success.
  [
    ['.imm-newsletter-form__message', 'lead_subscribe'],
    ['#comment-notice', 'lead_comment'],
    ['#review-notice', 'lead_review']
  ].forEach(function (pair) {
    var note = document.querySelector(pair[0]);
    if (!note) return;
    new MutationObserver(function () {
      if (!note.hidden && note.classList.contains('is-success')) goal(pair[1]);
    }).observe(note, { attributes: true, attributeFilter: ['class', 'hidden'] });
  });
})();
