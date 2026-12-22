<?php
/**
 * Общий макет любой страницы: <head>, шапка, середина страницы, подвал.
 * $page — данные страницы из content/pages (см. app/router.php), $path — её адрес.
 */
$canonical = SITE_URL . ($path === '/' ? '/' : $path);
ob_start();
?><!DOCTYPE html>
<html data-base="<?= e(B) ?>" data-language="ru-ru" dir="ltr" lang="ru">
<head>
<?php render('partials/head-top'); ?>
<title><?= $page['title'] ?></title>
<?= $page['meta'] ?>

<?php render('assets/' . $page['type']); ?>
<link href="<?= e($canonical) ?>" rel="canonical"/>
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
<?php render('partials/footer'); ?>
</body></html>
<?php echo asset_versions(defer_scripts(fix_iframes(fix_images(fix_heading_levels(ob_get_clean()))))); ?>
