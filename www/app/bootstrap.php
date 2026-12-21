<?php
/**
 * Общие настройки и функции.
 * B — префикс адресов сайта: '' на рабочем домене, '/vitafon.ru' на тестовом стенде.
 * Определяется сам по папке, где лежит index.php, руками менять не нужно.
 */
define('ROOT', dirname(__DIR__));
define('B', rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/'));
define('SITE_URL', 'https://immunitet.org');

/** Экранирование для вывода в HTML. */
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Подставляет префикс сайта вместо метки {{B}} в сохранённой разметке. */
function with_base($html)
{
    return str_replace('{{B}}', B, $html);
}

/** Выводит шаблон из templates/ с переданными переменными. */
function render($template, array $vars = array())
{
    extract($vars, EXTR_SKIP);
    include ROOT . '/templates/' . $template . '.php';
}

/**
 * Добавляет к своим стилям и скриптам ?v=дата изменения файла: браузер хранит
 * их неделю, а с меткой после правки сразу берет новый файл.
 */
function asset_versions($html)
{
    return preg_replace_callback('#((?:href|src)=")(' . preg_quote(B, '#') . '/catalog/view/[^"?]+\.(?:css|js))"#', function ($m) {
        $file = ROOT . substr($m[2], strlen(B));
        return $m[1] . $m[2] . (is_file($file) ? '?v=' . filemtime($file) : '') . '"';
    }, $html);
}
