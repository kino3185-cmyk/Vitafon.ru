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
<i aria-hidden="true" class="fa-regular fa-moon imm-theme-toggle__moon"></i>
<i aria-hidden="true" class="fa-regular fa-sun imm-theme-toggle__sun"></i>
</button>
</div>
<div class="mmr-brand" id="logo">
<a href="<?= B ?>/">
<img alt="ИММУНИТЕТ.ОРГ" class="mmr-brand__logo mmr-brand__logo--light" src="<?= B ?>/image/catalog/immunitet-logo-logotypus.png" title="ИММУНИТЕТ.ОРГ"/>
<img alt="" aria-hidden="true" class="mmr-brand__logo mmr-brand__logo--dark" src="<?= B ?>/image/catalog/immunitet-logo-logotypus-dark.png"/>
<span>ИММУНИТЕТ.ОРГ</span>
</a>
</div>
<div class="mmr-head-right">
<a aria-label="Корзина" class="imm-header-cart" href="<?= B ?>/?route=checkout/cart" title="Корзина">
<i aria-hidden="true" class="fa-solid fa-bag-shopping"></i>
<span class="imm-header-cart__count" data-imm-cart-count="" hidden="">0</span>
</a>
<button aria-label="Перезвоните мне" class="mmr-callback mmr-callback-trigger" type="button">
<i aria-hidden="true" class="fa-solid fa-phone mmr-callback__icon"></i>
<span class="mmr-callback__label">Перезвоните мне</span>
</button>
<button class="mmr-head-newsletter imm-newsletter-trigger" type="button">Подписаться</button>
<button aria-label="Включить тёмную тему" aria-pressed="false" class="imm-theme-toggle imm-theme-toggle--bar" data-label-dark="Включить тёмную тему" data-label-light="Включить светлую тему" data-title-dark="Тёмная тема" data-title-light="Светлая тема" type="button">
<i aria-hidden="true" class="fa-regular fa-moon imm-theme-toggle__moon"></i>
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
<div class="imm-mega-editorial__inner">
<div class="imm-mega-editorial__col imm-mega-editorial__col--topics">
<span class="imm-mega-editorial__label">Разделы</span>
<ul class="imm-mega-editorial__topics">
<li><a href="<?= B ?>/estestvennye-metody-ozdorovleniya">Естественные методы оздоровления</a></li>
<li><a href="<?= B ?>/vibroakusticheskiy-metod">Виброакустический метод</a></li>
<li><a href="<?= B ?>/ob_immunitete">Об иммунитете</a></li>
<li><a href="<?= B ?>/o_zakalivanii">О закаливании</a></li>
<li><a href="<?= B ?>/ob-ochischenii-organizma">Об очищении организма</a></li>
</ul>
<a class="imm-intro-hero__button imm-intro-hero__button--primary imm-mega-editorial__all" href="<?= B ?>/nauchnaya_osnova">
<span class="imm-intro-hero__button-body">
<span class="imm-intro-hero__button-title">Весь раздел</span>
</span>
</a>
</div>
<div class="imm-mega-editorial__col imm-mega-editorial__col--latest">
<span class="imm-mega-editorial__label">Новые статьи</span>
<div class="imm-mega-editorial__grid">
<a class="imm-mega-editorial__card" href="<?= B ?>/nauchnaya_osnova/voprosi-vitafon">
<span class="imm-mega-editorial__thumb">
<img alt="Как выбрать аппарат?" loading="lazy" src="<?= B ?>/image/cache/catalog/articles/immunitet-vitafon5-300x220-cover.webp"/> </span>
<span class="imm-mega-editorial__card-title">Как выбрать аппарат?</span>
</a>
<a class="imm-mega-editorial__card" href="<?= B ?>/nauchnaya_osnova/chto-takoe-immunitet">
<span class="imm-mega-editorial__thumb">
<img alt="Что важно знать про иммунитет" loading="lazy" src="<?= B ?>/image/cache/catalog/articles/immunitet-bakterii-300x220-cover.webp"/> </span>
<span class="imm-mega-editorial__card-title">Что важно знать про иммунитет</span>
</a>
<a class="imm-mega-editorial__card" href="<?= B ?>/nauchnaya_osnova/vitafon-fonirovanie">
<span class="imm-mega-editorial__thumb">
<img alt="Что такое фонирование?" loading="lazy" src="<?= B ?>/image/cache/data/Posts/phonirovanie-300x220-cover.webp"/> </span>
<span class="imm-mega-editorial__card-title">Что такое фонирование?</span>
</a>
<a class="imm-mega-editorial__card" href="<?= B ?>/nauchnaya_osnova/pribor-vitafon-protivopokazaniya">
<span class="imm-mega-editorial__thumb">
<img alt="Противопоказания для фонирования аппаратом Витафон" loading="lazy" src="<?= B ?>/image/cache/data/Posts/protivopokazania-300x220-cover.webp"/> </span>
<span class="imm-mega-editorial__card-title">Противопоказания для фонирования аппаратом Витафон</span>
</a>
<a class="imm-mega-editorial__card" href="<?= B ?>/licenses">
<span class="imm-mega-editorial__thumb">
<img alt="Разрешительная документация на продукцию ООО Витафон" loading="lazy" src="<?= B ?>/image/cache/catalog/articles/immunitet-dokumentacia-300x220-cover.webp"/> </span>
<span class="imm-mega-editorial__card-title">Разрешительная документация на продукцию ООО Витафон</span>
</a>
<a class="imm-mega-editorial__card" href="<?= B ?>/nauchnaya_osnova/nejromyshechnaya-amortizaciya">
<span class="imm-mega-editorial__thumb">
<img alt="Система нейромышечной амортизации организма" loading="lazy" src="<?= B ?>/image/cache/catalog/articles/immunitet-freddie-300x220-cover.webp"/> </span>
<span class="imm-mega-editorial__card-title">Система нейромышечной амортизации организма</span>
</a>
</div>
</div>
<div class="imm-mega-editorial__col imm-mega-editorial__col--recommend">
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
<div class="imm-mega-editorial__inner">
<div class="imm-mega-editorial__col imm-mega-editorial__col--topics">
<span class="imm-mega-editorial__label">Разделы</span>
<ul class="imm-mega-editorial__topics">
<li><a href="<?= B ?>/lechenie-zabolevanij/metodika-lecheniya-aritmii-vitafonom">Аритмия</a></li>
<li><a href="<?= B ?>/artrit-artroz">Артрит / артроз</a></li>
<li><a href="<?= B ?>/bol-v-spine">Боль в спине</a></li>
<li><a href="<?= B ?>/lechenie-zabolevanij/metodika-lecheniya-hronicheskogo-gastrita-vitafonom">Гастрит</a></li>
<li><a href="<?= B ?>/lechenie-zabolevanij/lechenie-gingivita-parodontita-parodontoza-vitafonom">Гингивит, пародонтит и пародонтоз</a></li>
<li><a href="<?= B ?>/gipertonija">Гипертония</a></li>
<li><a href="<?= B ?>/dgpzh-adenoma-prostaty">ДГПЖ (аденома простаты)</a></li>
<li><a href="<?= B ?>/lechenie-zabolevanij/dementia-simptomy-i-lechenie">Деменция</a></li>
<li><a href="<?= B ?>/laktostaz-zastoj-moloka">Лактостаз (застой молока)</a></li>
<li><a href="<?= B ?>/mezhpozvonochnye-gryzhi">Межпозвонковые грыжи</a></li>
<li><a href="<?= B ?>/diabet">Сахарный диабет</a></li>
<li><a href="<?= B ?>/osteohondroz">Остеохондроз, радикулит, ишиас</a></li>
<li><a href="<?= B ?>/lechenie-zabolevanij/metodika-lecheniya-otita-vitafonom">Отит (воспаление уха)</a></li>
<li><a href="<?= B ?>/lechenie-zabolevanij/posleoperatsionnye-shvy">Послеоперационные швы</a></li>
<li><a href="<?= B ?>/prolezhni">Пролежни</a></li>
<li><a href="<?= B ?>/prostatit">Простатит</a></li>
<li><a href="<?= B ?>/pjatochnaja-shpora">Пяточная шпора</a></li>
<li><a href="<?= B ?>/lechenie-zabolevanij/effektivnoe-lechenie-ran">Раны</a></li>
<li><a href="<?= B ?>/rinit-nasmork">Ринит (насморк)</a></li>
<li><a href="<?= B ?>/seroznyj-mastit">Серозный мастит</a></li>
<li><a href="<?= B ?>/gajmorit">Синусит (гайморит)</a></li>
<li><a href="<?= B ?>/tonzillit-angina">Тонзиллит (ангина)</a></li>
<li><a href="<?= B ?>/uvelichenie-laktatsii">Увеличение лактации</a></li>
<li><a href="<?= B ?>/lechenie-zabolevanij/effektivnoe-lechenie-hronicheskih-virusnyh-gepatitov">Хронический гепатит</a></li>
<li><a href="<?= B ?>/lechenie-zabolevanij/effektivnoe-lechenie-gemorroja">Геморрой</a></li>
</ul>
<a class="imm-intro-hero__button imm-intro-hero__button--primary imm-mega-editorial__all" href="<?= B ?>/lechenie-zabolevanij">
<span class="imm-intro-hero__button-body">
<span class="imm-intro-hero__button-title">Весь раздел</span>
</span>
</a>
</div>
<div class="imm-mega-editorial__col imm-mega-editorial__col--latest">
<span class="imm-mega-editorial__label">Новые статьи</span>
<div class="imm-mega-editorial__grid">
<a class="imm-mega-editorial__card" href="<?= B ?>/lechenie-zabolevanij/effektivnoe-lechenie-gemorroja">
<span class="imm-mega-editorial__thumb">
<img alt="Геморрой без стеснения: причины, методы самопомощи и лечение" loading="lazy" src="<?= B ?>/image/cache/data/Posts/Hemorrhoids/article-hemorroids-lechenie-300x220-cover.webp"/> </span>
<span class="imm-mega-editorial__card-title">Геморрой без стеснения: причины, методы самопомощи и лечение</span>
</a>
<a class="imm-mega-editorial__card" href="<?= B ?>/lechenie-zabolevanij/effektivnoe-lechenie-hronicheskih-virusnyh-gepatitov">
<span class="imm-mega-editorial__thumb">
<img alt="Вирусные гепатиты В и С: симптомы, диагностика и подходы к лечению" loading="lazy" src="<?= B ?>/image/cache/data/Posts/Hepatitis/pechen-300x220-cover.webp"/> </span>
<span class="imm-mega-editorial__card-title">Вирусные гепатиты В и С: симптомы, диагностика и подходы к лечению</span>
</a>
<a class="imm-mega-editorial__card" href="<?= B ?>/lechenie-zabolevanij/dementia-simptomy-i-lechenie">
<span class="imm-mega-editorial__thumb">
<img alt="Деменция: общие сведения и физиотерапия при хронической ишемии мозга" loading="lazy" src="<?= B ?>/image/cache/data/Posts/article-demencia-t-300x220-cover.webp"/> </span>
<span class="imm-mega-editorial__card-title">Деменция: общие сведения и физиотерапия при хронической ишемии мозга</span>
</a>
<a class="imm-mega-editorial__card" href="<?= B ?>/lechenie-zabolevanij/posleoperatsionnye-shvy">
<span class="imm-mega-editorial__thumb">
<img alt="Послеоперационные швы: как ускорить заживление и избежать осложнений" loading="lazy" src="<?= B ?>/image/cache/data/Posts/Shvy/article-shvy-kak-lechit-300x220-cover.webp"/> </span>
<span class="imm-mega-editorial__card-title">Послеоперационные швы: как ускорить заживление и избежать осложнений</span>
</a>
<a class="imm-mega-editorial__card" href="<?= B ?>/lechenie-zabolevanij/effektivnoe-lechenie-ran">
<span class="imm-mega-editorial__thumb">
<img alt="Открытые раны: как обработать, избежать осложнений и ускорить заживление" loading="lazy" src="<?= B ?>/image/cache/data/Posts/Rany/obrabotka-ran-300x220-cover.webp"/> </span>
<span class="imm-mega-editorial__card-title">Открытые раны: как обработать, избежать осложнений и ускорить заживление</span>
</a>
<a class="imm-mega-editorial__card" href="<?= B ?>/lechenie-zabolevanij/chto-delat-pri-boli-v-spine-v-domashnih-usloviyah">
<span class="imm-mega-editorial__thumb">
<img alt="Эффективное лечение боли в спине" loading="lazy" src="<?= B ?>/image/cache/data/Posts/bol-v-spine/bol-v-spine-lechenie-300x220-cover.webp"/> </span>
<span class="imm-mega-editorial__card-title">Эффективное лечение боли в спине</span>
</a>
</div>
</div>
<div class="imm-mega-editorial__col imm-mega-editorial__col--recommend">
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
<a href="<?= B ?>/policy">Политика обработки персональных данных</a><a href="<?= B ?>/purchase-terms">Условия покупки, доставки и возврата</a><a href="<?= B ?>/order-consent">Согласие на обработку данных для заказа</a><a href="<?= B ?>/soglasie-na-obrabotku-personalnyh-dannyh">Согласие на обработку персональных данных</a><a href="<?= B ?>/plavila-ispolzovaniya-cookie">Политика использования cookie</a><a href="<?= B ?>/licenses">Лицензии и атрибуция</a><a href="<?= B ?>/?route=information/sitemap">Карта сайта</a> </div>
</div>
</div>
</div>
</li>
<li class="mmr-mobile-callback">
<button class="mmr-mobile-nav-action mmr-callback-trigger" type="button">
<i aria-hidden="true" class="fa-solid fa-phone"></i>
<span>Перезвоните мне</span>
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
    var desktop = window.matchMedia('(min-width: 1080px)');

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
      if (window.innerWidth >= 1080) return;
      event.preventDefault();
      event.stopImmediatePropagation();
      var open = nav.classList.toggle('mmr-open');
      toggle.classList.toggle('is-open', open);
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      document.body.classList.toggle('mmr-nav-drawer-open', open);
      document.body.classList.remove('mmr-nav-is-hidden');
      if (menu) menu.classList.remove('mmr-nav-hidden');
      var header = document.querySelector('.header-container');
      if (header) {
        window.requestAnimationFrame(function () {
          document.documentElement.style.setProperty('--imm-mobile-nav-top', Math.round(header.getBoundingClientRect().height || header.offsetHeight || 76) + 'px');
        });
      }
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
<span>Я принимаю <a href="<?= B ?>/soglasie-na-obrabotku-personalnyh-dannyh" target="_blank">согласие на обработку персональных данных</a> и ознакомлен(а) с <a href="<?= B ?>/policy" target="_blank">политикой конфиденциальности</a>.</span>
</label>
<label class="imm-newsletter-check">
<input name="newsletter_consent" required="" type="checkbox" value="1"/>
<span>Я согласен(на) получать информационную рассылку о новых статьях. Отписаться можно из любого письма.</span>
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
      if (event.key === 'Escape' && modal.getAttribute('aria-hidden') === 'false') closeModal();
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
