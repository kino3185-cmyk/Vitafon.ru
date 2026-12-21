<?php
/**
 * Единая точка входа сайта immunitet.org.
 * Все адреса, кроме файлов (картинки, стили, PDF), приходят сюда через .htaccess.
 */
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/router.php';

route_request();
