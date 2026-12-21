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

    // Запросы к старому движку (корзина, капча, поиск OpenCart) пока не обслуживаются.
    if (isset($_GET['route'])) {
        not_found();
        return;
    }

    // Адреса статической копии (/x/index.html, /x/index.page-2.html) ведут на обычные.
    if (preg_match('#^(.*?)/index(?:\.page-(\d+))?\.html$#', $path, $m)) {
        redirect(B . ($m[1] === '' ? '/' : $m[1]) . (isset($m[2]) && $m[2] !== '' ? '?page=' . $m[2] : ''));
        return;
    }

    // Единый формат адресов без слеша на конце и без повторных слешей (ТЗ, п. 46-47).
    $clean = '/' . trim(preg_replace('#/+#', '/', $path), '/');
    if ($clean !== $path && $path !== '/') {
        $query = isset($uri['query']) ? '?' . $uri['query'] : '';
        redirect(B . ($clean === '/' ? '/' : $clean) . $query);
        return;
    }

    $page = load_page($clean, isset($_GET['page']) ? (int) $_GET['page'] : 0);
    if ($page === null) {
        not_found();
        return;
    }
    render('layout', array('page' => $page, 'path' => $clean));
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
    if (isset($page['product'])) {
        // страница товара: середину собирает шаблон из данных товара
        $p = json_decode(file_get_contents(ROOT . '/content/products/' . (int) $page['product'] . '.json'), true);
        if (isset($page['product_override'])) {
            $p = array_merge($p, $page['product_override']);
        }
        $page['template'] = 'product/page';
        $page['vars'] = array(
            'p' => $p,
            'reviews_html' => $p['reviews_pages'][(string) $page['review_page']],
        );
    } else {
        $page['main'] = file_get_contents($dir . '/main' . $suffix . '.html');
        // {{part:тип/имя}} — кусок, одинаковый у всех страниц этого типа (templates/parts)
        $page['main'] = preg_replace_callback('/\{\{part:([a-z0-9\/-]+)\}\}\n?/', function ($m) {
            return file_get_contents(ROOT . '/templates/parts/' . $m[1] . '.html');
        }, $page['main']);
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
