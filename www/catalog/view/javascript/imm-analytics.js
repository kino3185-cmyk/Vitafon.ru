/**
 * Яндекс Метрика и цели (ТЗ, п. 33).
 *
 * Код счётчиков тот же, что стоял на immunitet.org до переноса: два счётчика,
 * грузятся при первом действии посетителя или через 15 секунд. Работает только
 * на immunitet.org, со стенда в Метрику ничего не уходит.
 *
 * Цель ставится одной функцией: immGoal('lead_callback').
 *   lead_callback  "Обратный звонок"             lead_choose   "Поможем выбрать аппарат"
 *   lead_question  "Задать вопрос"               lead_contact  "Написать нам"
 *   lead_product   "Заказ через оператора"
 *   order_create   покупатель нажал кнопку оплаты order_paid    заказ оплачен (с суммой)
 */
(function () {
  'use strict';

  var COUNTERS = [48782735, 86695380];
  var LIVE = location.hostname.replace(/^www\./, '') === 'immunitet.org';
  var script = document.currentScript;

  function loadMetrika() {
    if (!LIVE || window.mmrMetrikaLoaded) return;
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
    if (!LIVE) return;
    loadMetrika();
    COUNTERS.forEach(function (id) { window.ym(id, 'reachGoal', name, params); });
  }
  window.immGoal = goal;

  if (LIVE) {
    window.addEventListener('load', function () { setTimeout(loadMetrika, 15000); });
    ['scroll', 'click', 'touchstart', 'keydown'].forEach(function (evt) {
      window.addEventListener(evt, loadMetrika, { once: true, capture: true, passive: true });
    });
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
      if (!LIVE) return;
      loadMetrika();
      window.ym(48782735, 'reachGoal', name);
    }
  };

  // Заказ: нажали кнопку оплаты на странице оформления.
  document.addEventListener('submit', function (event) {
    var action = event.target.getAttribute('action') || '';
    if (action.indexOf('route=checkout/pay') !== -1) goal('order_create');
  });

  // Заказ оплачен: номер и сумму передаёт сервер, повторное открытие страницы цель не повторяет.
  if (script && script.dataset.order) {
    var key = 'imm_goal_order_' + script.dataset.order;
    var sent = false;
    try { sent = localStorage.getItem(key) === '1'; localStorage.setItem(key, '1'); } catch (e) {}
    if (!sent) goal('order_paid', { order_price: Number(script.dataset.total), currency: 'RUB' });
  }

  // "Заказ через оператора" (templates/product/page.php): форма сама показывает сообщение об успехе.
  var productResult = document.getElementById('product_order_result');
  if (productResult) {
    new MutationObserver(function () {
      if (productResult.querySelector('.alert-success')) goal('lead_product');
    }).observe(productResult, { childList: true });
  }
})();
