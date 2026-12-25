<?php require_once ROOT . '/app/menu.php'; ?>
<link href="<?= B ?>/catalog/view/stylesheet/header-menu.css" rel="stylesheet"/>
<script src="<?= B ?>/catalog/view/javascript/header-menu.js"></script>
<div id="container">
<div id="alert"></div>
<div class="header-container mmr-header">
<div class="container">
<div class="mmr-head-row">
<div class="mmr-head-left">
<button aria-expanded="false" aria-label="Открыть меню" class="mmr-menu-toggle" type="button">
<span aria-hidden="true" class="mmr-menu-toggle__icon"><i class="fa-solid fa-bars"></i><i class="fa-solid fa-xmark"></i></span>
</button>
<button aria-label="Включить тёмную тему" aria-pressed="false" class="imm-theme-toggle imm-theme-toggle--rail" data-label-dark="Включить тёмную тему" data-label-light="Включить светлую тему" data-title-dark="Тёмная тема" data-title-light="Светлая тема" type="button">
<i aria-hidden="true" class="fa-solid fa-circle-half-stroke imm-theme-toggle__moon"></i>
<i aria-hidden="true" class="fa-regular fa-sun imm-theme-toggle__sun"></i>
</button>
</div>
<div class="mmr-brand" id="logo">
<a href="<?= B ?>/">
<img alt="ИММУНИТЕТ.ОРГ" class="mmr-brand__logo mmr-brand__logo--light" src="<?= B ?>/image/catalog/immunitet-logo-logotypus.webp" title="ИММУНИТЕТ.ОРГ"/>
<img alt="" aria-hidden="true" class="mmr-brand__logo mmr-brand__logo--dark" src="<?= B ?>/image/catalog/immunitet-logo-logotypus-dark.webp"/>
<span>ИММУНИТЕТ.ОРГ</span>
</a>
</div>
<div class="mmr-head-right">
<a aria-label="Корзина" class="imm-header-cart" href="<?= B ?>/?route=checkout/cart" title="Корзина">
<i aria-hidden="true" class="fa-solid fa-bag-shopping"></i>
<span class="imm-header-cart__count" data-imm-cart-count="" hidden="">0</span>
</a>
<button class="mmr-callback mmr-callback-trigger" type="button">
<i aria-hidden="true" class="fa-solid fa-phone mmr-callback__icon"></i>
<span class="mmr-callback__label">Заказать звонок</span>
</button>
<button class="mmr-head-newsletter imm-newsletter-trigger" type="button">Подписаться</button>
<button aria-label="Включить тёмную тему" aria-pressed="false" class="imm-theme-toggle imm-theme-toggle--bar" data-label-dark="Включить тёмную тему" data-label-light="Включить светлую тему" data-title-dark="Тёмная тема" data-title-light="Светлая тема" type="button">
<i aria-hidden="true" class="fa-solid fa-circle-half-stroke imm-theme-toggle__moon"></i>
<i aria-hidden="true" class="fa-regular fa-sun imm-theme-toggle__sun"></i>
</button>
<button aria-expanded="false" aria-label="Открыть поиск" class="mmr-search-toggle" type="button">
<i class="fa-solid fa-magnifying-glass"></i>
</button>
</div>
</div>
</div>
</div>
<section aria-hidden="true" aria-label="Поиск по сайту" class="mmr-search-panel">
<div class="mmr-search-panel__inner">
<div class="mmr-search-panel__head">
<span class="mmr-search-panel__eyebrow">Поиск по сайту</span>
<button aria-label="Закрыть поиск" class="mmr-search-close" type="button"><i aria-hidden="true" class="fa-solid fa-xmark"></i></button>
</div>
<div class="mmr-search"><form action="<?= B ?>/poisk" autocomplete="off" class="imm-global-search" data-suggest-url="<?= B ?>/?route=common/site_search.suggest" method="get" role="search">
<label class="visually-hidden" for="imm-global-search-input">Поиск по сайту</label>
<input aria-autocomplete="list" aria-controls="imm-live-results" aria-expanded="false" id="imm-global-search-input" name="search" placeholder="Что вы хотите найти?" type="search" value=""/>
<button aria-label="Найти" class="imm-global-search__submit" type="submit">
<span>Найти</span>
</button>
</form>
</div>
<div aria-label="Подсказки поиска" aria-live="polite" class="imm-live-results" id="imm-live-results" role="listbox"></div>
</div>
</section>
<span hidden="" id="mmr-nav-anchor"></span>
<nav class="navbar navbar-default pos-3 mmr-mobile-nav" id="menu">
<div class="container">
<ul class="nav navbar-nav navbar-left">
<li class="dropdown mmr-mega">
<a aria-expanded="false" aria-haspopup="true" href="<?= B ?>/nauchnaya_osnova">Научная основа</a>
<button aria-expanded="false" aria-label="Показать раздел «Научная основа»" class="mmr-mega-toggle" type="button"><i aria-hidden="true" class="fa-solid fa-chevron-down"></i></button>
<div class="dropdown-menu mmr-mega-panel">
<div class="mmr-mobile-panel-head">
<button aria-label="Назад к меню" class="mmr-mobile-back" type="button"><i aria-hidden="true" class="fa-solid fa-arrow-left"></i><span>Назад</span></button>
<span class="mmr-mobile-panel-title">Научная основа</span>
</div>
<div class="imm-mega-editorial__inner imm-menu" data-imm-menu>
<div class="imm-menu__topics-col">
<span class="imm-mega-editorial__label">Разделы</span>
<ul class="imm-menu__topics">
<?= menu_topics_html('/nauchnaya_osnova') ?>
</ul>
<a class="imm-menu__all" href="<?= B ?>/nauchnaya_osnova">Весь раздел</a>
</div>
<div class="imm-mega-editorial__col imm-mega-editorial__col--recommend imm-menu__side">
<span class="imm-mega-editorial__label">Рекомендуем</span>
<div class="imm-mega-editorial__recommend-list">
<a class="imm-mega-editorial__feature" href="<?= B ?>/nauchnaya_osnova/apparati_vitafon">
<span class="imm-mega-editorial__feature-media">
<img alt="Лечение и профилактика заболеваний при помощи аппаратов Витафон" loading="lazy" src="<?= B ?>/image/cache/catalog/articles/immunitet-vitafon5-480x340-cover.webp"/> </span>
<span class="imm-mega-editorial__feature-title">Лечение и профилактика заболеваний при помощи аппаратов Витафон</span>
</a>
<a class="imm-mega-editorial__feature" href="<?= B ?>/nauchnaya_osnova/vitafon_otzyvy_vrachej">
<span class="imm-mega-editorial__feature-media">
<img alt="Видео отзывы врачей и пользователей о Витафоне" loading="lazy" src="<?= B ?>/image/cache/catalog/articles/immunitet-reviews-480x340-cover.webp"/> </span>
<span class="imm-mega-editorial__feature-title">Видео отзывы врачей и пользователей о Витафоне</span>
</a>
</div>
</div>
</div>
</div>
</li>
<li class="dropdown mmr-mega">
<a aria-expanded="false" aria-haspopup="true" href="<?= B ?>/lechenie-zabolevanij">Лечение заболеваний</a>
<button aria-expanded="false" aria-label="Показать раздел «Лечение заболеваний»" class="mmr-mega-toggle" type="button"><i aria-hidden="true" class="fa-solid fa-chevron-down"></i></button>
<div class="dropdown-menu mmr-mega-panel">
<div class="mmr-mobile-panel-head">
<button aria-label="Назад к меню" class="mmr-mobile-back" type="button"><i aria-hidden="true" class="fa-solid fa-arrow-left"></i><span>Назад</span></button>
<span class="mmr-mobile-panel-title">Лечение заболеваний</span>
</div>
<div class="imm-mega-editorial__inner imm-menu" data-imm-menu>
<div class="imm-menu__topics-col">
<span class="imm-mega-editorial__label">Разделы</span>
<ul class="imm-menu__topics">
<?= menu_topics_html('/lechenie-zabolevanij') ?>
</ul>
<a class="imm-menu__all" href="<?= B ?>/lechenie-zabolevanij">Весь раздел</a>
</div>
<div class="imm-mega-editorial__col imm-mega-editorial__col--recommend imm-menu__side">
<span class="imm-mega-editorial__label">Рекомендуем</span>
<div class="imm-mega-editorial__recommend-list">
<a class="imm-mega-editorial__feature" href="<?= B ?>/lechenie-zabolevanij/ehffektivnoe-lechenie-artrita-artroza">
<span class="imm-mega-editorial__feature-media">
<img alt="Эффективное лечение суставов, синовита, артрита и артроза" loading="lazy" src="<?= B ?>/image/cache/data/Posts/artrit/article-arthritis-480x340-cover.webp"/> </span>
<span class="imm-mega-editorial__feature-title">Эффективное лечение суставов, синовита, артрита и артроза</span>
</a>
<a class="imm-mega-editorial__feature" href="<?= B ?>/lechenie-zabolevanij/chto-delat-pri-osteohondroze-v-domashnih-usloviyah">
<span class="imm-mega-editorial__feature-media">
<img alt="Эффективное лечение остеохондроза, спондилеза, радикулита и ишиаса" loading="lazy" src="<?= B ?>/image/cache/data/Posts/osteohondroz/article-effectivnoe-lechenie-osteohondroza-480x340-cover.webp"/> </span>
<span class="imm-mega-editorial__feature-title">Эффективное лечение остеохондроза, спондилеза, радикулита и ишиаса</span>
</a>
</div>
</div>
</div>
</div>
</li>
<li class="dropdown mmr-mega">
<a aria-expanded="false" aria-haspopup="true" href="<?= B ?>/tovary_zdorovia">Товары для здоровья</a>
<button aria-expanded="false" aria-label="Показать раздел «Товары для здоровья»" class="mmr-mega-toggle" type="button"><i aria-hidden="true" class="fa-solid fa-chevron-down"></i></button>
<div class="dropdown-menu mmr-mega-panel">
<div class="mmr-mobile-panel-head">
<button aria-label="Назад к меню" class="mmr-mobile-back" type="button"><i aria-hidden="true" class="fa-solid fa-arrow-left"></i><span>Назад</span></button>
<span class="mmr-mobile-panel-title">Товары для здоровья</span>
</div>
<div class="imm-mega-editorial__inner imm-mega-editorial__inner--simple">
<div class="imm-mega-editorial__col">
<span class="imm-mega-editorial__label">Категории</span>
<div class="dropdown-inner mmr-simple-mega">
<a href="<?= B ?>/tovary_zdorovia/apparaty_vitafon">Медицинские аппараты Витафон</a>
<a href="<?= B ?>/tovary_zdorovia/dopolnenia_vitafon">Дополнения к аппаратам Витафон</a>
<a href="<?= B ?>/tovary_zdorovia/sredstva_zashhity_pozvonochnika">Средства защиты позвоночника</a>
<a href="<?= B ?>/tovary_zdorovia/literatura">Литература</a>
</div>
</div>
</div>
</div>
</li>
<li class="dropdown mmr-mega">
<a aria-expanded="false" aria-haspopup="true" href="<?= B ?>/o_nas">О нас</a>
<button aria-expanded="false" aria-label="Показать раздел «О нас»" class="mmr-mega-toggle" type="button"><i aria-hidden="true" class="fa-solid fa-chevron-down"></i></button>
<div class="dropdown-menu mmr-mega-panel">
<div class="mmr-mobile-panel-head">
<button aria-label="Назад к меню" class="mmr-mobile-back" type="button"><i aria-hidden="true" class="fa-solid fa-arrow-left"></i><span>Назад</span></button>
<span class="mmr-mobile-panel-title">О нас</span>
</div>
<div class="imm-mega-editorial__inner imm-mega-editorial__inner--simple imm-mega-editorial__inner--legal">
<div class="imm-mega-editorial__col">
<span class="imm-mega-editorial__label">Информация и документы</span>
<div class="dropdown-inner mmr-simple-mega">
<a href="<?= B ?>/o_nas">О нас</a>
<a href="<?= B ?>/documents">Документы и реквизиты</a>
<a href="<?= B ?>/contacts">Контакты</a>
<a href="<?= B ?>/policy">Политика обработки персональных данных</a><a href="<?= B ?>/purchase-terms">Условия покупки, доставки и возврата</a><a href="<?= B ?>/order-consent">Согласие на обработку данных для заказа</a><a href="<?= B ?>/soglasie-na-obrabotku-personalnyh-dannyh">Согласие на обработку персональных данных</a><a href="<?= B ?>/plavila-ispolzovaniya-cookie">Политика использования cookie</a><a href="<?= B ?>/licenses">Лицензии и атрибуция</a><a href="<?= B ?>/karta-sajta">Карта сайта</a> </div>
</div>
</div>
</div>
</li>
<li class="mmr-mobile-callback">
<button class="mmr-mobile-nav-action mmr-callback-trigger" type="button">
<i aria-hidden="true" class="fa-solid fa-phone"></i>
<span>Заказать звонок</span>
</button>
</li>
<li class="mmr-newsletter-nav">
<button class="imm-newsletter-trigger" type="button">Подписаться на рассылку</button>
</li>
<li class="mmr-mobile-lang">
<div aria-label="Язык" class="imm-lang-mobile-row">
</div>
</li>
</ul>
</div>
</nav>
<script>
  (function () {
    var menu = document.getElementById('menu');
    var anchor = document.getElementById('mmr-nav-anchor');
    var row = document.querySelector('.mmr-head-row');
    var actions = row ? row.querySelector('.mmr-head-right') : null;
    var desktop = window.matchMedia('(min-width: 1440px)');

    if (!menu || !anchor || !row || !actions) return;

    function placeNavigation(event) {
      if (event.matches) {
        row.insertBefore(menu, actions);
      } else if (menu.previousElementSibling !== anchor) {
        anchor.insertAdjacentElement('afterend', menu);
      }
    }

    placeNavigation(desktop);
    if (desktop.addEventListener) {
      desktop.addEventListener('change', placeNavigation);
    } else {
      desktop.addListener(placeNavigation);
    }
  })();
  </script>
