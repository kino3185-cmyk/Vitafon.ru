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
    // адрес разбираем сами: parse_url() принимает "//x/y" за домен x, а на "/:/..." отдаёт false
    $parts = explode('?', preg_replace('#^https?://[^/]+#i', '', $_SERVER['REQUEST_URI']), 2);
    $path = rawurldecode($parts[0]);
    if (B !== '' && strpos($path, B) === 0) {
        $path = substr($path, strlen(B));
    }
    if ($path === '' || $path === false) {
        $path = '/';
    }
    $query = isset($parts[1]) ? $parts[1] : '';
    $route = isset($_GET['route']) && is_string($_GET['route']) ? $_GET['route'] : '';

    // Копия сайта на любом другом адресе (стенд) закрыта от поиска целиком. Привязано
    // к домену, поэтому на рабочем сайте включиться не может.
    if (!is_live_host()) {
        header('X-Robots-Tag: noindex, nofollow');
    }

    // Старые адреса страниц в ссылках ответа меняются на новые (ТЗ, п. 54, app/bootstrap.php).
    ob_start(function ($out) {
        return hidden_links(public_urls($out));
    });

    // Все переезды адреса за один 301: http, www, слеши, старые адреса, дубли (ТЗ, п. 2, 46-50, 54).
    // Отправку форм и уведомления Ozon (POST) не перенаправляем: при 301 данные теряются.
    $target = in_array($route, SHOP_ROUTES, true) ? null : redirect_target($path, $route, $query);
    if ($target === null && !is_main_address() && $_SERVER['REQUEST_METHOD'] !== 'POST') {
        $target = array($path, $query);
    }
    if ($target !== null) {
        $url = '/' . ltrim(implode('/', array_map('rawurlencode', explode('/', $target[0]))), '/');
        redirect((is_live_host() ? SITE_URL : B) . $url . ($target[1] !== '' ? '?' . $target[1] : ''));
        return;
    }

    // Корзина и оформление заказа (app/shop.php).
    if ($route !== '' && shop_dispatch($route)) {
        return;
    }

    // Поиск по сайту: подсказки под полем в шапке и страница результатов.
    if ($route === 'common/site_search.suggest') {
        search_suggest();
        return;
    }
    if ($path === '/poisk') {
        search_page();
        return;
    }

    // Прочие запросы к старому движку (капча, поиск OpenCart) не обслуживаются.
    if (isset($_GET['route'])) {
        not_found();
        return;
    }

    if ($path === '/sitemap.xml') {
        sitemap();
        return;
    }
    if ($path === '/robots.txt') {
        robots();
        return;
    }

    // адрес с дефисами открывает папку страницы со старым именем: /o-nas → content/pages/o_nas
    $internal = $path === '/404' ? null : url_internal($path);
    $page = $internal === null ? null : load_page($internal, isset($_GET['page']) ? (int) $_GET['page'] : 0);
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
 * Куда переехал запрошенный адрес: array(конечный путь, параметры) или null, если адрес уже верный.
 * Возвращает сразу последнюю точку, чтобы не было цепочек из нескольких 301.
 */
