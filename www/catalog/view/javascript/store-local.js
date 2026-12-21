/*
 * Каталог товаров без движка: сортировка, поиск и фильтр по цене прямо в браузере.
 * Все товары раздела уже есть на странице, сервер не нужен.
 * Цена, рейтинг и название берутся из самой карточки.
 */
(function () {
  var grid = document.getElementById('imm-store-product-list');
  if (!grid) return;

  var items = Array.prototype.slice.call(grid.querySelectorAll('.imm-store__grid-item'));
  var state = { sort: 'default', q: '', min: null, max: null };
  var empty = document.createElement('p');
  empty.className = 'imm-store__empty-local';
  empty.textContent = 'По вашему запросу товаров нет. Попробуйте изменить запрос или цену.';
  empty.hidden = true;
  grid.parentNode.insertBefore(empty, grid.nextSibling);

  items.forEach(function (el, i) {
    var price = el.querySelector('.price-new');
    var rating = el.querySelector('.rating span');
    var name = el.querySelector('h4');
    el.immData = {
      order: i,
      price: price ? parseInt(price.textContent.replace(/\D/g, ''), 10) || 0 : 0,
      rating: rating ? parseFloat(rating.textContent.replace(',', '.')) || 0 : 0,
      name: name ? name.textContent.trim().toLowerCase() : ''
    };
  });

  var compare = {
    'default': function (a, b) { return a.order - b.order; },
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
        (state.max === null || d.price <= state.max);
      el.hidden = !ok;
      if (ok) shown += 1;
      grid.appendChild(el);
    });
    empty.hidden = shown > 0;
  }

  window.ImmStoreApply = function (patch) {
    for (var k in patch) state[k] = patch[k];
    apply();
  };

  var sort = document.getElementById('input-sort');
  if (sort) {
    sort.addEventListener('change', function () { window.ImmStoreApply({ sort: sort.value }); });
  }

  var input = document.getElementById('input-store-search');
  var button = document.getElementById('button-store-search');
  if (input) {
    input.addEventListener('input', function () { window.ImmStoreApply({ q: input.value.trim() }); });
    // поиск по товарам на странице вместо перехода на сервер
    document.addEventListener('keydown', function (e) {
      if (e.target === input && e.key === 'Enter') {
        e.preventDefault();
        e.stopImmediatePropagation();
        window.ImmStoreApply({ q: input.value.trim() });
      }
    }, true);
  }
  if (button) {
    document.addEventListener('click', function (e) {
      if (button.contains(e.target)) {
        e.preventDefault();
        e.stopImmediatePropagation();
        window.ImmStoreApply({ q: input ? input.value.trim() : '' });
      }
    }, true);
  }
})();
