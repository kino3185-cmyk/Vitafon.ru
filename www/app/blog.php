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
        $href = str_replace('{{B}}', '', $card['href']);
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
    $page['main'] = $main;
    return $page;
}

/** Цепочка "Главная → Статьи → Раздел → Подраздел" по навигации раздела. */
function blog_breadcrumbs($main, $path, $title)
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

    $html = '<nav aria-label="Хлебные крошки" class="imm-breadcrumbs"><ol itemscope itemtype="https://schema.org/BreadcrumbList">';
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
