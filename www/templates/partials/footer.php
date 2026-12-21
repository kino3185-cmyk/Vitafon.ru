<footer class="imm-editorial-footer" id="footer">
<div class="imm-footer__inner">
<div class="imm-footer__masthead">
<a aria-label="Иммунитет.орг — главная" class="imm-footer__brand" href="<?= B ?>/">
<span>ИММУНИТЕТ.ОРГ</span>
</a>
<p>Медицина, здоровье и осознанный подход к лечению</p>
</div>
<div class="imm-footer__navigation">
<section aria-labelledby="footer-information" class="imm-footer__column">
<h2 id="footer-information">Информация</h2>
<ul>
<li><a href="<?= B ?>/o_nas">О нас</a></li>
<li><a href="<?= B ?>/documents">Документы и реквизиты</a></li>
<li><a href="<?= B ?>/policy">Политика обработки персональных данных</a></li><li><a href="<?= B ?>/purchase-terms">Условия покупки, доставки и возврата</a></li><li><a href="<?= B ?>/garantia_remont">Гарантия и ремонт</a></li><li><a href="<?= B ?>/order-consent">Согласие на обработку данных для заказа</a></li><li><a href="<?= B ?>/soglasie-na-obrabotku-personalnyh-dannyh">Согласие на обработку персональных данных</a></li><li><a href="<?= B ?>/plavila-ispolzovaniya-cookie">Политика использования cookie</a></li><li><a href="<?= B ?>/licenses">Лицензии и атрибуция</a></li><li><a href="<?= B ?>/?route=information/sitemap">Карта сайта</a></li> </ul>
</section>
<section aria-labelledby="footer-sections" class="imm-footer__column">
<h2 id="footer-sections">Разделы</h2>
<ul>
<li><a href="<?= B ?>/stati">Все статьи</a></li>
<li>
<a href="<?= B ?>/nauchnaya_osnova">Научная основа</a>
</li>
<li><a href="<?= B ?>/lechenie-zabolevanij">Лечение заболеваний</a></li>
<li><a href="<?= B ?>/tovary_zdorovia">Товары для здоровья</a></li>
<li><a href="<?= B ?>/tovary_zdorovia/apparaty_vitafon">Медицинские аппараты Витафон</a></li>
</ul>
</section>
<section aria-labelledby="footer-contact" class="imm-footer__column imm-footer__column--contact">
<h2 id="footer-contact">Связаться</h2>
<address>
<span>198097, Санкт-Петербург</span>
<a href="mailto:info@immunitet.org">info@immunitet.org</a>
</address>
<button class="imm-footer__callback mmr-question-trigger" type="button">Задать вопрос</button>
<button class="imm-footer__callback mmr-callback-trigger" type="button">Заказать обратный звонок</button>
</section>
</div>
<div class="imm-footer__legal">
<p class="imm-footer__disclaimer"><strong>Медицинский дисклеймер.</strong> Материалы сайта предназначены только для ознакомления и не заменяют консультацию врача. Имеются противопоказания; перед применением методов диагностики и лечения необходимо проконсультироваться со специалистом.</p>
<p class="imm-footer__copyright">© 2015–2026 ООО «Иммунитет.орг». Все права защищены.</p>
</div>
</div>
</footer>
</div>
<div aria-hidden="true" class="imm-feedback-modal" id="callback-modal">
<div class="imm-feedback-backdrop" data-feedback-close=""></div>
<div aria-labelledby="callback-title" aria-modal="true" class="imm-feedback-dialog" role="dialog">
<button aria-label="Закрыть" class="imm-feedback-close" data-feedback-close="" type="button"><i class="fa-solid fa-xmark"></i></button>
<form class="imm-feedback-form" id="callback_form">
<input id="page_url" name="page_url" type="hidden" value=""/>
<h2 class="imm-feedback-title" id="callback-title">Обратный звонок</h2>
<p class="imm-feedback-lead">Оставьте номер — мы перезвоним и ответим на ваши вопросы.</p>
<div class="imm-feedback-fields">
<div class="form-group">
<label for="mmr_callback_field0">Имя</label>
<input autocomplete="name" class="form-control" id="mmr_callback_field0" type="text"/>
</div>
<div class="form-group required">
<label for="mmr_callback_field1">Телефон</label>
<input autocomplete="tel" class="form-control" id="mmr_callback_field1" required="" type="tel"/>
</div>
</div>
<div aria-live="polite" class="imm-feedback-result" id="callback_result"></div>
<div class="imm-feedback-actions">
<button class="imm-feedback-submit mmr-callback-submit" type="submit"><i aria-hidden="true" class="fa-solid fa-phone"></i> Перезвоните мне</button>
</div>
<label class="imm-feedback-consent"><input name="personal" required="" type="checkbox" value="agree"/><span>Нажимая кнопку «ПЕРЕЗВОНИТЕ МНЕ», я даю своё согласие на <a href="<?= B ?>/soglasie-na-obrabotku-personalnyh-dannyh" rel="noopener" target="_blank">обработку персональных данных</a> и принимаю <a href="<?= B ?>/policy" rel="noopener" target="_blank">политику конфиденциальности</a>.</span></label>
</form>
</div>
</div>
<div aria-hidden="true" class="imm-feedback-modal" id="question-modal">
<div class="imm-feedback-backdrop" data-feedback-close=""></div>
<div aria-labelledby="question-title" aria-modal="true" class="imm-feedback-dialog" role="dialog">
<button aria-label="Закрыть" class="imm-feedback-close" data-feedback-close="" type="button"><i class="fa-solid fa-xmark"></i></button>
<form class="imm-feedback-form" id="question_form">
<input id="page_url_question" name="page_url" type="hidden" value=""/>
<h2 class="imm-feedback-title" id="question-title">Задать вопрос</h2>
<p class="imm-feedback-lead">Напишите, что вас интересует — мы ответим по телефону или email.</p>
<div class="imm-feedback-fields imm-feedback-fields--question">
<div class="form-group required">
<label for="mmr_question_phone">Телефон</label>
<input autocomplete="tel" class="form-control" id="mmr_question_phone" required="" type="tel"/>
</div>
<div class="form-group">
<label for="mmr_question_email">Email</label>
<input autocomplete="email" class="form-control" id="mmr_question_email" type="email"/>
</div>
<div class="form-group required imm-feedback-field--full">
<label for="mmr_question_text">Вопрос</label>
<textarea class="form-control" id="mmr_question_text" required="" rows="4"></textarea>
</div>
</div>
<div aria-live="polite" class="imm-feedback-result" id="question_result"></div>
<div class="imm-feedback-actions">
<button class="imm-feedback-submit mmr-question-submit" type="submit"><i aria-hidden="true" class="fa-solid fa-paper-plane"></i> Отправить</button>
<a class="imm-feedback-catalog mmr-question-catalog" href="<?= B ?>/tovary_zdorovia">Перейти в каталог товаров</a>
</div>
<label class="imm-feedback-consent"><input name="personal" required="" type="checkbox" value="agree"/><span>Нажимая кнопку «Отправить», я даю своё согласие на обработку персональных данных</span></label>
</form>
</div>
</div>
<div aria-label="Уведомление об использовании cookie" class="imm-cookie" id="imm-cookie-consent" role="region">
<div class="imm-cookie__inner">
<div class="imm-cookie__copy">
<p>Мы используем cookie для работы сайта, аналитики и улучшения сервиса. Нажимая «Понятно» или продолжая пользоваться сайтом, вы соглашаетесь с их использованием. Подробнее — в <a href="<?= B ?>/plavila-ispolzovaniya-cookie">правилах использования cookie</a>.</p>
</div>
<button class="imm-cookie__button" type="button" value="<?= B ?>/?route=common/cookie.confirm&amp;agree=1">Понятно</button>
</div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var cookieNotice = document.getElementById('imm-cookie-consent');
  if (!cookieNotice) return;

  var button = cookieNotice.querySelector('.imm-cookie__button');
  if (!button) return;

  button.addEventListener('click', function () {
    var url = button.value;
    cookieNotice.classList.add('is-hiding');

    fetch(url, {credentials: 'same-origin'})
      .catch(function () {
        document.cookie = 'policy=1; max-age=31536000; path=/; SameSite=Lax';
      })
      .finally(function () {
        window.setTimeout(function () { cookieNotice.remove(); }, 220);
      });
  });
});
</script>
<script src="<?= B ?>/catalog/view/javascript/bootstrap/js/bootstrap.bundle.min.js" type="text/javascript"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  const searchEmpty = "\u041d\u0438\u0447\u0435\u0433\u043e \u043d\u0435 \u043d\u0430\u0439\u0434\u0435\u043d\u043e. \u041f\u043e\u043f\u0440\u043e\u0431\u0443\u0439\u0442\u0435 \u0438\u0437\u043c\u0435\u043d\u0438\u0442\u044c \u0437\u0430\u043f\u0440\u043e\u0441.";
  const searchAll = "\u0412\u0441\u0435 \u0440\u0435\u0437\u0443\u043b\u044c\u0442\u0430\u0442\u044b";
  const searchLoading = "\u0418\u0449\u0435\u043c\u2026";
  const searchUnavailable = "\u041f\u043e\u0438\u0441\u043a \u0432\u0440\u0435\u043c\u0435\u043d\u043d\u043e \u043d\u0435\u0434\u043e\u0441\u0442\u0443\u043f\u0435\u043d.";
  const searchInput = document.querySelector('.mmr-search input[name="search"]');
  if (searchInput && !searchInput.getAttribute('placeholder')) {
    searchInput.setAttribute('placeholder', "\u041f\u043e\u0438\u0441\u043a");
  }
  const searchToggle = document.querySelector('.mmr-search-toggle');
  const searchClose = document.querySelector('.mmr-search-close');
  const stickyMenu = document.querySelector('#menu');
  const stickyHeader = document.querySelector('.header-container');
  const searchPanel = document.querySelector('.mmr-search-panel');
  const liveResults = document.querySelector('#imm-live-results');
  const searchForm = document.querySelector('.imm-global-search');
  function openSearch() {
    document.body.classList.add('mmr-search-open');
    searchPanel?.setAttribute('aria-hidden', 'false');
    searchToggle?.setAttribute('aria-expanded', 'true');
    document.querySelectorAll('#menu .dropdown.open').forEach(function (item) { item.classList.remove('open'); });
    window.requestAnimationFrame(function () { searchInput?.focus(); });
  }
  function closeSearch() {
    document.body.classList.remove('mmr-search-open');
    searchPanel?.setAttribute('aria-hidden', 'true');
    searchToggle?.setAttribute('aria-expanded', 'false');
    searchInput?.setAttribute('aria-expanded', 'false');
    liveResults?.classList.remove('is-visible');
    searchToggle?.focus();
  }
  searchToggle?.addEventListener('click', openSearch);
  searchClose?.addEventListener('click', closeSearch);
  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape' && document.body.classList.contains('mmr-search-open')) closeSearch();
  });
  let searchTimer;
  let searchController;
  let activeSuggestion = -1;
  function escapeSearchHtml(value) {
    const node = document.createElement('span');
    node.textContent = value == null ? '' : String(value);
    return node.innerHTML;
  }
  function selectableSuggestions() {
    return liveResults ? Array.from(liveResults.querySelectorAll('.imm-live-item')) : [];
  }
  function setActiveSuggestion(index) {
    const items = selectableSuggestions();
    items.forEach(function (item) { item.classList.remove('is-active'); });
    if (!items.length) return;
    activeSuggestion = Math.max(0, Math.min(index, items.length - 1));
    items[activeSuggestion].classList.add('is-active');
    items[activeSuggestion].scrollIntoView({ block: 'nearest' });
  }
  function renderSuggestions(data) {
    if (!liveResults) return;
    const groups = (data.groups || []).filter(function (group) { return group.items && group.items.length; });
    if (!groups.length) {
      liveResults.innerHTML = '<p class="imm-live-results__status">' + searchEmpty + '</p>';
    } else {
      liveResults.innerHTML = groups.map(function (group) {
        return '<section class="imm-live-group"><h2 class="imm-live-group__title">' + escapeSearchHtml(group.label) + '</h2>' +
          group.items.map(function (item) {
            return '<a class="imm-live-item" role="option" href="' + escapeSearchHtml(item.href) + '">' +
              '<span class="imm-live-item__type">' + escapeSearchHtml(item.type) + '</span>' +
              '<span class="imm-live-item__title">' + escapeSearchHtml(item.title) + '</span>' +
              '<i class="fa-solid fa-arrow-right imm-live-item__arrow" aria-hidden="true"></i></a>';
          }).join('') + '</section>';
      }).join('') + '<a class="imm-live-all" href="' + escapeSearchHtml(data.all_url) + '">' + searchAll + ' <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>';
    }
    activeSuggestion = -1;
    liveResults.classList.add('is-visible');
    searchInput?.setAttribute('aria-expanded', 'true');
  }
  searchInput?.addEventListener('input', function () {
    clearTimeout(searchTimer);
    const query = searchInput.value.trim();
    if (query.length < 2) {
      searchController?.abort();
      liveResults?.classList.remove('is-visible');
      searchInput.setAttribute('aria-expanded', 'false');
      return;
    }
    searchTimer = window.setTimeout(function () {
      searchController?.abort();
      searchController = new AbortController();
      liveResults.innerHTML = '<p class="imm-live-results__status">' + searchLoading + '</p>';
      liveResults.classList.add('is-visible');
      if (!searchForm?.dataset?.suggestUrl) return;
      fetch(searchForm.dataset.suggestUrl + '&search=' + encodeURIComponent(query), {
        signal: searchController.signal,
        headers: { 'Accept': 'application/json' }
      }).then(function (response) {
        if (!response.ok) throw new Error('search');
        return response.json();
      }).then(renderSuggestions).catch(function (error) {
        if (error.name !== 'AbortError') {
          liveResults.innerHTML = '<p class="imm-live-results__status">' + searchUnavailable + '</p>';
        }
      });
    }, 220);
  });
  searchInput?.addEventListener('keydown', function (event) {
    const items = selectableSuggestions();
    if (event.key === 'ArrowDown' && items.length) {
      event.preventDefault();
      setActiveSuggestion(activeSuggestion + 1);
    } else if (event.key === 'ArrowUp' && items.length) {
      event.preventDefault();
      setActiveSuggestion(activeSuggestion <= 0 ? items.length - 1 : activeSuggestion - 1);
    } else if (event.key === 'Enter' && activeSuggestion >= 0 && items[activeSuggestion]) {
      event.preventDefault();
      window.location.href = items[activeSuggestion].href;
    } else if (event.key === 'Enter') {
      event.preventDefault();
      searchForm?.requestSubmit();
    }
  });
  let lastScrollY = window.scrollY;
  let scrollTicking = false;
  window.addEventListener('scroll', function () {
    if (scrollTicking) return;
    scrollTicking = true;
    window.requestAnimationFrame(function () {
      const currentY = window.scrollY;
      const mobileNavigation = window.innerWidth < 1270;
      const mobileDrawerOpen = document.body.classList.contains('mmr-nav-drawer-open');
      if (stickyMenu && (mobileNavigation || mobileDrawerOpen)) {
        stickyMenu.classList.remove('mmr-nav-hidden');
        document.body.classList.remove('mmr-nav-is-hidden');
      } else if (stickyMenu && !document.body.classList.contains('mmr-search-open')) {
        if (currentY > lastScrollY && currentY > 150) {
          stickyMenu.classList.add('mmr-nav-hidden');
        } else if (currentY < lastScrollY - 2) {
          stickyMenu.classList.remove('mmr-nav-hidden');
        }
      }
      if (stickyMenu) {
        document.body.classList.toggle('mmr-nav-is-hidden', stickyMenu.classList.contains('mmr-nav-hidden'));
      }
      if (stickyMenu && Math.abs(currentY - lastScrollY) > 2) {
        stickyMenu.querySelectorAll('.dropdown.open').forEach(function (item) { item.classList.remove('open'); });
      }
      lastScrollY = currentY;
      scrollTicking = false;
    });
  }, { passive: true });
  const feedbackModals = Array.from(document.querySelectorAll('.imm-feedback-modal'));
  const callbackModal = document.querySelector('#callback-modal');
  const questionModal = document.querySelector('#question-modal');
  const callbackForm = document.querySelector('#callback_form');
  const questionForm = document.querySelector('#question_form');
  const callbackPhone = document.querySelector('#mmr_callback_field1');
  const questionPhone = document.querySelector('#mmr_question_phone');
  function closeFeedbackModal(modal) {
    if (!modal) return;
    modal.classList.remove('is-open');
    modal.setAttribute('aria-hidden', 'true');
    if (!feedbackModals.some(function (item) { return item.classList.contains('is-open'); })) {
      document.body.classList.remove('mmr-modal-open');
    }
  }
  function closeAllFeedbackModals() {
    feedbackModals.forEach(closeFeedbackModal);
  }
  function openFeedbackModal(modal, focusTarget) {
    if (!modal) return;
    closeAllFeedbackModals();
    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
    document.body.classList.add('mmr-modal-open');
    const pageUrlField = modal.querySelector('input[name="page_url"]');
    if (pageUrlField) pageUrlField.value = window.location.href;
    window.requestAnimationFrame(function () { focusTarget?.focus(); });
  }
  function openCallback() {
    openFeedbackModal(callbackModal, callbackPhone);
  }
  function openQuestion() {
    openFeedbackModal(questionModal, questionPhone);
  }
  // Event delegation also covers legacy CMS markup (.btn-callback / #callback a)
  // that still appears inside imported product/article descriptions.
  document.addEventListener('click', function (event) {
    const callbackTrigger = event.target.closest('.mmr-callback-trigger, .btn-callback, #callback a');
    if (callbackTrigger) {
      event.preventDefault();
      event.stopPropagation();
      openCallback();
      return;
    }
    const questionTrigger = event.target.closest('.mmr-question-trigger');
    if (questionTrigger) {
      event.preventDefault();
      openQuestion();
    }
  });
  document.querySelectorAll('[data-feedback-close]').forEach(function (button) {
    button.addEventListener('click', function () {
      closeFeedbackModal(button.closest('.imm-feedback-modal'));
    });
  });
  document.addEventListener('keydown', function (event) {
    if (event.key !== 'Escape') return;
    const openModal = feedbackModals.find(function (modal) { return modal.classList.contains('is-open'); });
    if (openModal) closeFeedbackModal(openModal);
  });
  function submitFeedbackForm(form, resultEl, submitBtn, payload) {
    resultEl.innerHTML = '<div class="alert alert-info">' + "\u041e\u0442\u043f\u0440\u0430\u0432\u043b\u044f\u0435\u043c\u2026" + '</div>';
    submitBtn.disabled = true;
    fetch('catalog/view/javascript/moneymaker_callback.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'},
      body: payload.toString()
    }).then(function (response) { return response.text(); }).then(function (data) {
      if (data.trim() === '0') throw new Error('validation');
      resultEl.innerHTML = '<div class="alert alert-success">' + "\u0421\u043f\u0430\u0441\u0438\u0431\u043e! \u041c\u044b \u0441\u0432\u044f\u0436\u0435\u043c\u0441\u044f \u0441 \u0432\u0430\u043c\u0438 \u043a\u0430\u043a \u043c\u043e\u0436\u043d\u043e \u0441\u043a\u043e\u0440\u0435\u0435." + '</div>';
    }).catch(function () {
      resultEl.innerHTML = '<div class="alert alert-danger">' + "\u041d\u0435 \u0443\u0434\u0430\u043b\u043e\u0441\u044c \u043e\u0442\u043f\u0440\u0430\u0432\u0438\u0442\u044c \u0437\u0430\u044f\u0432\u043a\u0443. \u041f\u0440\u043e\u0432\u0435\u0440\u044c\u0442\u0435 \u043e\u0431\u044f\u0437\u0430\u0442\u0435\u043b\u044c\u043d\u044b\u0435 \u043f\u043e\u043b\u044f \u0438 \u043f\u043e\u043f\u0440\u043e\u0431\u0443\u0439\u0442\u0435 \u0435\u0449\u0451 \u0440\u0430\u0437." + '</div>';
      submitBtn.disabled = false;
    });
  }
  callbackForm?.addEventListener('submit', function (event) {
    event.preventDefault();
    if (!callbackForm.checkValidity()) {
      callbackForm.reportValidity();
      return;
    }
    const params = new URLSearchParams();
    params.append('page_url', window.location.href);
    params.append('mmr_callback_fields[]', document.querySelector('#mmr_callback_field0').value);
    params.append('mmr_callback_fields[]', callbackPhone.value);
    params.append('mmr_callback_fields_label[]', "\u0418\u043c\u044f");
    params.append('mmr_callback_fields_label[]', "\u0422\u0435\u043b\u0435\u0444\u043e\u043d");
    params.append('mmr_callback_fields_required[]', '0');
    params.append('mmr_callback_fields_required[]', '1');
    params.append('email', 'info@immunitet.org');
    params.append('email_subject', 'Иммунитет.орг — обратный звонок');
    params.append('email_order_received', 'Получена заявка на обратный звонок');
    params.append('email_order_detail', 'Данные заявки');
    params.append('email_url', 'Страница');
    submitFeedbackForm(callbackForm, document.querySelector('#callback_result'), callbackForm.querySelector('.mmr-callback-submit'), params);
  });
  questionForm?.addEventListener('submit', function (event) {
    event.preventDefault();
    if (!questionForm.checkValidity()) {
      questionForm.reportValidity();
      return;
    }
    const params = new URLSearchParams();
    params.append('page_url', window.location.href);
    params.append('mmr_callback_fields[]', questionPhone.value);
    params.append('mmr_callback_fields[]', document.querySelector('#mmr_question_email').value);
    params.append('mmr_callback_fields[]', document.querySelector('#mmr_question_text').value);
    params.append('mmr_callback_fields_label[]', "\u0422\u0435\u043b\u0435\u0444\u043e\u043d");
    params.append('mmr_callback_fields_label[]', 'Email');
    params.append('mmr_callback_fields_label[]', "\u0412\u043e\u043f\u0440\u043e\u0441");
    params.append('mmr_callback_fields_required[]', '1');
    params.append('mmr_callback_fields_required[]', '0');
    params.append('mmr_callback_fields_required[]', '1');
    params.append('email', 'info@immunitet.org');
    params.append('email_subject', 'Иммунитет.орг — новый вопрос');
    params.append('email_order_received', 'Новый вопрос');
    params.append('email_order_detail', 'Детали');
    params.append('email_url', 'Страница');
    submitFeedbackForm(questionForm, document.querySelector('#question_result'), questionForm.querySelector('.mmr-question-submit'), params);
  });
  document.querySelectorAll('.mmr-callback-catalog, .mmr-question-catalog').forEach(function (link) {
    link.addEventListener('click', function () { closeAllFeedbackModals(); });
  });
  const toggle = document.querySelector('.mmr-menu-toggle');
  const nav = document.querySelector('#menu .navbar-nav');
  const menuBar = document.querySelector('#menu');

  function isDesktopNav() { return window.innerWidth >= 1270; }

  function setMobileNavTop() {
    if (!stickyHeader) return;
    const headerHeight = Math.max(0, Math.round(stickyHeader.getBoundingClientRect().height || stickyHeader.offsetHeight));
    document.documentElement.style.setProperty('--imm-mobile-nav-top', headerHeight + 'px');
  }
  function closeAllMobilePanels() {
    document.querySelectorAll('#menu .dropdown-menu.mmr-mega-panel.show').forEach(function (panel) {
      panel.classList.remove('show');
      const btn = panel.closest('li')?.querySelector('.mmr-mega-toggle');
      btn?.setAttribute('aria-expanded', 'false');
      btn?.classList.remove('is-open');
    });
  }
  function openMobileDrawer() {
    if (!nav) return;
    menuBar?.classList.remove('mmr-nav-hidden');
    document.body.classList.remove('mmr-nav-is-hidden');
    setMobileNavTop();
    nav.classList.add('mmr-open');
    toggle?.classList.add('is-open');
    toggle?.setAttribute('aria-expanded', 'true');
    document.body.classList.add('mmr-nav-drawer-open');
  }
  function closeMobileDrawer() {
    if (!nav) return;
    nav.classList.remove('mmr-open');
    toggle?.classList.remove('is-open');
    toggle?.setAttribute('aria-expanded', 'false');
    document.body.classList.remove('mmr-nav-drawer-open');
    closeAllMobilePanels();
  }
  toggle?.addEventListener('click', function () {
    if (nav?.classList.contains('mmr-open')) {
      closeMobileDrawer();
    } else {
      openMobileDrawer();
    }
  });
  document.querySelectorAll('.mmr-mobile-callback .mmr-callback-trigger, .mmr-newsletter-nav .imm-newsletter-trigger').forEach(function (button) {
    button.addEventListener('click', function () {
      if (!isDesktopNav()) closeMobileDrawer();
    });
  });
  window.addEventListener('resize', function () {
    if (isDesktopNav()) closeMobileDrawer();
    else if (nav?.classList.contains('mmr-open')) setMobileNavTop();
  });
  document.addEventListener('keydown', function (event) {
    if (event.key !== 'Escape' || isDesktopNav()) return;
    const openPanel = document.querySelector('#menu .dropdown-menu.mmr-mega-panel.show');
    if (openPanel) {
      openPanel.classList.remove('show');
      const btn = openPanel.closest('li')?.querySelector('.mmr-mega-toggle');
      btn?.setAttribute('aria-expanded', 'false');
      btn?.classList.remove('is-open');
    } else if (nav?.classList.contains('mmr-open')) {
      closeMobileDrawer();
    }
  });
  document.querySelectorAll('.mmr-mobile-back').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const panel = btn.closest('.dropdown-menu.mmr-mega-panel');
      panel?.classList.remove('show');
      const toggleBtn = panel?.closest('li')?.querySelector('.mmr-mega-toggle');
      toggleBtn?.setAttribute('aria-expanded', 'false');
      toggleBtn?.classList.remove('is-open');
    });
  });

  // ── Desktop: Apple-style hover-intent megamenu ──────────────────────────
  // First hover has a short intent delay (avoids flicker while scanning the
  // bar); once a panel is open, switching to another item is instant, just
  // like apple.com. Closing has a small grace delay so the pointer can
  // travel from the link down into the panel without it disappearing.
  const OPEN_DELAY = 120;
  const CLOSE_DELAY = 260;
  let openTimer = null;
  let closeTimer = null;
  let activeDropdown = null;

  function setDropdownOpen(dropdown, isOpen) {
    dropdown.classList.toggle('open', isOpen);
    const link = dropdown.querySelector(':scope > a');
    if (link) link.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    const btn = dropdown.querySelector(':scope > .mmr-mega-toggle');
    if (btn) btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
  }
  function openDropdownNow(dropdown) {
    clearTimeout(closeTimer);
    if (activeDropdown && activeDropdown !== dropdown) setDropdownOpen(activeDropdown, false);
    setDropdownOpen(dropdown, true);
    activeDropdown = dropdown;
  }
  function closeActiveDropdown() {
    if (activeDropdown) setDropdownOpen(activeDropdown, false);
    activeDropdown = null;
  }
  function scheduleOpen(dropdown) {
    clearTimeout(closeTimer);
    clearTimeout(openTimer);
    if (activeDropdown && activeDropdown !== dropdown) {
      openDropdownNow(dropdown);
    } else if (!activeDropdown) {
      openTimer = setTimeout(function () { openDropdownNow(dropdown); }, OPEN_DELAY);
    }
  }
  function scheduleClose() {
    clearTimeout(openTimer);
    clearTimeout(closeTimer);
    closeTimer = setTimeout(closeActiveDropdown, CLOSE_DELAY);
  }

  document.querySelectorAll('#menu .navbar-nav > li.dropdown').forEach(function (dropdown) {
    dropdown.addEventListener('mouseenter', function () {
      if (isDesktopNav()) scheduleOpen(dropdown);
    });
    dropdown.addEventListener('mouseleave', function () {
      if (isDesktopNav()) scheduleClose();
    });
    dropdown.addEventListener('focusin', function () {
      if (isDesktopNav()) openDropdownNow(dropdown);
    });
  });
  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape' && activeDropdown) {
      const link = activeDropdown.querySelector(':scope > a');
      closeActiveDropdown();
      link?.focus();
    }
  });
  window.addEventListener('resize', function () {
    if (!isDesktopNav() && activeDropdown) closeActiveDropdown();
  });

  // ── Mobile: expand the selected section directly below its navigation
  // item. Tapping the same control again collapses it with the same motion.
  document.querySelectorAll('.mmr-mega-toggle').forEach(function (btn) {
    btn.addEventListener('click', function () {
      if (isDesktopNav()) return;
      const dropdown = btn.closest('li.dropdown');
      const panel = dropdown ? dropdown.querySelector(':scope > .dropdown-menu') : null;
      if (!panel) return;
      const wasOpen = panel.classList.contains('show');
      menuBar?.classList.remove('mmr-nav-hidden');
      setMobileNavTop();
      closeAllMobilePanels();
      if (!wasOpen) {
        window.requestAnimationFrame(function () {
          panel.classList.add('show');
          btn.setAttribute('aria-expanded', 'true');
          btn.classList.add('is-open');
          panel.scrollTop = 0;
        });
      }
    });
  });
});
</script>
<script>
(function () {
  if (location.hostname.replace(/^www\./, '') !== 'immunitet.org') {
    return;
  }

  var getCookie = window.getCookie = function (name) {
    var matches = document.cookie.match(new RegExp('(?:^|; )' + name.replace(/([\.$?*|{}\(\)\[\]\\\/\+^])/g, '\\$1') + '=([^;]*)'));
    return matches ? decodeURIComponent(matches[1]) : 'nocookie';
  };

  window.jivo_onLoadCallback = function () {
    var visit = getCookie('roistat_visit');
    if (visit === 'nocookie') {
      window.onRoistatAllModulesLoaded = function () {
        window.roistat.registerOnVisitProcessedCallback(function () {
          jivo_api.setUserToken(window.roistat.getVisit());
        });
      };
    } else {
      jivo_api.setUserToken(visit);
    }
  };

  function mmrLoadRoistat() {
    if (window.mmrRoistatLoaded) { return; }
    window.mmrRoistatLoaded = true;
    (function (w, d, s, h, id) {
      w.roistatProjectId = id;
      w.roistatHost = h;
      var p = d.location.protocol === 'https:' ? 'https://' : 'http://';
      var u = /^.*roistat_visit=[^;]+(.*)?$/.test(d.cookie)
        ? '/dist/module.js'
        : '/api/site/1.0/' + id + '/init?referrer=' + encodeURIComponent(d.location.href);
      var js = d.createElement(s);
      js.charset = 'UTF-8';
      js.async = 1;
      js.src = p + h + u;
      document.body.appendChild(js);
    })(window, document, 'script', 'cloud.roistat.com', '315edd08bc73bb405a560bb8652f5c07');
  }

  function mmrLoadJivo() {
    if (window.mmrJivoLoaded) { return; }
    window.mmrJivoLoaded = true;
    var s = document.createElement('script');
    s.type = 'text/javascript';
    s.async = true;
    s.src = '//code.jivosite.com/script/widget/pgAre7J5pu';
    document.body.appendChild(s);
  }

  function mmrLoadMango() {
    if (window.mmrMangoLoaded) { return; }
    window.mmrMangoLoaded = true;
    (function (w, d, u, i, o, s, p) {
      if (d.getElementById(i)) { return; }
      w.MangoObject = o;
      w[o] = w[o] || function () { (w[o].q = w[o].q || []).push(arguments); };
      w[o].u = u;
      w[o].t = 1 * new Date();
      s = d.createElement('script');
      s.async = 1;
      s.id = i;
      s.src = u;
      p = d.getElementsByTagName('script')[0];
      p.parentNode.insertBefore(s, p);
    }(window, document, '//widgets.mango-office.ru/widgets/mango.js', 'mango-js', 'mgo'));
    mgo({calltracking: {id: 28016, elements: [{numberText: '78126791945'}]}});
  }

  function mmrScheduleIdle(fn, fallbackMs, idleTimeoutMs) {
    window.addEventListener('load', function () {
      if ('requestIdleCallback' in window) {
        requestIdleCallback(fn, {timeout: idleTimeoutMs});
      } else {
        setTimeout(fn, fallbackMs);
      }
    });
    ['scroll', 'click', 'touchstart'].forEach(function (evt) {
      window.addEventListener(evt, fn, {once: true, passive: true});
    });
  }

  mmrScheduleIdle(mmrLoadRoistat, 4500, 7000);
  mmrScheduleIdle(mmrLoadJivo, 6000, 8000);
  mmrScheduleIdle(mmrLoadMango, 5000, 9000);
})();
</script>
