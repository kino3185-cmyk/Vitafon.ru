"""Делает шаблон страницы товара www/templates/product/page.php из настоящей страницы снимка.

Разметка берётся как есть, а места с данными товара заменяются выводом из $p
(данные из www/content/products/<id>.json). Запускается один раз; дальше шаблон
правится руками.
"""
import re
from common import SITE, rootify

SAMPLE = "tovary_zdorovia/apparaty_vitafon/ooo_vitafon/vitafon/index.html"
OUT = SITE.parent / "www/templates/product/page.php"


def sub(pattern, repl, s, flags=re.S):
    new, n = re.subn(pattern, lambda m: m.expand(repl), s, count=1, flags=flags)
    if n != 1:
        raise SystemExit("не найдено: " + pattern[:80])
    return new


html = (SITE / SAMPLE).read_text(encoding="utf-8")
s = html[html.index('<main class="content-container">'): html.rindex("</main>") + 7]
s = rootify(s, "tovary_zdorovia/apparaty_vitafon/ooo_vitafon/vitafon")

# галерея
s = sub(r'(<div class="imm-product__gallery-main magnific-popup">).*?(</div>\s*<div class="imm-product__gallery-thumbs magnific-popup">).*?(</div>\s*</div>\s*<div class="imm-product__summary">)',
        r'''\1
<a class="imm-product__gallery-link" href="<?= e($p['gallery']['main']['href']) ?>" title="<?= e($p['gallery']['main']['title']) ?>">
<img alt="<?= e($p['name']) ?>" class="imm-product__gallery-image" src="<?= e($p['gallery']['main']['src']) ?>"/>
</a>
</div>
<?php if ($p['gallery']['thumbs']): ?><div class="imm-product__gallery-thumbs magnific-popup">
<?php foreach ($p['gallery']['thumbs'] as $t): ?>
<a class="imm-product__gallery-thumb" href="<?= e($t['href']) ?>" title="<?= e($p['name']) ?>">
<img alt="<?= e($p['name']) ?>" src="<?= e($t['src']) ?>"/>
</a>
<?php endforeach; ?>
</div><?php endif; ?>
</div>
<div class="imm-product__summary">''', s)
s = sub(r'<a class="imm-product__eyebrow" href="[^"]*">[^<]*</a>',
        '''<?php if ($p['category']): ?><a class="imm-product__eyebrow" href="<?= e($p['category']['href']) ?>"><?= e($p['category']['name']) ?></a><?php endif; ?>''', s)
