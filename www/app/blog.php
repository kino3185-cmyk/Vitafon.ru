<?php
/**
 * Разделы блога (тип страницы blog-category), ТЗ п. 14-17.
 *
 * Все статьи раздела выводятся на одной странице: сортировка, поиск и
 * кнопка "Показать еще" работают в браузере (blog-local.js), без движка.
 * Страницы ?page=N больше не нужны и ведут 301 на первую.
 */

/** Перестраивает середину раздела. Вызывается до подстановки карточек. */
function blog_category_prepare(array $page, $dir, $path)
{
    // карточки всех страниц раздела по порядку, без повторов
    $files = glob($dir . '/meta.page-*.json');
    natsort($files);
    $cards = isset($page['cards']) ? $page['cards'] : array();
    foreach ($files as $file) {
        $more = json_decode(file_get_contents($file), true);
        $page['mtime'] = max($page['mtime'], filemtime($file));
        if (!empty($more['cards'])) {
            $cards = array_merge($cards, $more['cards']);
        }
    }
    // просмотры статей с живого сайта: для сортировки "Популярные"
    $views = json_decode(file_get_contents(ROOT . '/content/article-views.json'), true);
    $seen = array();
    $unique = array();
    foreach ($cards as $card) {
        // карточка ведет сразу на конечный адрес, карточки несуществующих статей не выводим (п. 51, 52)
        $href = blog_card_target(str_replace('{{B}}', '', $card['href']));
        if ($href === null) {
            continue;
        }
        $card['href'] = '{{B}}' . $href;
        $card['excerpt'] = article_teaser($href, $card['excerpt']);
        $card['views'] = isset($views[$href]) ? $views[$href] : 0;
        if (!isset($seen[$card['href']])) {
            $seen[$card['href']] = true;
            $unique[] = $card;
        }
    }
    $page['cards'] = $unique;
    $grid = '';
    foreach (array_keys($unique) as $i) {
        $grid .= '{{card:' . $i . '}}' . "\n";
    }

    $main = $page['main'];
    // сетка без заголовков подразделов: при сортировке по дате они теряют смысл (п. 17)
    $main = preg_replace('#(<div class="imm-catalog__grid" id="imm-catalog-grid">).*?(</div>\s*<div class="imm-catalog__infinite")#s',
        '$1' . "\n" . str_replace('$', '\$', $grid) . '$2', $main, 1);
    // кнопка "Показать еще" вместо подгрузки при прокрутке (п. 15)
    $main = preg_replace('#<div class="imm-catalog__infinite".*?</noscript>\s*</div>#s',
        '<p class="imm-catalog__empty" data-blog-empty hidden>По вашему запросу статей не нашлось.</p>' . "\n"
        . '<div class="imm-catalog__more"><button class="imm-catalog__more-button" data-blog-more hidden type="button">Показать еще</button></div>', $main, 1);
    // 4 варианта сортировки (п. 16)
    $main = preg_replace('#<select id="input-sort"[^>]*>.*?</select>#s',
        '<select id="input-sort">' . "\n"
        . '<option value="new">Сначала новые</option>' . "\n"
        . '<option value="old">Сначала старые</option>' . "\n"
        . '<option value="popular">Популярные</option>' . "\n"
        . '<option value="name">По алфавиту</option>' . "\n"
        . '</select>', $main, 1);
    // старый скрипт поиска и подгрузки уводил в движок OpenCart
    $main = preg_replace('#<script type="text/javascript"><!--\s*\$\(\'\#button-search\'\).*?</script>\s*#s', '', $main, 1);
    // хлебные крошки и описание раздела под заголовком (п. 14, 17)
    $main = preg_replace_callback('#(<div class="container imm-catalog__hero-inner">\s*)<h1>(.*?)</h1>#s', function ($m) use ($page, $path) {
        $lead = '';
        if (preg_match('#<meta content="([^"]*)" name="description"#', $page['meta'], $d)) {
            $lead = "\n" . '<p class="imm-catalog__desc">' . $d[1] . '</p>';
        }
        return $m[1] . blog_breadcrumbs($page['main'], $path, $m[2]) . "\n<h1>" . $m[2] . '</h1>' . $lead;
    }, $main, 1);
    // главные страницы блога: структура разделов сразу видна, вместо свернутой навигации (п. 11, 13)
    if (in_array($path, array('/stati', '/lechenie-zabolevanij', '/nauchnaya_osnova'), true)) {
        $tree = blog_tree_html($path);
        $main = preg_replace_callback('#<details class="imm-section-index container">.*?</details>#s', function () use ($tree) {
            return $tree;
        }, $main, 1);
    } elseif (($nav = blog_sub_nav_html($path)) !== '') {
        // подразделы: та же светлая подложка с тегами вместо старой свернутой навигации с линиями
        $main = preg_replace_callback('#<details class="imm-section-index container">.*?</details>#s', function () use ($nav) {
            return $nav;
        }, $main, 1);
    }
    $page['main'] = $main;
    return $page;
}

/** Конечный адрес статьи из карточки: через карту редиректов; null, если такой страницы нет. */
function blog_card_target($href)
{
    static $redirects = null;
    if ($redirects === null) {
        $redirects = json_decode(file_get_contents(ROOT . '/content/redirects.json'), true);
    }
    if (isset($redirects[$href])) {
        $href = $redirects[$href];
    }
    return is_file(ROOT . '/content/pages' . $href . '/meta.json') ? $href : null;
}

/** Хлебные крошки раздела блога (п. 14). */
function blog_breadcrumbs($main, $path, $title)
{
    return breadcrumbs_html(blog_chain($main, $path, $title));
}

/** Цепочка "Главная → Статьи → Раздел → Подраздел" по навигации раздела: [[адрес, название], ...]. */
function blog_chain($main, $path, $title)
{
    $chain = array(array('/', 'Главная'), array('/stati', 'Статьи'));
    preg_match_all('#<a (aria-current="page" )?class="imm-section-index__item([^"]*)" href="\{\{B\}\}([^"]*)">\s*<span>(.*?)</span>#s', $main, $m, PREG_SET_ORDER);
    $root = null;
    $group = null;
    foreach ($m as $i => $item) {
        $text = trim($item[4]);
        $classes = $item[2];
        if ($i === 0 && strpos($text, 'Все материалы: ') === 0) {
            $root = array($item[3], substr($text, strlen('Все материалы: ')));
            if ($item[1] !== '') {
                break; // открыт сам корневой раздел
            }
            continue;
        }
        if (strpos($classes, 'is-group') !== false) {
            $group = array($item[3], $text);
        } elseif (strpos($classes, 'is-nested') === false) {
            $group = null;
        }
        if ($item[1] !== '' && $item[3] === $path) {
            break;
        }
    }
    if ($root && $root[0] !== $path && $root[0] !== '/stati') {
        $chain[] = $root;
    }
    if ($group && $group[0] !== $path) {
        $chain[] = $group;
    }
    if ($path !== '/stati') {
        $chain[] = array($path, $title);
    }
    return $chain;
}

