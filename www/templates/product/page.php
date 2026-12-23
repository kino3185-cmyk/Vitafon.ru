<?php
/**
 * Середина страницы товара.
 * $p — данные товара из content/products/<id>.json (с поправками страницы),
 * $reviews_html — список отзывов для текущей страницы отзывов, $path — адрес страницы.
 * Сделан из настоящей страницы снимка (tools/skeleton/gen_product_template.py), дальше правится руками.
 */

// Вкладки как на текущем immunitet.org (ТЗ, п. 23): Описание, Характеристики,
// Дополнения, вкладки товара (Комплектация, Параметры и др.), Отзывы.
// В боковой колонке остаются только "Обзор" и "Заказ и доставка".
$side = array();
$spec = null;
$extra = array();
foreach ($p['details'] as $d) {
    if (in_array($d['title'], array('Обзор', 'Заказ и доставка'), true)) {
        $side[] = $d;
    } elseif ($d['title'] === 'Характеристики') {
        $spec = $d;
    } else {
        $extra[] = $d;
    }
}
require_once __DIR__ . '/photos.php';
$review_tab = end($p['tabs']);
$tabs = array(array('tab-description', 'Описание'));
if ($spec) {
    $tabs[] = array('tab-specification', 'Характеристики');
}
if ($p['related']) {
    $tabs[] = array('tab-dop', 'Дополнения');
}
foreach ($extra as $i => $d) {
    $tabs[] = array('tab-extra-' . $i, $d['title']);
}
$tabs[] = array('tab-review', $review_tab[1]);
?>
<main class="content-container">
<div class="container imm-product imm-product--editorial" id="product-info">
<div class="imm-product__content" id="content">
<section class="imm-product__hero">
<div class="imm-product__gallery">
<div class="imm-product__gallery-main magnific-popup">
<a class="imm-product__gallery-link" href="<?= e($p['gallery']['main']['href']) ?>" title="<?= e($p['gallery']['main']['title']) ?>">
<?php // фото товара 800-900 px (ТЗ, п. 25): размеры в разметке, чтобы место было занято до загрузки ?>
<img alt="<?= e($p['name']) ?>" class="imm-product__gallery-image" fetchpriority="high"<?= img_size_attrs($p['gallery']['main']) ?> src="<?= e($p['gallery']['main']['src']) ?>"/>
</a>
</div>
<?php if ($p['gallery']['thumbs']): ?><div class="imm-product__gallery-thumbs magnific-popup">
<?php foreach ($p['gallery']['thumbs'] as $t): ?>
<a class="imm-product__gallery-thumb" href="<?= e($t['href']) ?>" title="<?= e($p['name']) ?>">
<img alt="<?= e($p['name']) ?>"<?= img_size_attrs($t) ?> src="<?= e($t['src']) ?>"/>
</a>
<?php endforeach; ?>
</div><?php endif; ?>
</div>
<div class="imm-product__summary">
<?php if ($p['category']): ?><a class="imm-product__eyebrow" href="<?= e($p['category']['href']) ?>"><?= e($p['category']['name']) ?></a><?php endif; ?>
<h1 class="imm-product__title"><?= e($p['name']) ?></h1>
<div class="imm-product__rating">
<?= $p['rating_html'] ?>
<button class="imm-product__reviews-link" data-imm-tab="tab-review" type="button"><?= e($p['reviews_link']) ?></button>
</div>
<div class="imm-product__price-block"><?= $p['price_block'] ?></div>
<div class="imm-product__actions" id="product">
<form id="form-product"><?= $p['options_html'] ?>
<div class="imm-product-purchase">
<div class="imm-product-purchase__controls">
<input name="product_id" type="hidden" value="<?= (int) $p['id'] ?>"/>
<button class="imm-commerce-button" data-add-label="В корзину" data-cart-label="В корзине" data-cart-url="<?= B ?>/?route=checkout/cart" data-edit-url="<?= B ?>/?route=checkout/cart.edit" data-imm-add-to-cart="" data-state-url="<?= B ?>/?route=checkout/cart.selection" data-url="<?= B ?>/?route=checkout/cart.add" type="button">
<span class="imm-product-purchase__caption"><span data-imm-purchase-label="">В корзину</span></span>
<span aria-hidden="true" class="imm-product-purchase__arrow"><svg class="imm-product-purchase__icon--bag" fill="none" height="20" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" viewbox="0 0 24 24" width="20"><path d="M6 7h12l1 13H5L6 7Z"></path><path d="M9 8V6a3 3 0 0 1 6 0v2"></path></svg><svg class="imm-product-purchase__icon--go" fill="none" height="20" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" viewbox="0 0 24 24" width="20"><path d="M5 12h14m-5-5 5 5-5 5"></path></svg></span>
</button>
<div class="imm-stepper" data-imm-stepper="">
<button aria-label="Уменьшить количество" data-imm-step="-1" type="button">−</button>
<input aria-label="Количество" inputmode="numeric" max="999" min="1" name="quantity" step="1" type="number" value="1"/>
<button aria-label="Увеличить количество" data-imm-step="1" type="button">+</button>
</div>
</div>
<div aria-live="polite" class="imm-product-purchase__feedback" data-imm-cart-feedback="" role="status"></div>
<ul class="imm-product-purchase__badges">
<li class="imm-product-purchase__badge"><img alt="" class="imm-product-purchase__badge-logo" height="36" src="<?= B ?>/image/logos/ozon.svg" width="36"/><span class="imm-product-purchase__badge-body"><span class="imm-product-purchase__badge-title">Оплата через Ozon Pay</span><span class="imm-product-purchase__badge-text">Безопасная оплата на странице Ozon</span></span></li>
<li class="imm-product-purchase__badge"><span aria-hidden="true" class="imm-product-purchase__badge-icon"><svg fill="none" height="24" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" viewBox="0 0 24 24" width="24"><path d="M3 6.5h11v9H3z"></path><path d="M14 9.5h3.6l3.4 3.4v2.6h-7z"></path><circle cx="7" cy="17.5" r="1.8"></circle><circle cx="17" cy="17.5" r="1.8"></circle></svg></span><span class="imm-product-purchase__badge-body"><span class="imm-product-purchase__badge-title">Доставка Ozon</span><span class="imm-product-purchase__badge-text">В пункт выдачи по всей России</span></span></li>
</ul>
</div>
<div class="imm-product__order-actions">
<?php if ($p['order_url'] !== ''): ?><a class="imm-product__order" href="<?= e($p['order_url']) ?>" rel="noopener" target="_blank">
<span aria-hidden="true" class="imm-product__order-icon"><i class="fa-solid fa-bag-shopping"></i></span>
<span class="imm-product__order-body">
<span class="imm-product__order-title">Заказать у производителя</span>
<span class="imm-product__order-text">Официальный магазин — заказ и оплата на vitafon-market.ru</span>
</span>
<span aria-hidden="true" class="imm-product__order-arrow"><svg fill="none" height="20" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" viewbox="0 0 24 24" width="20"><path d="M7 17 17 7M7 7h10v10"></path></svg></span>
</a><?php endif; ?>
<button class="imm-product__order imm-product__order--operator mmr-product-order-trigger" type="button">
<span aria-hidden="true" class="imm-product__order-icon"><i class="fa-solid fa-headset"></i></span>
<span class="imm-product__order-body">
<span class="imm-product__order-title">Заказать через оператора</span>
<span class="imm-product__order-text">Оператор производителя поможет оформить заказ по телефону</span>
</span>
<span aria-hidden="true" class="imm-product__order-arrow"><svg fill="none" height="20" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" viewbox="0 0 24 24" width="20"><path d="M8.5 3H5a2 2 0 0 0-2 2 16 16 0 0 0 16 16 2 2 0 0 0 2-2v-3.5l-5-2-2 2a12 12 0 0 1-5.5-5.5l2-2L8.5 3Z"></path></svg></span>
</button>
</div>
</form>
</div>
<div class="imm-product__side-details">
<?php foreach ($side as $d): ?>
<details<?= $d['open'] ? ' open=""' : '' ?>>
<summary><?= e($d['title']) ?></summary>
<?= $d['html'] ?>
</details>
<?php endforeach; ?>
</div>
<?php if ($p['documents']): ?><a class="imm-product-docs-link" href="#dokumenty">Документы и сертификаты<svg aria-hidden="true" fill="none" height="20" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" viewBox="0 0 20 20" width="20"><path d="M10 4v12m-5-5 5 5 5-5"></path></svg></a><?php endif; ?>
</div>
</section>
<section class="imm-product__panels">
<div class="imm-product__tabs" role="tablist">
<?php foreach ($tabs as $i => $t): ?>
<button aria-selected="<?= $i === 0 ? 'true' : 'false' ?>" class="imm-product__tab<?= $i === 0 ? ' is-active' : '' ?>" data-imm-tab="<?= e($t[0]) ?>" role="tab" type="button"><?= e($t[1]) ?></button>
<?php endforeach; ?>
</div>
<div class="imm-product__tab-panels">
<div class="imm-product__panel is-active" id="tab-description" role="tabpanel">
<div class="imm-product__description"><?= $p['description'] ?></div>
</div>
<?php if ($spec): ?>
<div class="imm-product__panel" hidden="" id="tab-specification" role="tabpanel">
<?= $spec['html'] ?>
</div>
<?php endif; ?>
<?php if ($p['related']): ?>
<div class="imm-product__panel" hidden="" id="tab-dop" role="tabpanel">
<div class="imm-product-related">
<div class="imm-product-related__grid">
<?php foreach ($p['related'] as $card): ?>
<div class="imm-product-related__item"><?php render('product/card', array('card' => $card)); ?></div>
<?php endforeach; ?>
</div>
</div>
</div>
<?php endif; ?>
<?php foreach ($extra as $i => $d): ?>
<div class="imm-product__panel" hidden="" id="tab-extra-<?= $i ?>" role="tabpanel">
<div class="imm-product__description"><?= $d['html'] ?></div>
</div>
<?php endforeach; ?>
<div class="imm-product__panel" hidden="" id="tab-review" role="tabpanel">
<div class="imm-product-reviews" data-notice-error-title="Не удалось отправить" data-notice-network="Проверьте соединение и попробуйте ещё раз." data-notice-success-title="Спасибо!" id="imm-product-reviews">
<div class="imm-product-reviews__layout">
<section aria-labelledby="imm-product-review-write-title" class="imm-product-review-write">
<div class="imm-product-review-write__head">
<span class="imm-product-review-write__eyebrow">Ваш опыт</span>
<h2 class="imm-product-review-write__title" id="imm-product-review-write-title">Оставить отзыв</h2>
<p class="imm-product-review-write__lead">Отзыв появится на странице после проверки модератором.</p>
</div>
<form action="<?= B ?>/index.php" class="imm-product-review-form" id="form-review" method="post" novalidate="">
<div class="imm-product-review-write__fields">
<div class="imm-product-review-field">
<label for="input-author">Ваше имя</label>
<input autocomplete="nickname" class="imm-product-review-input" id="input-author" maxlength="25" name="author" placeholder="Имя или псевдоним" required="" type="text" value=""/>
<div class="imm-product-review-error" id="error-author"></div>
</div>
<div class="imm-product-review-field imm-product-review-field--full">
<label for="input-text">Ваш отзыв</label>
<textarea class="imm-product-review-input imm-product-review-input--area" id="input-text" maxlength="1000" name="text" placeholder="Расскажите о своём опыте использования…" required="" rows="5"></textarea>
<div class="imm-product-review-error" id="error-text"></div>
<p class="imm-product-review-hint">От 25 до 1000 символов.</p>
</div>
<div class="imm-product-review-field imm-product-review-field--full required">
<span class="imm-product-review-field__label">Оценка</span>
<div aria-label="Оценка товара" class="imm-product-review-stars" id="review-rating-group" role="radiogroup">
<input class="imm-product-review-stars__input" id="input-rating-1" name="rating" required="" type="radio" value="1"/>
<label class="imm-product-review-stars__star" data-value="1" for="input-rating-1" title="1 из 5">
<i aria-hidden="true" class="fa-solid fa-star"></i>
</label>
<input class="imm-product-review-stars__input" id="input-rating-2" name="rating" required="" type="radio" value="2"/>
<label class="imm-product-review-stars__star" data-value="2" for="input-rating-2" title="2 из 5">
<i aria-hidden="true" class="fa-solid fa-star"></i>
</label>
<input class="imm-product-review-stars__input" id="input-rating-3" name="rating" required="" type="radio" value="3"/>
<label class="imm-product-review-stars__star" data-value="3" for="input-rating-3" title="3 из 5">
<i aria-hidden="true" class="fa-solid fa-star"></i>
</label>
<input class="imm-product-review-stars__input" id="input-rating-4" name="rating" required="" type="radio" value="4"/>
<label class="imm-product-review-stars__star" data-value="4" for="input-rating-4" title="4 из 5">
<i aria-hidden="true" class="fa-solid fa-star"></i>
</label>
<input class="imm-product-review-stars__input" id="input-rating-5" name="rating" required="" type="radio" value="5"/>
<label class="imm-product-review-stars__star" data-value="5" for="input-rating-5" title="5 из 5">
<i aria-hidden="true" class="fa-solid fa-star"></i>
</label>
</div>
<div class="imm-product-review-error" id="error-rating"></div>
</div>
<div class="imm-product-review-field imm-product-review-field--full">
<div class="imm-comment-captcha">
<label class="imm-comment-captcha__label" for="input-captcha"></label>
<div class="imm-comment-captcha__box">
<div class="imm-comment-captcha__visual">
<img alt="Символы с картинки" class="imm-comment-captcha__image" height="48" id="review-captcha-img" src="data:image/gif;base64,R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw==" width="168"/>
<button aria-label="Обновить код" class="imm-comment-captcha__refresh" data-captcha-refresh="review-captcha-img" type="button">
<svg aria-hidden="true" focusable="false" height="18" viewbox="0 0 24 24" width="18"><path d="M17.65 6.35A7.958 7.958 0 0012 4c-4.42 0-7.99 3.58-7.99 8s3.57 8 7.99 8c3.73 0 6.84-2.55 7.73-6h-2.08a5.99 5.99 0 01-5.65 4c-3.31 0-6-2.69-6-6s2.69-6 6-6c1.66 0 3.14.69 4.22 1.78L13 11h7V4l-2.35 2.35z" fill="currentColor"></path></svg>
</button>
</div>
<input autocapitalize="off" autocomplete="off" class="imm-comment-captcha__input" id="input-captcha" maxlength="6" name="captcha" placeholder="" spellcheck="false" type="text" value=""/>
</div>
<div class="imm-comment-error" id="error-captcha"></div>
</div>
</div>
</div>
<div class="imm-product-review-notice" hidden="" id="review-notice" role="status">
<strong class="imm-product-review-notice__title"></strong>
<span class="imm-product-review-notice__text"></span>
</div>
<button class="imm-product-review-submit" id="button-review" type="submit">Отправить отзыв</button>
</form>
</section>
<div class="imm-product-reviews__aside">
<div class="imm-product-reviews__list" id="review"><?= $reviews_html ?></div>
</div>
</div>
</div>
<script type="text/javascript"><!--
(function () {
  var form = document.getElementById('form-review');
  if (!form) return;

  var root = document.getElementById('imm-product-reviews');
  var noticeErrorTitle = (root && root.getAttribute('data-notice-error-title')) || 'Could not send';
  var noticeSuccessTitle = (root && root.getAttribute('data-notice-success-title')) || 'Thank you!';
  var noticeNetwork = (root && root.getAttribute('data-notice-network')) || 'Check your connection and try again.';

  function refreshCaptcha(imgId) {
    var img = document.getElementById(imgId);
    if (!img) return;
    img.src = 'index.php?route=extension/opencart/captcha/basic.captcha&refresh=1&t=' + Date.now();
  }

  document.querySelectorAll('#imm-product-reviews [data-captcha-refresh]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      refreshCaptcha(btn.getAttribute('data-captcha-refresh'));
    });
  });

  var ratingGroup = document.getElementById('review-rating-group');
  if (ratingGroup) {
    var starLabels = ratingGroup.querySelectorAll('.imm-product-review-stars__star');
    var paintStars = function (value) {
      starLabels.forEach(function (label) {
        label.classList.toggle('is-active', Number(label.getAttribute('data-value')) <= value);
      });
    };
    ratingGroup.querySelectorAll('.imm-product-review-stars__input').forEach(function (input) {
      input.addEventListener('change', function () { paintStars(Number(input.value)); });
    });
    starLabels.forEach(function (label) {
      label.addEventListener('mouseenter', function () { paintStars(Number(label.getAttribute('data-value'))); });
    });
    ratingGroup.addEventListener('mouseleave', function () {
      var checked = ratingGroup.querySelector('.imm-product-review-stars__input:checked');
      paintStars(checked ? Number(checked.value) : 0);
    });
  }

  function fieldId(key) {
    return 'input-' + String(key).replace(/_/g, '-');
  }

  function showNotice(title, message, isError) {
    var notice = document.getElementById('review-notice');
    if (!notice) return;
    notice.querySelector('.imm-product-review-notice__title').textContent = title || '';
    notice.querySelector('.imm-product-review-notice__text').textContent = message || '';
    notice.hidden = false;
    notice.classList.toggle('is-error', !!isError);
    notice.classList.toggle('is-success', !isError);
    notice.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }

  var reviewList = document.getElementById('review');
  if (reviewList && window.jQuery) {
    jQuery(reviewList).on('click', '.pagination a', function (e) {
      e.preventDefault();
      jQuery(reviewList).load(this.href);
    });
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();

    var btn = document.getElementById('button-review');
    btn.disabled = true;

    form.querySelectorAll('.is-invalid').forEach(function (el) { el.classList.remove('is-invalid'); });
    form.querySelectorAll('.imm-product-review-error, .imm-comment-error').forEach(function (el) { el.textContent = ''; });
    document.getElementById('review-notice').hidden = true;

    if (!form.checkValidity()) {
      form.reportValidity();
      btn.disabled = false;
      return;
    }

    fetch(form.action, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
      body: new URLSearchParams(new FormData(form)).toString(),
      credentials: 'same-origin'
    }).then(function (response) {
      return response.json().catch(function () {
        throw new Error('invalid-json');
      });
    }).then(function (json) {
      btn.disabled = false;
      refreshCaptcha('review-captcha-img');

      if (json.error) {
        if (json.error.warning) {
          showNotice(noticeErrorTitle, json.error.warning, true);
        }
        Object.keys(json.error).forEach(function (key) {
          if (key === 'warning') return;
          var input = document.getElementById(fieldId(key));
          var errorEl = document.getElementById('error-' + key.replace(/_/g, '-'));
          if (input) input.classList.add('is-invalid');
          if (errorEl) errorEl.textContent = json.error[key];
        });
        return;
      }

      if (json.success) {
        form.reset();
        if (ratingGroup) {
          ratingGroup.querySelectorAll('.imm-product-review-stars__star').forEach(function (label) {
            label.classList.remove('is-active');
          });
        }
        showNotice(noticeSuccessTitle, json.success, false);
      }
    }).catch(function () {
      btn.disabled = false;
      showNotice(noticeErrorTitle, noticeNetwork, true);
    });
  });
})();
//--></script>
</div>
</div>
</section>
<?php render('product/documents', array('keys' => $p['documents'])); ?>
<?= $p['market_reviews'] ?>
<?php render('product/articles', array('articles' => $p['articles'])); ?>
</div>
</div>
<div aria-hidden="true" class="imm-feedback-modal" id="product-order-modal">
<div class="imm-feedback-backdrop" data-product-order-close=""></div>
<div aria-labelledby="product-order-title" aria-modal="true" class="imm-feedback-dialog imm-product-order-dialog" role="dialog">
<button aria-label="Закрыть" class="imm-feedback-close" data-product-order-close="" type="button"><i class="fa-solid fa-xmark"></i></button>
<form class="imm-feedback-form" id="product_order_form">
<input id="product_order_title" type="hidden" value="<?= e($p['name']) ?>"/>
<input id="product_order_price" type="hidden" value="<?= e($p['price']) ?>"/>
<input id="product_order_code" type="hidden" value="<?= e($p['name']) ?>"/>
<input id="product_order_url" type="hidden" value="<?= e(SITE_URL . $path) ?>"/>
<div class="imm-product-order-dialog__media">
<img alt="<?= e($p['name']) ?>" class="imm-product-order-dialog__image" src="<?= e($p['modal_image']) ?>"/>
</div>
<h2 class="imm-feedback-title" id="product-order-title"><?= e($p['name']) ?></h2>
<?= $p['modal_price_html'] ?> <p class="imm-feedback-lead">Оставьте контакты — оператор производителя свяжется с вами и поможет оформить заказ.</p>
<div class="imm-feedback-fields">
<div class="form-group">
<label for="mmr_product_order_name">Имя</label>
<input autocomplete="name" class="form-control" id="mmr_product_order_name" type="text"/>
</div>
<div class="form-group required">
<label for="mmr_product_order_phone">Телефон</label>
<input autocomplete="tel" class="form-control" id="mmr_product_order_phone" required="" type="tel"/>
</div>
</div>
<div aria-live="polite" class="imm-feedback-result" id="product_order_result"></div>
<div class="imm-feedback-actions">
<button class="imm-feedback-submit mmr-product-order-submit" type="submit"><i aria-hidden="true" class="fa-solid fa-reply"></i> Заказать</button>
<a class="imm-feedback-catalog" href="<?= B ?>/tovary_zdorovia">Перейти в каталог товаров</a>
</div>
<label class="imm-feedback-consent"><input name="personal" required="" type="checkbox" value="agree"/> Нажимая кнопку «Заказать», я даю своё согласие на обработку персональных данных</label>
</form>
</div>
</div>
<script type="text/javascript"><!--
(function () {
  var tabs = document.querySelectorAll('#product-info [data-imm-tab]');

  function activateTab(id, shouldScroll) {
    document.querySelectorAll('#product-info .imm-product__tab').forEach(function (tab) {
      var active = tab.getAttribute('data-imm-tab') === id;
      tab.classList.toggle('is-active', active);
      tab.setAttribute('aria-selected', active ? 'true' : 'false');
    });
    document.querySelectorAll('#product-info .imm-product__panel').forEach(function (panel) {
      var active = panel.id === id;
      panel.classList.toggle('is-active', active);
      panel.hidden = !active;
    });
    var panel = document.getElementById(id);
    if (panel && shouldScroll) {
      var header = document.querySelector('.mmr-header, .mmr-head, header');
      var offset = (header ? header.getBoundingClientRect().height : 0) + 12;
      var top = panel.getBoundingClientRect().top + window.scrollY - offset;
      // Prefer tabs bar if present above the panel
      var tabsBar = document.querySelector('#product-info .imm-product__tabs');
      if (tabsBar) {
        top = tabsBar.getBoundingClientRect().top + window.scrollY - offset;
      }
      window.scrollTo({ top: Math.max(0, top), behavior: 'smooth' });
    }
    if (id && window.history && window.history.replaceState) {
      try {
        window.history.replaceState(null, '', window.location.pathname + window.location.search + '#' + id);
      } catch (err) {}
    }
  }

  tabs.forEach(function (tab) {
    tab.addEventListener('click', function (e) {
      e.preventDefault();
      var id = tab.getAttribute('data-imm-tab');
      var fromTabBar = tab.classList.contains('imm-product__tab');
      activateTab(id, !fromTabBar);
    });
  });

  var hash = (window.location.hash || '').replace(/^#/, '');
  if (hash && document.getElementById(hash) && document.getElementById(hash).classList.contains('imm-product__panel')) {
    activateTab(hash, true);
  }

  var orderModal = document.getElementById('product-order-modal');
  var orderForm = document.getElementById('product_order_form');
  var orderPhone = document.getElementById('mmr_product_order_phone');
  var orderResult = document.getElementById('product_order_result');
  var orderSubmit = orderForm ? orderForm.querySelector('.mmr-product-order-submit') : null;

  function openProductOrderModal() {
    if (!orderModal) return;
    orderModal.classList.add('is-open');
    orderModal.setAttribute('aria-hidden', 'false');
    document.body.classList.add('mmr-modal-open');
    if (orderResult) orderResult.innerHTML = '';
    if (orderSubmit) orderSubmit.disabled = false;
    window.requestAnimationFrame(function () { orderPhone?.focus(); });
  }

  function closeProductOrderModal() {
    if (!orderModal) return;
    orderModal.classList.remove('is-open');
    orderModal.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('mmr-modal-open');
  }

  document.querySelectorAll('.mmr-product-order-trigger').forEach(function (button) {
    button.addEventListener('click', openProductOrderModal);
  });

  document.querySelectorAll('[data-product-order-close]').forEach(function (button) {
    button.addEventListener('click', closeProductOrderModal);
  });

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape' && orderModal && orderModal.classList.contains('is-open')) {
      closeProductOrderModal();
    }
  });

  orderForm?.addEventListener('submit', function (event) {
    event.preventDefault();
    if (!orderForm.checkValidity()) {
      orderForm.reportValidity();
      return;
    }

    if (orderResult) orderResult.innerHTML = '<div class="alert alert-info">Отправляем…</div>';
    if (orderSubmit) orderSubmit.disabled = true;

    var params = new URLSearchParams();
    params.append('page_url', window.location.href);
    params.append('product', '<?= (int) $p['id'] ?>');
    params.append('fields[]', document.getElementById('mmr_product_order_name').value);
    params.append('fields[]', orderPhone.value);
    params.append('labels[]', 'Имя');
    params.append('labels[]', 'Телефон');

    fetch((document.documentElement.dataset.base || '') + '/?route=common/lead&type=product', {
      method: 'POST',
      headers: {'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'},
      body: params.toString()
    }).then(function (response) { return response.text(); }).then(function (data) {
      if (data.trim() === '0') throw new Error('validation');
      if (orderResult) orderResult.innerHTML = '<div class="alert alert-success">Спасибо! Ваш запрос отправлен — мы свяжемся с вами как можно скорее.</div>';
      window.setTimeout(closeProductOrderModal, 1800);
    }).catch(function () {
      if (orderResult) orderResult.innerHTML = '<div class="alert alert-danger">Не удалось отправить заявку. Проверьте телефон и попробуйте ещё раз.</div>';
      if (orderSubmit) orderSubmit.disabled = false;
    });
  });
})();

$('#input-subscription').on('change', function() {
    $('.subscription').addClass('d-none');
    $('#subscription-description-' + $(this).val()).removeClass('d-none');
});

$('#form-product').on('submit', function(e) {
    e.preventDefault();
});

$(document).ready(function() {
    $('.magnific-popup').magnificPopup({
        type: 'image',
        delegate: 'a',
        gallery: { enabled: true }
    });
});
//--></script>
</main>
