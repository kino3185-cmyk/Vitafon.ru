/**
 * Согласие на cookie и все сторонние счетчики сайта, кроме Метрики (она в imm-analytics.js).
 *
 * Выбор посетителя лежит в cookie imm_consent год: all (принял) или necessary (отказался).
 * Метрика, Roistat, Jivo, Mango и метки рекламы работают сразу, пока посетитель не нажал
 * "Отказаться" (с 30.12.2026). Плееры чужих видеоплощадок сами загружаются только после "Принять".
 * Ту же cookie читает сервер (shop_utm_remember в app/shop.php).
 *
 * immConsent.counting()  true, если счетчики разрешены: посетитель не отказался
 * immConsent.allowed()   true, если посетитель принял
 * immConsent.onAllow(fn) вызвать fn сейчас, если согласие есть, или сразу после "Принять"
 * immConsent.open()      показать плашку еще раз: любая кнопка с атрибутом data-cookie-settings
 */
(function () {
  'use strict';

  var NAME = 'imm_consent';
  var YEAR = 31536000;
  var LIVE = location.hostname.replace(/^www\./, '') === 'immunitet.org';
  var PATH = (document.documentElement.dataset.base || '') + '/';
  var SECURE = location.protocol === 'https:' ? '; Secure' : '';
  var UTM = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term'];
  var FOREIGN = /^(_ym|yandex|ymex|yabs|yuid|roistat|jivo|jv_|mango|mgo|_ga|_gid|imm_utm|imm_goal_)/i;

  var notice = document.getElementById('imm-cookie-consent');
  var waiting = [];
  var opener = null;
  var started = false; // хотя бы один счетчик уже загружен на этой странице

  function cookie(name) {
    var found = document.cookie.split('; ').filter(function (pair) { return pair.indexOf(name + '=') === 0; })[0];
    return found ? decodeURIComponent(found.slice(name.length + 1)) : '';
  }

  function setCookie(name, value, seconds) {
    document.cookie = name + '=' + encodeURIComponent(value) + '; max-age=' + seconds + '; path=' + PATH + '; SameSite=Lax' + SECURE;
  }

  function allowed() { return cookie(NAME) === 'all'; }
  function counting() { return cookie(NAME) !== 'necessary'; }

  function onAllow(fn) {
    if (allowed()) fn();
    else waiting.push(fn);
  }

  // Метки рекламы с адреса, по которому посетитель пришел: после отказа они не сохраняются.
  function rememberUtm() {
    if (cookie('imm_utm')) return;
    var query = location.search;
    if (query.indexOf('utm_') === -1 && document.referrer.indexOf(location.origin + '/') === 0) {
      query = new URL(document.referrer).search;
    }
    var params = new URLSearchParams(query);
    var utm = {};
    UTM.forEach(function (key) {
      var value = (params.get(key) || '').trim().slice(0, 100);
      if (value) utm[key] = value;
    });
    if (Object.keys(utm).length) setCookie('imm_utm', JSON.stringify(utm), 90 * 86400);
  }

  function forgetForeign() {
    var host = location.hostname.replace(/^www\./, '');
    document.cookie.split('; ').forEach(function (pair) {
      var name = pair.split('=')[0];
      if (!FOREIGN.test(name)) return;
      ['', '; domain=' + location.hostname, '; domain=.' + host].forEach(function (domain) {
        [PATH, '/'].forEach(function (path) { document.cookie = name + '=; max-age=0; path=' + path + domain; });
      });
    });
    [window.localStorage, window.sessionStorage].forEach(function (store) {
      Object.keys(store).forEach(function (key) { if (FOREIGN.test(key)) store.removeItem(key); });
    });
  }

  function hide() {
    notice.classList.add('is-hiding');
    window.setTimeout(function () {
      notice.hidden = true;
      notice.classList.remove('is-hiding');
    }, 220);
    if (opener) opener.focus();
    opener = null;
  }

  function open() {
    notice.hidden = false;
    notice.querySelector('[data-cookie-choice="necessary"]').focus();
  }

  function choose(value) {
    setCookie(NAME, value, YEAR);
    hide();
    if (value === 'all') {
      rememberUtm();
      waiting.splice(0).forEach(function (fn) { fn(); });
      return;
    }
    try { forgetForeign(); } catch (e) {}
    // уже запущенные счетчики из страницы не выгрузить, нужна перезагрузка
    if (started) location.reload();
  }

  window.immConsent = { allowed: allowed, counting: counting, onAllow: onAllow, open: open };

  document.addEventListener('click', function (event) {
    var choice = event.target.closest('[data-cookie-choice]');
    if (choice) {
      choose(choice.dataset.cookieChoice);
      return;
    }
    var settings = event.target.closest('[data-cookie-settings]');
    if (settings) {
      opener = settings;
      open();
    }
  });

  if (!cookie(NAME)) notice.hidden = false;
  // счетчик мог успеть записать свои cookie, пока страница перезагружалась после отказа
  if (!counting()) { try { forgetForeign(); } catch (e) {} }

  /* ---------- Видео чужих площадок (разметка: consent_frames в app/consent.php) ---------- */

  function showFrame(button, byClick) {
    var frame = document.createElement('iframe');
    if (!byClick) frame.loading = 'lazy';
    frame.allow = button.dataset.allow || '';
    frame.allowFullscreen = true;
    frame.title = button.dataset.title;
    frame.className = 'imm-video__frame';
    frame.src = button.dataset.immFrame;
    button.replaceWith(frame);
    if (byClick) frame.focus();
  }

  document.addEventListener('click', function (event) {
    var button = event.target.closest('[data-imm-frame]');
    if (button) showFrame(button, true);
  });

  onAllow(function () {
    document.querySelectorAll('[data-imm-frame]').forEach(function (button) { showFrame(button, false); });
  });

  /* ---------- Roistat, Jivo, коллтрекинг Mango: только immunitet.org, пока посетитель не отказался ---------- */

  if (!LIVE) return;

  window.getCookie = function (name) { return cookie(name) || 'nocookie'; };

  window.jivo_onLoadCallback = function () {
    var visit = window.getCookie('roistat_visit');
    if (visit !== 'nocookie') {
      window.jivo_api.setUserToken(visit);
      return;
    }
    window.onRoistatAllModulesLoaded = function () {
      window.roistat.registerOnVisitProcessedCallback(function () {
        window.jivo_api.setUserToken(window.roistat.getVisit());
      });
    };
  };

  function addScript(src, id) {
    var script = document.createElement('script');
    script.async = true;
    if (id) script.id = id;
    script.src = src;
    document.body.appendChild(script);
  }

  function loadRoistat() {
    var id = '315edd08bc73bb405a560bb8652f5c07';
    window.roistatProjectId = id;
    window.roistatHost = 'cloud.roistat.com';
    addScript('https://cloud.roistat.com' + (cookie('roistat_visit')
      ? '/dist/module.js'
      : '/api/site/1.0/' + id + '/init?referrer=' + encodeURIComponent(location.href)));
  }

  function loadJivo() { addScript('https://code.jivosite.com/script/widget/pgAre7J5pu'); }

  function loadMango() {
    window.MangoObject = 'mgo';
    window.mgo = window.mgo || function () { (window.mgo.q = window.mgo.q || []).push(arguments); };
    window.mgo.u = '//widgets.mango-office.ru/widgets/mango.js';
    window.mgo.t = Date.now();
    addScript('https://widgets.mango-office.ru/widgets/mango.js', 'mango-js');
    window.mgo({ calltracking: { id: 28016, elements: [{ numberText: '78126791945' }] } });
  }

  // Один раз: при первом действии посетителя или через delay после загрузки страницы.
  function whenIdle(fn, delay) {
    var done = false;
    function run() {
      if (done) return;
      done = true;
      if (!counting()) return;
      started = true;
      fn();
    }
    function wait() { window.setTimeout(run, delay); }
    if (document.readyState === 'complete') wait();
    else window.addEventListener('load', wait);
    ['scroll', 'click', 'touchstart', 'keydown'].forEach(function (name) {
      window.addEventListener(name, run, { once: true, passive: true });
    });
  }
  window.immConsent.whenIdle = whenIdle;

  function startCounters() {
    whenIdle(loadRoistat, 4500);
    whenIdle(loadMango, 5000);
    whenIdle(loadJivo, 6000);
  }
  if (counting()) startCounters();
  else onAllow(startCounters); // передумал после отказа
})();