/** Разметка крошек: последняя без ссылки, микроразметка BreadcrumbList (п. 60). */
function breadcrumbs_html(array $chain, $class = '')
{
    $html = '<nav aria-label="Хлебные крошки" class="imm-breadcrumbs' . ($class !== '' ? ' ' . $class : '') . '"><ol itemscope itemtype="https://schema.org/BreadcrumbList">';
    $last = count($chain) - 1;
    foreach ($chain as $n => $c) {
        $html .= '<li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">';
        if ($n === $last) {
            $html .= '<span aria-current="page" itemprop="name">' . $c[1] . '</span>';
        } else {
            $html .= '<a href="{{B}}' . e($c[0]) . '" itemprop="item"><span itemprop="name">' . $c[1] . '</span></a>';
        }
        $html .= '<meta content="' . ($n + 1) . '" itemprop="position"/></li>';
    }
    return $html . '</ol></nav>';
}

/**
 * Крошки статьи: цепочка самого узкого раздела, где статья есть, и сама статья.
 * Раздел ищется по карточкам разделов блога, поэтому новая статья в разделе
 * сразу получает правильную цепочку.
 */
function article_breadcrumbs($path, $title)
{
    $chain = article_chain($path, e($title));
    return $chain ? breadcrumbs_html($chain, 'imm-breadcrumbs--article') : '';
}

/** Цепочка крошек статьи: [[адрес, название], ...]; пустая, если статьи нет ни в одном разделе. */
function article_chain($path, $title)
{
    static $index = null;
    if ($index === null) {
        $index = array();
        $sizes = array();
        foreach (glob(ROOT . '/content/pages/*/meta.json') as $file) {
            $cat = '/' . basename(dirname($file));
            if (!blog_is_category($cat)) {
                continue;
            }
            $cards = blog_cards($cat);
            foreach ($cards as $href => $card) {
                // статья из нескольких разделов относится к самому узкому
                if (!isset($index[$href]) || count($cards) < $sizes[$href]) {
                    $index[$href] = $cat;
                    $sizes[$href] = count($cards);
                }
            }
        }
    }
    if (!isset($index[$path])) {
        return array();
    }
    $cat = $index[$path];
    $main = file_get_contents(ROOT . '/content/pages' . $cat . '/main.html');
    $cat_title = preg_match('#<div class="container imm-catalog__hero-inner">\s*<h1>(.*?)</h1>#s', $main, $m) ? $m[1] : '';
    $chain = blog_chain($main, $cat, $cat_title);
    $chain[] = array($path, $title);
    return $chain;
}

define('YANDEX_RATING_FILE', ROOT . '/storage/yandex-rating.svg');

/**
 * Официальный значок рейтинга компании из Яндекс Карт (п. 81). Картинку раз в сутки берет сервер,
 * поэтому посетитель к Яндексу не обращается и чужих cookie не получает. Не ответил Яндекс:
 * показываем прошлый значок, а пока его нет, ничего.
 */
function yandex_rating_badge()
{
    $file = YANDEX_RATING_FILE;
    if (!is_file($file) || time() - filemtime($file) > 86400) {
        $ch = curl_init('https://yandex.ru/sprav/widget/rating-badge/1105460459?type=rating');
        curl_setopt_array($ch, array(CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 4, CURLOPT_FOLLOWLOCATION => true));
        $html = (string) curl_exec($ch);
        curl_close($ch);
        if (preg_match('#data:image/svg\+xml;utf8,([^\']+)\'#', $html, $m) && strpos($svg = rawurldecode($m[1]), '<svg') === 0) {
            if (!is_dir(dirname($file))) {
                mkdir(dirname($file), 0750, true);
            }
            file_put_contents($file, $svg, LOCK_EX);
        } elseif (is_file($file)) {
            touch($file);
        }
    }
    $svg = is_file($file) ? (string) file_get_contents($file) : '';
    if ($svg === '') {
        return '';
    }
    $rating = preg_match('#<text[^>]*>\s*(\d(?:[.,]\d)?)\s*</text>#', $svg, $m) ? $m[1] : '';
    return '<a class="imm-contact-rating" href="https://yandex.ru/maps/org/1105460459/reviews" rel="noopener" target="_blank"><img alt="Рейтинг компании Витафон в Яндекс Картах' . ($rating === '' ? '' : ': ' . $rating) . '" height="50" src="data:image/svg+xml;base64,' . base64_encode($svg) . '" width="150"/></a>';
}

/** Крошки каталога: Главная → Товары для здоровья → Категория → Товар (правка от 23.12). */
function store_chain($path, $product = null)
{
    $root = '/tovary_zdorovia';
    $chain = array(array('/', 'Главная'), array($root, 'Товары для здоровья'));
    if ($product !== null) {
        if (!empty($product['category'])) {
            $href = str_replace('{{B}}', '', $product['category']['href']);
            if ($href !== $root) {
                $chain[] = array($href, e($product['category']['name']));
            }
        }
        $chain[] = array($path, e($product['name']));
    } elseif ($path !== $root) {
        $chain[] = array($path, page_h1($path));
    }
    return $chain;
}

/**
 * Каталог по тому, что продается сейчас: карточки снятых товаров (content/products-hidden.json)
 * убираются, границы цены в фильтре считаются по оставшимся. Если у всех товаров раздела одна цена
 * и других условий в фильтре нет, фильтр не выводится: выбирать нечего.
 */
function store_catalog_actual($main, array $cards)
{
    $prices = array();
    foreach ($cards as $i => $card) {
        if (hidden_target($card['href']) !== null) {
            $main = preg_replace('#<div class="imm-store__grid-item"[^>]*>\s*\{\{card:' . $i . '\}\}\s*</div>\s*#', '', $main, 1);
        } elseif (($price = (int) preg_replace('/\D/', '', $card['price'])) > 0) {
            $prices[] = $price;
        }
    }
    if (!$prices || strpos($main, 'data-price-range') === false) {
        return $main;
    }
    $min = min($prices);
    $max = max($prices);
    if ($min === $max && strpos($main, '<fieldset') === false && strpos($main, 'data-store-condition') === false) {
        $main = preg_replace('#<aside aria-label="Фильтр товаров".*?</aside>\s*#su', '', $main, 1);
        return str_replace('<div class="imm-store__shop">', '<div class="imm-store__shop" style="grid-template-columns:minmax(0,1fr)">', $main);
    }
    return preg_replace_callback('#<input[^>]*\sdata-price-(?:input|range)="(min|max)"[^>]*>#', function ($m) use ($min, $max) {
        return preg_replace(array('/\smin="\d+"/', '/\smax="\d+"/', '/\svalue="\d+"/'),
            array(' min="' . $min . '"', ' max="' . $max . '"', ' value="' . ($m[1] === 'min' ? $min : $max) . '"'), $m[0]);
    }, $main);
}

/* ---------- Структура разделов на главных страницах блога (ТЗ, п. 11, 13) ---------- */

/** Статьи раздела: все страницы, без повторов. [[href, title], ...] */
function blog_cards($path)
{
    $dir = ROOT . '/content/pages' . $path;
    $files = glob($dir . '/meta.page-*.json');
    natsort($files);
    array_unshift($files, $dir . '/meta.json');
    $list = array();
    foreach ($files as $file) {
        if (!is_file($file)) {
            continue;
        }
        $meta = json_decode(file_get_contents($file), true);
        foreach (isset($meta['cards']) ? $meta['cards'] : array() as $card) {
            $href = blog_card_target(str_replace('{{B}}', '', $card['href']));
            if ($href === null) {
                continue;
            }
            $list[$href] = array($href, $card['title']);
        }
    }
    return $list;
}

