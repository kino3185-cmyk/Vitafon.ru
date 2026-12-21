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
    return $ld;
}

/** Organization на главной (п. 63). Телефон и соцсети добавим, когда пришлет клиент. */
function schema_organization()
{
    return array(
        '@context' => 'https://schema.org',
        '@type' => 'Organization',
        '@id' => SITE_URL . '/#organization',
        'name' => 'Иммунитет',
        'url' => SITE_URL . '/',
        'logo' => array('@type' => 'ImageObject', 'url' => SITE_URL . '/image/data/2immunitet-org-logotype.png'),
        'email' => 'info@immunitet.org',
        'address' => array('@type' => 'PostalAddress', 'postalCode' => '198097', 'addressLocality' => 'Санкт-Петербург', 'addressCountry' => 'RU'),
        'contactPoint' => array('@type' => 'ContactPoint', 'contactType' => 'customer service', 'email' => 'info@immunitet.org', 'availableLanguage' => 'Russian'),
    );
}

/** Product и Offer на странице товара (п. 59). */
function schema_product($p, $path, $reviews_html)
{
    $abs = function ($url) {
        return str_replace('{{B}}', SITE_URL, $url);
    };
    $price = preg_replace('/\D/', '', $p['price']);
    $desc = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($p['intro']), ENT_QUOTES, 'UTF-8')));
    if (mb_strlen($desc) > 300) {
        $desc = rtrim(mb_substr($desc, 0, mb_strrpos(mb_substr($desc, 0, 300), ' '))) . '…';
    }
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
            'availability' => 'https://schema.org/InStock',
            'itemCondition' => 'https://schema.org/NewCondition',
            'seller' => array('@id' => SITE_URL . '/#organization'),
        );
    }
    // рейтинг и число отзывов — те же, что видит посетитель над ценой
    if (preg_match('#<span>([\d.,]+)</span>#', $p['rating_html'], $r) && preg_match('/(\d+)/', $p['reviews_link'], $n) && (int) $n[1] > 0) {
        $item['aggregateRating'] = array('@type' => 'AggregateRating', 'ratingValue' => str_replace(',', '.', $r[1]), 'reviewCount' => (int) $n[1], 'bestRating' => '5', 'worstRating' => '1');
    }
    preg_match_all('#<span class="imm-product-review__author">(.*?)</span>\s*<time class="imm-product-review__date" datetime="(\d\d)\.(\d\d)\.(\d{4})">.*?aria-label="Оценка (\d) из 5".*?<div class="imm-product-review__body">(.*?)</div>#s', $reviews_html, $m, PREG_SET_ORDER);
    foreach (array_slice($m, 0, 5) as $rv) {
        $item['review'][] = array(
            '@type' => 'Review',
            'author' => array('@type' => 'Person', 'name' => html_entity_decode(strip_tags($rv[1]), ENT_QUOTES, 'UTF-8')),
            'datePublished' => $rv[4] . '-' . $rv[3] . '-' . $rv[2],
            'reviewRating' => array('@type' => 'Rating', 'ratingValue' => $rv[5], 'bestRating' => '5'),
            'reviewBody' => trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($rv[6]), ENT_QUOTES, 'UTF-8'))),
        );
    }
    return $item;
}

/** FAQPage по блоку вопросов в статье (п. 61). null, если вопросов нет. */
function schema_faq($html)
{
    preg_match_all('#<summary class="imm-article-faq__question">(.*?)</summary>(.*?)</details>#s', $html, $m, PREG_SET_ORDER);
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
