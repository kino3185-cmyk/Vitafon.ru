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
<?php foreach ($docs as $doc):
    $href = e(with_base($doc['pdf']));
    $file = trim(preg_replace('/[\\\\\/:*?"<>|«»]+/u', '', $doc['title'])) . '.pdf';
    $size = @filesize(ROOT . str_replace('{{B}}', '', $doc['pdf']));
    $size = $size < 1000000 ? round($size / 1024) . ' КБ' : str_replace('.', ',', round($size / 1048576, 1)) . ' МБ';
?>
<li class="imm-product-docs__item">
<a aria-hidden="true" class="imm-product-docs__preview" href="<?= $href ?>" rel="noopener" tabindex="-1" target="_blank"><img alt="" height="<?= (int) $doc['height'] ?>" loading="lazy" src="<?= e(with_base($doc['preview'])) ?>" width="<?= (int) $doc['width'] ?>"/></a>
<div class="imm-product-docs__body">
<h3 class="imm-product-docs__name"><?= e($doc['title']) ?></h3>
<p class="imm-product-docs__note"><?= $doc['note'] !== '' ? e($doc['note']) . '. ' : '' ?><span class="imm-product-docs__size">PDF, <?= $size ?></span></p>
<div class="imm-product-docs__actions">
<a class="imm-product-docs__button" href="<?= $href ?>" rel="noopener" target="_blank"><svg aria-hidden="true" fill="none" height="18" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" viewBox="0 0 18 18" width="18"><path d="M5 13 13 5M6.5 5H13v6.5"></path></svg><span>Открыть PDF</span><span class="visually-hidden">: <?= e($doc['title']) ?></span></a>
<a class="imm-product-docs__button" download="<?= e($file) ?>" href="<?= $href ?>"><svg aria-hidden="true" fill="none" height="18" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" viewBox="0 0 18 18" width="18"><path d="M9 3v8M5.5 7.8 9 11.2l3.5-3.4M3.5 15h11"></path></svg><span>Скачать PDF</span><span class="visually-hidden">: <?= e($doc['title']) ?></span></a>
</div>
</div>
</li>
<?php endforeach; ?>
</ul>
</section>