/** Группы корневого раздела по его навигации: [{href, title, children:[{href,title}]}]. */
function blog_groups($root)
{
    $main = file_get_contents(ROOT . '/content/pages' . $root . '/main.html');
    preg_match_all('#<a (?:aria-current="page" )?class="imm-section-index__item([^"]*)" href="\{\{B\}\}([^"]*)">\s*<span>(.*?)</span>#s', $main, $m, PREG_SET_ORDER);
    $groups = array();
    foreach ($m as $i => $item) {
        if ($i === 0) {
            continue; // "Все материалы"
        }
        $node = array('href' => $item[2], 'title' => trim($item[3]), 'children' => array());
        if (strpos($item[1], 'is-nested') !== false && $groups) {
            $groups[count($groups) - 1]['children'][] = $node;
        } else {
            $groups[] = $node;
        }
    }
    return $groups;
}

function blog_is_category($path)
{
    return is_file(ROOT . '/content/pages' . $path . '/meta.json')
        && strpos(file_get_contents(ROOT . '/content/pages' . $path . '/meta.json'), '"blog-category"') !== false;
}

function blog_links($items)
{
    $html = '<ul class="imm-blog-tree__list">';
    foreach ($items as $a) {
        if (blog_card_target($a[0]) === null) {
            continue;
        }
        $html .= '<li><a href="{{B}}' . e(blog_card_target($a[0])) . '">' . e($a[1]) . '</a></li>';
    }
    return $html . '</ul>';
}

/** Значок группы (Healthicons, CC0): SVG из catalog/view/image/blog-icons, цвет от текста. */
function blog_icon($href)
{
    $file = ROOT . '/catalog/view/image/blog-icons/' . basename($href) . '.svg';
    if (!is_file($file)) {
        return '';
    }
    $svg = preg_replace('#\s(width|height)="1em"#', '', file_get_contents($file));
    return str_replace('<svg ', '<svg aria-hidden="true" focusable="false" ', $svg);
}

/**
 * Одна группа корневого раздела: плашка-кнопка и панель со статьями.
 * Панель стоит сразу за плашкой и раскрывается во всю ширину под ее строкой (п. 13).
 * Группа из одной статьи раскрывать нечего: плашка сразу ведет на статью.
 */
function blog_group_html($g, $n)
{
    $seen = array();
    $all = blog_is_category($g['href']) ? blog_cards($g['href']) : array();
    $blocks = '';
    foreach ($g['children'] as $c) {
        if (blog_is_category($c['href'])) {
            $cards = blog_cards($c['href']);
            $all += $cards;
            $blocks .= '<div class="imm-blog-acc__block' . (count($cards) > 6 ? ' imm-blog-acc__block--wide' : '') . '"><p class="imm-blog-acc__sub"><a href="{{B}}' . e($c['href']) . '">'
                . e($c['title']) . '</a></p>' . blog_links($cards) . '</div>';
            foreach ($cards as $href => $_) {
                $seen[$href] = true;
            }
        } else {
            // ссылка прямо на статью: идет в общий список статей группы
            $all[$c['href']] = array($c['href'], $c['title']);
        }
    }
    $icon = '<span class="imm-blog-acc__icon">' . blog_icon($g['href']) . '</span>';
    $name = '<span class="imm-blog-acc__text"><span class="imm-blog-acc__name">' . e($g['title']) . '</span>';
    if (count($all) <= 1) {
        $first = $all ? reset($all) : array($g['href'], '');
        return '<a class="imm-blog-acc__tile imm-blog-acc__tile--link" href="{{B}}' . e($first[0]) . '">' . $icon . $name
            . ($first[1] !== '' ? '<span class="imm-blog-acc__hint">' . e($first[1]) . '</span>' : '') . '</span>'
            . '<span aria-hidden="true" class="imm-blog-acc__arrow"></span></a>';
    }
    $own = array();
    foreach ($all as $href => $a) {
        if (empty($seen[$href])) {
            $own[] = $a;
        }
    }
    if ($own) {
        $blocks = '<div class="imm-blog-acc__block' . (count($own) > 6 ? ' imm-blog-acc__block--wide' : '') . '">' . ($blocks !== '' ? '<p class="imm-blog-acc__sub">Общие статьи</p>' : '')
            . blog_links($own) . '</div>' . $blocks;
    }
    $all_link = blog_is_category($g['href'])
        ? '<a class="imm-blog-acc__all" href="{{B}}' . e($g['href']) . '">Все статьи раздела</a>' : '';
    $id = 'imm-acc-' . $n;
    $words = blog_plural(count($all), 'статья', 'статьи', 'статей');
    return '<button aria-controls="' . $id . '" aria-expanded="false" class="imm-blog-acc__tile" data-acc-tile type="button">'
        . $icon . $name . '<span class="imm-blog-acc__hint">' . count($all) . ' ' . $words . '</span></span>'
        . '<span aria-hidden="true" class="imm-blog-acc__chevron"></span></button>'
        . '<div class="imm-blog-acc__panel" hidden id="' . $id . '"><div class="imm-blog-acc__inner"><div class="imm-blog-acc__blocks">'
        . $blocks . '</div>' . $all_link . '</div></div>';
}

function blog_plural($n, $one, $few, $many)
{
    $n10 = $n % 10;
    $n100 = $n % 100;
    if ($n10 === 1 && $n100 !== 11) {
        return $one;
    }
    if ($n10 >= 2 && $n10 <= 4 && ($n100 < 12 || $n100 > 14)) {
        return $few;
    }
    return $many;
}

/** Сколько статей в группе (сам раздел и его подразделы, без повторов). */
function blog_group_count($g)
{
    $all = blog_is_category($g['href']) ? blog_cards($g['href']) : array();
    foreach ($g['children'] as $c) {
        if (blog_is_category($c['href'])) {
            $all += blog_cards($c['href']);
        } else {
            $all[$c['href']] = true;
        }
    }
    return count($all);
}

/**
 * Блок структуры. На /stati: оба корневых раздела строками, подразделы плитками-ссылками.
 * На корневом разделе: подразделы карточками в две колонки, по клику список статей (п. 13).
 */
/** Тег раздела для подложки: значок, название, число статей; текущий отмечен. */
function blog_chip_html($g, $current)
{
    $n = blog_group_count($g);
    $on = $g['href'] === $current;
    return '<li><a ' . ($on ? 'aria-current="page" ' : '') . 'class="imm-blog-dir__chip' . ($on ? ' is-current' : '') . '" href="{{B}}' . e($g['href']) . '">'
        . '<span class="imm-blog-dir__icon">' . blog_icon($g['href']) . '</span><span>' . e($g['title']) . '</span>'
        . ($n ? '<span class="imm-blog-dir__count">' . $n . '</span>' : '') . '</a></li>';
}