function redirect_target($path, $route, $query)
{
    // параметры запроса без перечисленных: метки рекламы при переезде адреса сохраняются
    $without = function (array $drop) use ($query) {
        return implode('&', array_filter(explode('&', $query), function ($pair) use ($drop) {
            return $pair !== '' && !in_array(rawurldecode(explode('=', $pair, 2)[0]), $drop, true);
        }));
    };
    $clean = '/' . trim(preg_replace('#/+#', '/', $path), '/');

    // настоящая папка на сервере (/catalog/, /image/): слеш к ней дописывает Apache, снимать его нельзя,
    // иначе адрес ходит по кругу. Страницы там нет, будет обычная 404
    if ($route === '' && $clean !== '/' && $path === $clean . '/' && is_dir(ROOT . $clean)) {
        return null;
    }

    if ($route !== '') {
        switch ($route) {
            case 'common/home': // дубли главной (ТЗ, п. 49)
                return array('/', $without(array('route')));
            case 'information/sitemap': // старая карта сайта OpenCart
                return array('/karta-sajta', '');
            case 'common/site_search':
            case 'product/search':
                $search = isset($_GET['search']) && is_string($_GET['search']) ? $_GET['search'] : '';
                return array('/poisk', $search !== '' ? 'search=' . rawurlencode($search) : '');
            case 'product/product': // товар по номеру: номера те же, что на старом сайте
                $url = isset($_GET['product_id']) && is_string($_GET['product_id']) ? shop_product_url($_GET['product_id']) : '';
                return $url === '' ? null : array(url_public(str_replace('{{B}}', '', $url)), $without(array('route', 'product_id', 'path', 'manufacturer_id')));
            case 'product/category':
            case 'product/manufacturer':
            case 'product/special':
                return array('/tovary-zdorovia', $without(array('route', 'path', 'manufacturer_id', 'page')));
            case 'information/contact':
                return array('/contacts', $without(array('route')));
            case 'cms/comment.list':
            case 'product/review.list':
                // Листалка комментариев и отзывов старого движка: по прямой ссылке ведёт на саму страницу.
                // Запрос из скрипта страницы (подгрузка списка) не перенаправляем, иначе он вставит
                // в список комментариев всю страницу целиком.
                $xhr = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
                $target = $clean === '/' ? '/' : final_path($clean);
                return !$xhr && url_internal($target) !== null ? array($target, '') : null;
        }
        return null;
    }

    // Дубли главной (ТЗ, п. 49): /index.php и /index — папка, в которой лежит сама главная.
    if (in_array(strtolower($clean), array('/index.php', '/index'), true)) {
        return array('/', $without(array()));
    }

    // Адреса статической копии (/x/index.html, /x/index.page-2.html) ведут на обычные.
    $params = $without(array());
    if (preg_match('#^(.*?)/index(?:\.page-(\d+))?\.html$#', $clean, $m)) {
        $clean = $m[1] === '' ? '/' : $m[1];
        $params = isset($m[2]) ? 'page=' . $m[2] : '';
    }

    // Единый формат адресов без слеша на конце и без повторных слешей (ТЗ, п. 46-47).
    // Старые адреса-дубли (content/redirects.json, ТЗ п. 2, 50-51) и адреса с подчёркиванием
    // или заглавными (п. 54) ведут сразу на конечный адрес.
    $target = $clean === '/' ? '/' : final_path($clean);

    // разделы блога теперь целиком на одной странице (app/blog.php), номер страницы не нужен
    if (preg_match('/(^|&)page=/', $params) && ($internal = url_internal($target)) !== null) {
        $meta = json_decode(file_get_contents(ROOT . '/content/pages' . ($internal === '/' ? '/index' : $internal) . '/meta.json'), true);
        if (isset($meta['type']) && $meta['type'] === 'blog-category') {
            return array($target, $without(array('page')));
        }
    }
    return $target === $path ? null : array($target, $params);
}

/**
 * Конечный адрес для запрошенного: старый адрес из content/redirects.json → его страница,
 * адрес с подчёркиванием или заглавными → тот же с дефисами и строчными (ТЗ, п. 54).
 * Если менять нечего, возвращает адрес как есть.
 */
