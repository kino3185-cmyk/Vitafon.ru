/**
 * Раздел блога: сортировка, поиск по статьям раздела и кнопка "Показать еще"
 * (ТЗ, п. 15-16). Все статьи уже на странице, скрипт только показывает нужные.
 */
(function () {
  'use strict';
  var PAGE = 12;
  var grid = document.getElementById('imm-catalog-grid');
  if (!grid) return;
  var more = document.querySelector('[data-blog-more]');
  var empty = document.querySelector('[data-blog-empty]');
  var sort = document.getElementById('input-sort');
  var search = document.getElementById('input-search');
  var searchButton = document.getElementById('button-search');
  var cards = Array.prototype.slice.call(grid.querySelectorAll('.imm-catalog__card')).map(function (el, index) {
    var time = el.querySelector('time');
    var m = time ? time.textContent.match(/(\d{2})\.(\d{2})\.(\d{4})/) : null;
    var title = el.querySelector('.imm-catalog__card-title');
    var excerpt = el.querySelector('.imm-catalog__card-excerpt');
    return {
      el: el, index: index,
      date: m ? Number(m[3] + m[2] + m[1]) : 0,
      views: Number(el.getAttribute('data-views') || 0),
      title: title ? title.textContent.trim() : '',
      text: ((title ? title.textContent : '') + ' ' + (excerpt ? excerpt.textContent : '')).toLowerCase()
    };
  });
  var shown = PAGE;
  var list = cards;

  function order(a, b) {
    switch (sort ? sort.value : 'new') {
      case 'old': return a.date - b.date || a.index - b.index;
      case 'popular': return b.views - a.views || a.index - b.index;
      case 'name': return a.title.localeCompare(b.title, 'ru');
      default: return b.date - a.date || a.index - b.index;
    }
  }

  function apply() {
    var query = search ? search.value.trim().toLowerCase() : '';
    list = cards.filter(function (c) { return !query || c.text.indexOf(query) !== -1; }).sort(order);
    cards.forEach(function (c) { c.el.hidden = true; });
    list.forEach(function (c, i) {
      grid.appendChild(c.el);
      c.el.hidden = i >= shown;
    });
    var rest = list.length - shown;
    if (more) {
      more.hidden = rest <= 0;
      more.textContent = 'Показать еще (показаны ' + Math.min(shown, list.length) + ' из ' + list.length + ')';
    }
    if (empty) empty.hidden = list.length > 0;
  }

  if (more) more.addEventListener('click', function () {
    var first = list[shown];
    shown += PAGE;
    apply();
    var link = first && first.el;
    if (link) link.focus({ preventScroll: true });
  });
  if (sort) sort.addEventListener('change', function () { shown = PAGE; apply(); });
  var timer;
  if (search) {
    search.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(function () { shown = PAGE; apply(); }, 200); });
    search.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); shown = PAGE; apply(); } });
  }
  if (searchButton) searchButton.addEventListener('click', function () { shown = PAGE; apply(); });

  // Возврат из статьи кнопкой "Назад": список, сортировка, поиск и место на странице как были
  var KEY = 'imm-blog:' + location.pathname;
  window.addEventListener('pagehide', function () {
    try {
      sessionStorage.setItem(KEY, JSON.stringify({ shown: shown, sort: sort ? sort.value : '', search: search ? search.value : '', y: window.scrollY }));
    } catch (e) { /* без хранилища список просто откроется с начала */ }
  });
  var nav = window.performance && performance.getEntriesByType ? performance.getEntriesByType('navigation')[0] : null;
  var saved = null;
  if (nav && (nav.type === 'back_forward' || nav.type === 'reload')) {
    try { saved = JSON.parse(sessionStorage.getItem(KEY)); } catch (e) { saved = null; }
  }
  if (saved) {
    shown = Math.max(PAGE, Number(saved.shown) || PAGE);
    if (sort && saved.sort) sort.value = saved.sort;
    if (search) search.value = saved.search || '';
  }
  apply();
  if (saved && saved.y) {
    var moved = false;
    ['wheel', 'touchstart', 'keydown', 'pointerdown'].forEach(function (type) {
      window.addEventListener(type, function () { moved = true; }, { once: true, passive: true });
    });
    var restore = function () { if (!moved) window.scrollTo({ top: saved.y, behavior: 'instant' }); };
    restore();
    window.addEventListener('load', function () { restore(); setTimeout(restore, 60); });
  }
})();

/**
 * Корневой раздел блога: по клику на плашку раскрывается список ее статей
 * во всю ширину под строкой (ТЗ, п. 13). Открыт один пункт за раз.
 * Уголок панели встает под центр нажатой плашки, раскрытие плавное.
 */
(function () {
  'use strict';
  var box = document.querySelector('[data-blog-acc]');
  if (!box) return;
  var tiles = Array.prototype.slice.call(box.querySelectorAll('[data-acc-tile]'));
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)');
  function panelOf(tile) { return document.getElementById(tile.getAttribute('aria-controls')); }
  function placeCaret(tile) {
    var panel = panelOf(tile);
    if (!panel || panel.hidden) return;
    var t = tile.getBoundingClientRect();
    var p = panel.getBoundingClientRect();
    panel.style.setProperty('--caret-x', Math.round(t.left + t.width / 2 - p.left) + 'px');
  }
  function animate(panel, open, done) {
    if (reduce.matches || !panel.animate) { done(); return; }
    var h = panel.offsetHeight;
    var frames = open
      ? [{ height: '0px', opacity: 0 }, { height: h + 'px', opacity: 1 }]
      : [{ height: h + 'px', opacity: 1 }, { height: '0px', opacity: 0 }];
    panel.style.overflow = 'hidden';
    var run = panel.animate(frames, { duration: open ? 260 : 180, easing: 'cubic-bezier(.2,.7,.2,1)' });
    run.onfinish = function () { panel.style.overflow = ''; done(); };
  }
  function set(tile, open) {
    var panel = panelOf(tile);
    if (!panel || (tile.getAttribute('aria-expanded') === 'true') === open) return;
    tile.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (open) {
      panel.hidden = false;
      placeCaret(tile);
      animate(panel, true, function () {});
    } else {
      animate(panel, false, function () { if (tile.getAttribute('aria-expanded') !== 'true') panel.hidden = true; });
    }
  }
  tiles.forEach(function (tile) {
    tile.addEventListener('click', function () {
      var open = tile.getAttribute('aria-expanded') !== 'true';
      tiles.forEach(function (other) {
        if (other !== tile && other.getAttribute('aria-expanded') === 'true') {
          // соседний открытый пункт закрываем сразу, без анимации: иначе строки прыгают
          other.setAttribute('aria-expanded', 'false');
          panelOf(other).hidden = true;
        }
      });
      set(tile, open);
      if (open) {
        var panel = panelOf(tile);
        var bottom = tile.getBoundingClientRect().top + panel.scrollHeight + tile.offsetHeight + 24;
        if (bottom > window.innerHeight) {
          window.scrollBy({ top: Math.min(bottom - window.innerHeight, tile.getBoundingClientRect().top - 110), behavior: reduce.matches ? 'auto' : 'smooth' });
        }
      }
    });
  });
  window.addEventListener('resize', function () {
    tiles.forEach(function (tile) { if (tile.getAttribute('aria-expanded') === 'true') placeCaret(tile); });
  }, { passive: true });
})();