/** Навигация на странице подраздела: соседние разделы тегами, у открытой группы ее подразделы. */
function blog_sub_nav_html($path)
{
    $roots = array('/nauchnaya_osnova' => 'Научная основа', '/lechenie-zabolevanij' => 'Лечение заболеваний');
    foreach ($roots as $root => $title) {
        $groups = blog_groups($root);
        foreach ($groups as $g) {
            $hrefs = array_merge(array($g['href']), array_column($g['children'], 'href'));
            if (!in_array($path, $hrefs, true)) {
                continue;
            }
            $html = '<nav aria-label="Разделы" class="imm-blog-dir imm-blog-dir--sub container"><div class="imm-blog-dir__panel">'
                . '<div class="imm-blog-dir__row"><div class="imm-blog-dir__head"><p class="imm-blog-dir__title">' . $title . '</p>'
                . '<a class="imm-blog-dir__all" href="{{B}}' . $root . '">Все статьи раздела<span class="imm-blog-dir__count">' . count(blog_cards($root)) . '</span></a></div>'
                . '<ul class="imm-blog-dir__grid">';
            foreach ($groups as $o) {
                $html .= blog_chip_html($o, $o['href'] === $g['href'] ? $g['href'] : $path);
            }
            $html .= '</ul></div>';
            if ($g['children']) {
                $html .= '<div class="imm-blog-dir__row"><div class="imm-blog-dir__head"><p class="imm-blog-dir__title">' . e($g['title']) . '</p>'
                    . ($path !== $g['href'] ? '<a class="imm-blog-dir__all" href="{{B}}' . e($g['href']) . '">Все статьи группы</a>' : '') . '</div><ul class="imm-blog-dir__grid">';
                foreach ($g['children'] as $c) {
                    $html .= blog_chip_html($c + array('children' => array()), $path);
                }
                $html .= '</ul></div>';
            }
            return $html . '</div></nav>';
        }
    }
    return '';
}

function blog_tree_html($path)
{
    if ($path === '/stati') {
        $roots = array('/nauchnaya_osnova' => 'Научная основа', '/lechenie-zabolevanij' => 'Лечение заболеваний');
        $html = '<section aria-label="Разделы статей" class="imm-blog-dir container"><div class="imm-blog-dir__panel">';
        foreach ($roots as $root => $title) {
            $html .= '<div class="imm-blog-dir__row"><div class="imm-blog-dir__head"><h2 class="imm-blog-dir__title">' . $title . '</h2>'
                . '<a class="imm-blog-dir__all" href="{{B}}' . $root . '">Все статьи раздела<span class="imm-blog-dir__count">'
                . count(blog_cards($root)) . '</span></a></div><ul class="imm-blog-dir__grid">';
            foreach (blog_groups($root) as $g) {
                $n = blog_group_count($g);
                $html .= '<li><a class="imm-blog-dir__chip" href="{{B}}' . e($g['href']) . '"><span class="imm-blog-dir__icon">' . blog_icon($g['href']) . '</span><span>' . e($g['title']) . '</span>'
                    . ($n ? '<span class="imm-blog-dir__count">' . $n . '</span>' : '') . '</a></li>';
            }
            $html .= '</ul></div>';
        }
        return $html . '</div></section>';
    }
    $html = '<section aria-label="Подразделы" class="imm-blog-tree container"><div class="imm-blog-acc" data-blog-acc>';
    foreach (blog_groups($path) as $i => $g) {
        $html .= blog_group_html($g, $i + 1);
    }
    return $html . '</div></section>';
}

/* ---------- Карта сайта для посетителей (/karta-sajta) ---------- */

/** Заголовок страницы по ее h1 (для разделов каталога и служебных страниц). */
function page_h1($path)
{
    $file = ROOT . '/content/pages' . ($path === '/' ? '/index' : $path) . '/main.html';
    if (is_file($file) && preg_match('#<h1[^>]*>(.*?)</h1>#s', file_get_contents($file), $m)) {
        return trim(strip_tags($m[1]));
    }
    return '';
}

/** Колонка карты сайта: заголовок-ссылка и список. */
function sitemap_group($href, $title, $items)
{
    $html = '<div class="imm-sitemap__group">';
    if ($title !== '') {
        $html .= '<h3><a href="{{B}}' . e($href) . '">' . e($title) . '</a></h3>';
    }
    if ($items) {
        $html .= '<ul>';
        foreach ($items as $a) {
            if (blog_card_target($a[0]) === null) {
                continue; // мертвые пункты навигации в карту не попадают
            }
            $html .= '<li><a href="{{B}}' . blog_card_target($a[0]) . '">' . e(strip_tags($a[1])) . '</a></li>';
        }
        $html .= '</ul>';
    }
    return $html . '</div>';
}

/** Все разделы, статьи, товары и страницы. Собирается из content, обновлять не нужно. */
function sitemap_html()
{
    $html = '';
    foreach (array('/nauchnaya_osnova' => 'Научная основа', '/lechenie-zabolevanij' => 'Лечение заболеваний') as $root => $name) {
        $html .= '<section class="imm-sitemap__section"><h2><a href="{{B}}' . $root . '">' . $name . '</a></h2><div class="imm-sitemap__grid">';
        foreach (blog_groups($root) as $g) {
            $items = $g['children'] ? array_map(function ($c) { return array($c['href'], $c['title']); }, $g['children']) : array_values(blog_cards($g['href']));
            $html .= sitemap_group($g['href'], $g['title'], $items);
        }
        $html .= '</div></section>';
    }

    // авторы статей (п. 35): каждый со своей страницей
    $people = array();
    foreach (authors_all() as $slug => $a) {
        $people[] = array('/avtory/' . $slug, author_title($a));
    }
    if ($people) {
        usort($people, function ($a, $b) { return strcmp($a[1], $b[1]); });
        $html .= '<section class="imm-sitemap__section"><h2><a href="{{B}}/avtory">Авторы</a></h2><div class="imm-sitemap__grid imm-sitemap__grid--flat">';
        foreach (array_chunk($people, (int) ceil(count($people) / 3)) as $chunk) {
            $html .= sitemap_group('', '', $chunk);
        }
        $html .= '</div></section>';
    }

    $cats = array();
    $products = array();
    $pages = array();
    foreach (glob(ROOT . '/content/pages/{*,*/*,*/*/*}/meta.json', GLOB_BRACE) as $file) {
        $path = str_replace('\\', '/', substr(dirname($file), strlen(ROOT . '/content/pages')));
        if (hidden_target($path) !== null) {
            continue; // товар или раздел снят с сайта
        }
        $meta = json_decode(file_get_contents($file), true);
        if ($meta['type'] === 'store-category' && $path !== '/tovary_zdorovia') {
            $cats[$path] = page_h1($path);
        } elseif ($meta['type'] === 'product') {
            $p = json_decode(file_get_contents(ROOT . '/content/products/' . (int) $meta['product'] . '.json'), true);
            $products[dirname($path)][] = array($path, $p['name']);
        } elseif (in_array($meta['type'], array('information', 'quiz'), true) && !in_array($path, array('/karta-sajta', '/404'), true) && page_h1($path) !== '') {
            $pages[] = array($path, page_h1($path));
        }
    }
    ksort($cats);
    $html .= '<section class="imm-sitemap__section"><h2><a href="{{B}}/tovary_zdorovia">Товары для здоровья</a></h2><div class="imm-sitemap__grid">';
    foreach ($cats as $path => $title) {
        $items = isset($products[$path]) ? $products[$path] : array();
        usort($items, function ($a, $b) { return strcmp($a[1], $b[1]); });
        $html .= sitemap_group($path, $title, $items);
    }
    $html .= '</div></section>';

    usort($pages, function ($a, $b) { return strcmp($a[1], $b[1]); });
    $html .= '<section class="imm-sitemap__section"><h2>О сайте и покупке</h2><div class="imm-sitemap__grid imm-sitemap__grid--flat">';
    foreach (array_chunk($pages, (int) ceil(count($pages) / 3)) as $chunk) {
        $html .= sitemap_group('', '', $chunk);
    }
    return $html . '</div></section>';
}