function final_path($path)
{
    static $redirects = null, $loose = array();
    if ($redirects === null) {
        $redirects = json_decode(file_get_contents(ROOT . '/content/redirects.json'), true);
        foreach ($redirects as $from => $to) {
            $loose[url_public($from)] = $to;
        }
    }
    if (($hidden = hidden_target(isset($redirects[$path]) ? $redirects[$path] : $path)) !== null) {
        return url_public($hidden); // товар снят с сайта (content/products-hidden.json)
    }
    if (isset($redirects[$path])) {
        // файлы (PDF) остаются со своим именем, адреса страниц переводятся в новый вид
        return preg_match('/\.[a-z0-9]{2,5}$/i', $redirects[$path]) ? $redirects[$path] : url_public($redirects[$path]);
    }
    $public = url_public($path);
    $internal = url_internal($public);
    if ($internal === null && isset($loose[$public])) {
        // старый адрес, набранный заглавными или с дефисами вместо подчёркиваний
        $internal = $loose[$public];
    }
    if ($internal === null) {
        return $path;
    }
    $hidden = hidden_target($internal);
    return $internal === '/' ? '/' : url_public($hidden !== null ? $hidden : $internal); // короткий адрес → вложенный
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
    // список снятых товаров меняет меню, каталог и ссылки на всех страницах
    return max($time, (int) @filemtime(ROOT . '/content/products-hidden.json'));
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
        // снятые с сайта товары в "Дополнениях" не показываем
        $p['related'] = array_values(array_filter($p['related'], function ($card) {
            return hidden_target($card['href']) === null;
        }));
        $page['mtime'] = max($page['mtime'], filemtime(ROOT . '/content/products/' . (int) $page['product'] . '.json'));
        $page['mtime'] = max($page['mtime'], (int) @filemtime(ROOT . '/config/secrets.php')); // включение оплаты меняет подписи
        $page['template'] = 'product/page';
        $page['vars'] = array(
            'p' => $p,
            'reviews_html' => $p['reviews_pages'][(string) $page['review_page']],
        );
    } else {
        $page['main'] = file_get_contents($dir . '/main' . $suffix . '.html');
        $page['mtime'] = max($page['mtime'], filemtime($dir . '/main' . $suffix . '.html'));
        if ($page['type'] === 'store-category') {
            $page['main'] = store_catalog_actual($page['main'], isset($page['cards']) ? $page['cards'] : array());
            $page['main'] = preg_replace('#(<header class="imm-store__hero">\s*)#', '$1' . breadcrumbs_html(store_chain($path), 'imm-breadcrumbs--store') . "\n", $page['main'], 1);
            // фильтр по заболеваниям лежит отдельным файлом (п. 78)
            $page['mtime'] = max($page['mtime'], filemtime(ROOT . '/content/apparaty-filter.json'), filemtime(ROOT . '/content/dopolneniya-filter.json'), (int) @filemtime(ROOT . '/content/old-prices.json'));
        }
        // {{part:тип/имя}} — кусок, одинаковый у всех страниц этого типа (templates/parts)
        $page['main'] = preg_replace_callback('/\{\{part:([a-z0-9\/-]+)\}\}\n?/', function ($m) {
            return file_get_contents(ROOT . '/templates/parts/' . $m[1] . '.html');
        }, $page['main']);
        if ($path === '/purchase-terms' && !shop_pay_online()) {
            $page['main'] = str_replace('<h2>Доставка и оплата</h2>', '<h2>Доставка и оплата</h2><p>Сейчас оплата на сайте не подключена. Заказ из корзины подтверждает оператор: он звонит покупателю и согласует доставку и способ оплаты. Условия об оплате на странице Ozon начнут действовать, когда она появится.</p>', $page['main']);
        }
        if ($path === '/purchase-terms') {
            $page['mtime'] = max($page['mtime'], (int) @filemtime(ROOT . '/config/secrets.php'));
        }
        if (strpos($page['main'], '{{yandex-rating}}') !== false) {
            // значок рейтинга из Яндекс Карт (п. 81)
            $page['main'] = str_replace('{{yandex-rating}}', yandex_rating_badge(), $page['main']);
            $page['mtime'] = max($page['mtime'], (int) @filemtime(YANDEX_RATING_FILE));
        }
        if (strpos($page['main'], '{{author') !== false) {
            // страницы авторов собираются из статей и меняются вместе с любой из них (п. 35)
            $page['main'] = authors_fill($page['main']);
            $page['mtime'] = max($page['mtime'], content_mtime());
        }
        if ($page['type'] === 'article') {
            $page['main'] = article_audio($page['main']);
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
            // длина самого длинного слова: по ней подбирается размер заголовка на телефоне
            preg_match_all('/[^\s-]+/u', html_entity_decode(strip_tags($h[1]), ENT_QUOTES, 'UTF-8'), $words);
            $longest = max(array_map(function ($w) {
                return mb_strlen($w, 'UTF-8');
            }, $words[0] ?: array('')));
            $page['main'] = str_replace('<h1 data-audio-segment="article-title">', '<h1 data-audio-segment="article-title" style="--imm-title-word:' . max(1, $longest) . '">', $page['main']);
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
 * адреса https://immunitet.org без слеша на конце. lastmod у статей — дата обновления
 * со страницы, у остальных дата правки из content/lastmod.json (tools/data/lastmod.py),
 * а если страницу с тех пор меняли, дата файла. Собирается из content/pages при каждом запросе, обновлять руками не нужно.
 */
function sitemap()
{
    $root = ROOT . '/content/pages';
    $urls = array();
    $list = ROOT . '/content/lastmod.json';
    $known = is_file($list) ? json_decode(file_get_contents($list), true) : array();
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
        if (hidden_target($path) !== null) {
            continue;
        }
        $meta = json_decode(file_get_contents($file->getPathname()), true);
        // у товара содержимое в content/products, у остальных страниц рядом в main.html
        $files = array($file->getPathname(), empty($meta['product'])
            ? $file->getPath() . '/main.html'
            : ROOT . '/content/products/' . $meta['product'] . '.json');
        $files = array_filter($files, 'is_file');
        $text = str_replace("\r", '', implode('', array_map('file_get_contents', $files)));
        if ($meta['type'] === 'article' && preg_match('/"dateModified"\s*:\s*"(\d{4}-\d\d-\d\d)/', $text, $m)) {
            $time = $m[1]; // та же дата, что видна в статье
        } elseif (isset($known[$dir]) && $known[$dir][0] === hash('crc32b', $text)) {
            $time = $known[$dir][1];
        } else {
            $time = date('Y-m-d', max(array_map('filemtime', $files)));
        }
        $urls[$path] = $time;
    }
    ksort($urls);
    header('Content-Type: application/xml; charset=utf-8');
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($urls as $path => $time) {
        echo '<url><loc>' . e(SITE_URL . ($path === '/' ? '/' : url_public($path))) . '</loc><lastmod>' . $time . "</lastmod></url>\n";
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
    if (!is_live_host()) {
        echo "User-agent: *\nDisallow: /\n";
        return;
    }
    // адреса, которые переезжают через 301 (/index.php, ?route=product/...), открыты: робот должен увидеть переезд
    $closed = "Disallow: /*route=checkout/\nDisallow: /*route=common/cart\nDisallow: /*route=common/lead\nDisallow: /*route=common/newsletter\nDisallow: /*route=common/site_search\nDisallow: /*route=cms/\nDisallow: /*route=product/review\nDisallow: /*?sort=\nDisallow: /*&sort=\nDisallow: /*?search=\nDisallow: /*?price_min=\nDisallow: /*?price_max=\n";
    echo "User-agent: *\n" . $closed . "\n";
    echo "User-agent: Yandex\n" . $closed . "Clean-param: utm_source&utm_medium&utm_campaign&utm_content&utm_term&utm_id&utm_t&gclid&yclid&ymclid&ysclid&fbclid&etext&ybaip&yprqee&openstat&_openstat&from&referrer&campaign_id&ad_id&banner_id\n\n";
    echo "Sitemap: " . SITE_URL . "/sitemap.xml\n";
}
