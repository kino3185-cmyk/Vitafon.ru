<?php
/**
 * Поиск по сайту: подсказки при наборе (?route=common/site_search.suggest) и
 * страница результатов /poisk?search=... Как на testing.vitafon.ru: статьи, товары,
 * разделы. Индекс собирается из content/pages в storage/search-index.json и
 * пересобирается сам, когда меняется что-то в content.
 */

/** Нижний регистр, ё как е, без лишних пробелов. */
function search_norm($text)
{
    $text = mb_strtolower(html_entity_decode(strip_tags((string) $text), ENT_QUOTES, 'UTF-8'), 'UTF-8');
    $text = str_replace(array('ё', "\xc2\xa0"), array('е', ' '), $text);
    return trim(preg_replace('/\s+/u', ' ', $text));
}

/** Основа слова для поиска по разным падежам: "ангины" и "ангина" находят друг друга. */
function search_stem($word)
{
    $len = mb_strlen($word, 'UTF-8');
    if ($len <= 4 || preg_match('/\d/u', $word)) {
        return $word;
    }
    return mb_substr($word, 0, max(4, $len - 2), 'UTF-8');
}

/** "82 978 просмотров", "1 просмотр", "3 просмотра". */
function search_views_label($n)
{
    $n = (int) $n;
    $mod10 = $n % 10;
    $mod100 = $n % 100;
    $word = ($mod10 === 1 && $mod100 !== 11) ? 'просмотр'
        : (($mod10 >= 2 && $mod10 <= 4 && ($mod100 < 12 || $mod100 > 14)) ? 'просмотра' : 'просмотров');
    return number_format($n, 0, '', ' ') . ' ' . $word;
}

/** Индекс: по записи на страницу (адрес, вид, заголовок, анонс, текст для поиска). */
function search_index()
{
    $dir = ROOT . '/storage';
    $file = $dir . '/search-index.json';
    // свежий индекс (моложе 10 минут) не перепроверяем: обход всех файлов content не нужен на каждый символ
    static $memo = null;
    if ($memo !== null) {
        return $memo;
    }
    if (is_file($file) && (time() - filemtime($file) < 600 || filemtime($file) >= content_mtime())) {
        if (time() - filemtime($file) >= 600) {
            @touch($file);
        }
        $index = json_decode(file_get_contents($file), true);
        if (is_array($index)) {
            return $memo = $index;
        }
    }
    $views = json_decode(file_get_contents(ROOT . '/content/article-views.json'), true);
    $kinds = array(
        'article' => 'Статья',
        'blog-category' => 'Раздел статей',
        'store-category' => 'Раздел каталога',
        'information' => 'Страница',
        'quiz' => 'Подбор аппарата',
    );
    $root = ROOT . '/content/pages';
    $index = array();
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $meta_file) {
        if ($meta_file->getFilename() !== 'meta.json') {
            continue;
        }
        $path = str_replace('\\', '/', substr($meta_file->getPath(), strlen($root)));
        if ($path === '/404' || $path === '/index' || $path === '/karta-sajta' || hidden_target($path) !== null) {
            continue;
        }
        $meta = json_decode(file_get_contents($meta_file->getPathname()), true);
        if (isset($meta['product'])) {
            $p = json_decode(file_get_contents(ROOT . '/content/products/' . (int) $meta['product'] . '.json'), true);
            $title = $p['name'];
            $body = (isset($p['intro']) ? $p['intro'] : '') . ' ' . (isset($p['description']) ? $p['description'] : '');
            $index[] = array(
                'path' => $path,
                'group' => 'products',
                'type' => 'Товар',
                'title' => $title,
                'description' => product_card_text($path, $body, 230, false),
                'meta' => isset($p['price']) ? $p['price'] : '',
                'views' => 0,
                'title_n' => search_norm($title),
                'desc_n' => search_norm(product_card_text($path, $body)),
                'text_n' => mb_substr(search_norm($body), 0, 20000, 'UTF-8'),
            );
            continue;
        }
        $type = isset($meta['type']) ? $meta['type'] : 'information';
        $main = is_file($meta_file->getPath() . '/main.html') ? file_get_contents($meta_file->getPath() . '/main.html') : '';
        $title = page_h1($path);
        if ($title === '') {
            $title = trim(preg_replace('/\s+[—-]\s+Иммунитет\.орг$/u', '', html_entity_decode($meta['title'], ENT_QUOTES, 'UTF-8')));
        }
        $title = html_entity_decode($title, ENT_QUOTES, 'UTF-8');
        // текст страницы без скриптов, стилей, навигации и форм
        $body = preg_replace('#<(script|style|nav|form|svg)\b.*?</\1>#si', ' ', $main);
        $source = page_teaser_source($path);
        $view = isset($views[$path]) ? (int) $views[$path] : 0;
        $index[] = array(
            'path' => $path,
            'group' => $type === 'article' ? 'articles' : 'other',
            'type' => isset($kinds[$type]) ? $kinds[$type] : 'Страница',
            'title' => $title,
            'description' => $type === 'article' && $source !== null ? (string) teaser_text($source, 230) : '',
            'meta' => $view > 0 ? search_views_label($view) : '',
            'views' => $view,
            'title_n' => search_norm($title),
            'desc_n' => search_norm($source),
            'text_n' => mb_substr(search_norm($body), 0, 20000, 'UTF-8'),
        );
    }
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }
    @file_put_contents($file, json_encode($index, JSON_UNESCAPED_UNICODE), LOCK_EX);
    return $memo = $index;
}