/* ---------- Анонсы статей целыми предложениями (ТЗ, п. 9) ---------- */

/** Описание страницы из её meta.json (meta description), без разметки. */
function page_description($path)
{
    static $cache = array();
    if (!array_key_exists($path, $cache)) {
        $cache[$path] = null;
        $file = ROOT . '/content/pages' . $path . '/meta.json';
        if (is_file($file)) {
            $meta = json_decode(file_get_contents($file), true);
            if (isset($meta['meta']) && preg_match('#<meta content="([^"]*)" name="description"#', $meta['meta'], $d)) {
                $text = trim(html_entity_decode($d[1], ENT_QUOTES, 'UTF-8'));
                $cache[$path] = $text !== '' ? $text : null;
            }
        }
    }
    return $cache[$path];
}

/**
 * Текст анонса: без сносок, целыми предложениями (одно-два), без обрыва на полуслове.
 * Обрезанный текст ("...и на…") теряет недописанное предложение.
 */
function teaser_text($text, $max = 230, $fit = false)
{
    $t = html_entity_decode(strip_tags((string) $text), ENT_QUOTES, 'UTF-8');
    $t = preg_replace('/&[a-z]{0,6}(?=\.\.|…|$)/u', '', $t);
    // цифру после одиночной заглавной буквы оставляем: В1 и В2 это модель виброфона, а не сноска
    $t = preg_replace('/\[\d{1,3}\]|(?<=[\p{L}\)»"])(?<!\b\p{Lu})\d{1,2}(?=[\s,.;:!?]|$)/u', '', $t);
    $t = trim(preg_replace('/\s+/u', ' ', $t));
    if ($t === '') {
        return null;
    }
    $cut = (bool) preg_match('/(…|\.\.)$/u', $t) && !preg_match('/[.!?]\s*(…|\.\.\.?)$/u', $t);
    $t = preg_replace('/\s*(…|\.\.\.?)$/u', '', $t);
    // точка после инициала ("профессора Л.Н. Бисенкова") предложение не заканчивает
    $sentences = preg_split('/(?<=[.!?])(?<!\b\p{Lu}\.)\s+(?=[«"„(\p{Lu}\d])/u', $t);
    if ($cut && count($sentences) > 1) {
        array_pop($sentences);
    }
    if ($fit) {
        // карточка с местом на две-три строки: столько целых предложений, сколько влезает,
        // а если не влезает и первое, режем по целому слову
        $out = '';
        foreach ($sentences as $sentence) {
            $next = $out === '' ? $sentence : $out . ' ' . $sentence;
            if (mb_strlen($next, 'UTF-8') > $max) {
                break;
            }
            $out = $next;
        }
        if ($out === '') {
            $out = mb_substr($sentences[0], 0, $max, 'UTF-8');
            $out = rtrim(preg_replace('/\s+\S*$/u', '', $out), " ,;:—–-(«\"") . '…';
            return $out;
        }
        return preg_match('/[.!?…»")]$/u', $out) ? $out : $out . '.';
    }
    $out = array_shift($sentences);
    while ($sentences && mb_strlen($out, 'UTF-8') < 90
        && mb_strlen($out . ' ' . $sentences[0], 'UTF-8') <= $max) {
        $out .= ' ' . array_shift($sentences);
    }
    $out = rtrim($out, " ,;:—–-");
    if ($cut && !$sentences && !preg_match('/[.!?]$/u', $out)) {
        // одно оборванное предложение: убираем недописанное слово
        $out = rtrim(preg_replace('/\s+\S*$/u', '', $out), " ,;:—–-") . '…';
    } elseif (!preg_match('/[.!?…»")]$/u', $out)) {
        $out .= '.';
    }
    return $out;
}

/**
 * Лучший исходный текст для анонса страницы: описание, лид статьи или первый абзац,
 * первый из них, который не оборван на полуслове.
 */
function page_teaser_source($path)
{
    static $cache = array();
    if (array_key_exists($path, $cache)) {
        return $cache[$path];
    }
    $candidates = array(page_description($path));
    $file = ROOT . '/content/pages' . $path . '/main.html';
    if (is_file($file)) {
        $main = file_get_contents($file);
        if (preg_match('#<p class="imm-article-dek">(.*?)</p>#s', $main, $m)) {
            $candidates[] = $m[1];
        }
        if (preg_match('#<p data-audio-segment="paragraph-\d+">(.*?)</p>#s', $main, $m)) {
            $candidates[] = $m[1];
        }
    }
    $first = null;
    foreach ($candidates as $text) {
        $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $text), ENT_QUOTES, 'UTF-8')));
        if ($text === '') {
            continue;
        }
        // все оборваны: берём самый длинный, в нём больше целых предложений
        if ($first === null || mb_strlen($text, 'UTF-8') > mb_strlen($first, 'UTF-8')) {
            $first = $text;
        }
        if (!preg_match('/(…|\.\.\.)$/u', $text) || preg_match('/[.!?]\s*(…|\.\.\.)$/u', $text)) {
            return $cache[$path] = $text;
        }
    }
    return $cache[$path] = $first;
}

/** Анонс статьи по ссылке на неё: из её описания; нет описания — чистим то, что было. */
function article_teaser($href, $fallback = null, $max = 230, $fit = false)
{
    $path = preg_replace('#^(\{\{B\}\}|' . preg_quote(B, '#') . ')#', '', html_entity_decode((string) $href, ENT_QUOTES, 'UTF-8'));
    $path = '/' . trim(parse_url($path, PHP_URL_PATH), '/');
    $target = blog_card_target($path);
    if ($fit) {
        // карточка на две строки: готовое короткое предложение, чтобы не обрывать длинное (ТЗ, п. 9)
        static $short = null;
        if ($short === null) {
            $short = json_decode(file_get_contents(ROOT . '/content/article-teasers.json'), true);
        }
        $key = strtolower(strtr($target ?: $path, '_', '-'));
        if (isset($short[$key])) {
            return $short[$key];
        }
    }
    $desc = $target ? page_teaser_source($target) : null;
    return teaser_text($desc !== null ? $desc : $fallback, $max, $fit);
}

