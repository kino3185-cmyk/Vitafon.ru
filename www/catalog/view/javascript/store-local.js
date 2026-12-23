/*
 * Каталог товаров без движка: сортировка, поиск и фильтр прямо в браузере.
 * Все товары раздела уже есть на странице, сервер не нужен.
 * Цена, рейтинг и название берутся из самой карточки. Поля фильтра слева
 * живут в store-filters.js и передают сюда условия через ImmStoreApply.
 * Поиск и сортировка записываются в адрес: ссылку можно сохранить и отправить.
 */
(function () {
  var grid = document.getElementById('imm-store-product-list');
  if (!grid) return;

  var items = Array.prototype.slice.call(grid.querySelectorAll('.imm-store__grid-item'));
  // test: условие фильтра для карточки, first: какие товары показать первыми
  var state = { sort: 'default', q: '', min: null, max: null, test: null, first: [] };

  var empty = document.createElement('div');
  empty.className = 'imm-store__empty-local';
  empty.innerHTML = '<p>По этим условиям товаров нет. Попробуйте изменить поиск или фильтр.</p>' +
    '<button type="button" class="imm-store__empty-reset">Показать все товары</button>';
  empty.hidden = true;
  grid.parentNode.insertBefore(empty, grid.nextSibling);

  items.forEach(function (el, i) {
    var price = el.querySelector('.price-new');
    var rating = el.querySelector('.rating span');
    var link = el.querySelector('.description a[href]');
    el.immData = {
      order: i,
      slug: link ? link.pathname.replace(/\/+$/, '').split('/').pop() : '',
      title: link ? link.textContent.trim() : '',
      price: price ? parseInt(price.textContent.replace(/\D/g, ''), 10) || 0 : 0,
      rating: rating ? parseFloat(rating.textContent.replace(',', '.')) || 0 : 0,
      name: link ? link.textContent.trim().toLowerCase() : ''
    };
  });

  var compare = {
    'default': function (a, b) {
      return (state.first.indexOf(b.slug) !== -1) - (state.first.indexOf(a.slug) !== -1) || a.order - b.order;
    },
    'price-asc': function (a, b) { return a.price - b.price || a.order - b.order; },
    'price-desc': function (a, b) { return b.price - a.price || a.order - b.order; },
    'rating': function (a, b) { return b.rating - a.rating || a.order - b.order; }
  };

  function apply() {
    var words = state.q.toLowerCase().split(/\s+/).filter(Boolean);
    var shown = 0;
    items.slice().sort(function (a, b) {
      return (compare[state.sort] || compare['default'])(a.immData, b.immData);
    }).forEach(function (el) {
      var d = el.immData;
      var ok = words.every(function (w) { return d.name.indexOf(w) !== -1; }) &&
        (state.min === null || d.price >= state.min) &&
        (state.max === null || d.price <= state.max) &&
        (!state.test || state.test(d));
      el.hidden = !ok;
      if (ok) shown += 1;
      grid.appendChild(el);
    });
    empty.hidden = shown > 0;
    document.dispatchEvent(new CustomEvent('imm-store:applied', { detail: { shown: shown, total: items.length } }));
  }

  window.ImmStoreItems = items;
  window.ImmStoreApply = function (patch) {
    for (var k in patch) state[k] = patch[k];
    apply();
  };

  // пустое значение убирает параметр из адреса, чужие метки (utm и т. п.) не трогаем
  window.ImmStoreParams = function (patch) {
    var url = new URL(window.location.href);
    for (var k in patch) {
      if (patch[k] === null || patch[k] === '') url.searchParams.delete(k);
      else url.searchParams.set(k, patch[k]);
    }
    if (url.href !== window.location.href) window.history.replaceState(window.history.state, '', url);
  };

  var params = new URLSearchParams(window.location.search);
  var sort = document.getElementById('input-sort');
  var input = document.getElementById('input-store-search');
  var button = document.getElementById('button-store-search');

  function setSearch() {
    var q = input ? input.value.trim() : '';
    window.ImmStoreParams({ search: q });
    window.ImmStoreApply({ q: q });
  }

  function setSort() {
    window.ImmStoreParams({ sort: sort.value === 'default' ? null : sort.value });
    window.ImmStoreApply({ sort: sort.value });
  }

  if (sort) {
    sort.value = compare.hasOwnProperty(params.get('sort')) ? params.get('sort') : 'default';
    state.sort = sort.value;
    sort.addEventListener('change', setSort);
  }
  if (input) {
    input.value = params.get('search') || '';
    state.q = input.value.trim();
    input.addEventListener('input', setSearch);
    // поиск по товарам на странице вместо перехода на сервер
    document.addEventListener('keydown', function (e) {
      if (e.target === input && e.key === 'Enter') {
        e.preventDefault();
        e.stopImmediatePropagation();
        setSearch();
      }
    }, true);
  }
  if (button) {
    document.addEventListener('click', function (e) {
      if (button.contains(e.target)) {
        e.preventDefault();
        e.stopImmediatePropagation();
        setSearch();
      }
    }, true);
  }

  empty.querySelector('button').addEventListener('click', function () {
    if (input) {
      input.value = '';
      setSearch();
    }
    document.dispatchEvent(new CustomEvent('imm-store:reset'));
    if (input) input.focus({ preventScroll: true });
  });

  apply();
})();
