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
      more.textContent = 'Показать еще' + (rest > 0 ? ' (' + Math.min(rest, PAGE) + ' из ' + rest + ')' : '');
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
  apply();
})();

/**
 * Корневой раздел блога: по клику на плашку раскрывается список ее статей
 * во всю ширину под строкой (ТЗ, п. 13). Открыт один пункт за раз.
 */
(function () {
  'use strict';
  var box = document.querySelector('[data-blog-acc]');
  if (!box) return;
  var tiles = Array.prototype.slice.call(box.querySelectorAll('[data-acc-tile]'));
  function set(tile, open) {
    var panel = document.getElementById(tile.getAttribute('aria-controls'));
    tile.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (panel) panel.hidden = !open;
  }
  tiles.forEach(function (tile) {
    tile.addEventListener('click', function () {
      var open = tile.getAttribute('aria-expanded') !== 'true';
      tiles.forEach(function (other) { if (other !== tile) set(other, false); });
      set(tile, open);
      if (open) {
        var panel = document.getElementById(tile.getAttribute('aria-controls'));
        var r = panel.getBoundingClientRect();
        if (r.bottom > window.innerHeight) {
          var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
          window.scrollBy({ top: Math.min(r.bottom - window.innerHeight + 24, tile.getBoundingClientRect().top - 110), behavior: reduce ? 'auto' : 'smooth' });
        }
      }
    });
  });
})();