/** Анонсы в карточках-ссылках внутри готовой разметки страницы (главная, "Читайте также"). */
function fix_card_teasers($html, $fit = false)
{
    return preg_replace_callback(
        '#(<a class="imm-outline-card([^"]*)" href="([^"]+)">(?:(?!</a>).)*?<span class="imm-outline-card__text">)(.*?)(</span>)#s',
        function ($m) use ($fit) {
            // на главной у обычной карточки место на две строки, у главной карточки больше
            $short = $fit && strpos($m[2], '--lead') === false;
            $text = article_teaser($m[3], html_entity_decode($m[4], ENT_QUOTES, 'UTF-8'), $short ? 64 : 230, $short);
            return $text === null ? $m[0] : $m[1] . htmlspecialchars($text, ENT_QUOTES, 'UTF-8') . $m[5];
        },
        $html
    );
}

/**
 * Короткое описание товара для карточки: из content/card-text.json, иначе из данных карточки.
 * $max и $fit как у teaser_text(): в поиске места больше, там идёт целое предложение.
 */
function product_card_text($href, $text, $max = 72, $fit = true)
{
    static $texts = null;
    if ($texts === null) {
        $file = ROOT . '/content/card-text.json';
        $texts = is_file($file) ? json_decode(file_get_contents($file), true) : array();
    }
    $path = preg_replace('#^(\{\{B\}\}|' . preg_quote(B, '#') . ')#', '', (string) $href);
    if (isset($texts[$path])) {
        return (string) teaser_text($texts[$path], $max, $fit);
    }
    // нет короткого описания: начало описания со страницы товара, целыми предложениями
    $id = product_id_by_href($href);
    if ($id && is_file($file = ROOT . '/content/products/' . $id . '.json')) {
        $product = json_decode(file_get_contents($file), true);
        foreach (array('intro', 'description') as $key) {
            if (!empty($product[$key]) && preg_match('#<p[^>]*>(.*?)</p>#s', $product[$key], $m)
                && trim(strip_tags($m[1])) !== '') {
                return (string) teaser_text($m[1], $max, $fit);
            }
        }
    }
    return (string) teaser_text($text, $max, $fit);
}

/* ---------- Авторы статей (ТЗ, п. 35) ---------- */

/**
 * Люди из content/authors.json: [адрес страницы => данные]. Статьи каждого
 * собираются из полей authors и reviewer в meta.json статей, поэтому новая статья
 * с автором сама попадает на его страницу.
 */
function authors_all()
{
    static $all = null;
    if ($all === null) {
        $file = ROOT . '/content/authors.json';
        $all = is_file($file) ? (json_decode(file_get_contents($file), true) ?: array()) : array();
    }
    return $all;
}

/**
 * Ключ человека по любому написанию имени: фамилия и инициалы строчными.
 * "Климова В.В.", "В.В. Климова" и "Климова Вера Викторовна" дают один ключ.
 */
function author_key($name)
{
    $name = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $name), ENT_QUOTES, 'UTF-8')));
    $name = str_replace(array('ё', 'Ё'), array('е', 'Е'), $name);
    if (preg_match('/^([А-ЯЕ][а-яе-]+) ([А-ЯЕ])\. ?([А-ЯЕ])\.?$/u', $name, $m)
        || preg_match('/^([А-ЯЕ][а-яе-]+) ([А-ЯЕ])[а-яе]+ ([А-ЯЕ])[а-яе]+$/u', $name, $m)) {
        return mb_strtolower($m[1] . ' ' . $m[2] . $m[3], 'UTF-8');
    }
    if (preg_match('/^([А-ЯЕ])\. ?([А-ЯЕ])\. ?([А-ЯЕ][а-яе-]+)$/u', $name, $m)) {
        return mb_strtolower($m[3] . ' ' . $m[1] . $m[2], 'UTF-8');
    }
    return mb_strtolower($name, 'UTF-8');
}

/** Адрес страницы человека (klimova-v-v) по имени из статьи; null, если такого нет. */
function author_slug($name)
{
    static $index = null;
    if ($index === null) {
        $index = array();
        foreach (authors_all() as $slug => $a) {
            foreach (array('name', 'full_name') as $field) {
                if (!empty($a[$field])) {
                    $index[author_key($a[$field])] = $slug;
                }
            }
        }
    }
    $key = author_key($name);
    return isset($index[$key]) ? $index[$key] : null;
}

/** Имя для заголовка: полное, если оно есть на сайте, иначе как в статьях. */
function author_title(array $a)
{
    return !empty($a['full_name']) ? $a['full_name'] : $a['name'];
}

/** Статьи каждого человека: [slug => ['written' => [адрес...], 'reviewed' => [адрес...]]]. */
function author_articles()
{
    static $map = null;
    if ($map !== null) {
        return $map;
    }
    $map = array();
    foreach (glob(ROOT . '/content/pages/{*,*/*,*/*/*}/meta.json', GLOB_BRACE) as $file) {
        $meta = json_decode(file_get_contents($file), true);
        if (!isset($meta['type']) || $meta['type'] !== 'article') {
            continue;
        }
        $path = str_replace('\\', '/', substr(dirname($file), strlen(ROOT . '/content/pages')));
        foreach (isset($meta['authors']) ? $meta['authors'] : array() as $a) {
            if (($slug = author_slug($a['name'])) !== null) {
                $map[$slug]['written'][$path] = true;
            }
        }
        if (!empty($meta['reviewer']['name']) && ($slug = author_slug($meta['reviewer']['name'])) !== null) {
            $map[$slug]['reviewed'][$path] = true;
        }
    }
    foreach ($map as $slug => $lists) {
        foreach ($lists as $kind => $paths) {
            $map[$slug][$kind] = array_keys($paths);
        }
    }
    return $map;
}

/** Число и слово: "12 статей", "1 статья". */
function author_count($n, $one, $few, $many)
{
    return $n . ' ' . blog_plural($n, $one, $few, $many);
}

/**
 * Карточка статьи для страницы автора: та же, что в разделах блога (обложка,
 * дата, анонс). Статья без карточки в разделах получает карточку без обложки.
 */
function author_article_card($path)
{
    static $cards = null;
    if ($cards === null) {
        $cards = array();
        foreach (glob(ROOT . '/content/pages/*/{meta.json,meta.page-*.json}', GLOB_BRACE) as $file) {
            $meta = json_decode(file_get_contents($file), true);
            foreach (isset($meta['cards']) ? $meta['cards'] : array() as $card) {
                if (!isset($card['_tpl']) || $card['_tpl'] !== 'article/card') {
                    continue;
                }
                $href = blog_card_target(str_replace('{{B}}', '', $card['href']));
                if ($href !== null && !isset($cards[$href])) {
                    $cards[$href] = $card;
                }
            }
        }
    }
    $card = isset($cards[$path]) ? $cards[$path] : array('date' => null, 'media' => null, 'excerpt' => null, 'title' => page_h1($path));
    $card['href'] = '{{B}}' . $path;
    $card['section_id'] = '';
    $card['datetime'] = isset($card['datetime']) ? $card['datetime'] : '';
    $card['tag'] = null;
    $card['excerpt'] = article_teaser($path, $card['excerpt'], 160);
    unset($card['views']);
    return $card;
}

/** Значок у человека без фото: стетоскоп, как в блоке автора в статье. */
function author_mark_svg()
{
    return '<svg aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M5 3v5a4 4 0 0 0 8 0V3M3.5 3h3M11.5 3h3M9 12v3a5 5 0 0 0 10 0v-2" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"/><circle cx="19" cy="10.5" fill="none" r="2.5" stroke="currentColor" stroke-width="1.5"/></svg>';
}

