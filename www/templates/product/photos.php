<?php
/**
 * Фото товаров в хорошем разрешении (ТЗ, п. 25). Файлы делает tools/images/product_photos.py.
 * Подключается из product/page.php и product/card.php.
 */

// width и height в разметке: место под фото занято до загрузки, страница не прыгает
function img_size_attrs($img)
{
    if (empty($img['width']) || empty($img['height'])) {
        return '';
    }
    return ' height="' . (int) $img['height'] . '" width="' . (int) $img['width'] . '"';
}

// Картинка карточки товара: старый файл 250x250 -> новые 250 и 500 из фото 800 px.
// 500 берет только экран, где карточке мало 250 (телефон, ретина), остальным 250.
function product_card_img($image)
{
    static $map = null;
    if ($map === null) {
        $file = ROOT . '/content/product-photos.json';
        $map = is_file($file) ? json_decode(file_get_contents($file), true) : array();
    }
    $key = preg_replace('#^(\{\{B\}\}|' . preg_quote(B, '#') . ')?/#', '', $image);
    if (!isset($map[$key])) {
        return ' src="' . e(with_base($image)) . '"';
    }
    list($small, $big) = $map[$key];
    return ' height="250" sizes="(max-width: 767px) 60vw, 150px" src="' . e(with_base('{{B}}/' . $small)) . '"'
        . ' srcset="' . e(with_base('{{B}}/' . $small)) . ' 250w, ' . e(with_base('{{B}}/' . $big)) . ' 500w" width="250"';
}
