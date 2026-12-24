<?php
/**
 * Микроразметка Schema.org, которой нет в meta.json страниц (ТЗ, п. 59-63).
 * Собирается из данных страницы при выдаче, поэтому новый товар, статья или
 * вопрос в FAQ сразу попадают в разметку.
 */

/** Дополнительные блоки JSON-LD для страницы. */
function schema_extra($page, $path)
{
    $blocks = array();
    if ($path === '/') {
        $blocks[] = schema_organization();
    }
    if (isset($page['vars']['p'])) {
        $blocks[] = schema_product($page['vars']['p'], $path, isset($page['vars']['reviews_html']) ? $page['vars']['reviews_html'] : '');
    }
    $html = isset($page['main']) ? $page['main'] : '';
    if ($html !== '' && ($faq = schema_faq($html)) !== null) {
        $blocks[] = $faq;
    }
    if (isset($page['type']) && $page['type'] === 'authors') {
        $blocks[] = schema_author_page($path);
    }
    $out = '';
    foreach ($blocks as $b) {
        $out .= '<script type="application/ld+json">' . json_encode($b, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "</script>\n";
    }
    return $out;
}

/**
 * Готовая разметка из meta.json с поправками: статьи о заболеваниях получают
 * тип MedicalWebPage (п. 62), на главной Organization заменяется полной версией.
 */
function schema_fix_ld($ld, $path)
{
    if (strpos($path, '/lechenie-zabolevanij/') === 0) {
        $ld = str_replace('"@type":"WebPage","@id":"' . SITE_URL . $path . '#webpage"', '"@type":"MedicalWebPage","@id":"' . SITE_URL . $path . '#webpage"', $ld);
    }
    if ($path === '/') {
        $ld = preg_replace('#<script type="application/ld\+json">\{"@context":"https://schema.org","@type":"Organization".*?</script>#s', '', $ld, 1);
    }
    // страница статьи: авторы и проверивший врач, те же, что в блоке автора (п. 62)
    $meta_file = ROOT . '/content/pages' . $path . '/meta.json';
    if ($path !== '/' && is_file($meta_file)) {
        $meta = json_decode(file_get_contents($meta_file), true);
        if (isset($meta['type']) && $meta['type'] === 'article') {
            $ld = preg_replace_callback('#(<script type="application/ld\+json">)(\{"@context":"https://schema.org","@type":"(?:Medical)?WebPage".*?)(</script>)#s', function ($m) use ($meta) {
                $page = json_decode($m[2], true);
                if (!is_array($page)) {
                    return $m[0];
                }
                $page['author'] = array_map(function ($a) {
                    return isset($a['@id']) ? array('@id' => $a['@id']) : $a;
                }, schema_article_authors($meta));
                if (($reviewer = schema_reviewer($meta)) !== null) {
                    $page['reviewedBy'] = $reviewer;
                }
                return $m[1] . json_encode($page, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . $m[3];
            }, $ld, 1);
        }
    }
    return $ld;
}

/** Person по данным из content/authors.json (п. 64). $full: со всеми сведениями, для страницы автора. */
function schema_person($slug, $full = false)
{
    $people = authors_all();
    $a = $people[$slug];
    $url = SITE_URL . '/avtory/' . $slug;
    $person = array('@type' => 'Person', '@id' => $url . '#person', 'name' => author_title($a), 'url' => $url, 'jobTitle' => $a['role']);
    if (!$full) {
        return $person;
    }
    if (!empty($a['full_name'])) {
        $person['alternateName'] = $a['name'];
    }
    if (!empty($a['org'])) {
        $person['worksFor'] = array('@type' => 'Organization', 'name' => $a['org']);
    }
    if (!empty($a['city'])) {
        $person['address'] = array('@type' => 'PostalAddress', 'addressLocality' => $a['city']);
    }
    if (!empty($a['photo']['src'])) {
        $person['image'] = SITE_URL . $a['photo']['src'];
    }
    if (!empty($a['specialty'])) {
        $person['hasOccupation'] = array('@type' => 'Occupation', 'name' => $a['specialty']);
    }
    foreach (isset($a['alumni']) ? $a['alumni'] : array() as $school) {
        $person['alumniOf'][] = array('@type' => 'EducationalOrganization', 'name' => $school);
    }
    $about = array();
    foreach (array('bio' => '', 'experience' => '', 'tenure' => 'Стаж: ') as $key => $prefix) {
        if (!empty($a[$key])) {
            $about[] = $prefix . rtrim($a[$key], '.') . '.';
        }
    }
    if ($about) {
        $person['description'] = implode(' ', $about);
    }
    foreach (isset($a['links']) ? $a['links'] : array() as $l) {
        if (preg_match('#^https?://#', $l['href'])) {
            $person['sameAs'][] = $l['href'];
        }
    }
    return $person;
}

/** Авторы статьи для разметки: люди со страницами, без автора — сам сайт. */
function schema_article_authors($meta)
{
    $list = array();
    foreach (isset($meta['authors']) ? $meta['authors'] : array() as $a) {
        $slug = author_slug($a['name']);
        $list[] = $slug !== null ? schema_person($slug) : array('@type' => 'Person', 'name' => $a['name']);
    }
    if (!$list) {
        $list[] = array('@type' => 'Organization', '@id' => SITE_URL . '/#organization', 'name' => 'Иммунитет', 'url' => SITE_URL . '/');
    }
    return $list;
}

/** Проверивший врач для разметки или null. */
function schema_reviewer($meta)
{
    if (empty($meta['reviewer']['name'])) {
        return null;
    }
    $slug = author_slug($meta['reviewer']['name']);
    return $slug !== null ? schema_person($slug) : array('@type' => 'Person', 'name' => $meta['reviewer']['name']);
}

/**
 * Разметка Article из текста статьи: автор был строкой подписи целиком
 * ("врач Климова В.В."), теперь это Person со ссылкой на страницу автора (п. 62).
 */
function schema_article_fix($main, $page, $path)
{
    return preg_replace_callback('#(<script type="application/ld\+json">)(\{"@context":"https://schema.org","@type":"Article".*?)(</script>)#s', function ($m) use ($page) {
        $article = json_decode($m[2], true);
        if (!is_array($article)) {
            return $m[0];
        }
        $article['headline'] = html_entity_decode((string) $article['headline'], ENT_QUOTES, 'UTF-8');
        // картинка статьи та, что стоит в обложке: старые файлы из разметки убраны с сайта (п. 41)
        if (($image = page_image($page)) !== null) {
            $article['image'] = array($image);
        }
        $authors = schema_article_authors($page);
        $article['author'] = count($authors) === 1 ? $authors[0] : $authors;
        $article['publisher'] = array('@type' => 'Organization', '@id' => SITE_URL . '/#organization', 'name' => 'Иммунитет', 'url' => SITE_URL . '/');
        return $m[1] . json_encode($article, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . $m[3];
    }, $main, 1);
}

/** Страница автора (ProfilePage с Person, п. 64) или список авторов (CollectionPage). */
function schema_author_page($path)
{
    $url = SITE_URL . $path;
    $page = array('@context' => 'https://schema.org', '@id' => $url . '#webpage', 'url' => $url, 'inLanguage' => 'ru-RU', 'isPartOf' => array('@id' => SITE_URL . '/#website'));
    $slug = basename($path);
    $people = authors_all();
    if ($path !== '/avtory' && isset($people[$slug])) {
        $page['@type'] = 'ProfilePage';
        $page['name'] = author_title($people[$slug]);
        $page['mainEntity'] = schema_person($slug, true);
        return $page;
    }
    $page['@type'] = 'CollectionPage';
    $page['name'] = 'Авторы и эксперты';
    $items = array();
    foreach (array_keys($people) as $n => $s) {
        $items[] = array('@type' => 'ListItem', 'position' => $n + 1, 'item' => schema_person($s));
    }
    $page['mainEntity'] = array('@type' => 'ItemList', 'itemListElement' => $items);
    return $page;
}

/** Главная картинка страницы полным адресом: обложка статьи, фото товара или автора. null, если своей нет. */
function page_image($page, $path = '')
{
    $src = '';
    if (isset($page['vars']['p']['gallery']['main']['href'])) {
        $src = $page['vars']['p']['gallery']['main']['href'];
    } elseif ($page['type'] === 'article' && preg_match('#<img[^>]*fetchpriority[^>]*>#', $page['main'], $img) && preg_match('#\ssrc="([^"]+)"#', $img[0], $m)) {
        $src = $m[1];
    } elseif ($page['type'] === 'authors') {
        $people = authors_all();
        $src = isset($people[basename($path)]['photo']['src']) ? $people[basename($path)]['photo']['src'] : '';
    }
    $src = str_replace('{{B}}', '', $src);
    return $src !== '' && is_file(ROOT . rawurldecode($src)) ? SITE_URL . $src : null;
}

/** Мета-теги страницы: в og:image и twitter:image своя картинка вместо логотипа (ТЗ, п. 65). */
function meta_with_image($page, $path)
{
    $image = page_image($page, $path);
    return $image === null ? $page['meta'] : str_replace(SITE_URL . '/image/data/2immunitet-org-logotype.png', e($image), $page['meta']);
}

/** Organization на главной (п. 63). Телефон добавим, когда пришлет клиент. */
function schema_organization()
{
    return array(
        '@context' => 'https://schema.org',
        '@type' => 'Organization',
        '@id' => SITE_URL . '/#organization',
        'name' => 'Иммунитет',
        'legalName' => 'ООО "НПФ "МикроЭПМ"',
        'taxID' => '7804034933',
        'url' => SITE_URL . '/',
        'logo' => array('@type' => 'ImageObject', 'url' => SITE_URL . '/image/data/2immunitet-org-logotype.png'),
        'email' => 'info@immunitet.org',
        'address' => array('@type' => 'PostalAddress', 'postalCode' => '198097', 'addressLocality' => 'Санкт-Петербург', 'streetAddress' => 'пер. Огородный, 23', 'addressCountry' => 'RU'),
        'contactPoint' => array('@type' => 'ContactPoint', 'contactType' => 'customer service', 'email' => 'info@immunitet.org', 'availableLanguage' => 'Russian'),
        'sameAs' => array('https://vk.ru/vitafonvk', 'https://yandex.ru/maps/org/vitafon/1105460459/'),
    );
}

/** Наличие для разметки: то же, что написано у товара в "Обзоре". */
function schema_availability($p)
{
    $text = json_encode($p['details'], JSON_UNESCAPED_UNICODE);
    if (strpos($text, 'Нет в наличии') !== false) {
        return 'OutOfStock';
    }
    if (strpos($text, 'Предзаказ') !== false) {
        return 'PreOrder';
    }
    // наличие у товара не указано: в разметку тоже не пишем
    return strpos($text, 'В наличии') !== false ? 'InStock' : '';
}

/** Начало текста целыми предложениями, не длиннее $max знаков. */
function schema_sentences($text, $max)
{
    if (mb_strlen($text) <= $max) {
        return $text;
    }
    $head = mb_substr($text, 0, $max);
    if (preg_match('/^.{60,}[.!?](?=\s+[«"А-ЯЁA-Z0-9])/us', $head, $m)) {
        return $m[0];
    }
    return rtrim(mb_substr($head, 0, mb_strrpos($head, ' ')), ' ,;:-–—') . '…';
}

/** Product и Offer на странице товара (п. 59). */
function schema_product($p, $path, $reviews_html)
{
    $abs = function ($url) {
        return str_replace('{{B}}', SITE_URL, $url);
    };
    $price = preg_replace('/\D/', '', $p['price']);
    // из полного описания, целыми предложениями: краткий текст обрывается и кончается ссылкой "Описание"
    $desc = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(preg_replace('#</(p|li|h\d|div)>#i', '$0 ', $p['description'])), ENT_QUOTES, 'UTF-8')));
    // у аппаратов текст начинается подсказкой про выбор, к описанию товара она не относится
    $desc = preg_replace('/^О том, как выбрать аппарат[^?]*\?["»”]?\.?\s*/u', '', $desc);
    $desc = schema_sentences($desc, 400);
    $item = array(
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        '@id' => SITE_URL . $path . '#product',
        'name' => $p['name'],
        'image' => array($abs($p['gallery']['main']['href'])),
        'description' => $desc,
        'sku' => (string) $p['id'],
        'brand' => array('@type' => 'Brand', 'name' => 'Витафон'),
        'manufacturer' => array('@type' => 'Organization', 'name' => 'ООО "Витафон"'),
        'url' => SITE_URL . $path,
    );
    if (!empty($p['category']['name'])) {
        $item['category'] = $p['category']['name'];
    }
    if ($price !== '') {
        $item['offers'] = array(
            '@type' => 'Offer',
            'url' => SITE_URL . $path,
            'price' => $price,
            'priceCurrency' => 'RUB',
            'itemCondition' => 'https://schema.org/NewCondition',
            'seller' => array('@id' => SITE_URL . '/#organization'),
        );
        if (schema_availability($p) !== '') {
            $item['offers']['availability'] = 'https://schema.org/' . schema_availability($p);
        }
    }
    // рейтинг и число отзывов — те же, что видит посетитель над ценой
    if (preg_match('#<span>([\d.,]+)</span>#', $p['rating_html'], $r) && preg_match('/(\d+)/', $p['reviews_link'], $n) && (int) $n[1] > 0) {
        $item['aggregateRating'] = array('@type' => 'AggregateRating', 'ratingValue' => str_replace(',', '.', $r[1]), 'reviewCount' => (int) $n[1], 'bestRating' => '5', 'worstRating' => '1');
    }
    preg_match_all('#<span class="imm-product-review__author">(.*?)</span>\s*<time class="imm-product-review__date" datetime="([\d.-]+)">.*?aria-label="Оценка (\d) из 5".*?<div class="imm-product-review__body">(.*?)</div>#s', $reviews_html, $m, PREG_SET_ORDER);
    foreach (array_slice($m, 0, 5) as $rv) {
        // дата в данных бывает и 13.02.2021, и 2021-02-13
        $date = preg_match('/^(\d\d)\.(\d\d)\.(\d{4})$/', $rv[2], $d) ? $d[3] . '-' . $d[2] . '-' . $d[1] : $rv[2];
        $item['review'][] = array(
            '@type' => 'Review',
            'author' => array('@type' => 'Person', 'name' => html_entity_decode(strip_tags($rv[1]), ENT_QUOTES, 'UTF-8')),
            'datePublished' => $date,
            'reviewRating' => array('@type' => 'Rating', 'ratingValue' => $rv[3], 'bestRating' => '5'),
            'reviewBody' => trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($rv[4]), ENT_QUOTES, 'UTF-8'))),
        );
    }
    return $item;
}

/** FAQPage по блоку вопросов в статье (п. 61). null, если вопросов нет. */
function schema_faq($html)
{
    preg_match_all('#<summary class="imm-article-faq__question">(.*?)</summary>(.*?)</details>#s', $html, $m, PREG_SET_ORDER);
    // три старые статьи: вопросы стоят подзаголовками после строки "Часто задаваемые вопросы"
    if (!$m && preg_match('#Часто задаваемые вопросы:?\s*(?:</strong>)?\s*</(?:h2|p)>(.*?)(?=<h2\b|<section\b|$)#su', $html, $block)) {
        preg_match_all('#<h3[^>]*>([^<]*\?)\s*</h3>(.*?)(?=<h3\b|<hr\b|\{\{part|$)#s', $block[1], $m, PREG_SET_ORDER);
    }
    if (!$m) {
        return null;
    }
    $clean = function ($s) {
        return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($s), ENT_QUOTES, 'UTF-8')));
    };
    $items = array();
    foreach ($m as $q) {
        $items[] = array('@type' => 'Question', 'name' => $clean($q[1]), 'acceptedAnswer' => array('@type' => 'Answer', 'text' => $clean($q[2])));
    }
    return array('@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $items);
}
