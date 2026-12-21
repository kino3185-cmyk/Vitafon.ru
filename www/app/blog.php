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
        return '';
    }
    $cat = $index[$path];
    $main = file_get_contents(ROOT . '/content/pages' . $cat . '/main.html');
    $cat_title = preg_match('#<div class="container imm-catalog__hero-inner">\s*<h1>(.*?)</h1>#s', $main, $m) ? $m[1] : '';
    $chain = blog_chain($main, $cat, $cat_title);
    $chain[] = array($path, e($title));
    return breadcrumbs_html($chain, 'imm-breadcrumbs--article');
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

    $cats = array();
    $products = array();
    $pages = array();
    foreach (glob(ROOT . '/content/pages/{*,*/*,*/*/*}/meta.json', GLOB_BRACE) as $file) {
        $path = str_replace('\\', '/', substr(dirname($file), strlen(ROOT . '/content/pages')));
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
