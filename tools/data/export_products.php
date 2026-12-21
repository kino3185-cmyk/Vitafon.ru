<?php
// Выгрузка товаров из базы OpenCart testing.vitafon.ru в JSON (только чтение).
// Запуск на сервере: php export_products.php > products.json  (через ssh, файл на сервере не остаётся)
$cfg = file_get_contents('/var/www/panel_admin/data/www/testing.vitafon.ru/config.php');
preg_match_all("/define\('DB_(\w+)', '([^']*)'\)/", $cfg, $m);
$c = array_combine($m[1], $m[2]);
$db = new mysqli($c['HOSTNAME'], $c['USERNAME'], $c['PASSWORD'], $c['DATABASE'], (int)($c['PORT'] ?? 3306));
$db->set_charset('utf8mb4');
$p = $c['PREFIX'];
function q($sql) { global $db; $r = $db->query($sql); return $r ? $r->fetch_all(MYSQLI_ASSOC) : []; }
function by($rows, $key) { $o = []; foreach ($rows as $r) $o[$r[$key]][] = $r; return $o; }
$L = 1;
$out = [];
$images = by(q("select product_id,image,sort_order from {$p}product_image order by product_id,sort_order"), 'product_id');
$attrs = by(q("select pa.product_id, ad.name, agd.name grp, pa.text, a.sort_order, ag.sort_order gsort from {$p}product_attribute pa join {$p}attribute a using(attribute_id) join {$p}attribute_description ad on ad.attribute_id=a.attribute_id and ad.language_id=$L join {$p}attribute_group ag on ag.attribute_group_id=a.attribute_group_id join {$p}attribute_group_description agd on agd.attribute_group_id=ag.attribute_group_id and agd.language_id=$L where pa.language_id=$L order by pa.product_id, ag.sort_order, a.sort_order"), 'product_id');
$tabs = by(q("select pt.product_id, td.name, t.sort_order, t.position, pt.text from product_tab pt join tab t using(tab_id) join tab_description td on td.tab_id=t.tab_id and td.language_id=$L where pt.language_id=$L and t.status=1 order by pt.product_id, t.sort_order"), 'product_id');
$reviews = by(q("select product_id, author, text, rating, date_added from {$p}review where status=1 order by product_id, date_added desc"), 'product_id');
$cats = by(q("select product_id, category_id from {$p}product_to_category"), 'product_id');
$related = by(q("select product_id, related_id from {$p}product_related"), 'product_id');
$seo = []; foreach (q("select `key`,value,keyword from {$p}seo_url where language_id=$L and store_id=0") as $r) $seo[$r['key'] . '=' . $r['value']] = $r['keyword'];
foreach (q("select p.*, d.name, d.description, d.tag, d.meta_title, d.meta_description, d.meta_keyword, m.name manufacturer, ss.name stock_status from {$p}product p join {$p}product_description d on d.product_id=p.product_id and d.language_id=$L left join {$p}manufacturer m using(manufacturer_id) left join {$p}stock_status ss on ss.stock_status_id=p.stock_status_id and ss.language_id=$L order by p.sort_order, p.product_id") as $r) {
    $id = $r['product_id'];
    $r['seo'] = $seo['product_id=' . $id] ?? null;
    $r['images'] = array_column($images[$id] ?? [], 'image');
    $r['attributes'] = $attrs[$id] ?? [];
    $r['tabs'] = $tabs[$id] ?? [];
    $r['reviews'] = $reviews[$id] ?? [];
    $r['categories'] = array_column($cats[$id] ?? [], 'category_id');
    $r['related'] = array_column($related[$id] ?? [], 'related_id');
    $out['products'][] = $r;
}
foreach (q("select c.category_id, c.parent_id, c.image, c.sort_order, c.status, d.name, d.description, d.meta_title, d.meta_description from {$p}category c join {$p}category_description d on d.category_id=c.category_id and d.language_id=$L order by c.parent_id, c.sort_order") as $r) {
    $r['seo'] = $seo['path=' . $r['category_id']] ?? ($seo['category_id=' . $r['category_id']] ?? null);
    $out['categories'][] = $r;
}
echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
