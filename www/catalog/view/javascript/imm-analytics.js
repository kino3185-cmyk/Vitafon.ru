/**
 * Яндекс Метрика и цели (ТЗ, п. 33).
 *
 * Код счётчиков тот же, что стоял на immunitet.org до переноса: два счётчика,
 * грузятся при первом действии посетителя или через 15 секунд, но только после
 * "Принять" в плашке cookie (imm-consent.js). Работает только на immunitet.org,
 * со стенда в Метрику ничего не уходит.
 *
 * Цель ставится одной функцией: immGoal('lead_callback').
 *   lead_callback  "Обратный звонок"             lead_choose   "Поможем выбрать аппарат"
 *   lead_question  "Задать вопрос"               lead_contact  "Написать нам"
 *   lead_product   "Заказ через оператора"       lead_subscribe подписка на новые статьи
 *   lead_comment   комментарий к статье          lead_review    отзыв о товаре
 *   order_create   покупатель нажал кнопку оплаты order_paid    заказ оплачен (с суммой)
 *   go_manufacturer переход в магазин производителя с карточки товара
 * Звонок, вопрос, заказ через оператора и переход к производителю отправляют еще и цели
 * старого сайта (OLD_GOALS): статистика за прошлые месяцы не обрывается.
 */
(function () {
  'use strict';

  var COUNTERS = [48782735, 86695380];
  var OLD_GOALS = {
    lead_callback: { 48782735: 'callback_done', 86695380: 'zayavka-formaim' },
    lead_question: { 48782735: 'question', 86695380: 'zayavka-formaim' },
    lead_product: { 48782735: 'buy_one_click_product', 86695380: 'zayavka-formaim' },
    go_manufacturer: { 86695380: 'manufacturer_order_click' }
  };
  var LIVE = location.hostname.replace(/^www\./, '') === 'immunitet.org';
  var script = document.currentScript;

  // Метрика разрешена: боевой сайт и посетитель принял cookie.
  function canTrack() { return LIVE && window.immConsent.allowed(); }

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
    window.ym(48782735, 'init', {
      clickmap: true, trackLinks: true, accurateTrackBounce: true, webvisor: true, trackHash: true, ecommerce: 'dataLayer'
    });
  }

  function goal(name, params) {
    // событие видно и на стенде: по нему проверяем, что цель сработала
    document.dispatchEvent(new CustomEvent('imm:goal', { detail: { name: name, params: params || {} } }));
    if (!canTrack()) return;
    loadMetrika();
    COUNTERS.forEach(function (id) {
      window.ym(id, 'reachGoal', name, params);
      var old = OLD_GOALS[name] && OLD_GOALS[name][id];
      if (old) window.ym(id, 'reachGoal', old);
    });
  }
  window.immGoal = goal;

  if (LIVE) {
    window.immConsent.onAllow(function () { window.immConsent.whenIdle(loadMetrika, 15000); });
  }

  /*
   * Ссылки в статьях и описаниях товаров вызывают цели прямо в onclick:
   * ga(...); yaCounter29549115.reachGoal(...); yaCounter48782735.reachGoal(...).
   * Google Analytics, Top.Mail.Ru и счётчика 29549115 на сайте уже нет, и первая же
   * строка роняла весь обработчик. Пустышки убирают ошибку, а цели счётчика 48782735
   * идут в Метрику; после загрузки она сама заменит объект на настоящий.
   */
  window.ga = window.ga || function () {};
  window._tmr = window._tmr || [];
  window.yaCounter29549115 = window.yaCounter29549115 || { reachGoal: function () {} };
  window.yaCounter48782735 = window.yaCounter48782735 || {
    reachGoal: function (name) {
      if (!canTrack()) return;
      loadMetrika();
      window.ym(48782735, 'reachGoal', name);
    }
  };

  // "Заказать у производителя" на карточке товара: ссылка на vitafon-market.ru.
  document.addEventListener('click', function (event) {
    if (event.target.closest('a.imm-product__order')) goal('go_manufacturer');
  });

  // Заказ: нажали кнопку оплаты на странице оформления.
  document.addEventListener('submit', function (event) {
    var action = event.target.getAttribute('action') || '';
    if (action.indexOf('route=checkout/pay') !== -1) goal('order_create');
  });

  // Заказ оплачен: номер и сумму передаёт сервер, повторное открытие страницы цель не повторяет.
  if (script && script.dataset.order) {
    var key = 'imm_goal_order_' + script.dataset.order;
    var sent = false;
    if (window.immConsent.allowed()) {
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
