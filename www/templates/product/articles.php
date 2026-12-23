<?php
/**
 * Блок "Статьи по теме" на странице товара (ТЗ, п. 77).
 * $articles: 3-4 статьи сайта (поле articles в content/products/<id>.json).
 * Нет подходящих статей: блока нет. Собирает tools/data/product_documents.py.
 */
if (!$articles) {
    return;
}
?>
<section aria-labelledby="stati-title" class="imm-product-articles">
<h2 class="imm-product-articles__title" id="stati-title">Статьи по теме</h2>
<ul class="imm-product-articles__list<?= count($articles) === 3 ? ' imm-product-articles__list--three' : '' ?>">
<?php foreach ($articles as $a): ?>
<li class="imm-product-articles__item">
<a class="imm-product-articles__card" href="<?= e(with_base($a['href'])) ?>">
<?php if ($a['image']): ?><span class="imm-product-articles__cover"><img alt=""<?= img_size_attrs($a['image']) ?> loading="lazy" src="<?= e(with_base($a['image']['src'])) ?>"/></span><?php endif; ?>
<span class="imm-product-articles__name"><?= e($a['title']) ?></span>
</a>
</li>
<?php endforeach; ?>
</ul>
</section>
