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

/**
 * Уровни заголовков по порядку, без пропусков (ТЗ, п. 56): после h2 идёт h3, а не h4.
 * Тексты статей и товаров перенесены как есть, и в них уровни часто прыгают. Правим
 * на выводе: каждый заголовок получает уровень на один ниже своего родителя (ближайшего
 * заголовка выше с меньшим исходным номером), так соседи одного уровня остаются равны.
 * Класс imm-hl-N сохраняет прежний вид (варианты .imm-hl-N в стилях рядом с hN).
 * Плашка "О том, как выбрать аппарат..." не заголовок: она становится блоком текста.
 */
function fix_heading_levels($html)
{
    $html = preg_replace_callback('#<h4((?:\s(?!class=)[^>]*)?)>((?:\s|<[^>]+>)*О том, как выбрать аппарат.*?)</h4>#su', function ($m) {
        return '<div class="imm-callout-title imm-hl-4"' . $m[1] . '>' . $m[2] . '</div>';
    }, $html);
    $stack = array(); // пары [исходный уровень, новый уровень]
    // скрипты и стили пропускаем: в них "<h2" может встретиться строкой
    return preg_replace_callback('#<(script|style)\b.*?</\1>|<h([1-6])(\s[^>]*)?>(.*?)</h\2>#si', function ($m) use (&$stack) {
        if ($m[1] !== '') {
            return $m[0];
        }
        $level = (int) $m[2];
        while ($stack && $stack[count($stack) - 1][0] >= $level) {
            array_pop($stack);
        }
        $new = $stack ? min($level, $stack[count($stack) - 1][1] + 1) : $level;
        $stack[] = array($level, $new);
        if ($new === $level) {
            return $m[0];
        }
        $attrs = isset($m[3]) ? $m[3] : '';
        if (preg_match('/\sclass="[^"]*"/', $attrs)) {
            $attrs = preg_replace('/\sclass="([^"]*)"/', ' class="$1 imm-hl-' . $level . '"', $attrs, 1);
        } else {
            $attrs .= ' class="imm-hl-' . $level . '"';
        }
        return '<h' . $new . $attrs . '>' . $m[4] . '</h' . $new . '>';
    }, $html);
}

/**
 * Ленивая загрузка картинок (ТЗ, п. 42): у <img> без атрибута loading ставим
 * loading="lazy" и decoding="async". Не трогаем то, что видно сразу при открытии:
 * логотип, главное фото товара и картинки с fetchpriority (обложки статей).
 */
/**
 * Встроенные видео (п. 72 и битые плееры из старого сайта):
 * - у старых плееров адрес лежал в data-src и подставлялся скриптом OpenCart,
 *   которого больше нет, поэтому рамка была пустой: переносим адрес в src;
 * - плеер грузится, только когда до него долистали (loading="lazy"),
 *   иначе Rutube и VK тянут около мегабайта скриптов при открытии страницы;
 * - у рамки без подписи появляется title для экранного диктора.
 */
function fix_iframes($html)
{
    return preg_replace_callback('#<iframe\b[^>]*>#i', function ($m) {
        $tag = $m[0];
        if (!preg_match('/\ssrc=/i', $tag) && preg_match('/\sdata-src=/i', $tag)) {
            $tag = preg_replace('/\sdata-src=/i', ' src=', $tag, 1);
        }
        $add = '';
        if (stripos($tag, ' loading=') === false) $add .= ' loading="lazy"';
        if (stripos($tag, ' title=') === false) $add .= ' title="Видео"';
        return $add === '' ? $tag : preg_replace('#\s*>$#', $add . '>', $tag, 1);
    }, $html);
}

/**
 * п. 72: скрипты сайта не задерживают первую отрисовку страницы.
 * Свои файлы (src="/...") получают defer: браузер качает их параллельно
 * и запускает по порядку, когда страница разобрана. Встроенные куски кода,
 * которым нужен jQuery, запускаются по DOMContentLoaded, то есть уже после
 * отложенных файлов. Сторонние счётчики не трогаем.
 */
function defer_scripts($html)
{
    $html = preg_replace_callback('#<script\b([^>]*)>#i', function ($m) {
        $attrs = $m[1];
        if (!preg_match('#\ssrc="/(?!/)#i', $attrs) || preg_match('#\s(?:defer|async)\b|type="module"#i', $attrs)) {
            return $m[0];
        }
        return '<script' . $attrs . ' defer>';
    }, $html);
    return preg_replace_callback('#<script\b((?:(?!\ssrc=)[^>])*)>(.*?)</script>#is', function ($m) {
        if (preg_match('#type="(?!text/javascript)#i', $m[1]) || !preg_match('#\$\(|\$\.|jQuery#', $m[2])) {
            return $m[0];
        }
        return '<script' . $m[1] . ">document.addEventListener('DOMContentLoaded', function () {\n" . $m[2] . "\n});</script>";
    }, $html);
}

function fix_images($html)
{
    return preg_replace_callback('#<img\b[^>]*>#i', function ($m) {
        $tag = $m[0];
        if (stripos($tag, ' loading=') !== false || stripos($tag, 'fetchpriority') !== false
            || preg_match('/class="[^"]*(?:mmr-brand__logo|imm-product__gallery-image)/', $tag)) {
            return $tag;
        }
        $add = ' loading="lazy"' . (stripos($tag, ' decoding=') === false ? ' decoding="async"' : '');
        return preg_replace('#\s*/?>$#', $add . (substr($tag, -2) === '/>' ? '/>' : '>'), $tag, 1);
    }, $html);
}
