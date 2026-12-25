<?php
/**
 * Общий макет любой страницы: <head>, шапка, середина страницы, подвал.
 * $page — данные страницы из content/pages (см. app/router.php), $path — её адрес.
 */
$canonical = SITE_URL . ($path === '/' ? '/' : $path);
shop_utm_remember();
require_once ROOT . '/app/consent.php';
// блок "Поможем выбрать аппарат" (ТЗ, п. 76): главная, каталог, блог и статьи
$choose = in_array($page['type'], array('home', 'store-category', 'blog-category', 'article'), true);
$order = isset($page['vars']['order']) ? $page['vars']['order'] : null;
ob_start();
?><!DOCTYPE html>
<html data-base="<?= e(B) ?>" data-language="ru-ru" dir="ltr" lang="ru">
<head>
<?php render('partials/head-top'); ?>
<title><?= $page['title'] ?></title>
<?= meta_with_image($page, $path) ?>

<?php render('assets/' . $page['type']); ?>
<?php if ($page['type'] !== 'commerce') { // корзина и заказ закрыты от поиска, основного адреса у них нет ?>
<link href="<?= e($canonical) ?>" rel="canonical"/>
<?php } ?>
<?= schema_fix_ld($page['ld'], $path) . schema_extra($page, $path) ?>

<?php render('partials/head-bottom'); ?>
</head>
<body<?= $page['body_class'] !== '' ? ' class="' . e($page['body_class']) . '"' : '' ?>>
<?php render('partials/header'); ?>
<?php
if (isset($page['template'])) {
    ob_start();
    render($page['template'], $page['vars'] + array('path' => $path));
    echo with_base(ob_get_clean());
} else {
    echo with_base($page['main']);
}
?>
<?php if ($choose) { render('partials/lead-choose'); } ?>
<?php render('partials/footer'); ?>
<script src="<?= B ?>/catalog/view/javascript/imm-analytics.js"<?= shop_order_paid($order) && !shop_metrika_ready($order) ? ' data-order="' . e($order['id']) . '" data-total="' . (int) $order['total'] . '"' : '' ?>></script>
</body></html>
<?php echo asset_versions(defer_scripts(consent_frames(fix_iframes(fix_images(fix_heading_levels(ob_get_clean())))))); ?>