<script>
  (function () {
    var toggle = document.querySelector('.mmr-menu-toggle');
    var nav = document.querySelector('#menu .navbar-nav');
    var menu = document.getElementById('menu');
    if (!toggle || !nav) return;

    toggle.addEventListener('click', function (event) {
      if (window.innerWidth >= 1440) return;
      event.preventDefault();
      event.stopImmediatePropagation();
      // открытое меню закрепляет шапку, она выпадает из потока: держим ее место, чтобы страница не прыгала
      var bar = document.querySelector('.header-container');
      if (bar && !nav.classList.contains('mmr-open')) {
        document.documentElement.style.setProperty('--imm-nav-gap', (getComputedStyle(bar).position === 'fixed' ? 0 : bar.offsetHeight) + 'px');
      }
      var open = nav.classList.toggle('mmr-open');
      toggle.classList.toggle('is-open', open);
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      document.body.classList.toggle('mmr-nav-drawer-open', open);
      document.body.classList.remove('mmr-nav-is-hidden');
      if (menu) menu.classList.remove('mmr-nav-hidden');
      var header = document.querySelector('.header-container');
      if (header) {
        document.documentElement.style.setProperty('--imm-mobile-nav-top', Math.round(header.getBoundingClientRect().height || header.offsetHeight || 76) + 'px');
      }
      if (!open) closeSections();
    });

    // Разделы меню на телефоне. Скрипт стоит здесь, а не в подвале: на слабом интернете
    // стрелки должны работать сразу, не дожидаясь остальных файлов страницы.
    function closeSections() {
      nav.querySelectorAll('.mmr-mega-panel.show').forEach(function (panel) {
        panel.classList.remove('show');
        var button = panel.parentNode.querySelector('.mmr-mega-toggle');
        if (!button) return;
        button.classList.remove('is-open');
        button.setAttribute('aria-expanded', 'false');
      });
    }
    nav.addEventListener('click', function (event) {
      var button = event.target.closest('.mmr-mega-toggle');
      if (!button || window.innerWidth >= 1440) return;
      event.preventDefault();
      var panel = button.closest('li.dropdown').querySelector('.mmr-mega-panel');
      if (!panel) return;
      var wasOpen = panel.classList.contains('show');
      var before = button.getBoundingClientRect().top;
      closeSections();
      if (!wasOpen) {
        panel.classList.add('show');
        button.classList.add('is-open');
        button.setAttribute('aria-expanded', 'true');
      }
      // нажатая стрелка остается под пальцем, даже если выше закрылся длинный раздел
      nav.scrollTop += button.getBoundingClientRect().top - before;
    });
  })();
  </script>
