<?php
/**
 * Общий макет любой страницы: <head>, шапка, середина страницы, подвал.
 * $page — данные страницы из content/pages (см. app/router.php), $path — её адрес.
 */
$canonical = SITE_URL . ($path === '/' ? '/' : $path);
?><!DOCTYPE html>
<html data-language="ru-ru" dir="ltr" lang="ru">
<head>
<?php render('partials/head-top'); ?>
<title><?= $page['title'] ?></title>
<?= $page['meta'] ?>

<?php render('assets/' . $page['type']); ?>
<link href="<?= e($canonical) ?>" rel="canonical"/>
<?= $page['ld'] ?>

<?php render('partials/head-bottom'); ?>
</head>
<body<?= $page['body_class'] !== '' ? ' class="' . e($page['body_class']) . '"' : '' ?>>
<?php render('partials/header'); ?>
<?= with_base($page['main']) ?>
<?php render('partials/footer'); ?>
</body></html>
