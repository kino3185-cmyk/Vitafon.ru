<?php
/**
 * Разбор адреса и выбор страницы.
 *
 * Страница — папка content/pages/<адрес>/ с файлами meta.json (заголовок,
 * мета-теги, тип) и main.html (середина страницы). Страницы списков с
 * ?page=N лежат рядом: meta.page-N.json и main.page-N.html.
 */

function route_request()
{
    $uri = parse_url($_SERVER['REQUEST_URI']);
    $path = rawurldecode(isset($uri['path']) ? $uri['path'] : '/');
    if (B !== '' && strpos($path, B) === 0) {
        $path = substr($path, strlen(B));
    }
    if ($path === '' || $path === false) {
        $path = '/';
    }

    // Старые адреса страниц в ссылках ответа меняются на новые (ТЗ, п. 54, app/bootstrap.php).
    ob_start(function ($out) {
        return public_urls($out);
    });

    // Корзина и оформление заказа (app/shop.php).
    if (isset($_GET['route']) && shop_dispatch((string) $_GET['route'])) {
        return;
    }

    // Дубли главной: /index.php и ?route=common/home ведут на главную (ТЗ, п. 49).
    if ($path === '/index.php' || (isset($_GET['route']) && $_GET['route'] === 'common/home')) {
        redirect(B . '/');
        return;
    }

    // Один адрес контактов (ТЗ, п. 50).
    if (rtrim($path, '/') === '/contact-us') {
        redirect(B . '/contacts');
        return;
    }

    // Старая карта сайта OpenCart
    if (isset($_GET['route']) && $_GET['route'] === 'information/sitemap') {
        redirect(B . '/karta-sajta');
        return;
    }

    // Поиск по сайту: подсказки под полем в шапке и страница результатов.
    if (isset($_GET['route']) && $_GET['route'] === 'common/site_search.suggest') {
        search_suggest();
        return;
    }
    if (isset($_GET['route']) && in_array($_GET['route'], array('common/site_search', 'product/search'), true)) {
        redirect(B . '/poisk' . (isset($_GET['search']) ? '?search=' . rawurlencode((string) $_GET['search']) : ''));
        return;
    }
    if (rtrim($path, '/') === '/poisk') {
        search_page();
        return;
    }

    // Листалка комментариев и отзывов старого движка (?route=cms/comment.list&page=2 в статьях,
    // ?route=product/review.list&page=2 у товаров): по прямой ссылке ведёт на саму страницу.
    // Запрос из скрипта страницы (подгрузка списка) не перенаправляем, иначе он вставит
    // в список комментариев всю страницу целиком.
    $xhr = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    if (!$xhr && isset($_GET['route']) && in_array((string) $_GET['route'], array('cms/comment.list', 'product/review.list'), true)) {
        $target = final_path('/' . trim(preg_replace('#/+#', '/', $path), '/'));
        if (url_internal($target) !== null) {
            redirect(B . ($target === '/' ? '/' : $target));
            return;
        }
    }

    // Прочие запросы к старому движку (капча, поиск OpenCart) не обслуживаются.
    if (isset($_GET['route'])) {
        not_found();
        return;
    }

    // Адреса статической копии (/x/index.html, /x/index.page-2.html) ведут на обычные.
    if (preg_match('#^(.*?)/index(?:\.page-(\d+))?\.html$#', $path, $m)) {
        $target = $m[1] === '' ? '/' : final_path($m[1]);
        redirect(B . $target . (isset($m[2]) && $m[2] !== '' ? '?page=' . $m[2] : ''));
        return;
    }

    // Единый формат адресов без слеша на конце и без повторных слешей (ТЗ, п. 46-47).
    // Старые адреса-дубли (content/redirects.json, ТЗ п. 2, 50-51) и адреса с подчёркиванием
    // или заглавными (п. 54) ведут одним 301 сразу на конечный адрес, без цепочек.
    $clean = '/' . trim(preg_replace('#/+#', '/', $path), '/');
    $target = $clean === '/' ? '/' : final_path($clean);
    if ($target !== $path && $path !== '/') {
        $query = isset($uri['query']) ? '?' . $uri['query'] : '';
        redirect(B . $target . $query);
        return;
    }

    if ($clean === '/sitemap.xml') {
        sitemap();
        return;
    }
    if ($clean === '/robots.txt') {
        robots();
        return;
    }

    // адрес с дефисами открывает папку страницы со старым именем: /o-nas → content/pages/o_nas
    $internal = url_internal($clean);
    $page = $internal === null ? null : load_page($internal, isset($_GET['page']) ? (int) $_GET['page'] : 0);
    // разделы блога теперь целиком на одной странице (app/blog.php)
    if ($page !== null && $page['type'] === 'blog-category' && isset($_GET['page'])) {
        redirect(B . $clean);
        return;
    }
    if ($page === null) {
        not_found();
        return;
    }
    // разделы блога собираются из карточек статей: их дата меняется вместе с любой страницей сайта
    $time = max($page['mtime'], templates_mtime());
    if ($page['type'] === 'blog-category') {
        $time = max($time, content_mtime());
    }
    if (not_modified($time)) {
        return;
    }
    render('layout', array('page' => $page, 'path' => $internal));
}

