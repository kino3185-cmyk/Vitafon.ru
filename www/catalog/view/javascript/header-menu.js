/**
 * Меню шапки "Научная основа" и "Лечение заболеваний" (ТЗ, п. 75).
 * Слева подразделы, справа статьи выбранного подраздела. Списки приходят одним
 * файлом menu-articles.php при первом обращении к меню.
 *
 * Компьютер (от 1440px): подраздел выбирается наведением и фокусом, клик ведет в раздел.
 * Телефон и планшет: первое нажатие раскрывает статьи под подразделом, второе сворачивает.
 * Открытием самой панели управляет общий скрипт подвала.
 */
(function () {
  'use strict';
  var nav = document.getElementById('menu');
  var menus = Array.prototype.slice.call(document.querySelectorAll('[data-imm-menu]'));
  if (!nav || !menus.length) return;

  var base = document.documentElement.getAttribute('data-base') || '';
  var desktop = window.matchMedia('(min-width: 1440px)');
  var SELECT_DELAY = 60;   // короткая задержка, чтобы списки не мелькали
  var AIM_DELAY = 350;     // курсор идет по диагонали к статьям: выбор держим
  var request = null;

  function el(tag, className, text) {
    var node = document.createElement(tag);
    if (className) node.className = className;
    if (text) node.textContent = text;
    return node;
  }

  /* ---------- Один раздел меню ---------- */
  function setup(menu, menuIndex) {
    var topicsBox = menu.querySelector('.imm-menu__topics');
    var items = Array.prototype.slice.call(menu.querySelectorAll('.imm-menu__item')).map(function (li, i) {
      var link = li.querySelector('.imm-menu__topic');
      var list = el('div', 'imm-menu__list');
      list.id = 'imm-menu-' + menuIndex + '-' + i;
      list.appendChild(el('p', 'imm-menu__note', 'Загружаем статьи'));
      li.appendChild(list);
      link.setAttribute('aria-controls', list.id);
      return { li: li, link: link, list: list };
    });
    var current = null;
    var timer = null;
    var trail = [];

    function select(item) {
      clearTimeout(timer);
      if (current === item) return;
      if (current) {
        current.li.classList.remove('is-current');
        current.link.setAttribute('aria-expanded', 'false');
      }
      current = item;
      if (!item) return;
      item.li.classList.add('is-current');
      item.link.setAttribute('aria-expanded', 'true');
      // обложки грузим, только когда список открыли
      item.list.querySelectorAll('img[data-src]').forEach(function (img) {
        img.src = img.getAttribute('data-src');
        img.removeAttribute('data-src');
      });
    }

    function applyMode() {
      items.forEach(function (item) {
        item.link.setAttribute('aria-expanded', 'false');
        item.li.classList.remove('is-current');
        // на телефоне подраздел раскрывает список, а не ведет на страницу
        if (desktop.matches) item.link.removeAttribute('role');
        else item.link.setAttribute('role', 'button');
      });
      current = null;
      if (desktop.matches) select(items[0]);
      fit();
    }

    /** Высота панели по самому длинному списку: при смене подраздела она не прыгает. */
    function fit() {
      var height = 0;
      if (desktop.matches) {
        items.forEach(function (item) { height = Math.max(height, item.list.offsetHeight); });
      }
      menu.style.setProperty('--menu-list-height', height + 'px');
    }

    /** Курсор движется к списку статей: внутри треугольника "точка - углы списка". */
    function aiming(point) {
      if (!current || trail.length < 2) return false;
      var from = trail[0];
      var box = current.list.getBoundingClientRect();
      if (point.x <= from.x) return false;
      function slope(a, x, y) { return (y - a.y) / (x - a.x); }
      return slope(point, box.left, box.top) < slope(from, box.left, box.top)
        && slope(point, box.left, box.bottom) > slope(from, box.left, box.bottom);
    }

    topicsBox.addEventListener('mousemove', function (event) {
      trail.push({ x: event.clientX, y: event.clientY });
      if (trail.length > 4) trail.shift();
    });
    // ушли на список статей или из колонки: отложенный выбор отменяем
    topicsBox.addEventListener('mouseleave', function () { clearTimeout(timer); trail = []; });

    items.forEach(function (item) {
      var touched = false;
      item.list.addEventListener('mouseenter', function () { clearTimeout(timer); });
      item.link.addEventListener('mouseenter', function (event) {
        if (!desktop.matches) return;
        clearTimeout(timer);
        var delay = aiming({ x: event.clientX, y: event.clientY }) ? AIM_DELAY : SELECT_DELAY;
        timer = setTimeout(function () { select(item); }, delay);
      });
      item.link.addEventListener('focus', function () {
        // фокус от мыши и пальца обрабатывает наведение и нажатие
        if (desktop.matches && item.link.matches(':focus-visible')) select(item);
      });
      item.link.addEventListener('pointerdown', function (event) {
        touched = event.pointerType !== 'mouse' && current !== item;
      });
      item.link.addEventListener('click', function (event) {
        if (event.ctrlKey || event.metaKey || event.shiftKey) return;
        if (desktop.matches) {
          if (touched) { event.preventDefault(); select(item); }
          touched = false;
          return;
        }
        event.preventDefault();
        toggle(item);
      });
      item.link.addEventListener('keydown', function (event) {
        if (event.key === ' ' && !desktop.matches) { event.preventDefault(); toggle(item); }
        if (event.key === 'ArrowRight') {
          var first = item.list.querySelector('a');
          if (first && current === item) { event.preventDefault(); first.focus(); }
        }
      });
      item.list.addEventListener('keydown', function (event) {
        if (event.key === 'ArrowLeft') { event.preventDefault(); item.link.focus(); }
      });
    });

    /** Телефон: открыт один список, нажатый подраздел остается на месте под пальцем. */
    function toggle(item) {
      var panel = menu.closest('.mmr-mega-panel');
      var before = item.link.getBoundingClientRect().top;
      select(current === item ? null : item);
      if (panel) panel.scrollTop += item.link.getBoundingClientRect().top - before;
    }

    function fill(data) {
      items.forEach(function (item) {
        var href = item.link.getAttribute('href');
        var topic = data && data[href];
        item.list.textContent = '';
        if (topic && topic.items.length) {
          item.list.appendChild(el('span', 'imm-mega-editorial__label', 'Статьи'));
          var ul = el('ul', 'imm-menu__articles');
          topic.items.forEach(function (article) {
            var li = el('li');
            var a = el('a', 'imm-menu__article');
            var thumb = el('span', 'imm-menu__thumb');
            a.href = article[0];
            if (article[2]) {
              var img = el('img');
              img.alt = '';
              img.width = 72;
              img.height = 54;
              img.setAttribute('data-src', article[2]);
              thumb.appendChild(img);
            }
            a.appendChild(thumb);
            a.appendChild(el('span', 'imm-menu__title', article[1]));
            li.appendChild(a);
            ul.appendChild(li);
          });
          item.list.appendChild(ul);
        }
        var all = el('a', 'imm-menu__all', 'Все статьи раздела');
        all.href = href;
        if (topic) {
          all.appendChild(document.createTextNode(' '));
          all.appendChild(el('span', 'imm-menu__count', String(topic.count)));
        }
        item.list.appendChild(all);
      });
      var open = current;
      current = null;
      select(open);
      fit();
    }

    applyMode();
    desktop.addEventListener('change', applyMode);
    window.addEventListener('resize', fit);
    return { fill: fill };
  }

  var parts = menus.map(setup);

  /* ---------- Загрузка списков: один раз, при первом обращении к меню ---------- */
  function load() {
    if (request) return;
    request = fetch(base + '/menu-articles.php')
      .then(function (response) {
        if (!response.ok) throw new Error(response.status);
        return response.json();
      })
      .catch(function () { return null; }) // без списков остаются ссылки на разделы
      .then(function (data) { parts.forEach(function (part) { part.fill(data); }); });
  }
  ['pointerenter', 'focusin', 'touchstart'].forEach(function (type) {
    nav.addEventListener(type, load, { once: true, passive: true });
  });
  document.querySelectorAll('.mmr-menu-toggle').forEach(function (button) {
    button.addEventListener('click', load, { once: true });
  });

  /* ---------- Пункты верхней строки: палец и клавиатура ---------- */
  nav.querySelectorAll('.navbar-nav > li.dropdown').forEach(function (li) {
    var link = li.querySelector(':scope > a');
    var opensFirst = false;
    // большой сенсорный экран: первое касание открывает меню, второе ведет в раздел
    link.addEventListener('pointerdown', function (event) {
      opensFirst = desktop.matches && event.pointerType !== 'mouse' && !li.classList.contains('open');
    });
    link.addEventListener('click', function (event) {
      if (opensFirst) event.preventDefault();
      opensFirst = false;
    });
    link.addEventListener('keydown', function (event) {
      if (event.key !== 'ArrowDown' || !desktop.matches) return;
      event.preventDefault();
      li.classList.remove('is-dismissed');
      li.dispatchEvent(new FocusEvent('focusin', { bubbles: true }));
      var first = li.querySelector('.mmr-mega-panel .imm-menu__topic, .mmr-mega-panel .mmr-simple-mega a');
      // панель появляется плавно, и ссылка в ней принимает фокус не сразу
      var tries = 0;
      (function focusFirst() {
        if (!first || (document.activeElement !== link && tries)) return;
        first.focus();
        if (document.activeElement !== first && tries++ < 30) window.requestAnimationFrame(focusFirst);
      })();
    });
    li.addEventListener('mouseenter', function () { li.classList.remove('is-dismissed'); });
    li.addEventListener('focusout', function (event) {
      if (!li.contains(event.relatedTarget)) {
        li.classList.remove('is-dismissed');
        // Tab увел фокус дальше по странице: панель закрываем
        if (event.relatedTarget && desktop.matches && !li.matches(':hover')) li.dispatchEvent(new MouseEvent('mouseleave'));
      }
    });
  });

  /** Esc: закрыть панель и вернуть фокус на ее пункт. */
  function dismiss(li) {
    if (desktop.matches) {
      li.querySelector(':scope > a').focus();
      li.classList.add('is-dismissed');
      li.classList.remove('open');
      li.dispatchEvent(new MouseEvent('mouseleave'));
    } else {
      var toggle = li.querySelector('.mmr-mega-toggle');
      if (li.querySelector('.mmr-mega-panel').classList.contains('show')) toggle.click();
      toggle.focus();
    }
  }
  /** Стрелки вверх и вниз: по подразделам, по статьям списка или по ссылкам простого меню. */
  function moveFocus(from, step) {
    var group = from.closest('.imm-menu__list') || from.closest('.imm-menu__topics') || from.closest('.mmr-simple-mega');
    if (!group) return false;
    var selector = group.classList.contains('imm-menu__topics') ? '.imm-menu__topic' : 'a';
    var links = Array.prototype.slice.call(group.querySelectorAll(selector)).filter(function (a) { return a.offsetParent !== null; });
    var next = links[links.indexOf(from) + step];
    if (next) next.focus();
    return true;
  }
  // Ловим на window до остальных: обработчик Bootstrap на document ищет в панели
  // свою кнопку, не находит и падает с ошибкой.
  window.addEventListener('keydown', function (event) {
    if (['Escape', 'ArrowUp', 'ArrowDown'].indexOf(event.key) === -1 || !event.target.closest) return;
    var panel = event.target.closest('#menu .mmr-mega-panel');
    if (!panel) return;
    event.stopPropagation();
    if (event.key === 'Escape') dismiss(panel.closest('li.dropdown'));
    else if (moveFocus(event.target, event.key === 'ArrowDown' ? 1 : -1)) event.preventDefault();
  }, true);
  // Меню открыто мышью, фокус снаружи: общий скрипт ставит фокус на пункт, и панель
  // из-за фокуса открывалась снова. Слушаем window, чтобы сработать после него.
  window.addEventListener('keydown', function (event) {
    var li = event.key === 'Escape' && desktop.matches && document.activeElement
      && document.activeElement.closest('#menu .navbar-nav > li.dropdown');
    if (li) dismiss(li);
  });
})();
