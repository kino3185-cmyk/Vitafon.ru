<?php
/**
 * Блок "Документы и сертификаты" на странице товара (ТЗ, п. 26).
 * $keys: какие документы относятся к товару (поле documents в content/products/<id>.json).
 * Названия, номера и файлы лежат в documents.json рядом, один документ на все товары.
 * Собирает tools/data/product_documents.py.
 */
$registry = json_decode(file_get_contents(__DIR__ . '/documents.json'), true);
$docs = array();
foreach ($keys as $key) {
    if (isset($registry[$key])) {
        $docs[] = $registry[$key];
    }
}
if (!$docs) {
    return;
}
?>
<section aria-labelledby="dokumenty-title" class="imm-product-docs" id="dokumenty">
<h2 class="imm-product-docs__title" id="dokumenty-title">Документы и сертификаты</h2>
<ul class="imm-product-docs__list">
<?php // правка клиента от 24.12: легкая галерея без кнопок, документ открывается по нажатию на картинку
foreach ($docs as $doc): ?>
<li class="imm-product-docs__item">
<a class="imm-product-docs__card" href="<?= e(with_base($doc['pdf'])) ?>" rel="noopener" target="_blank"<?= $doc['note'] !== '' ? ' title="' . e($doc['note']) . '"' : '' ?>>
<span class="imm-product-docs__preview"><img alt="" height="<?= (int) $doc['height'] ?>" loading="lazy" src="<?= e(with_base($doc['preview'])) ?>" width="<?= (int) $doc['width'] ?>"/></span>
<span class="imm-product-docs__name"><?= e($doc['title']) ?></span>
</a>
</li>
<?php endforeach; ?>
</ul>
</section>
