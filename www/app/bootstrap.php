<?php
/**
 * Общие настройки и функции.
 * B — префикс адресов сайта: '' на рабочем домене, '/vitafon.ru' на тестовом стенде.
 * Определяется сам по папке, где лежит index.php, руками менять не нужно.
 */
define('ROOT', dirname(__DIR__));
define('B', rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/'));
define('SITE_URL', 'https://immunitet.org');

/** Запрос пришёл на рабочий домен, а не на стенд или другую копию. Второй домен клиента иммунитет.орг тоже считается рабочим: с него 301 на основной. */
function is_live_host()
{
    return in_array(preg_replace('/^www\./', '', request_host()), array('immunitet.org', 'xn--e1afapag0bbe.xn--c1avg'), true);
}

/** Домен запроса строчными буквами, без порта. */
function request_host()
{
    return strtolower(preg_replace('/:\d+$/', '', isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : ''));
}

/** Посетитель открыл сайт по https. За nginx об этом говорит заголовок X-Forwarded-Proto. */
function is_https()
{
    $on = function ($key, array $values) {
        return isset($_SERVER[$key]) && in_array(strtolower($_SERVER[$key]), $values, true);
    };
    return $on('HTTPS', array('on', '1')) || $on('HTTP_X_FORWARDED_PROTO', array('https'))
        || $on('HTTP_X_FORWARDED_SSL', array('on')) || $on('REQUEST_SCHEME', array('https')) || $on('SERVER_PORT', array('443'));
}

/** Адрес уже https://immunitet.org. На стенде всегда да: там домен не меняем (ТЗ, п. 48). */
function is_main_address()
{
    return !is_live_host() || (is_https() && request_host() === 'immunitet.org');
}

/** Экранирование для вывода в HTML. */
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Снятые с сайта товары и разделы: content/products-hidden.json. Слева номер товара или папка
 * раздела, справа куда ведет старый адрес (301). Данные товара остаются на месте: уберите строку
 * из файла, и товар вернется в каталог, поиск, карту сайта и корзину.
 * Возвращает [папка страницы => папка, куда вести].
 */
function hidden_pages()
{
    static $pages = null;
    if ($pages === null) {
        $pages = array();
        $file = ROOT . '/content/products-hidden.json';
        $list = is_file($file) ? (array) json_decode(file_get_contents($file), true) : array();
        $urls = $list ? json_decode(file_get_contents(ROOT . '/content/product-urls.json'), true) : array();
        foreach ($list as $key => $target) {
            $path = strpos($key, '/') === 0 ? $key : (isset($urls[$key]) ? $urls[$key] : null);
            if ($path !== null) {
                $pages[$path] = $target;
            }
        }
    }
    return $pages;
}

/** Куда ведет снятая страница; null, если страница на месте. Адрес можно с {{B}} и без. */
function hidden_target($href)
{
    $path = str_replace('{{B}}', '', (string) $href);
    $pages = hidden_pages();
    return isset($pages[$path]) ? $pages[$path] : null;
}

/**
 * Ссылки на снятые товары в готовой странице: карточка товара и пункт меню или навигации
 * убираются целиком, у ссылки внутри текста остаются только слова.
 */
function hidden_links($html)
{
    $public = array();
    foreach (hidden_pages() as $path => $target) {
        $public[B . url_public($path)] = is_file(ROOT . '/content/pages' . $path . '/main.html'); // true: раздел
    }
    if (!$public || strpos($html, '<a') === false) {
        return $html;
    }
    $result = preg_replace_callback('#<a\b([^>]*?\shref="([^"?\#]+)[^"]*"[^>]*)>(.*?)</a>#s', function ($m) use ($public) {
        if (!isset($public[$m[2]])) {
            return $m[0];
        }
        return $public[$m[2]] || preg_match('/class="[^"]*(?:imm-outline-card|__item)/', $m[1]) ? '' : $m[3];
    }, $html);
    return $result === null ? $html : $result;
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
    $html = preg_replace_callback('#((?:href|src)=")(' . preg_quote(B, '#') . '/catalog/view/[^"?]+\.(?:css|js))"#', function ($m) {
        $file = ROOT . substr($m[2], strlen(B));
        return $m[1] . $m[2] . (is_file($file) ? '?v=' . filemtime($file) : '') . '"';
    }, $html);
    // фото товаров заменены без смены имени: без метки времени браузер месяц показывал бы старые
    return preg_replace_callback('#(?<=["\s,])(' . preg_quote(B, '#') . '/image/tovary/[^"\s?,]+\.webp)(?=["\s,])#', function ($m) {
        $file = ROOT . substr($m[1], strlen(B));
        return $m[1] . (is_file($file) ? '?v=' . filemtime($file) : '');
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
    static $thumbs = null;
    if ($thumbs === null) {
        $file = ROOT . '/content/rutube-thumbs.json';
        $thumbs = is_file($file) ? (json_decode(file_get_contents($file), true) ?: []) : [];
    }
    $facades = 0;
    $html = preg_replace_callback('#<iframe\b[^>]*>\s*</iframe>#i', function ($m) use ($thumbs, &$facades) {
        // Rutube: вместо плеера обложка с кнопкой, плеер грузится по нажатию.
        $tag = $m[0];
        if (!preg_match('#\s(?:data-)?src="(https://rutube\.ru/play/embed/([0-9a-f]{32})[^"]*)"#i', $tag, $v) || empty($thumbs[$v[2]])) {
            return $tag;
        }
        $style = preg_match('#\sstyle="([^"]*)"#i', $tag, $st) ? $st[1] : '';
        if (stripos($style, 'aspect-ratio') === false) {
            $w = preg_match('#\swidth="(\d+)"#i', $tag, $wm) ? (int) $wm[1] : 640;
            $style = 'width:100%; max-width:' . $w . 'px; aspect-ratio:16/9;';
        }
        $style = trim(preg_replace('#border\s*:\s*0;?#i', '', $style));
        $title = preg_match('#\stitle="([^"]*)"#i', $tag, $tm) ? $tm[1] : e($thumbs[$v[2]]['title']);
        $allow = preg_match('#\sallow="([^"]*)"#i', $tag, $am) ? $am[1] : 'autoplay; fullscreen';
        $facades++;
        return '<span class="imm-video" style="' . $style . '">'
            . '<button class="imm-video__play" type="button" data-imm-video="' . $v[1] . '" data-allow="' . $allow . '" data-title="' . $title . '" aria-label="Смотреть видео: ' . $title . '">'
            . '<img alt="" decoding="async" loading="lazy" src="' . e($thumbs[$v[2]]['thumb']) . '?size=m"/>'
            . '<span aria-hidden="true" class="imm-video__icon"><svg viewBox="0 0 64 64" width="64" height="64"><circle cx="32" cy="32" r="32"/><path d="M26 20.5v23l18-11.5z"/></svg></span>'
            . '</button></span>';
    }, $html);
    if ($facades) {
        $js = "<script>document.addEventListener('click',function(e){var b=e.target.closest('[data-imm-video]');if(!b)return;"
            . "var f=document.createElement('iframe');var s=b.getAttribute('data-imm-video');f.src=s+(s.indexOf('?')<0?'?':'&')+'autoplay=1';"
            . "f.allow=b.getAttribute('data-allow');f.allowFullscreen=true;f.title=b.getAttribute('data-title');f.className='imm-video__frame';"
            . "b.replaceWith(f);f.focus();});</script>";
        $html = preg_replace('#</body>#i', $js . '</body>', $html, 1);
    }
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

/** Ширина и высота своей картинки по адресу от корня сайта, null для SVG и если файла нет. */
function image_dims($path)
{
    static $cache = array();
    if (!array_key_exists($path, $cache)) {
        $file = ROOT . $path;
        $size = strpos($path, '..') === false && is_file($file) ? @getimagesize($file) : false;
        $cache[$path] = $size && $size[0] && $size[1] ? array($size[0], $size[1]) : null;
    }
    return $cache[$path];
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
        // место под картинку известно заранее: текст не сдвигается, когда она догрузится,
        // и переход по "Содержанию" попадает на нужный заголовок
        if (!preg_match('/\swidth="/i', $tag) && preg_match('#\ssrc="(?:\{\{B\}\}|' . preg_quote(B, '#') . ')(/image/[^"?]+)#i', $tag, $src)
            && ($size = image_dims(rawurldecode($src[1])))) {
            $ratio = 'aspect-ratio: auto ' . $size[0] . ' / ' . $size[1] . '; --imm-iw: ' . $size[0] . 'px;';
            if (preg_match('/\sstyle="([^"]*)"/i', $tag, $style)) {
                $tag = str_replace($style[0], ' style="' . $ratio . ' ' . $style[1] . '"', $tag);
                $add .= preg_match('/(?:^|[;\s])width\s*:/i', $style[1]) ? '' : ' width="' . $size[0] . '"';
            } else {
                $add .= ' width="' . $size[0] . '" style="' . $ratio . '"';
            }
        }
        return preg_replace('#\s*/?>$#', $add . (substr($tag, -2) === '/>' ? '/>' : '>'), $tag, 1);
    }, $html);
}

/**
 * Адреса разделов и статей с вложенностью, как в хлебных крошках (правка от 23.12):
 * /gipertonija → /lechenie-zabolevanij/serdce-i-sosudy/gipertonija. Файл content/nested-urls.json,
 * слева папка страницы, справа адрес на сайте. Новой статье добавьте строку сюда
 * (tools/data/nested_urls.php печатает цепочки разделов), без строки адрес останется коротким.
 */
function nested_urls()
{
    static $urls = null;
    if ($urls === null) {
        $file = ROOT . '/content/nested-urls.json';
        $urls = is_file($file) ? (array) json_decode(file_get_contents($file), true) : array();
    }
    return $urls;
}

/**
 * Человекопонятные адреса (ТЗ, п. 54): латиница, строчные, слова через дефис.
 * Папки страниц в content/pages остались со старыми именами (o_nas, tovary_zdorovia),
 * код читает файлы по ним. Наружу сайт показывает адрес с дефисами: /o-nas.
 * Старый адрес с подчёркиванием отдаёт 301 на новый (app/router.php),
 * ссылки в готовой странице меняет public_urls().
 */
function url_public($path)
{
    $nested = nested_urls();
    if (isset($nested[$path])) {
        return $nested[$path];
    }
    return strtolower(strtr($path, '_', '-'));
}

/** Папка страницы по адресу из браузера: /o-nas → /o_nas. null, если такой страницы нет. */
function url_internal($path)
{
    if ($path === '/') {
        return '/';
    }
    static $by_public = null;
    if ($by_public === null) {
        $by_public = array_flip(nested_urls());
    }
    if (isset($by_public[$path])) {
        return $by_public[$path];
    }
    if (strpos($path, "\0") !== false) {
        return null;
    }
    $root = ROOT . '/content/pages';
    $dir = '';
    foreach (explode('/', trim($path, '/')) as $seg) {
        if ($seg === '' || $seg === '.' || $seg === '..') {
            return null;
        }
        if (is_dir($root . $dir . '/' . $seg)) {
            $dir .= '/' . $seg;
            continue;
        }
        $found = null;
        foreach (scandir($root . $dir) as $child) {
            if ($child[0] !== '.' && url_public($child) === $seg && is_dir($root . $dir . '/' . $child)) {
                $found = $child;
                break;
            }
        }
        if ($found === null) {
            return null;
        }
        $dir .= '/' . $found;
    }
    return is_file($root . $dir . '/meta.json') ? $dir : null;
}

/**
 * Какие адреса в ссылках менять: старый адрес страницы → новый. Сюда входят
 * папки с подчёркиванием и старые адреса из content/redirects.json (ссылка
 * сразу ведёт на конечную страницу, без лишнего перехода).
 */
function public_url_map()
{
    $map = array();
    $root = ROOT . '/content/pages';
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
    foreach ($it as $file) {
        if ($file->isDir()) {
            $path = str_replace('\\', '/', substr($file->getPathname(), strlen($root)));
            $public = url_public($path);
            if ($public !== $path) {
                $map[$path] = $public;
                // та же страница, записанная с дефисами, но без вложенных разделов
                $flat = strtolower(strtr($path, '_', '-'));
                if ($flat !== $public) {
                    $map[$flat] = $public;
                }
            }
        }
    }
    $redirects = json_decode(file_get_contents(ROOT . '/content/redirects.json'), true);
    foreach ((array) $redirects as $from => $to) {
        $first = explode('/', trim($from, '/'))[0];
        // только адреса страниц, не файлы сайта (картинки, стили)
        if (preg_match('#^(/[A-Za-z0-9_\-]+)+$#', $from) && !is_dir(ROOT . '/' . $first)) {
            $map[$from] = url_public($to);
        }
    }
    return $map;
}

/**
 * Меняет в готовом ответе (HTML, JSON, карта сайта) старые адреса страниц на новые:
 * меню, подвал, крошки, canonical, разметка schema.org, ссылки внутри статей.
 * Адрес меняется, только если совпадает со страницей целиком: /o_nas → /o-nas,
 * а /image/o_nas.jpg и /o_nas.pdf остаются как есть.
 */
function public_urls($out)
{
    static $map = null;
    if ($map === null) {
        $map = public_url_map();
    }
    if (!$map || $out === '') {
        return $out;
    }
    $before = '["\'=(\s>,]|immunitet\.org' . (B !== '' ? '|' . preg_quote(B, '#') : '');
    $result = preg_replace_callback('#(?<=' . $before . ')((?:\\\\?/[A-Za-z0-9_\-]+)++)(?![.\w\-])#', function ($m) use ($map) {
        $escaped = strpos($m[1], '\\/') !== false;
        $path = $escaped ? str_replace('\\/', '/', $m[1]) : $m[1];
        if (!isset($map[$path])) {
            return $m[0];
        }
        return $escaped ? str_replace('/', '\\/', $map[$path]) : $map[$path];
    }, $out);
    return $result === null ? $out : $result;
}
