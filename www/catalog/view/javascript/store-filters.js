/*
 * Фильтр каталога (ТЗ, п. 78 и 79): цена, заболевание, воздействие, таймер, аккумулятор,
 * у дополнений аппарат (правка клиента от 24.12).
 * Сами товары прячет и сортирует store-local.js, он подключается раньше.
 * Связь аппаратов с заболеваниями лежит в content/apparaty-filter.json и приходит
 * на страницу в <script id="imm-store-filter-data">. Выбор хранится в адресе страницы.
 */
(() => {
  'use strict';

  const form = document.querySelector('[data-store-filter]');
  if (!form || typeof window.ImmStoreApply !== 'function') return;

  const find = (selector) => form.querySelector(selector);
  const inputMin = find('[data-price-input="min"]');
  const inputMax = find('[data-price-input="max"]');
  const rangeMin = find('[data-price-range="min"]');
  const rangeMax = find('[data-price-range="max"]');
  if (!inputMin || !inputMax || !rangeMin || !rangeMax) return;

  const ranges = find('.imm-store-filter__ranges');
  const condition = find('[data-store-condition]');
  const status = find('[data-store-filter-status]');
  const toggle = find('[data-store-filter-toggle]');
  const toggleCount = find('[data-store-filter-count]');
  const reset = find('[data-store-filter-reset]');
  const note = document.querySelector('[data-store-condition-note]');
  const dataNode = document.getElementById('imm-store-filter-data');
  const data = dataNode ? JSON.parse(dataNode.textContent) : { groups: [], features: {} };
  // дополнения: к какому аппарату подходит товар (content/dopolneniya-filter.json)
  const devices = data.devices || {};
  const devicesAll = Object.values(devices).flat();
  const conditions = new Map();

  const lowerBound = Number.parseInt(rangeMin.min, 10) || 0;
  const upperBound = Number.parseInt(rangeMin.max, 10) || lowerBound;
  let timer;

  const plural = (n, one, few, many) => {
    const d = n % 10;
    const h = n % 100;
    if (d === 1 && h !== 11) return one;
    return d >= 2 && d <= 4 && (h < 12 || h > 14) ? few : many;
  };

  /* ---- цена ---- */
  const clamp = (value) => Math.min(Math.max(value, lowerBound), upperBound);
  const read = (node, fallback) => {
    const value = Number.parseInt(node.value, 10);
    return Number.isFinite(value) ? clamp(value) : fallback;
  };

  const paintTrack = () => {
    if (!ranges) return;
    const spread = Math.max(upperBound - lowerBound, 1);
    const share = (value) => `${((value - lowerBound) / spread) * 100}%`;
    ranges.style.setProperty('--imm-range-start', share(read(rangeMin, lowerBound)));
    ranges.style.setProperty('--imm-range-end', share(read(rangeMax, upperBound)));
  };

  const setPrice = (min, max) => {
    inputMin.value = min;
    rangeMin.value = min;
    inputMax.value = max;
    rangeMax.value = max;
    paintTrack();
  };

  const syncFromRanges = (changed) => {
    let min = read(rangeMin, lowerBound);
    let max = read(rangeMax, upperBound);
    if (min > max) {
      if (changed === 'min') max = min;
      else min = max;
    }
    setPrice(min, max);
  };

  const syncFromNumbers = () => {
    const min = read(inputMin, lowerBound);
    const max = read(inputMax, upperBound);
    setPrice(Math.min(min, max), Math.max(min, max));
  };

  /* ---- заболевание ---- */
  if (condition) {
    data.groups.forEach((group) => {
      const optgroup = document.createElement('optgroup');
      optgroup.label = group.title;
      group.items.forEach((item) => {
        conditions.set(item.id, item);
        optgroup.append(new Option(item.label, item.id));
      });
      condition.append(optgroup);
    });
  }

  /*
   * На компьютере вместо системного списка поле с поиском: 64 заболевания
   * быстрее найти по первым буквам. На телефоне остается обычный select
   * (что показывать, решает store-catalog.css), выбор хранится всегда в нем.
   */
  const picker = find('[data-store-picker]');
  let paintPicker = () => {};
  if (picker && condition) {
    const field = picker.querySelector('input');
    const list = picker.querySelector('[role="listbox"]');
    const options = [];
    const normal = (text) => text.toLowerCase().replace(/ё/g, 'е').trim();
    let current = null;

    const addOption = (host, value, label, group) => {
      const node = document.createElement('div');
      node.className = 'imm-store-picker__option';
      node.id = `imm-store-condition-${value || 'any'}`;
      node.setAttribute('role', 'option');
      node.dataset.value = value;
      node.textContent = label;
      host.append(node);
      options.push({ node, value, text: normal(`${label} ${group}`) });
    };
    addOption(list, '', 'Любое', '');
    data.groups.forEach((group, i) => {
      const host = document.createElement('div');
      const title = document.createElement('div');
      host.setAttribute('role', 'group');
      host.setAttribute('aria-labelledby', `imm-store-condition-group-${i}`);
      title.className = 'imm-store-picker__group';
      title.id = `imm-store-condition-group-${i}`;
      title.textContent = group.title;
      host.append(title);
      group.items.forEach((item) => addOption(host, item.id, item.label, group.title));
      list.append(host);
    });
    const nothing = document.createElement('p');
    nothing.className = 'imm-store-picker__nothing';
    nothing.textContent = 'Такого заболевания в описаниях аппаратов нет';
    nothing.hidden = true;
    list.append(nothing);

    const visible = () => options.filter(({ node }) => !node.hidden);
    const mark = (option) => {
      if (current) current.node.classList.remove('is-current');
      current = option || null;
      if (!current) {
        field.removeAttribute('aria-activedescendant');
        return;
      }
      current.node.classList.add('is-current');
      field.setAttribute('aria-activedescendant', current.node.id);
      // двигаем только сам список, страница и колонка фильтра остаются на месте
      const box = current.node.getBoundingClientRect();
      const area = list.getBoundingClientRect();
      if (box.top < area.top) list.scrollTop -= area.top - box.top;
      if (box.bottom > area.bottom) list.scrollTop += box.bottom - area.bottom;
    };
    const search = (text) => {
      const words = normal(text).split(/\s+/).filter(Boolean);
      options.forEach((option) => {
        option.node.hidden = !words.every((word) => option.text.includes(word));
      });
      list.querySelectorAll('[role="group"]').forEach((host) => {
        host.hidden = !host.querySelector('[role="option"]:not([hidden])');
      });
      nothing.hidden = visible().length > 0;
    };
    const open = () => {
      if (!list.hidden) return;
      search('');
      list.hidden = false;
      field.setAttribute('aria-expanded', 'true');
      field.select();
      mark(options.find(({ value }) => value === condition.value));
    };
    const close = () => {
      list.hidden = true;
      field.setAttribute('aria-expanded', 'false');
      mark(null);
      paintPicker();
    };
    const pick = (option) => {
      condition.value = option.value;
      close();
      update();
    };
    paintPicker = () => {
      const item = conditions.get(condition.value);
      field.value = item ? item.label : '';
      options.forEach(({ node, value }) => node.setAttribute('aria-selected', String(value === condition.value)));
    };

    field.addEventListener('focus', open);
    field.addEventListener('click', open);
    field.addEventListener('blur', close);
    field.addEventListener('input', () => {
      const text = field.value;
      open();
      field.value = text;
      search(text);
      mark(text.trim() ? visible()[0] : null);
    });
    field.addEventListener('keydown', (event) => {
      const shown = visible();
      const step = { ArrowDown: 1, ArrowUp: -1 }[event.key];
      if (step) {
        event.preventDefault();
        if (list.hidden) open();
        else if (shown.length) mark(shown[(shown.indexOf(current) + step + shown.length) % shown.length]);
      } else if (event.key === 'Enter') {
        event.preventDefault();
        if (list.hidden) open();
        else if (current) pick(current);
      } else if (event.key === 'Escape' && !list.hidden) {
        event.preventDefault();
        close();
      }
    });
    // mousedown: клик по списку не должен уводить фокус из поля раньше выбора
    list.addEventListener('mousedown', (event) => event.preventDefault());
    list.addEventListener('click', (event) => {
      const option = options.find(({ node }) => node === event.target);
      if (option) pick(option);
    });
  }

  const titleOf = (slug) => {
    const card = window.ImmStoreItems.find((el) => el.immData.slug === slug);
    return card ? card.immData.title : '';
  };

  const paintCondition = (item) => {
    window.ImmStoreItems.forEach((el) => {
      const best = Boolean(item && item.best && item.best.includes(el.immData.slug));
      let badge = el.querySelector('.imm-store-card__best');
      if (best && !badge) {
        badge = document.createElement('span');
        badge.className = 'imm-store-card__best';
        badge.textContent = 'Предпочтителен';
        el.append(badge);
      } else if (!best && badge) {
        badge.remove();
      }
    });

    if (!note) return;
    note.replaceChildren();
    note.hidden = !item;
    if (!item) return;

    const line = (text, className) => {
      const p = document.createElement('p');
      if (className) p.className = className;
      p.textContent = text;
      note.append(p);
    };
    line(item.label, 'imm-store-note__title');
    line('Показаны аппараты, подходящие при этом состоянии по данным производителя. «Предпочтителен»: его рекомендация.');
    if (item.note) line(item.note);
    (item.remarks || []).forEach((remark) => {
      const names = remark.devices.map(titleOf).filter(Boolean).join(', ');
      if (names) line(`${names}: ${remark.text}.`);
    });
    line('Есть противопоказания, перед применением проконсультируйтесь с врачом.');
  };

  /* ---- применить, записать в адрес ---- */
  const checked = (name) => {
    const node = find(`[name="${name}"]:checked`);
    return node ? node.value : '';
  };
  const hasFeature = (slug, feature) => (data.features[slug] || []).includes(feature);

  const update = () => {
    const min = read(inputMin, lowerBound);
    const max = read(inputMax, upperBound);
    const item = condition ? conditions.get(condition.value) : null;
    const need = ['vibro', 'infrared'].filter((name) => checked(`effect_${name}`));
    const yesNo = ['timer', 'battery'].filter((name) => checked(name));
    const device = devices[checked('apparat')] ? checked('apparat') : '';

    window.ImmStoreParams({
      price_min: min !== lowerBound ? min : null,
      price_max: max !== upperBound ? max : null,
      zabolevanie: item ? item.id : null,
      effect_vibro: checked('effect_vibro'),
      effect_infrared: checked('effect_infrared'),
      timer: checked('timer'),
      battery: checked('battery'),
      apparat: device
    });

    const active = (min !== lowerBound || max !== upperBound ? 1 : 0) + (item ? 1 : 0) + need.length + yesNo.length + (device ? 1 : 0);
    form.classList.toggle('is-active', active > 0);
    if (toggleCount) {
      toggleCount.textContent = active || '';
      toggleCount.hidden = !active;
    }
    paintPicker();
    paintCondition(item);

    window.ImmStoreApply({
      min: min !== lowerBound ? min : null,
      max: max !== upperBound ? max : null,
      first: item && item.best ? item.best : [],
      test: ({ slug }) => (!item || item.devices.includes(slug))
        // манжет в списках нет, они видны при любом аппарате
        && (!device || devices[device].includes(slug) || !devicesAll.includes(slug))
        && need.every((name) => hasFeature(slug, name))
        && yesNo.every((name) => hasFeature(slug, name) === (checked(name) === 'yes'))
    });
  };

  const scheduleUpdate = (delay) => {
    window.clearTimeout(timer);
    timer = window.setTimeout(update, delay);
  };

  const clear = () => {
    window.clearTimeout(timer);
    setPrice(lowerBound, upperBound);
    if (condition) condition.value = '';
    form.querySelectorAll('input[type="checkbox"], input[type="radio"]').forEach((node) => {
      node.checked = node.type === 'radio' && node.value === '';
    });
    update();
  };

  /* ---- состояние из адреса ---- */
  const params = new URLSearchParams(window.location.search);
  const fromUrl = (name, fallback) => {
    const value = Number.parseInt(params.get(name), 10);
    return Number.isFinite(value) ? clamp(value) : fallback;
  };
  const urlMin = fromUrl('price_min', lowerBound);
  const urlMax = fromUrl('price_max', upperBound);
  setPrice(Math.min(urlMin, urlMax), Math.max(urlMin, urlMax));
  if (condition) condition.value = conditions.has(params.get('zabolevanie')) ? params.get('zabolevanie') : '';
  form.querySelectorAll('input[type="checkbox"], input[type="radio"]').forEach((node) => {
    node.checked = node.value === (params.get(node.name) || '');
  });
  form.querySelectorAll('input[type="radio"][value=""]').forEach((node) => {
    if (!checked(node.name)) node.checked = true;
  });

  /* ---- события ---- */
  [inputMin, inputMax].forEach((node) => {
    node.addEventListener('keydown', (event) => {
      if (['e', 'E', '+', '-', '.', ','].includes(event.key)) event.preventDefault();
    });
    node.addEventListener('input', () => scheduleUpdate(600));
    node.addEventListener('change', () => {
      syncFromNumbers();
      scheduleUpdate(0);
    });
  });
  rangeMin.addEventListener('input', () => {
    syncFromRanges('min');
    scheduleUpdate(120);
  });
  rangeMax.addEventListener('input', () => {
    syncFromRanges('max');
    scheduleUpdate(120);
  });
  form.querySelectorAll('input[type="checkbox"], input[type="radio"], select').forEach((node) => {
    node.addEventListener('change', () => scheduleUpdate(0));
  });
  form.addEventListener('submit', (event) => {
    event.preventDefault();
    syncFromNumbers();
    scheduleUpdate(0);
  });
  if (reset) {
    reset.addEventListener('click', (event) => {
      event.preventDefault();
      clear();
    });
  }
  document.addEventListener('imm-store:reset', clear);
  document.addEventListener('imm-store:applied', (event) => {
    const { shown, total } = event.detail;
    if (status) status.textContent = `${plural(shown, 'Показан', 'Показаны', 'Показано')} ${shown} из ${total}`;
  });

  if (toggle) {
    toggle.addEventListener('click', () => {
      const open = form.classList.toggle('is-open');
      toggle.setAttribute('aria-expanded', String(open));
    });
  }

  /* ---- закрепление: отступ равен настоящей высоте липкой шапки ---- */
  const header = document.querySelector('.header-container');
  const shop = form.closest('.imm-store__shop');
  if (header && shop) {
    const measure = () => shop.style.setProperty('--imm-store-header', `${Math.round(header.getBoundingClientRect().height)}px`);
    measure();
    if (window.ResizeObserver) new ResizeObserver(measure).observe(header);
  }

  update();
})();
