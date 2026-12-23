<?php
/**
 * Статьи подразделов для меню в шапке (ТЗ, п. 75), один JSON на весь сайт.
 * Меню запрашивает его при первом наведении, браузер хранит ответ 10 минут,
 * поэтому списки не утяжеляют каждую страницу. Статьи берутся из карточек
 * разделов блога: новая статья в разделе сама появляется в меню.
 */
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/blog.php';
require __DIR__ . '/app/menu.php';

const MENU_LIMIT = 8;

/** Маленькая обложка карточки: 300x220, если такая нарезка есть, иначе самая узкая из карточки. */
function menu_thumb($media)
{
    if (!preg_match('#srcset="\{\{B\}\}([^\s"]+)#', (string) $media, $m) && !preg_match('#src="\{\{B\}\}([^"]+)"#', (string) $media, $m)) {
        return '';
    }
    $small = preg_replace('#-\d+x\d+(-cover)?\.(webp|jpg|png)$#', '-300x220-cover.webp', $m[1]);
    foreach (array($small, $m[1]) as $file) {
        if (is_file(ROOT . rawurldecode($file))) {
            return B . $file;
        }
    }
    return '';
}

/** Все статьи подраздела без повторов, сначала новые, как на странице раздела. */
function menu_articles($path, &$time)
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
        $time = max($time, filemtime($file));
        $meta = json_decode(file_get_contents($file), true);
        foreach (isset($meta['cards']) ? $meta['cards'] : array() as $card) {
            $href = blog_card_target(str_replace('{{B}}', '', $card['href']));
            if ($href === null || isset($list[$href])) {
                continue;
            }
            $list[$href] = array(
                'date' => preg_match('#(\d{2})\.(\d{2})\.(\d{4})#', (string) $card['date'], $d) ? (int) ($d[3] . $d[2] . $d[1]) : 0,
                'order' => count($list),
                'item' => array(B . url_public($href), $card['title'], menu_thumb($card['media'])),
            );
        }
    }
    uasort($list, function ($a, $b) {
        return $b['date'] - $a['date'] ?: $a['order'] - $b['order'];
    });
    return array_column($list, 'item');
}

$time = max(filemtime(__FILE__), filemtime(ROOT . '/app/menu.php'));
$out = array();
foreach (menu_topics(null) as $topics) {
    foreach ($topics as $path => $title) {
        $all = menu_articles($path, $time);
        $out[B . url_public($path)] = array('count' => count($all), 'items' => array_slice($all, 0, MENU_LIMIT));
    }
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=600');
header('X-Robots-Tag: noindex');
header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $time) . ' GMT');
if (isset($_SERVER['HTTP_IF_MODIFIED_SINCE']) && strtotime($_SERVER['HTTP_IF_MODIFIED_SINCE']) >= $time) {
    http_response_code(304);
    exit;
}
// сервер не сжимает JSON сам: со сжатием файл в несколько раз легче
ob_start('ob_gzhandler');
echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