<div aria-hidden="true" class="imm-newsletter-modal">
<button aria-label="Закрыть окно подписки" class="imm-newsletter-modal__backdrop" type="button"></button>
<section aria-labelledby="imm-newsletter-title" aria-modal="true" class="imm-newsletter-modal__dialog" role="dialog">
<button aria-label="Закрыть" class="imm-newsletter-modal__close" type="button"><i aria-hidden="true" class="fa-solid fa-xmark"></i></button>
<p class="imm-newsletter-modal__title" id="imm-newsletter-title">Читайте важное первыми</p>
<p class="imm-newsletter-modal__lead">Отправим оповещение о выходе новой статьи — это бесплатно.</p>
<form action="<?= B ?>/?route=common/newsletter.subscribe" class="imm-newsletter-form" method="post">
<label class="imm-newsletter-field">
<span>Электронная почта</span>
<input autocomplete="email" name="email" placeholder="name@example.com" required="" type="email"/>
</label>
<button class="imm-newsletter-submit" type="submit">Подписаться</button>
<input aria-hidden="true" autocomplete="off" class="imm-newsletter-honeypot" name="website" tabindex="-1" type="text"/>
<label class="imm-newsletter-check">
<input name="privacy_consent" required="" type="checkbox" value="1"/>
<span><?php render('partials/consent-text'); ?></span>
</label>
<label class="imm-newsletter-check">
<input name="newsletter_consent" required="" type="checkbox" value="1"/>
<span>Я даю <a href="<?= B ?>/soglasie-na-rassylku" rel="noopener" target="_blank">согласие на рассылку</a> о новых статьях. Отписаться можно в любой момент.</span>
</label>
<p aria-live="polite" class="imm-newsletter-form__message" hidden=""></p>
</form>
</section>
</div>
<script>
  (function () {
    var modal = document.querySelector('.imm-newsletter-modal');
    if (!modal) return;
    var dialog = modal.querySelector('.imm-newsletter-modal__dialog');
    var form = modal.querySelector('.imm-newsletter-form');
    var message = form.querySelector('.imm-newsletter-form__message');
    var lastFocus = null;
    var subscribeError = "\u041d\u0435 \u0443\u0434\u0430\u043b\u043e\u0441\u044c \u043e\u0444\u043e\u0440\u043c\u0438\u0442\u044c \u043f\u043e\u0434\u043f\u0438\u0441\u043a\u0443.";
    function openModal() {
      lastFocus = document.activeElement;
      modal.setAttribute('aria-hidden', 'false');
      document.body.classList.add('imm-newsletter-open');
      setTimeout(function () { form.querySelector('input[type="email"]').focus(); }, 30);
    }
    function closeModal() {
      modal.setAttribute('aria-hidden', 'true');
      document.body.classList.remove('imm-newsletter-open');
      if (lastFocus) lastFocus.focus();
    }
    document.addEventListener('click', function (event) {
      if (event.target.closest('.imm-newsletter-trigger')) openModal();
      if (event.target.closest('.imm-newsletter-modal__close, .imm-newsletter-modal__backdrop')) closeModal();
    });
    document.addEventListener('keydown', function (event) {
      if (modal.getAttribute('aria-hidden') !== 'false') return;
      if (event.key === 'Escape') closeModal();
      if (event.key !== 'Tab') return;
      // Tab ходит по кругу внутри окна
      var fields = Array.from(dialog.querySelectorAll('a[href], button, input:not([tabindex="-1"])')).filter(function (el) {
        return !el.disabled && el.getClientRects().length;
      });
      var edge = event.shiftKey ? fields[0] : fields[fields.length - 1];
      if (document.activeElement === edge || !dialog.contains(document.activeElement)) {
        event.preventDefault();
        (event.shiftKey ? fields[fields.length - 1] : fields[0]).focus();
      }
    });
    form.addEventListener('submit', async function (event) {
      event.preventDefault();
      var button = form.querySelector('button[type="submit"]');
      button.disabled = true;
      message.hidden = true;
      try {
        var response = await fetch(form.action, {method: 'POST', body: new FormData(form)});
        var data = await response.json();
        if (!data.success) throw new Error(data.error || subscribeError);
        message.className = 'imm-newsletter-form__message is-success';
        message.textContent = data.message;
        message.hidden = false;
        form.querySelector('input[type="email"]').value = '';
      } catch (error) {
        message.className = 'imm-newsletter-form__message is-error';
        message.textContent = error.message;
        message.hidden = false;
      } finally {
        button.disabled = false;
      }
    });
  })();
  </script>
<script>
    (function () {
      function syncThemeButtons() {
        var dark = document.documentElement.dataset.theme === 'dark';
        document.querySelectorAll('.imm-theme-toggle').forEach(function (button) {
          button.setAttribute('aria-pressed', dark ? 'true' : 'false');
          button.setAttribute('aria-label', dark ? button.dataset.labelLight : button.dataset.labelDark);
          button.title = dark ? button.dataset.titleLight : button.dataset.titleDark;
        });
      }
      document.addEventListener('click', function (event) {
        var button = event.target.closest('.imm-theme-toggle');
        if (!button) return;
        var dark = document.documentElement.dataset.theme !== 'dark';
        document.documentElement.dataset.theme = dark ? 'dark' : 'light';
        document.documentElement.style.colorScheme = dark ? 'dark' : 'light';
        try { localStorage.setItem('imm-theme', dark ? 'dark' : 'light'); } catch (e) {}
        syncThemeButtons();
      });
      syncThemeButtons();
    })();
  </script>