/**
 * Конечный адрес для запрошенного: старый адрес из content/redirects.json → его страница,
 * адрес с подчёркиванием или заглавными → тот же с дефисами и строчными (ТЗ, п. 54).
 * Если менять нечего, возвращает адрес как есть.
 */
function final_path($path)
{
    static $redirects = null;
    if ($redirects === null) {
        $redirects = json_decode(file_get_contents(ROOT . '/content/redirects.json'), true);
    }
    if (isset($redirects[$path])) {
        return url_public($redirects[$path]);
    }
    $public = url_public($path);
    if ($public !== $path) {
        if (isset($redirects[$public])) {
            return url_public($redirects[$public]);
        }
        if (url_internal($public) !== null) {
            return $public;
        }
    }
    return $path;
}

/**
 * Last-Modified по дате изменения содержимого и шаблонов, ответ 304 на
 * If-Modified-Since (ТЗ, п. 57). Возвращает true, если отдан 304.
 */
function not_modified($time)
{
    // браузер каждый раз сверяется с сервером, иначе посетитель видит старую страницу
    header('Cache-Control: no-cache');
    header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $time) . ' GMT');
    if (isset($_SERVER['HTTP_IF_MODIFIED_SINCE'])) {
        $since = strtotime($_SERVER['HTTP_IF_MODIFIED_SINCE']);
        if ($since !== false && $since >= $time) {
            http_response_code(304);
            return true;
        }
    }
    return false;
}

/** Самая поздняя дата изменения шаблонов: правка шаблона меняет все страницы. */
function templates_mtime()
{
    $time = 0;
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(ROOT . '/templates', FilesystemIterator::SKIP_DOTS));
    foreach ($it as $file) {
        $time = max($time, $file->getMTime());
    }
    // код и стили тоже меняют страницу (в ней ссылки на стили с меткой версии)
    foreach (array_merge(glob(ROOT . '/app/*.php'), glob(ROOT . '/catalog/view/stylesheet/*.css'), glob(ROOT . '/catalog/view/javascript/*.js')) as $file) {
        $time = max($time, filemtime($file));
    }
    return $time;
}

/** Самая поздняя дата изменения страниц сайта (для разделов блога). */
function content_mtime()
{
    $time = 0;
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(ROOT . '/content', FilesystemIterator::SKIP_DOTS));
    foreach ($it as $file) {
        $time = max($time, $file->getMTime());
    }
    return $time;
}

/** Читает страницу из content/pages. Возвращает null, если такой нет. */
function load_page($path, $page_no)
{
    if (strpos($path, '..') !== false) {
        return null;
    }
    $dir = ROOT . '/content/pages/' . ($path === '/' ? 'index' : trim($path, '/'));
    $suffix = $page_no > 0 ? '.page-' . $page_no : '';
    $meta_file = $dir . '/meta' . $suffix . '.json';
    if (!is_file($meta_file)) {
        return null;
    }
    $page = json_decode(file_get_contents($meta_file), true);
    $page['mtime'] = filemtime($meta_file);
    if (isset($page['product'])) {
        // страница товара: середину собирает шаблон из данных товара
        $p = json_decode(file_get_contents(ROOT . '/content/products/' . (int) $page['product'] . '.json'), true);
        if (isset($page['product_override'])) {
            $p = array_merge($p, $page['product_override']);
        }
        $page['mtime'] = max($page['mtime'], filemtime(ROOT . '/content/products/' . (int) $page['product'] . '.json'));
        $page['template'] = 'product/page';
        $page['vars'] = array(
            'p' => $p,
            'reviews_html' => $p['reviews_pages'][(string) $page['review_page']],
        );
    } else {
        $page['main'] = file_get_contents($dir . '/main' . $suffix . '.html');
        $page['mtime'] = max($page['mtime'], filemtime($dir . '/main' . $suffix . '.html'));
        if ($page['type'] === 'store-category') {
            // фильтр по заболеваниям лежит отдельным файлом (п. 78)
            $page['mtime'] = max($page['mtime'], filemtime(ROOT . '/content/apparaty-filter.json'));
        }
        // {{part:тип/имя}} — кусок, одинаковый у всех страниц этого типа (templates/parts)
        $page['main'] = preg_replace_callback('/\{\{part:([a-z0-9\/-]+)\}\}\n?/', function ($m) {
            return file_get_contents(ROOT . '/templates/parts/' . $m[1] . '.html');
        }, $page['main']);
        if (strpos($page['main'], '{{author') !== false) {
            // страницы авторов собираются из статей и меняются вместе с любой из них (п. 35)
            $page['main'] = authors_fill($page['main']);
            $page['mtime'] = max($page['mtime'], content_mtime());
        }
        if ($page['type'] === 'article') {
            // имена авторов ведут на их страницы, в разметке Article автор со ссылкой (п. 35, 62)
            $page['main'] = schema_article_fix(article_author_links($page['main']), $page, $path);
            if (is_file(ROOT . '/content/authors.json')) {
                $page['mtime'] = max($page['mtime'], filemtime(ROOT . '/content/authors.json'));
            }
        }
        if ($page['type'] === 'article' && preg_match('#<h1 data-audio-segment="article-title">(.*?)</h1>#s', $page['main'], $h)) {
            // крошки над заголовком статьи (п. 14)
            $crumbs = article_breadcrumbs($path, html_entity_decode(strip_tags($h[1]), ENT_QUOTES, 'UTF-8'));
            $page['main'] = preg_replace('#(<div class="imm-article-title-frame">\s*)#', '$1' . str_replace(array('\\', '$'), array('\\\\', '\\$'), $crumbs) . "\n", $page['main'], 1);
        }
        if (strpos($page['main'], '{{sitemap}}') !== false) {
            $page['main'] = str_replace('{{sitemap}}', sitemap_html(), $page['main']);
            $page['mtime'] = max($page['mtime'], content_mtime());
        }
        if ($page['type'] === 'blog-category' && $page_no === 0) {
            $page = blog_category_prepare($page, $dir, $path);
        }
        if (!empty($page['cards'])) {
            // {{card:N}} — карточка товара из общего шаблона product/card
            $cards = $page['cards'];
            $page['main'] = preg_replace_callback('/\{\{card:(\d+)\}\}/', function ($m) use ($cards) {
                ob_start();
                $card = $cards[(int) $m[1]];
                render(isset($card['_tpl']) ? $card['_tpl'] : 'product/card', array('card' => $card));
                return ob_get_clean();
            }, $page['main']);
        }
        // анонсы статей целыми предложениями, без сносок (п. 9)
        if (strpos($page['main'], 'imm-outline-card__text') !== false) {
            $page['main'] = fix_card_teasers($page['main'], $path === '/');
        }
        if ($page['type'] === 'article') {
            $own = page_teaser_source($path);
            $page['main'] = preg_replace_callback('#(<p class="imm-article-dek">)(.*?)(</p>)#s', function ($m) use ($own) {
                $text = teaser_text($own !== null ? $own : $m[2], 400);
                return $text === null ? $m[0] : $m[1] . e($text) . $m[3];
            }, $page['main'], 1);
        }
    }
    return $page;
}