/** Опечатка: такого слова на сайте нет, берём самое близкое из заголовков и анонсов. */
function search_fix_typo($word)
{
    $len = mb_strlen($word, 'UTF-8');
    if ($len < 4 || preg_match('/\d/u', $word)) {
        return $word;
    }
    $names = '';
    foreach (search_index() as $item) {
        if (strpos($item['title_n'], $word) !== false || strpos($item['desc_n'], $word) !== false || strpos($item['text_n'], $word) !== false) {
            return $word;
        }
        $names .= ' ' . $item['title_n'] . ' ' . $item['desc_n'];
    }
    // levenshtein() считает байты, поэтому сравниваем в однобайтовой кодировке
    $one = function ($s) {
        return mb_convert_encoding($s, 'Windows-1251', 'UTF-8');
    };
    $best = $word;
    $min = $len > 6 ? 3 : 2;
    $needle = $one($word);
    foreach (array_unique(preg_split('/[^\p{L}]+/u', $names)) as $candidate) {
        if (mb_strlen($candidate, 'UTF-8') < 4) {
            continue;
        }
        $candidate = mb_substr($candidate, 0, $len, 'UTF-8');
        $distance = levenshtein($needle, $one($candidate));
        if ($distance < $min) {
            $min = $distance;
            $best = $candidate;
        }
    }
    return $best;
}

/**
 * Поиск: каждое слово запроса должно найтись в заголовке, анонсе или тексте.
 * Выше те, где совпал заголовок, потом анонс, потом популярные статьи.
 */
