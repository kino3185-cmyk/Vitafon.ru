<?php /** Страница корзины. $items — позиции из app/shop.php. */ ?>
<main id="checkout-cart" class="container imm-commerce imm-commerce--cart"><div id="content"><div id="shopping-cart">
<?php render('commerce/cart-inner', array('items' => $items)); ?>
</div></div></main>
