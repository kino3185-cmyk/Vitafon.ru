<?php
/**
 * Страница результатов поиска /poisk (разметка как на testing.vitafon.ru, стили site-search.css).
 * $query — запрос, $groups — группы результатов из search_run(), $total — сколько найдено.
 */
?>
<main class="content-container">
<div class="imm-search-page" id="common-site-search">
<header class="imm-search-page__header">
<div class="imm-search-page__inner">
<p class="imm-search-page__kicker">Поиск по сайту</p>
<h1><?= $query !== '' ? 'Результаты для «' . e($query) . '»' : 'Что найти?' ?></h1>
<form action="<?= B ?>/poisk" class="imm-search-page__form" method="get" role="search">
<label class="visually-hidden" for="imm-page-search">Поиск по сайту</label>
<input<?= $query === '' ? ' autofocus' : '' ?> id="imm-page-search" name="search" placeholder="Статьи, темы, товары…" type="search" value="<?= e($query) ?>"/>
<button class="imm-search-page__submit" type="submit">Искать</button>
</form>
<?php if ($query !== '' && $total > 0): ?>
<p class="imm-search-page__count">Найдено: <?= (int) $total ?></p>
<?php endif; ?>
</div>
</header>
<div class="imm-search-page__inner imm-search-page__results">
<?php if ($query !== '' && $total === 0): ?>
<div class="imm-search-empty">
<h2>Ничего не нашлось</h2>
<p>Проверьте написание или попробуйте другое слово: название болезни, симптом или модель аппарата.</p>
</div>
<?php elseif ($query === ''): ?>
<div class="imm-search-empty">
<h2>Введите запрос</h2>
<p>Например, название болезни, симптом или модель аппарата Витафон.</p>
</div>
<?php endif; ?>
<?php foreach ($groups as $key => $group): if (!$group['items']) continue; ?>
<section class="imm-result-group">
<div class="imm-result-group__head"><h2><?= e($group['label']) ?></h2><span><?= count($group['items']) ?></span></div>
<div class="imm-result-list<?= $key === 'articles' ? '' : ' imm-result-list--compact' ?>">
<?php foreach ($group['items'] as $item): ?>
<article class="imm-result-card">
<p class="imm-result-card__type"><?= e($item['type']) ?></p>
<h3><a href="<?= B . e($item['path']) ?>"><?= e($item['title']) ?></a></h3>
<?php if ($item['description'] !== ''): ?><p class="imm-result-card__description"><?= e($item['description']) ?></p><?php endif; ?>
<?php if ($item['meta'] !== ''): ?><p class="imm-result-card__meta"><?= e($item['meta']) ?></p><?php endif; ?>
</article>
<?php endforeach; ?>
</div>
</section>
<?php endforeach; ?>
</div>
</div>
</main>