s = sub(r'<h1 class="imm-product__title">[^<]*</h1>', '''<h1 class="imm-product__title"><?= e($p['name']) ?></h1>''', s)
s = sub(r'<div class="imm-product__rating">.*?</button>\s*</div>', '''<div class="imm-product__rating">
<?= $p['rating_html'] ?>
<button class="imm-product__reviews-link" data-imm-tab="tab-review" type="button"><?= e($p['reviews_link']) ?></button>
</div>''', s)
s = sub(r'(<div class="imm-product__price-block">).*?(</div>)', r'''\1<?= $p['price_block'] ?>\2''', s)
s = sub(r'(<div class="imm-product__intro">).*?(</div>\s*<div class="imm-product__actions")', r'''\1<?= $p['intro'] ?>\2''', s)
s = sub(r'(<form id="form-product">)', r'''\1<?= $p['options_html'] ?>''', s)
s = sub(r'(<input name="product_id" type="hidden" value=")\d+', r'''\1<?= (int) $p['id'] ?>''', s)
s = sub(r'<a class="imm-product__order" href="[^"]*"', '''<?php if ($p['order_url'] !== ''): ?><a class="imm-product__order" href="<?= e($p['order_url']) ?>"''', s)
s = sub(r'(<span class="imm-product__order-title">Заказать у производителя</span>.*?</a>)', r'''\1<?php endif; ?>''', s)
s = sub(r'(<div class="imm-product__side-details">).*?(</div>\s*</div>\s*</section>\s*<section class="imm-product__panels">)', r'''\1
<?php foreach ($p['details'] as $d): ?>
<details<?= $d['open'] ? ' open=""' : '' ?>>
<summary><?= e($d['title']) ?></summary>
<?= $d['html'] ?>
</details>
<?php endforeach; ?>
\2''', s)
s = sub(r'(<div class="imm-product__tabs" role="tablist">).*?(</div>)', r'''\1
<?php foreach ($p['tabs'] as $i => $t): ?>
<button aria-selected="<?= $i === 0 ? 'true' : 'false' ?>" class="imm-product__tab<?= $i === 0 ? ' is-active' : '' ?>" data-imm-tab="<?= e($t[0]) ?>" role="tab" type="button"><?= e($t[1]) ?></button>
<?php endforeach; ?>
\2''', s)
s = sub(r'(<div class="imm-product__description">).*?(</div>\s*</div>\s*<div class="imm-product__panel" hidden="" id="tab-review")', r'''\1<?= $p['description'] ?>\2''', s)
s = sub(r"""(<div class="imm-product-reviews__list" id="review">).*?(</div>\s*</div>\s*</div>\s*</div>\s*<script type="text/javascript"><!--\s*\(function \(\) \{\s*var form = document\.getElementById\('form-review'\))""", r"""\1<?= $reviews_html ?>\2""", s)
s = sub(r'<section aria-labelledby="imm-product-related-title" class="imm-product-related">.*?</section>', '''<?= $p['market_reviews'] ?>
<?php if ($p['related']): ?>
<section aria-labelledby="imm-product-related-title" class="imm-product-related">
<div class="imm-product-related__head">
<h2 class="imm-product-related__title" id="imm-product-related-title"><?= e($p['related_title']) ?></h2>
</div>
<div class="imm-product-related__grid">
<?php foreach ($p['related'] as $card): ?>
<div class="imm-product-related__item"><?php render('product/card', array('card' => $card)); ?></div>
<?php endforeach; ?>
</div>
</section>
<?php endif; ?>''', s)
s = sub(r'(<input id="product_order_title" type="hidden" value=")[^"]*', r'''\1<?= e($p['name']) ?>''', s)
s = sub(r'(<input id="product_order_price" type="hidden" value=")[^"]*', r'''\1<?= e($p['price']) ?>''', s)
s = sub(r'(<input id="product_order_code" type="hidden" value=")[^"]*', r'''\1<?= e($p['name']) ?>''', s)
s = sub(r'(<input id="product_order_url" type="hidden" value=")[^"]*', r'''\1<?= e(SITE_URL . $path) ?>''', s)
s = sub(r'(<img alt=")[^"]*(" class="imm-product-order-dialog__image" src=")[^"]*', r'''\1<?= e($p['name']) ?>\2<?= e($p['modal_image']) ?>''', s)
s = sub(r'(<h2 class="imm-feedback-title" id="product-order-title">)[^<]*', r'''\1<?= e($p['name']) ?>''', s)
s = sub(r'<p class="imm-product-order-dialog__price">[^<]*</p>', '''<?= $p['modal_price_html'] ?>''', s)

if re.search(r"Витафон|7 200|vitafon-product-68|product-68-", re.sub(r"<\?.*?\?>", "", s, flags=re.S)):
    left = re.findall(r".{40}(?:Витафон|7 200|product-68).{40}", re.sub(r"<\?.*?\?>", "", s, flags=re.S))
    print("ВНИМАНИЕ, остались данные образца:", left[:5])

header = """<?php
/**
 * Середина страницы товара.
 * $p — данные товара из content/products/<id>.json (с поправками страницы),
 * $reviews_html — список отзывов для текущей страницы отзывов, $path — адрес страницы.
 * Сделан из настоящей страницы снимка (tools/skeleton/gen_product_template.py), дальше правится руками.
 */
?>
"""
OUT.parent.mkdir(parents=True, exist_ok=True)
OUT.write_text(header + s.replace("{{B}}", "<?= B ?>") + "\n", encoding="utf-8")

card = """<?php
/** Карточка товара: блок "С этим товаром также смотрят". $card — данные карточки. */
?>
<div class="product-thumb">
<div class="image"><a href="<?= e(with_base($card['href'])) ?>"><img alt="<?= e($card['name']) ?>" class="img-fluid" loading="lazy" src="<?= e(with_base($card['image'])) ?>" title="<?= e($card['name']) ?>"/></a></div>
<div class="content">
<div class="description">
<h4><a href="<?= e(with_base($card['href'])) ?>" title="<?= e($card['name']) ?>"><?= e($card['name']) ?></a></h4>
<p><?= $card['text'] ?></p>
<div class="imm-store-card__meta">
<?= $card['rating_html'] ?>
<div class="price">
<span class="price-new"><?= e($card['price']) ?></span>
</div>
</div>
</div>
<div class="imm-store-card__actions">
<a class="imm-store-card__details" href="<?= e(with_base($card['href'])) ?>">Подробнее</a>
<?php if ($card['manufacturer_url'] !== ''): ?><a class="imm-store-card__manufacturer" href="<?= e($card['manufacturer_url']) ?>" rel="noopener" target="_blank">Заказать у производителя</a><?php endif; ?>
</div>
</div>
</div>
"""
(OUT.parent / "card.php").write_text(card, encoding="utf-8")
print("шаблон:", OUT, len(s))
