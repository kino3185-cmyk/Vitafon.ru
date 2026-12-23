<?php
/**
 * Подразделы двух разделов блога в меню шапки (ТЗ, п. 75).
 * Список один на шапку (templates/partials/header.php) и на menu-articles.php,
 * который отдает статьи этих подразделов из карточек разделов сайта.
 */
function menu_topics($root)
{
    $topics = array(
        '/nauchnaya_osnova' => array(
            '/estestvennye-metody-ozdorovleniya' => 'Естественные методы оздоровления',
            '/vibroakusticheskiy-metod' => 'Виброакустический метод',
            '/ob_immunitete' => 'Об иммунитете',
            '/o_zakalivanii' => 'О закаливании',
            '/ob-ochischenii-organizma' => 'Об очищении организма',
        ),
        '/lechenie-zabolevanij' => array(
            '/oporno-dvigatelnyy-apparat' => 'Опорно-двигательный аппарат',
            '/serdce-i-sosudy' => 'Сердце и сосуды',
            '/lor-organy' => 'ЛОР-органы',
            '/pishchevaritelnaya-sistema' => 'Пищеварительная система',
            '/muzhskoe-zdorove' => 'Мужское здоровье',
            '/zhenskoe-zdorove' => 'Женское здоровье',
            '/travmy-i-vosstanovlenie' => 'Травмы и восстановление',
            '/zuby-i-desny' => 'Зубы и десны',
            '/nervnaya-sistema' => 'Нервная система',
            '/diabet' => 'Сахарный диабет',
            '/gepatit' => 'Гепатит',
        ),
    );
    return $root === null ? $topics : $topics[$root];
}

/** Колонка "Разделы" в меню шапки. Статьи к каждому подразделу добавляет header-menu.js. */
function menu_topics_html($root)
{
    $html = '';
    foreach (menu_topics($root) as $path => $title) {
        $html .= '<li class="imm-menu__item"><a class="imm-menu__topic" href="' . B . e($path) . '">' . e($title) . "</a></li>\n";
    }
    return $html;
}
