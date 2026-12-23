/**
 * Формы заявок с ошибками у полей: "Поможем выбрать аппарат" и "Написать нам".
 * Поля проверяет сервер (shop_lead_form в app/shop.php), здесь только показ ответа.
 *
 * <form data-lead-form="choose" action="/?route=common/lead&type=choose">
 *   поле name="phone" и место для ошибки [data-lead-error="phone"], итог в [data-lead-result].
 */
(function () {
  'use strict';

  function init(form) {
    var type = form.dataset.leadForm;
    var button = form.querySelector('[type="submit"]');
    var result = form.querySelector('[data-lead-result]');
    var busy = false;

    function setError(name, text) {
      var input = form.elements.namedItem(name);
      var box = form.querySelector('[data-lead-error="' + name + '"]');
      if (box) box.textContent = text;
      if (!input) return;
      if (text) input.setAttribute('aria-invalid', 'true');
      else input.removeAttribute('aria-invalid');
    }

    function clearErrors() {
      form.querySelectorAll('[data-lead-error]').forEach(function (box) { setError(box.dataset.leadError, ''); });
    }

    function show(kind, text) {
      result.textContent = '';
      if (!text) return;
      var note = document.createElement('div');
      note.className = 'alert alert-' + kind;
      note.textContent = text;
      result.appendChild(note);
    }

    form.addEventListener('input', function (event) {
      if (event.target.getAttribute('aria-invalid') === 'true') setError(event.target.name, '');
    });

    form.addEventListener('submit', function (event) {
      event.preventDefault();
      if (busy) return;
      busy = true;
      button.disabled = true;
      clearErrors();
      show('info', 'Отправляем…');

      var body = new URLSearchParams(new FormData(form));
      body.append('page_url', location.href);

      fetch(form.action, { method: 'POST', body: body, credentials: 'same-origin', cache: 'no-store' })
        .then(function (response) { return response.json(); })
        .then(function (json) {
          if (json.success) {
            form.reset();
            show('success', form.dataset.success);
            if (window.immGoal) window.immGoal('lead_' + type);
            return;
          }
          var errors = json.error || {};
          Object.keys(errors).forEach(function (name) { setError(name, errors[name]); });
          show('danger', errors.warning || 'Проверьте отмеченные поля.');
          var first = form.querySelector('[aria-invalid="true"]');
          // кнопка ещё выключена и фокус с неё пропал: ставим его на первое поле с ошибкой
          if (first) first.focus();
        })
        .catch(function () {
          show('danger', 'Не удалось отправить. Проверьте интернет и попробуйте еще раз.');
        })
        .then(function () {
          busy = false;
          button.disabled = false;
        });
    });
  }

  document.querySelectorAll('[data-lead-form]').forEach(init);
})();