/** Фото человека или значок вместо него. $eager: фото в шапке статьи грузится сразу, а не при прокрутке. */
function author_avatar(array $a, $class, $eager = false)
{
    if (!empty($a['photo']['src'])) {
        return '<span class="' . $class . ' ' . $class . '--photo"><img alt="' . e(author_title($a)) . '" height="' . (int) $a['photo']['height'] . '" src="{{B}}' . e($a['photo']['src']) . '" width="' . (int) $a['photo']['width'] . '"' . ($eager ? ' loading="eager"' : '') . '/></span>';
    }
    return '<span class="' . $class . '">' . author_mark_svg() . '</span>';
}

/** Ссылка: своя страница через {{B}}, чужой сайт в новой вкладке. */
function author_link_html($href, $label, $class)
{
    if (preg_match('#^https?://#', $href)) {
        return '<a class="' . $class . '" href="' . e($href) . '" rel="noopener" target="_blank">' . e($label) . '</a>';
    }
    return '<a class="' . $class . '" href="{{B}}' . e($href) . '">' . e($label) . '</a>';
}

/** Список авторов на странице /avtory. */
function authors_list_html()
{
    $articles = author_articles();
    $people = authors_all();
    uksort($people, function ($a, $b) use ($articles, $people) {
        $na = isset($articles[$a]['written']) ? count($articles[$a]['written']) : 0;
        $nb = isset($articles[$b]['written']) ? count($articles[$b]['written']) : 0;
        return $nb - $na ?: strcmp($people[$a]['name'], $people[$b]['name']);
    });
    $html = '<ul class="imm-authors__grid">';
    foreach ($people as $slug => $a) {
        $written = isset($articles[$slug]['written']) ? count($articles[$slug]['written']) : 0;
        $reviewed = isset($articles[$slug]['reviewed']) ? count($articles[$slug]['reviewed']) : 0;
        if (!$written && !$reviewed) {
            continue;
        }
        $counts = array();
        if ($written) {
            $counts[] = author_count($written, 'статья', 'статьи', 'статей');
        }
        if ($reviewed) {
            // пол проверяющего на сайте не указан: формулировка без "проверил/проверила"
            $counts[] = 'проверено статей: ' . $reviewed;
        }
        $where = array_filter(array(isset($a['org']) ? $a['org'] : '', isset($a['city']) ? $a['city'] : ''));
        $html .= '<li class="imm-authors__item"><a class="imm-authors__card" href="{{B}}/avtory/' . e($slug) . '">'
            . author_avatar($a, 'imm-authors__avatar')
            . '<span class="imm-authors__info">'
            . '<span class="imm-authors__name">' . e(author_title($a)) . '</span>'
            . '<span class="imm-authors__role">' . e($a['role']) . '</span>'
            . ($where ? '<span class="imm-authors__place">' . e(implode(', ', $where)) . '</span>' : '')
            . '<span class="imm-authors__count">' . e(implode(' · ', $counts)) . '</span>'
            . '</span></a></li>';
    }
    return $html . '</ul>';
}

/** Страница одного человека: кто он, его статьи и статьи, которые он проверил. */
function author_page_html($slug)
{
    $people = authors_all();
    if (!isset($people[$slug])) {
        return '';
    }
    $a = $people[$slug];
    $articles = author_articles();
    $written = isset($articles[$slug]['written']) ? $articles[$slug]['written'] : array();
    $reviewed = isset($articles[$slug]['reviewed']) ? $articles[$slug]['reviewed'] : array();

    $html = breadcrumbs_html(array(array('/', 'Главная'), array('/avtory', 'Авторы'), array('', e(author_title($a)))), 'imm-authors__crumbs');
    $html .= '<header class="imm-author__hero">' . author_avatar($a, 'imm-author__avatar')
        . '<div class="imm-author__intro">'
        . '<p class="imm-author__eyebrow">' . ($written ? 'Автор статей' : 'Проверяет статьи') . '</p>'
        . '<h1 class="imm-author__name">' . e(author_title($a)) . '</h1>'
        . '<p class="imm-author__role">' . e($a['role']) . '</p>';
    $facts = array();
    $labels = array(
        'specialty' => 'Специальность',
        'org' => 'Место работы',
        'city' => 'Город',
        'degree' => 'Ученая степень',
        'education' => 'Образование',
        'experience' => 'Опыт работы',
        'tenure' => 'Стаж',
    );
    foreach ($labels as $key => $label) {
        if (!empty($a[$key])) {
            $facts[] = array($label, $a[$key]);
        }
    }
    if ($facts) {
        $html .= '<dl class="imm-author__facts">';
        foreach ($facts as $f) {
            $html .= '<div class="imm-author__fact"><dt>' . e($f[0]) . '</dt><dd>' . e($f[1]) . '</dd></div>';
        }
        $html .= '</dl>';
    }
    $html .= '</div></header>';

    // links: страницы самого человека (идут и в sameAs), sources: чем подтверждены сведения
    $links = array_merge(isset($a['links']) ? $a['links'] : array(), isset($a['sources']) ? $a['sources'] : array());
    if (!empty($a['bio']) || $links) {
        $html .= '<section aria-labelledby="author-about" class="imm-author__about"><h2 class="imm-author__title" id="author-about">Об авторе</h2>';
        if (!empty($a['bio'])) {
            $html .= '<p class="imm-author__bio">' . e($a['bio']) . '</p>';
            if (!empty($a['bio_source'])) {
                // источник без своей страницы (книга снята с сайта) остается строкой без ссылки
                $html .= '<p class="imm-author__source">' . (empty($a['bio_source']['href']) || hidden_target($a['bio_source']['href']) !== null
                    ? e($a['bio_source']['label']) : author_link_html($a['bio_source']['href'], $a['bio_source']['label'], 'imm-author__link')) . '</p>';
            }
        }
        if ($links) {
            $html .= '<ul class="imm-author__links">';
            foreach ($links as $l) {
                $html .= '<li>' . author_link_html($l['href'], $l['label'], 'imm-author__link') . '</li>';
            }
            $html .= '</ul>';
        }
        $html .= '</section>';
    }

    $lists = array(
        array('author-written', 'Статьи автора', $written),
        array('author-reviewed', 'Проверенные статьи', $reviewed),
    );
    foreach ($lists as $list) {
        if (!$list[2]) {
            continue;
        }
        $html .= '<section aria-labelledby="' . $list[0] . '" class="imm-author__articles"><h2 class="imm-author__title" id="' . $list[0] . '">' . $list[1]
            . ' <span class="imm-author__total">' . count($list[2]) . '</span></h2><div class="imm-catalog__grid">';
        foreach ($list[2] as $path) {
            ob_start();
            render('article/card', array('card' => author_article_card($path)));
            $html .= ob_get_clean();
        }
        $html .= '</div></section>';
    }
    return $html;
}

/** Подставляет {{authors}} и {{author:адрес}} в середину страницы. */
function authors_fill($main)
{
    $main = str_replace('{{authors}}', authors_list_html(), $main);
    return preg_replace_callback('/\{\{author:([a-z0-9-]+)\}\}/', function ($m) {
        return author_page_html($m[1]);
    }, $main);
}