function redirect($url, $code = 301)
{
    header('Location: ' . $url, true, $code);
}

function not_found()
{
    http_response_code(404);
    $page = load_page('/404', 0);
    if ($page === null) {
        echo 'Страница не найдена';
        return;
    }
    render('layout', array('page' => $page, 'path' => '/404'));
}

/**
 * Карта сайта (ТЗ, п. 45): все страницы с кодом 200, без 404 и страниц ?page=N,
 * адреса https://immunitet.org без слеша на конце, lastmod — дата изменения файлов
 * страницы. Собирается из content/pages при каждом запросе, обновлять руками не нужно.
 */
function sitemap()
{
    $root = ROOT . '/content/pages';
    $urls = array();
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $file) {
        if ($file->getFilename() !== 'meta.json') {
            continue;
        }
        $dir = substr($file->getPath(), strlen($root));
        $dir = str_replace('\\', '/', $dir);
        if ($dir === '/404') {
            continue;
        }
        $path = ($dir === '' || $dir === '/index') ? '/' : $dir;
        $time = max($file->getMTime(), is_file($file->getPath() . '/main.html') ? filemtime($file->getPath() . '/main.html') : 0);
        $meta = json_decode(file_get_contents($file->getPathname()), true);
        if (!empty($meta['product'])) {
            $json = ROOT . '/content/products/' . $meta['product'] . '.json';
            if (is_file($json)) {
                $time = max($time, filemtime($json));
            }
        }
        $urls[$path] = $time;
    }
    ksort($urls);
    header('Content-Type: application/xml; charset=utf-8');
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($urls as $path => $time) {
        echo '<url><loc>' . e(SITE_URL . ($path === '/' ? '/' : url_public($path))) . '</loc><lastmod>' . date('Y-m-d', $time) . "</lastmod></url>\n";
    }
    echo "</urlset>\n";
}

/**
 * robots.txt (ТЗ, п. 44). На рабочем домене открывает сайт для поиска, на любом
 * другом адресе (стенд) закрывает целиком, чтобы копия не попала в поиск.
 */
function robots()
{
    header('Content-Type: text/plain; charset=utf-8');
    $host = isset($_SERVER['HTTP_HOST']) ? strtolower($_SERVER['HTTP_HOST']) : '';
    if ($host !== 'immunitet.org') {
        echo "User-agent: *\nDisallow: /\n";
        return;
    }
    $closed = "Disallow: /index.php\nDisallow: /*?route=\nDisallow: /*?sort=\nDisallow: /*&sort=\nDisallow: /*?search=\nDisallow: /*?price_min=\nDisallow: /*?price_max=\n";
    echo "User-agent: *\n" . $closed . "\n";
    echo "User-agent: Yandex\n" . $closed . "Clean-param: utm_source&utm_medium&utm_campaign&utm_content&utm_term&gclid&yclid&fbclid\n\n";
    echo "Sitemap: " . SITE_URL . "/sitemap.xml\n";
}
