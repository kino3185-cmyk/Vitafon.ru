<script src="<?= B ?>/catalog/view/javascript/jquery/jquery-3.7.1.min.js" type="text/javascript"></script>
<link href="<?= B ?>/catalog/view/stylesheet/bootstrap.css" rel="stylesheet" type="text/css"/>
<link href="<?= B ?>/catalog/view/stylesheet/fonts/fontawesome/css/all.min.css" rel="stylesheet" type="text/css"/>
<link href="<?= B ?>/catalog/view/stylesheet/fonts/imm-fonts.css" rel="stylesheet"/>
<link href="<?= B ?>/catalog/view/stylesheet/stylesheet.css" rel="stylesheet" type="text/css"/>
<link href="<?= B ?>/catalog/view/theme/moneymaker/stylesheet/moneymaker.css" rel="stylesheet"/>
<link href="<?= B ?>/catalog/view/theme/moneymaker/stylesheet/modern.css" rel="stylesheet"/>
<link href="<?= B ?>/catalog/view/stylesheet/immunitet-oc4.css" rel="stylesheet"/>
<link href="<?= B ?>/catalog/view/stylesheet/imm-lang-switch.css" rel="stylesheet"/>
<link href="<?= B ?>/catalog/view/stylesheet/site-search.css" rel="stylesheet"/>
<link href="<?= B ?>/catalog/view/stylesheet/newsletter.css" rel="stylesheet"/>
<script src="<?= B ?>/catalog/view/javascript/common.js" type="text/javascript"></script>
<link href="<?= B ?>/favicon.ico" rel="icon" sizes="32x32"/>
<link href="<?= B ?>/image/catalog/immunitet-favicon-32.png" rel="icon" sizes="32x32" type="image/png"/>
<link href="<?= B ?>/image/catalog/immunitet-favicon-180.png" rel="icon" sizes="180x180" type="image/png"/>
<link href="<?= B ?>/image/catalog/immunitet-favicon-180.png" rel="apple-touch-icon" sizes="180x180"/>
<link href="<?= B ?>/image/catalog/immunitet-favicon.svg" rel="icon" type="image/svg+xml"/>
<link href="<?= B ?>/catalog/view/stylesheet/store-editorial.css" media="screen" rel="stylesheet" type="text/css"/><link href="<?= B ?>/catalog/view/stylesheet/catalog-articles.css" media="screen" rel="stylesheet" type="text/css"/><link href="<?= B ?>/catalog/view/stylesheet/imm-commerce.css" media="screen" rel="stylesheet" type="text/css"/> <link href="<?= B ?>/catalog/view/stylesheet/dark-theme.css" rel="stylesheet"/><link href="<?= B ?>/catalog/view/stylesheet/store-catalog.css" media="screen" rel="stylesheet"/>
<script defer src="<?= B ?>/catalog/view/javascript/store-local.js"></script><script defer src="<?= B ?>/catalog/view/javascript/store-filters.js"></script><script src="<?= B ?>/catalog/view/javascript/imm-commerce.js" type="text/javascript"></script>
<?php
// фильтр по заболеванию в каталоге аппаратов (ТЗ, п. 78): связь из описаний товаров,
// файл собирает tools/data/build_apparaty_filter.py
if (basename((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)) === 'apparaty-vitafon') {
    $filter = json_decode((string) file_get_contents(ROOT . '/content/apparaty-filter.json'), true);
    if ($filter) {
        echo '<script id="imm-store-filter-data" type="application/json">'
            . json_encode(array('groups' => $filter['groups'], 'features' => $filter['features']), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG)
            . "</script>\n";
    }
}
// фильтр дополнений по аппарату (правка клиента от 24.12)
if (basename((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)) === 'dopolnenia-vitafon') {
    $filter = json_decode((string) file_get_contents(ROOT . '/content/dopolneniya-filter.json'), true);
    if ($filter) {
        echo '<script id="imm-store-filter-data" type="application/json">'
            . json_encode(array('groups' => array(), 'features' => new stdClass(), 'devices' => $filter['devices']), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG)
            . "</script>\n";
    }
}
?>
