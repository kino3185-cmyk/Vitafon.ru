(() => {
  'use strict';

  const init = () => {
    const form = document.querySelector('[data-store-filter]');

    if (!form || form.dataset.storeFilterBound === 'true') return;

    const inputMin = form.querySelector('[data-price-input="min"]');
    const inputMax = form.querySelector('[data-price-input="max"]');
    const rangeMin = form.querySelector('[data-price-range="min"]');
    const rangeMax = form.querySelector('[data-price-range="max"]');
    const track = form.querySelector('[data-price-track]');
    const status = form.querySelector('[data-store-filter-status]');

    if (!inputMin || !inputMax || !rangeMin || !rangeMax) return;

    form.dataset.storeFilterBound = 'true';

    const lowerBound = Number.parseInt(rangeMin.min, 10) || 0;
    const upperBound = Number.parseInt(rangeMin.max, 10) || lowerBound;
    let timer;
    let request;

    const clamp = (value) => Math.min(Math.max(value, lowerBound), upperBound);
    const read = (node, fallback) => {
      const value = Number.parseInt(node.value, 10);
      return Number.isFinite(value) ? clamp(value) : fallback;
    };

    const paintTrack = () => {
      const host = track ? track.parentElement : form.querySelector('.imm-store-filter__ranges');
      if (!host) return;

      const min = read(rangeMin, lowerBound);
      const max = read(rangeMax, upperBound);
      const spread = Math.max(upperBound - lowerBound, 1);
      const start = ((min - lowerBound) / spread) * 100;
      const end = ((max - lowerBound) / spread) * 100;

      host.style.setProperty('--imm-range-start', `${start}%`);
      host.style.setProperty('--imm-range-end', `${end}%`);
      if (track) track.style.removeProperty('background');
    };

    const syncFromRanges = (changed) => {
      let min = read(rangeMin, lowerBound);
      let max = read(rangeMax, upperBound);

      if (min > max) {
        if (changed === 'min') max = min;
        else min = max;
      }

      rangeMin.value = min;
      rangeMax.value = max;
      inputMin.value = min;
      inputMax.value = max;
      paintTrack();
    };

    const syncFromNumbers = () => {
      let min = read(inputMin, lowerBound);
      let max = read(inputMax, upperBound);

      if (min > max) [min, max] = [max, min];

      inputMin.value = min;
      inputMax.value = max;
      rangeMin.value = min;
      rangeMax.value = max;
      paintTrack();
    };

    const buildUrl = () => {
      const url = new URL(form.action, window.location.origin);
      const params = new URLSearchParams();
      const formData = new FormData(form);
      const min = read(inputMin, lowerBound);
      const max = read(inputMax, upperBound);

      for (const [name, value] of formData.entries()) {
        if (name === 'price_min' || name === 'price_max') continue;
        if (value !== '') params.append(name, value);
      }

      if (min !== lowerBound) params.set('price_min', String(min));
      if (max !== upperBound) params.set('price_max', String(max));

      url.search = params.toString();
      return url;
    };

    // Фильтр работает в браузере (store-local.js), без запроса на сервер
    const updateProducts = () => {
      const min = read(inputMin, lowerBound);
      const max = read(inputMax, upperBound);
      if (typeof window.ImmStoreApply === 'function') {
        window.ImmStoreApply({
          min: min !== lowerBound ? min : null,
          max: max !== upperBound ? max : null
        });
      }
    };

    const scheduleUpdate = (delay = 220) => {
      window.clearTimeout(timer);
      timer = window.setTimeout(updateProducts, delay);
    };

    const sanitizeNumber = (node) => {
      node.value = node.value.replace(/[^0-9]/g, '');
    };

    [inputMin, inputMax].forEach((node) => {
      node.addEventListener('keydown', (event) => {
        if (['e', 'E', '+', '-', '.', ','].includes(event.key)) event.preventDefault();
      });
      node.addEventListener('input', () => {
        sanitizeNumber(node);
        scheduleUpdate(600);
      });
      node.addEventListener('change', () => {
        syncFromNumbers();
        scheduleUpdate(0);
      });
    });

    rangeMin.addEventListener('input', () => {
      syncFromRanges('min');
      scheduleUpdate(280);
    });
    rangeMax.addEventListener('input', () => {
      syncFromRanges('max');
      scheduleUpdate(280);
    });

    form.querySelectorAll('input[type="checkbox"], input[type="radio"]').forEach((node) => {
      node.addEventListener('change', () => scheduleUpdate(120));
    });

    form.addEventListener('submit', (event) => {
      event.preventDefault();
      syncFromNumbers();
      scheduleUpdate(0);
    });

    paintTrack();

    if (window.MutationObserver) {
      const themeObserver = new MutationObserver(paintTrack);
      themeObserver.observe(document.documentElement, {
        attributes: true,
        attributeFilter: ['data-theme']
      });
    }
  };

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, { once: true });
  else init();
})();
