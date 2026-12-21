<?php /** Карточка статьи в блоке "Читайте также". $card — данные карточки. */ ?>
<a class="imm-outline-card" href="<?= e($card['href']) ?>">
<?php if ($card['image']): ?><span class="imm-outline-card__media">
<img alt="<?= e($card['image']['alt']) ?>" height="<?= e($card['image']['height']) ?>" loading="lazy" src="<?= e($card['image']['src']) ?>" width="<?= e($card['image']['width']) ?>"/>
</span>
<?php endif; ?><span class="imm-outline-card__body">
<span class="imm-outline-card__title"><?= e($card['title']) ?></span>
<?php if ($card['text'] !== null): ?><span class="imm-outline-card__text"><?= e($card['text']) ?></span><?php endif; ?>
</span>
</a>