function search_run($query)
{
    // "витафон 5", "Витафон5" и "витафон-5" это одна модель
    $query = preg_replace('/(витафон)[\s-]*(ик|т|\d)(?![\p{L}\d])/u', '$1-$2', search_norm($query));
    $words = array();
    foreach (preg_split('/[^\p{L}\p{N}-]+/u', search_norm($query)) as $word) {
        $word = trim($word, '-');
        if (mb_strlen($word, 'UTF-8') >= 2) {
            $words[] = search_stem($word);
        }
    }
    if (!$words) {
        return array();
    }
    $words = array_map('search_fix_typo', $words);
    $phrase = search_norm($query);
    $found = array();
    foreach (search_index() as $item) {
        $score = 0;
        foreach ($words as $word) {
            $in_title = strpos($item['title_n'], $word) !== false;
            $in_desc = strpos($item['desc_n'], $word) !== false;
            $hits = $in_title || $in_desc ? 0 : (strpos($item['text_n'], $word) !== false ? 1 : 0);
            if ($hits) {
                $hits = substr_count($item['text_n'], $word);
            }
            if (!$in_title && !$in_desc && !$hits) {
                continue 2;
            }
            $score += ($in_title ? 100 : 0) + ($in_desc ? 30 : 0) + min($hits, 20);
        }
        if (strpos($item['title_n'], $phrase) !== false) {
            $score += 200 + ($item['title_n'] === $phrase ? 300 : 0) + (strpos($item['title_n'], $phrase) === 0 ? 100 + 3 * max(0, 80 - mb_strlen($item['title_n'], 'UTF-8')) : 0);
        }
        $item['score'] = $score;
        $found[] = $item;
    }
    usort($found, function ($a, $b) {
        if ($a['score'] !== $b['score']) {
            return $b['score'] - $a['score'];
        }
        return $b['views'] - $a['views'];
    });
    $groups = array(
        'articles' => array('label' => 'Статьи', 'items' => array()),
        'products' => array('label' => 'Товары', 'items' => array()),
        'other' => array('label' => 'Разделы и страницы', 'items' => array()),
    );
    foreach ($found as $item) {
        $groups[$item['group']]['items'][] = $item;
    }
    return $groups;
}

/** Самые читаемые статьи: их видно под полем поиска, пока ничего не введено (ТЗ, п. 74). */
function search_popular()
{
    $articles = array_filter(search_index(), function ($item) {
        return $item['group'] === 'articles';
    });
    usort($articles, function ($a, $b) {
        return $b['views'] - $a['views'];
    });
    return array('articles' => array('label' => 'Популярные статьи', 'items' => array_slice($articles, 0, 6)));
}

/** Подсказки под полем поиска: JSON в том формате, что ждёт скрипт шапки. */
function search_suggest()
{
    $query = isset($_GET['search']) ? trim((string) $_GET['search']) : '';
    $groups = mb_strlen($query, 'UTF-8') >= 2 ? search_run($query) : search_popular();
    $limits = array('articles' => 6, 'products' => 3, 'other' => 3);
    $out = array();
    $total = 0;
    foreach ($groups as $key => $group) {
        $total += count($group['items']);
        $items = array();
        foreach (array_slice($group['items'], 0, $limits[$key]) as $item) {
            $items[] = array(
                'type' => $item['type'],
                'title' => $item['title'],
                'description' => $item['description'],
                'meta' => $item['meta'],
                'href' => B . $item['path'],
            );
        }
        $out[] = array('key' => $key, 'label' => $group['label'], 'items' => $items);
    }
    header('Content-Type: application/json; charset=utf-8');
    header('X-Robots-Tag: noindex');
    echo json_encode(array(
        'query' => $query,
        'total' => $total,
        'groups' => $out,
        'all_url' => mb_strlen($query, 'UTF-8') >= 2 ? B . '/poisk?search=' . rawurlencode($query) : B . '/stati',
        'all_label' => mb_strlen($query, 'UTF-8') >= 2 ? 'Все результаты' : 'Все статьи',
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

/** Страница результатов /poisk. */
function search_page()
{
    $query = isset($_GET['search']) ? trim(mb_substr((string) $_GET['search'], 0, 100, 'UTF-8')) : '';
    $groups = $query !== '' ? search_run($query) : array();
    $total = 0;
    foreach ($groups as $group) {
        $total += count($group['items']);
    }
    ob_start();
    render('search/page', array('query' => $query, 'groups' => $groups, 'total' => $total));
    $main = ob_get_clean();
    $title = $query !== '' ? 'Поиск: ' . $query : 'Поиск по сайту';
    $page = array(
        'type' => 'information',
        'title' => e($title) . ' — Иммунитет.орг',
        'body_class' => '',
        'meta' => '<meta content="noindex,follow" name="robots"/>',
        'ld' => '',
        'main' => $main,
        'mtime' => time(),
    );
    header('X-Robots-Tag: noindex, follow');
    render('layout', array('page' => $page, 'path' => '/poisk'));
}