/**
 * Два автора и больше в шапке статьи: каждый отдельной строкой с фото, именем и званием
 * (правка от 23.12). Звания берём из самой статьи: текст перед именем.
 */
function article_authors_team($main)
{
    $re = '#<div class="imm-article-person imm-article-person--author">\s*<svg.*?</svg>\s*<span class="imm-article-byline__identity">\s*<span class="imm-article-byline__label">[^<]*</span>\s*<span class="imm-article-byline__name">([^<]*)</span>\s*</span>\s*</div>#su';
    return preg_replace_callback($re, function ($m) {
        $parts = preg_split('/([А-ЯЁ][а-яё-]+ [А-ЯЁ]\.\s?[А-ЯЁ]\.)/u', $m[1], -1, PREG_SPLIT_DELIM_CAPTURE);
        if (count($parts) < 5) {
            return $m[0];
        }
        $rows = '';
        $all = authors_all();
        for ($i = 1; $i < count($parts); $i += 2) {
            $slug = author_slug($parts[$i]);
            $role = trim($parts[$i - 1], " ,;\r\n\t");
            $rows .= '<li class="imm-article-team__person">' . author_avatar($slug === null ? array() : $all[$slug], 'imm-article-team__avatar', true)
                . '<span class="imm-article-team__info"><span class="imm-article-team__name">'
                . ($slug === null ? $parts[$i] : author_link_html('/avtory/' . $slug, $parts[$i], 'imm-author-link')) . '</span>'
                . ($role === '' ? '' : '<span class="imm-article-team__role">' . $role . '</span>') . '</span></li>';
        }
        return '<div class="imm-article-person imm-article-person--team"><p class="imm-article-byline__label">Авторы</p><ul class="imm-article-team">' . $rows . '</ul></div>';
    }, $main, 1);
}

/** Фото автора вместо значка: в шапке у одного автора и в блоке "Об авторе", если фото есть. */
function article_authors_photos($main)
{
    $photo = function ($name, $class) {
        $slug = preg_match('/[А-ЯЁ][а-яё-]+ [А-ЯЁ]\.\s?[А-ЯЁ]\./u', $name, $m) ? author_slug($m[0]) : null;
        $all = authors_all();
        return $slug === null || empty($all[$slug]['photo']['src']) ? null : author_avatar($all[$slug], $class, $class === 'imm-article-byline__mark');
    };
    $main = preg_replace_callback('#<svg[^>]*class="imm-article-byline__mark"[^>]*>.*?</svg>(\s*<span class="imm-article-byline__identity">\s*<span class="imm-article-byline__label">Автор</span>\s*<span class="imm-article-byline__name">([^<]*)</span>)#su', function ($m) use ($photo) {
        $img = $photo($m[2], 'imm-article-byline__mark');
        return $img === null ? $m[0] : $img . $m[1];
    }, $main, 1);
    return preg_replace_callback('#<span aria-hidden="true" class="imm-article-author__mark"><svg.*?</svg></span>(\s*<div class="imm-article-author__info">\s*<p class="imm-article-author__name">([^<]*)</p>)#su', function ($m) use ($photo) {
        $img = $photo($m[2], 'imm-article-author__mark');
        return $img === null ? $m[0] : $img . $m[1];
    }, $main);
}

/**
 * Имена авторов в статье становятся ссылками на их страницы: в шапке статьи,
 * в блоке "Автор статьи" и в строке "Проверил".
 */
function article_author_links($main)
{
    $name = '[А-ЯЁ][а-яё-]+ [А-ЯЁ]\.\s?[А-ЯЁ]\.?|[А-ЯЁ]\.\s?[А-ЯЁ]\.\s?[А-ЯЁ][а-яё-]+|[А-ЯЁ][а-яё-]+ [А-ЯЁ][а-яё]+ [А-ЯЁ][а-яё]+(?:вич|вна|ична|чна)';
    $wrap = function ($text) use ($name) {
        return preg_replace_callback('/(?<![\p{L}.])(' . $name . ')(?![\p{L}])/u', function ($m) {
            $slug = author_slug($m[1]);
            return $slug === null ? $m[0] : '<a class="imm-author-link" href="{{B}}/avtory/' . $slug . '">' . $m[1] . '</a>';
        }, $text);
    };
    $main = article_authors_team($main);
    $main = article_authors_photos($main);
    $main = preg_replace_callback('#(<span class="imm-article-byline__name">)([^<]*)(</span>)#u', function ($m) use ($wrap) {
        return $m[1] . $wrap($m[2]) . $m[3];
    }, $main, 1);
    $main = preg_replace_callback('#(<p class="imm-article-author__name">)([^<]*)(</p>)#u', function ($m) use ($wrap) {
        return $m[1] . $wrap($m[2]) . $m[3];
    }, $main);
    return preg_replace_callback('#(<span class="imm-article-author__reviewer-label">Проверил:</span> )([^<,]*)#u', function ($m) use ($wrap) {
        return $m[1] . $wrap($m[2]);
    }, $main, 1);
}

/** Озвучка статьи лежит в www/audio/<id статьи>.ogg. Пока файла нет, плеер не показываем. */
function article_audio($html)
{
    return preg_replace_callback('#<div class="imm-article-audio-slot">\s*<section[^>]*data-article-id="(\d+)".*?</section>\s*</div>\s*#s', function ($m) {
        $file = '/audio/' . $m[1] . '.ogg';
        return is_file(ROOT . $file) ? str_replace('src="{{B}}/index.php"', 'src="{{B}}' . $file . '"', $m[0]) : '';
    }, $html);
}

/** Номер товара по адресу карточки, 0 если такого нет. */
function product_id_by_href($href)
{
    static $ids = null;
    if ($ids === null) {
        $file = ROOT . '/content/product-urls.json';
        $ids = is_file($file) ? array_flip(json_decode(file_get_contents($file), true)) : array();
    }
    $path = preg_replace('#^(\{\{B\}\}|' . preg_quote(B, '#') . ')#', '', (string) $href);
    return isset($ids[$path]) ? (int) $ids[$path] : 0;
}

/**
 * Старая цена зачеркнута и скидка в процентах, как в магазине производителя.
 * Старые цены: content/old-prices.json, {"номер товара": цена}. Чтобы снять скидку,
 * достаточно убрать строку. Старая цена не выше текущей не показывается.
 */
function product_old_price_html($id, $price, $class, $badge)
{
    static $old = null;
    if ($old === null) {
        $file = ROOT . '/content/old-prices.json';
        $old = is_file($file) ? json_decode(file_get_contents($file), true) : array();
    }
    $now = (int) preg_replace('/\D/', '', $price);
    $was = isset($old[$id]) ? (int) $old[$id] : 0;
    if ($now <= 0 || $was <= $now) {
        return '';
    }
    $text = number_format($was, 0, '', ' ') . '₽';
    return ' <del class="' . $class . '"><span class="visually-hidden">Старая цена: </span>' . $text . '</del>'
        . ' <span class="' . $badge . '"><span class="visually-hidden">Скидка </span><span aria-hidden="true">−</span>' . round(($was - $now) / $was * 100) . '%</span>';
}
