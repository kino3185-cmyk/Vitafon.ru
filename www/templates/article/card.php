<?php /** Карточка статьи в списках разделов. $card — данные карточки. */ ?>
<a class="imm-catalog__card"<?= $card['section_id'] !== '' ? ' data-section-id="' . e($card['section_id']) . '"' : '' ?><?= isset($card['views']) ? ' data-views="' . (int) $card['views'] . '"' : '' ?> href="<?= e($card['href']) ?>">
<span class="imm-catalog__card-top">
<?php if ($card['date'] !== null): ?><time class="imm-catalog__card-date" datetime="<?= e($card['datetime']) ?>"><?= e($card['date']) ?></time>
<?php endif; ?><?php if ($card['tag'] !== null): ?><span class="imm-catalog__card-tag"><?= e($card['tag']) ?></span><?php endif; ?> </span>
<?php if ($card['media'] !== null): ?><span class="imm-catalog__card-media"><?= $card['media'] ?></span>
<?php endif; ?><span class="imm-catalog__card-body">
<span class="imm-catalog__card-title"><?= e($card['title']) ?></span>
<?php if ($card['excerpt'] !== null): ?><span class="imm-catalog__card-excerpt"><?= e($card['excerpt']) ?></span><?php endif; ?> </span>
</a>
