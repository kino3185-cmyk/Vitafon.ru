<?php
/**
 * Корзина, оформление заказа и оплата через Ozon Pay (ТЗ, п. 29-31).
 *
 * Корзина и контакты покупателя живут в сессии PHP, заказы — файлами JSON
 * в storage/orders (папка закрыта от браузера). Базы данных нет.
 * Ключи Ozon и почта для заказов — в config/secrets.php, файл не в git.
 *
 * Адреса те же, что у прежнего движка (?route=checkout/...), поэтому
 * скрипт imm-commerce.js работает без переделки.
 */

const SHOP_ROUTES = array(
    'common/cart.count', 'checkout/cart', 'checkout/cart.add', 'checkout/cart.edit',
    'checkout/cart.remove', 'checkout/cart.list', 'checkout/cart.selection',
    'checkout/checkout', 'checkout/imm_contact.save', 'checkout/confirm.confirm',
    'checkout/pay', 'checkout/success', 'checkout/fail', 'checkout/ozon_callback', 'common/lead',
    'common/newsletter.subscribe', 'cms/comment.add', 'product/review.write',
);

/** Обрабатывает запрос магазина. Возвращает false, если route не наш. */
function shop_dispatch($route)
{
    if (!in_array($route, SHOP_ROUTES, true)) {
        return false;
    }
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex, nofollow');
    $post = $_SERVER['REQUEST_METHOD'] === 'POST';
    switch ($route) {
        case 'common/cart.count':
            shop_json(array('count' => shop_cart_count()));
            break;
        case 'common/lead':
            $post ? shop_lead() : shop_json(array('error' => 'method'), 405);
            break;
        case 'common/newsletter.subscribe':
            $post ? shop_subscribe() : shop_json(array('error' => 'method'), 405);
            break;
        case 'cms/comment.add':
        case 'product/review.write':
            $post ? shop_feedback($route) : shop_json(array('error' => 'method'), 405);
            break;
        case 'checkout/ozon_callback':
            shop_ozon_callback();
            break;
        case 'checkout/cart':
            shop_page('Корзина', 'commerce/cart', array());
            break;
        case 'checkout/cart.list':
            shop_session();
            render('commerce/cart-inner', array('items' => shop_cart_items()));
            break;
        case 'checkout/cart.selection':
            shop_session();
            $p = shop_product(isset($_POST['product_id']) ? $_POST['product_id'] : 0);
            $key = $p ? shop_find_item($p['id'], shop_selected_options($p)) : 0;
            shop_json(array('product_id' => $p ? $p['id'] : 0, 'cart' => shop_cart_state($key)));
            break;
        case 'checkout/cart.add':
            $post ? shop_cart_add() : shop_json(array('error' => 'method'), 405);
            break;
        case 'checkout/cart.edit':
            shop_session();
            $key = isset($_POST['key']) ? (int) $_POST['key'] : 0;
            $qty = isset($_POST['quantity']) ? (int) $_POST['quantity'] : 0;
            if (!$post || !isset($_SESSION['cart'][$key])) {
                shop_json(array('error' => 'Товар не найден в корзине.'));
                break;
            }
            if ($qty <= 0) {
                unset($_SESSION['cart'][$key]);
            } else {
                $_SESSION['cart'][$key]['quantity'] = min(999, $qty);
            }
            shop_cart_flag();
            shop_json(array('success' => true, 'cart' => shop_cart_state($key)));
            break;
        case 'checkout/cart.remove':
            shop_session();
            unset($_SESSION['cart'][isset($_GET['key']) ? (int) $_GET['key'] : 0]);
            shop_cart_flag();
            shop_json(array('success' => true));
            break;
        case 'checkout/checkout':
            shop_session();
            if (!shop_cart_items()) {
                redirect(B . '/?route=checkout/cart', 302);
                break;
            }
            shop_page('Оформление заказа', 'commerce/checkout', array('contact' => shop_contact(), 'token' => shop_token()));
            break;
        case 'checkout/imm_contact.save':
            $post ? shop_contact_save() : shop_json(array('error' => 'method'), 405);
            break;
        case 'checkout/confirm.confirm':
            shop_session();
            render('commerce/summary', array('items' => shop_cart_items(), 'ready' => shop_contact_ready(), 'token' => shop_token()));
            break;
        case 'checkout/pay':
            $post ? shop_pay() : redirect(B . '/?route=checkout/checkout', 302);
            break;
        case 'checkout/success':
        case 'checkout/fail':
            shop_result_page($route === 'checkout/success');
            break;
    }
    return true;
}

/* ---------- Сессия, товары, корзина ---------- */

function shop_config($key)
{
    static $config = null;
    if ($config === null) {
        $file = ROOT . '/config/secrets.php';
        $config = is_file($file) ? require $file : array();
    }
    return isset($config[$key]) ? $config[$key] : null;
}

function shop_session()
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_name('immsid');
    session_set_cookie_params(0, B === '' ? '/' : B . '/', '', shop_https(), true);
    session_start();
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = array();
        $_SESSION['cart_seq'] = 0;
    }
}

function shop_https()
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
}

/** Метка для скрипта: в корзине что-то есть, стоит показать счётчик в шапке. */
function shop_cart_flag()
{
    $path = B === '' ? '/' : B . '/';
    if ($_SESSION['cart']) {
        setcookie('imm_cart', '1', 0, $path);
    } elseif (isset($_COOKIE['imm_cart'])) {
        setcookie('imm_cart', '', time() - 3600, $path);
    }
}

function shop_cart_count()
{
    if (!isset($_COOKIE['immsid'])) {
        return 0;
    }
    shop_session();
    $count = 0;
    foreach ($_SESSION['cart'] as $item) {
        $count += $item['quantity'];
    }
    return $count;
}

/** Товар из content/products с ценой числом и адресом страницы. */
function shop_product($id)
{
    $id = (int) $id;
    $file = ROOT . '/content/products/' . $id . '.json';
    // снятый с сайта товар заказать нельзя, из уже собранной корзины он уходит сам
    if ($id <= 0 || !is_file($file) || hidden_target(shop_product_url($id, false)) !== null) {
        return null;
    }
    $p = json_decode(file_get_contents($file), true);
    $p['price_value'] = (int) preg_replace('/\D/', '', $p['price']);
    if ($p['price_value'] <= 0) {
        return null;
    }
    $p['url'] = with_base(shop_product_url($id));
    $p['image'] = with_base(isset($p['modal_image']) ? $p['modal_image'] : '');
    return $p;
}

/** Адрес страницы товара: из списка товаров каталога (content/product-urls.json). Снятый товар ведет на замену. */
function shop_product_url($id, $follow = true)
{
    static $urls = null;
    if ($urls === null) {
        $file = ROOT . '/content/product-urls.json';
        $urls = is_file($file) ? json_decode(file_get_contents($file), true) : array();
    }
    $path = isset($urls[$id]) ? $urls[$id] : '/tovary_zdorovia';
    if ($follow && ($target = hidden_target($path)) !== null) {
        $path = $target;
    }
    return '{{B}}' . $path;
}

/** Варианты товара (размер, цвет) из разметки options_html. */
function shop_options($p)
{
    $options = array();
    if (preg_match_all('#<div class="imm-product__option( required)?">.*?<label[^>]*>(.*?)</label>\s*<select[^>]*name="option\[(\d+)\]"[^>]*>(.*?)</select>#s', $p['options_html'], $m, PREG_SET_ORDER)) {
        foreach ($m as $o) {
            preg_match_all('#<option value="(\d+)"[^>]*>(.*?)</option>#s', $o[4], $vals);
            $options[(int) $o[3]] = array(
                'name' => trim(strip_tags($o[2])),
                'required' => $o[1] !== '',
                'values' => array_combine(array_map('intval', $vals[1]), array_map('trim', $vals[2])),
            );
        }
    }
    return $options;
}

/** Выбранные покупателем варианты из запроса: только существующие у товара. */
function shop_selected_options($p)
{
    $chosen = array();
    $sent = isset($_POST['option']) && is_array($_POST['option']) ? $_POST['option'] : array();
    foreach (shop_options($p) as $id => $o) {
        $value = isset($sent[$id]) ? (int) $sent[$id] : 0;
        if ($value && isset($o['values'][$value])) {
            $chosen[$id] = $value;
        }
    }
    ksort($chosen);
    return $chosen;
}

function shop_find_item($product_id, $options)
{
    foreach ($_SESSION['cart'] as $key => $item) {
        if ($item['product_id'] === $product_id && $item['option'] == $options) {
            return $key;
        }
    }
    return 0;
}

function shop_cart_state($key)
{
    return isset($_SESSION['cart'][$key])
        ? array('key' => $key, 'quantity' => $_SESSION['cart'][$key]['quantity'])
        : null;
}

function shop_cart_add()
{
    shop_session();
    $p = shop_product(isset($_POST['product_id']) ? $_POST['product_id'] : 0);
    if (!$p) {
        shop_json(array('error' => 'Товар недоступен для заказа.'));
        return;
    }
    if (schema_availability($p) === 'OutOfStock') {
        shop_json(array('error' => 'Этого товара сейчас нет в наличии.'));
        return;
    }
    $chosen = shop_selected_options($p);
    $errors = array();
    foreach (shop_options($p) as $id => $o) {
        if ($o['required'] && !isset($chosen[$id])) {
            $errors['option_' . $id] = 'Выберите: ' . mb_strtolower($o['name'], 'UTF-8') . '.';
        }
    }
    if ($errors) {
        shop_json(array('error' => $errors, 'product_id' => $p['id']));
        return;
    }
    $qty = max(1, min(999, isset($_POST['quantity']) ? (int) $_POST['quantity'] : 1));
    $key = shop_find_item($p['id'], $chosen);
    if ($key) {
        $_SESSION['cart'][$key]['quantity'] = min(999, $_SESSION['cart'][$key]['quantity'] + $qty);
    } else {
        $key = ++$_SESSION['cart_seq'];
        $_SESSION['cart'][$key] = array('product_id' => $p['id'], 'option' => $chosen, 'quantity' => $qty);
    }
    shop_cart_flag();
    shop_json(array('success' => true, 'product_id' => $p['id'], 'cart' => shop_cart_state($key)));
}

/** Позиции корзины с актуальными ценами и названиями вариантов. */
function shop_cart_items()
{
    $items = array();
    foreach ($_SESSION['cart'] as $key => $item) {
        $p = shop_product($item['product_id']);
        if (!$p) {
            unset($_SESSION['cart'][$key]);
            continue;
        }
        $labels = array();
        $chosen = array(); // выбранные размер и цвет: от них зависит Ozon SKU
        $options = shop_options($p);
        foreach ($item['option'] as $id => $value) {
            if (isset($options[$id]['values'][$value])) {
                $labels[] = $options[$id]['name'] . ': ' . $options[$id]['values'][$value];
                $chosen[] = $options[$id]['values'][$value];
            }
        }
        $items[] = array(
            'key' => $key, 'product_id' => $p['id'], 'name' => $p['name'], 'url' => $p['url'],
            'image' => $p['image'], 'options' => $labels, 'quantity' => $item['quantity'],
            'price' => $p['price_value'], 'total' => $p['price_value'] * $item['quantity'],
            'ozon_sku' => shop_ozon_sku($p['id'], $chosen), 'ext_id' => $p['id'] . ($item['option'] ? '-' . implode('-', $item['option']) : ''),
        );
    }
    return $items;
}

function shop_total($items)
{
    $sum = 0;
    foreach ($items as $i) {
        $sum += $i['total'];
    }
    return $sum;
}

function shop_money($value)
{
    return number_format($value, 0, '', ' ') . '₽';
}

/* ---------- Контакты покупателя ---------- */

function shop_token()
{
    shop_session();
    if (empty($_SESSION['token'])) {
        $_SESSION['token'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['token'];
}

function shop_contact()
{
    $empty = array('firstname' => '', 'lastname' => '', 'email' => '', 'telephone' => '', 'comment' => '', 'newsletter' => false);
    return isset($_SESSION['contact']) ? $_SESSION['contact'] + $empty : $empty;
}

function shop_contact_ready()
{
    return !empty($_SESSION['contact_ok']) && shop_cart_items();
}

function shop_contact_save()
{
    shop_session();
    $_SESSION['contact_ok'] = false;
    if (!isset($_POST['token']) || !hash_equals(shop_token(), (string) $_POST['token'])) {
        shop_json(array('error' => array('warning' => 'Страница устарела. Обновите ее и попробуйте еще раз.')));
        return;
    }
    $v = array();
    foreach (array('firstname', 'lastname', 'email', 'telephone', 'comment') as $f) {
        $v[$f] = trim(preg_replace('/\s+/u', ' ', isset($_POST[$f]) ? (string) $_POST[$f] : ''));
    }
    $errors = array();
    if ($v['firstname'] === '' || mb_strlen($v['firstname'], 'UTF-8') > 32) {
        $errors['firstname'] = 'Введите имя.';
    }
    // фамилия и почта по желанию (правка Данила от 24.12)
    if (mb_strlen($v['lastname'], 'UTF-8') > 32) {
        $errors['lastname'] = 'Не более 32 символов.';
    }
    if ($v['email'] !== '' && (!filter_var($v['email'], FILTER_VALIDATE_EMAIL) || strlen($v['email']) > 96)) {
        $errors['email'] = 'Введите корректную электронную почту.';
    }
    $digits = preg_replace('/\D/', '', $v['telephone']);
    if (strlen($digits) < 10 || strlen($digits) > 15 || !preg_match('/^[0-9+()\s.\-]+$/', $v['telephone'])) {
        $errors['telephone'] = 'Введите телефон с кодом страны.';
    }
    if (mb_strlen($v['comment'], 'UTF-8') > 2000) {
        $errors['comment'] = 'Не более 2000 символов.';
    }
    if (empty($_POST['agree'])) {
        $errors['agree'] = 'Нужно принять условия покупки.';
    }
    if (empty($_POST['privacy_agree'])) {
        $errors['privacy_agree'] = 'Нужно согласие на обработку данных.';
    }
    if ($errors) {
        shop_json(array('error' => $errors));
        return;
    }
    $v['newsletter'] = !empty($_POST['newsletter']);
    $_SESSION['contact'] = $v;
    $_SESSION['consent'] = shop_consent_record(array('order-consent', 'policy', 'purchase-terms'));
    $_SESSION['contact_ok'] = true;
    shop_json(array('success' => true));
}

/* ---------- Заказ и Ozon Pay ---------- */

/**
 * Работает ли оплата на сайте. Пока рабочего ключа Ozon нет, в config/secrets.php стоит
 * 'ozon_off' => true: заказ из корзины уходит оператору заявкой, об оплате договариваются по телефону.
 */
function shop_pay_online()
{
    return shop_config('ozon_access_key') && !shop_config('ozon_off');
}

/** Позиции корзины, которые Ozon доставить не может (нет SKU в content/ozon-sku.json), п. 30. */
function shop_delivery_gaps($items)
{
    $gaps = array();
    foreach ($items as $i) {
        if (!$i['ozon_sku']) {
            $gaps[] = $i['name'];
        }
    }
    return array_values(array_unique($gaps));
}

/**
 * Ozon SKU товара (content/ozon-sku.json): без него Ozon не повезет товар в пункт выдачи.
 * У товара с размерами или цветами SKU свой у каждого варианта: {"S-M": 856698353, ...}.
 * $chosen: выбранные варианты; у варианта без SKU вернется 0. Без $chosen (страница товара)
 * ответ "возит ли Ozon этот товар вообще": SKU первого варианта.
 */
function shop_ozon_sku($product_id, $chosen = null)
{
    $skus = shop_ozon_skus();
    if (!isset($skus[$product_id])) {
        return 0;
    }
    if (!is_array($skus[$product_id])) {
        return (int) $skus[$product_id];
    }
    if ($chosen === null) {
        return (int) reset($skus[$product_id]);
    }
    foreach ($chosen as $value) {
        if (isset($skus[$product_id][$value])) {
            return (int) $skus[$product_id][$value];
        }
    }
    return 0;
}

function shop_ozon_skus()
{
    static $skus = null;
    if ($skus === null) {
        $skus = json_decode(file_get_contents(ROOT . '/content/ozon-sku.json'), true);
    }
    return $skus;
}

/** Подпись к доставке на странице товара: что везет Ozon, а по какому размеру доставку согласуют. */
function shop_ozon_text($p)
{
    if (!shop_pay_online() || !shop_ozon_sku($p['id'])) {
        return 'Способ доставки подтвердит оператор';
    }
    $skus = shop_ozon_skus();
    $missing = array();
    foreach (is_array($skus[$p['id']]) ? shop_options($p) : array() as $o) {
        foreach ($o['values'] as $value) {
            if (!isset($skus[$p['id']][$value])) {
                $missing[] = mb_strtolower($o['name'], 'UTF-8') . ' ' . $value;
            }
        }
    }
    return 'В пункт выдачи по всей России' . ($missing ? ', кроме: ' . implode(', ', $missing) : '');
}

function shop_order_file($id)
{
    return ROOT . '/storage/orders/' . preg_replace('/\D/', '', $id) . '.json';
}

function shop_order_load($id)
{
    $file = shop_order_file($id);
    return is_file($file) ? json_decode(file_get_contents($file), true) : null;
}

function shop_order_save($order)
{
    if (!is_dir(ROOT . '/storage/orders')) {
        mkdir(ROOT . '/storage/orders', 0750, true);
    }
    file_put_contents(shop_order_file($order['id']), json_encode($order, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);
}

function shop_ozon_call($path, array $payload)
{
    $url = rtrim((string) shop_config('ozon_api_url'), '/') . $path;
    $ch = curl_init($url);
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_TIMEOUT => 30,
        CURLOPT_HTTPHEADER => array('Content-Type: application/json', 'Accept: application/json'),
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
    ));
    $response = curl_exec($ch);
    $error = curl_error($ch);
    curl_close($ch);
    if ($error) {
        shop_log('ozon ' . $path . ': ' . $error);
        return array();
    }
    $json = json_decode($response, true);
    return is_array($json) ? $json : array();
}

function shop_sign(array $parts)
{
    return hash('sha256', implode('', $parts) . shop_config('ozon_secret_key'));
}

function shop_ozon_status($order)
{
    $req = array('id' => $order['ozon_id'], 'extId' => $order['id'], 'accessKey' => shop_config('ozon_access_key'));
    $req['requestSign'] = shop_sign(array($req['id'], $req['extId'], $req['accessKey']));
    $res = shop_ozon_call('/v1/getOrderStatus', $req);
    return isset($res['status']) ? $res['status'] : '';
}

function shop_pay()
{
    shop_session();
    $items = shop_cart_items();
    // imm-commerce.js отправляет форму сам и ждет ответа, чтобы поставить цель order-create
    // только после созданного заказа. Без него форма уходит обычным переходом.
    $ajax = isset($_POST['ajax']);
    if (!isset($_POST['imm_ozonpay_token']) || !hash_equals(shop_token(), (string) $_POST['imm_ozonpay_token']) || !$items || !shop_contact_ready()) {
        $back = B . '/?route=checkout/checkout';
        $ajax ? shop_json(array('redirect' => $back)) : redirect($back, 302);
        return;
    }
    $contact = shop_contact();
    $id = date('ymdHis') . random_int(10, 99);
    if (!shop_pay_online()) {
        shop_order_request($id, $items, $contact, $ajax);
        return;
    }
    $base = (shop_https() ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . B;
    $delivery = true;
    $ozon_items = array();
    foreach ($items as $i) {
        $item = array(
            'extId' => (string) $i['ext_id'],
            'name' => $i['name'] . ($i['options'] ? ' (' . implode(', ', $i['options']) . ')' : ''),
            'price' => array('currencyCode' => '643', 'value' => $i['price'] * 100),
            'quantity' => $i['quantity'],
            'type' => 'TYPE_PRODUCT',
            'vat' => shop_config('ozon_vat'),
        );
        if ($i['ozon_sku']) {
            $item['sku'] = $i['ozon_sku'];
        } else {
            $delivery = false;
        }
        $ozon_items[] = $item;
    }
    $total = shop_total($items);
    $req = array(
        'accessKey' => shop_config('ozon_access_key'),
        'amount' => array('currencyCode' => '643', 'value' => $total * 100),
        'enableFiscalization' => (bool) shop_config('ozon_fiscalization'),
        'items' => $ozon_items,
        'extId' => $id,
        'expiresAt' => gmdate('Y-m-d\TH:i:s\Z', strtotime('+24 hours')),
        'fiscalizationPhone' => $contact['telephone'],
        'fiscalizationType' => shop_config('ozon_fiscalization_type'),
        'paymentAlgorithm' => shop_config('ozon_pay_type'),
        'successUrl' => $base . '/?route=checkout/success&order=' . $id,
        'failUrl' => $base . '/?route=checkout/fail&order=' . $id,
        'notificationUrl' => $base . '/?route=checkout/ozon_callback',
    );
    if ($delivery) {
        $req['deliverySettings'] = array('isEnabled' => true);
    }
    // без почты чек уходит на телефон покупателя (fiscalizationPhone)
    if ($contact['email'] !== '') {
        $req['extData'] = array('email' => $contact['email']);
        $req['receiptEmail'] = $contact['email'];
    }
    $req['requestSign'] = shop_sign(array($req['accessKey'], $req['expiresAt'], $req['extId'], $req['fiscalizationType'],
        $req['paymentAlgorithm'], $req['amount']['currencyCode'], $req['amount']['value']));

    $res = shop_ozon_call('/v1/createOrder', $req);
    $link = isset($res['order']['payLink']) ? $res['order']['payLink'] : '';
    $host = strtolower((string) parse_url($link, PHP_URL_HOST));
    if (empty($res['order']['id']) || parse_url($link, PHP_URL_SCHEME) !== 'https' || ($host !== 'ozon.ru' && substr($host, -8) !== '.ozon.ru')) {
        shop_log('createOrder ' . $id . ': ' . json_encode(isset($res['error']) ? $res['error'] : $res, JSON_UNESCAPED_UNICODE));
        $text = 'Не удалось перейти к оплате. Попробуйте еще раз чуть позже или позвоните нам.';
        $ajax ? shop_json(array('error' => $text)) : shop_result_page(false, $text);
        return;
    }
    $order = array(
        'id' => $id, 'ozon_id' => (string) $res['order']['id'], 'created' => date('c'), 'status' => 'STATUS_PAYMENT_PENDING',
        'delivery_ozon' => $delivery, 'contact' => $contact, 'items' => $items, 'total' => $total, 'pay_link' => $link,
        'utm' => shop_utm(), 'consent' => isset($_SESSION['consent']) ? $_SESSION['consent'] : null,
        'ym_client' => shop_metrika_client(),
    );
    shop_order_save($order);
    $_SESSION['orders'][] = $id;
    shop_notify($order, 'Новый заказ ' . $id . ' на ' . shop_money($total) . ', ждет оплаты');
    shop_roistat_order($order);
    $_SESSION['cart'] = array();
    $_SESSION['contact_ok'] = false;
    shop_cart_flag();
    $ajax ? shop_json(array('redirect' => $link, 'order' => $id, 'total' => $total)) : redirect($link, 302);
}

/** Заказ без оплаты на сайте: сохраняется и уходит оператору, он звонит покупателю. */
function shop_order_request($id, $items, $contact, $ajax)
{
    if (!shop_lead_rate_ok()) {
        $text = 'Слишком много заказов подряд. Попробуйте через 10 минут или позвоните нам.';
        $ajax ? shop_json(array('error' => $text)) : shop_result_page(false, $text);
        return;
    }
    $total = shop_total($items);
    $order = array(
        'id' => $id, 'ozon_id' => '', 'created' => date('c'), 'status' => 'REQUEST',
        'delivery_ozon' => false, 'contact' => $contact, 'items' => $items, 'total' => $total, 'pay_link' => '',
        'utm' => shop_utm(), 'consent' => isset($_SESSION['consent']) ? $_SESSION['consent'] : null,
        'ym_client' => shop_metrika_client(),
    );
    shop_order_save($order);
    $_SESSION['orders'][] = $id;
    shop_notify($order, 'Новый заказ ' . $id . ' на ' . shop_money($total) . ', позвоните покупателю');
    shop_roistat_order($order);
    $_SESSION['cart'] = array();
    $_SESSION['contact_ok'] = false;
    shop_cart_flag();
    $done = B . '/?route=checkout/success&order=' . $id;
    $ajax ? shop_json(array('redirect' => $done, 'order' => $id, 'total' => $total)) : redirect($done, 302);
}

/**
 * Уведомление Ozon об оплате. Это только сигнал: самому сообщению не верим, статус заказа всегда
 * спрашиваем у Ozon подписанным запросом. 28.12.2026 Ozon прислал уведомление о настоящей оплате
 * в незнакомом виде, и сайт его отклонил, поэтому без верной подписи ищем в нем номер заказа.
 */
function shop_ozon_callback()
{
    $raw = preg_replace('/^\xEF\xBB\xBF/', '', (string) file_get_contents('php://input', false, null, 0, 65536));
    $n = json_decode($raw, true);
    if (!is_array($n)) {
        $n = $_POST;
    }
    $values = $names = array();
    array_walk_recursive($n, function ($value, $name) use (&$values, &$names) {
        $names[] = preg_replace('/\W/', '', (string) $name);
        if (is_scalar($value)) {
            $values[] = (string) $value;
        }
    });
    if (!$values) {
        http_response_code(400);
        exit('Bad request');
    }
    $signed = !empty($n['requestSign']) && shop_ozon_signature_ok($n);
    $order = null;
    foreach ($values as $value) {
        if (preg_match('/^\d{14}$/', $value) && ($order = shop_order_load($value))) {
            break;
        }
    }
    if (!$order || ($signed && !in_array((string) $order['ozon_id'], $values, true))) {
        http_response_code(404);
        exit('Order not found');
    }
    if (!$signed) {
        // Пишем только названия полей, без значений: по ним видно, какой вид прислал Ozon.
        shop_log('callback: без верной подписи, заказ ' . $order['id'] . ', поля: ' . substr(implode(',', array_slice(array_unique($names), 0, 30)), 0, 400));
        $asked = shop_order_lock_file($order['id'], 'asked');
        clearstatcache();
        if (is_file($asked) && time() - filemtime($asked) < 5) {
            http_response_code(429);
            exit('Too many requests');
        }
        touch($asked);
    }
    $status = shop_ozon_status($order);
    if ($status === '') {
        http_response_code(503);
        exit('Status unavailable');
    }
    shop_order_update($order, $status);
    exit('OK');
}

/** Подпись уведомления: accessKey|orderID|transactionID|extOrderID|amount|currencyCode|ключ уведомлений. */
function shop_ozon_signature_ok(array $n)
{
    $secret = shop_config('ozon_notification_secret_key');
    if (!$secret || !is_string($n['requestSign'])) {
        return false;
    }
    $parts = array(shop_config('ozon_access_key'));
    foreach (array('orderID', 'transactionID', 'extOrderID', 'amount', 'currencyCode') as $f) {
        $parts[] = isset($n[$f]) && is_scalar($n[$f]) ? (string) $n[$f] : '';
    }
    $parts[] = $secret;
    return hash_equals(hash('sha256', implode('|', $parts)), $n['requestSign']);
}

function shop_order_lock_file($id, $kind)
{
    $dir = ROOT . '/storage/rate';
    if (!is_dir($dir)) {
        mkdir($dir, 0750, true);
    }
    return $dir . '/order-' . preg_replace('/\D/', '', $id) . '.' . $kind;
}

/**
 * Новый статус заказа: запись, письмо, цель. Уведомление Ozon и возврат покупателя приходят в одну
 * секунду, поэтому по очереди и со свежей копией заказа: письмо и цель уходят один раз.
 */
function shop_order_update($order, $status)
{
    $lock = fopen(shop_order_lock_file($order['id'], 'lock'), 'c');
    if ($lock) {
        flock($lock, LOCK_EX);
    }
    $order = shop_order_update_locked(shop_order_load($order['id']) ?: $order, $status);
    if ($lock) {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
    return $order;
}

function shop_order_update_locked($order, $status)
{
    if ($order['status'] === $status) {
        return $order;
    }
    $order['status'] = $status;
    $order['history'][] = array('at' => date('c'), 'status' => $status);
    shop_order_save($order);
    if (shop_order_paid($order) && empty($order['metrika_sent']) && shop_metrika_ready($order)) {
        $order['metrika_sent'] = shop_metrika_paid($order);
        shop_order_save($order);
    }
    $names = array('STATUS_PAID' => 'оплачен', 'STATUS_CANCELLED' => 'отменен', 'STATUS_PAYMENT_FAILED' => 'не оплачен, ошибка оплаты', 'STATUS_EXPIRED' => 'не оплачен, ссылка истекла',
        'STATUS_REFUNDED' => 'возвращен', 'STATUS_PARTIALLY_REFUNDED' => 'частично возвращен');
    if (isset($names[$status])) {
        shop_notify($order, 'Заказ ' . $order['id'] . ' ' . $names[$status]);
    }
    return $order;
}

/** Заказ оплачен: по нему ставится цель order_paid в Метрике (templates/layout.php). */
function shop_order_paid($order)
{
    return $order && in_array($order['status'], array('STATUS_PAID', 'STATUS_CONFIRMED', 'STATUS_HOLD', 'STATUS_AUTHORIZED'), true);
}

/** Уведомление менеджеру о заказе. */
/** Номер посетителя в Метрике. Есть только у тех, кто принял cookie и у кого счетчик загрузился. */
function shop_metrika_client()
{
    $id = isset($_COOKIE['_ym_uid']) ? (string) $_COOKIE['_ym_uid'] : '';
    return preg_match('/^\d{10,25}$/', $id) ? $id : '';
}

/** Оплату в Метрику отправляет сервер: нужны токен в config/secrets.php, боевой сайт и номер посетителя. */
function shop_metrika_ready($order)
{
    return shop_is_live() && shop_config('metrika_token') && shop_config('metrika_counter') && !empty($order['ym_client']);
}

/**
 * Цель order-paid через "Офлайн-конверсии" Метрики: сервер не может вызвать обычную JS-цель,
 * поэтому передает файл с номером посетителя, временем и суммой. Срабатывает по ответу Ozon
 * об оплате, даже если покупатель не вернулся на сайт. Тогда страница "Спасибо" цель не повторяет.
 */
function shop_metrika_paid($order)
{
    $csv = "ClientId,Target,DateTime,Price,Currency\n" . $order['ym_client'] . ',order-paid,' . time() . ',' . (int) $order['total'] . ",RUB\n";
    $ch = curl_init('https://api-metrika.yandex.net/management/v1/counter/' . (int) shop_config('metrika_counter') . '/offline_conversions/upload');
    curl_setopt_array($ch, array(CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_TIMEOUT => 10,
        CURLOPT_HTTPHEADER => array('Authorization: OAuth ' . shop_config('metrika_token')),
        CURLOPT_POSTFIELDS => array('file' => new CURLStringFile($csv, 'order.csv', 'text/csv'))));
    $answer = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($code !== 200) {
        shop_log('metrika ' . $order['id'] . ': ' . $code . ' ' . mb_substr((string) $answer, 0, 300, 'UTF-8'));
    }
    return $code === 200;
}

/** Боевой сайт, а не стенд. */
function shop_is_live()
{
    return preg_replace('/^www\./', '', strtolower((string) $_SERVER['HTTP_HOST'])) === 'immunitet.org';
}

function shop_notify($order, $subject)
{
    $c = $order['contact'];
    $lines = array('Покупатель: ' . trim($c['firstname'] . ' ' . $c['lastname']), 'Телефон: ' . $c['telephone'], 'Почта: ' . ($c['email'] !== '' ? $c['email'] : 'не указана'));
    if ($c['comment'] !== '') {
        $lines[] = 'Комментарий: ' . $c['comment'];
    }
    $lines[] = '';
    foreach ($order['items'] as $i) {
        $lines[] = $i['name'] . ($i['options'] ? ' (' . implode(', ', $i['options']) . ')' : '') . ' x ' . $i['quantity'] . ' = ' . shop_money($i['total']);
    }
    $lines[] = 'Итого за товары: ' . shop_money($order['total']);
    if ($order['status'] === 'REQUEST') {
        $lines[] = 'Заказ не оплачен: оплата на сайте выключена. Позвоните покупателю и согласуйте доставку и способ оплаты.';
    } else {
        $lines[] = $order['delivery_ozon'] ? 'Доставка: пункт выдачи Ozon, выбирает покупатель при оплате.' : 'Доставка: не через Ozon, нужно связаться с покупателем.';
        $lines[] = 'Статус в Ozon: ' . $order['status'];
    }
    if (!empty($order['utm'])) {
        $lines[] = shop_utm_line($order['utm']);
    }
    shop_send($subject, $lines, $c['email']);
    shop_lead_copy($subject, $lines);
}

/**
 * Отправка менеджерам: на почту (order_email) и в Telegram (telegram_bot_token +
 * telegram_chat_id) из config/secrets.php. Не задано ни то ни другое — только в журнал.
 */
function shop_send($subject, array $lines, $reply = '')
{
    shop_log($subject);
    $text = $subject . "\n\n" . implode("\n", $lines);
    // на стенде заявки уходят на тестовый ящик Данила, на боевом сайте клиенту сами собой
    $to = shop_is_live() || !shop_config('order_email_test') ? shop_config('order_email') : shop_config('order_email_test');
    if ($to) {
        $from = 'noreply@' . preg_replace('/^www\./', '', $_SERVER['HTTP_HOST']);
        $headers = "From: =?UTF-8?B?" . base64_encode('Иммунитет.орг') . "?= <$from>\r\nContent-Type: text/plain; charset=UTF-8";
        if ($reply !== '' && filter_var($reply, FILTER_VALIDATE_EMAIL)) {
            $headers .= "\r\nReply-To: " . $reply;
        }
        if (!mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $text, $headers)) {
            shop_log('mail failed: ' . $subject);
        }
    }
    $bot = shop_config('telegram_bot_token');
    $chat = shop_config('telegram_chat_id');
    if ($bot && $chat) {
        $ch = curl_init('https://api.telegram.org/bot' . $bot . '/sendMessage');
        curl_setopt_array($ch, array(CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_TIMEOUT => 10,
            CURLOPT_POSTFIELDS => array('chat_id' => $chat, 'text' => mb_substr($text, 0, 4000, 'UTF-8'))));
        if (curl_exec($ch) === false) {
            shop_log('telegram failed: ' . curl_error($ch));
        }
        curl_close($ch);
    }
}

function shop_log($message)
{
    if (!is_dir(ROOT . '/storage')) {
        mkdir(ROOT . '/storage', 0750, true);
    }
    file_put_contents(ROOT . '/storage/shop.log', date('c') . ' ' . $message . "\n", FILE_APPEND | LOCK_EX);
}

/* ---------- Заявки из форм (ТЗ, п. 32) ---------- */

/**
 * Обратный звонок, вопрос, заказ через оператора. Поля приходят парами
 * fields[] / labels[]; адрес получателя из запроса не берется (только из настроек).
 * Ответ 1 — принято, 0 — ошибка (так ждут скрипты форм).
 */
function shop_lead()
{
    if (isset($_GET['type']) && in_array($_GET['type'], array('choose', 'contact'), true)) {
        shop_lead_form($_GET['type']);
        return;
    }
    $types = array('callback' => 'Обратный звонок', 'question' => 'Вопрос с сайта', 'product' => 'Заказ через оператора');
    $type = isset($_GET['type']) ? (string) $_GET['type'] : '';
    $fields = isset($_POST['fields']) && is_array($_POST['fields']) ? array_slice($_POST['fields'], 0, 6) : array();
    $labels = isset($_POST['labels']) && is_array($_POST['labels']) ? array_slice($_POST['labels'], 0, 6) : array();
    $phone = '';
    $lines = array();
    foreach ($fields as $i => $value) {
        $value = trim(mb_substr((string) $value, 0, 2000, 'UTF-8'));
        $label = isset($labels[$i]) ? trim(mb_substr(strip_tags((string) $labels[$i]), 0, 40, 'UTF-8')) : 'Поле';
        if ($value === '') {
            continue;
        }
        if ($label === 'Телефон') {
            $phone = $value;
        }
        $lines[] = $label . ': ' . $value;
    }
    $digits = preg_replace('/\D/', '', $phone);
    if (!isset($types[$type]) || strlen($digits) < 10 || strlen($digits) > 15 || empty($_POST['privacy_consent']) || !empty($_POST['website']) || !shop_lead_rate_ok()) {
        echo '0';
        return;
    }
    if ($type === 'product' && !empty($_POST['product'])) {
        $p = shop_product($_POST['product']);
        if ($p) {
            array_unshift($lines, 'Товар: ' . $p['name'] . ', ' . $p['price']);
        }
    }
    echo shop_lead_save($type, $types[$type] . ': ' . $phone, $lines) ? '1' : '0';
}

/**
 * Формы, где ошибка показывается у каждого поля: "Поможем выбрать аппарат" (п. 76)
 * и "Написать нам" на странице контактов. Скрипт форм: catalog/view/javascript/imm-forms.js.
 * Ответ JSON: {"success":true} или {"error":{"phone":"..."}}, общая ошибка в ключе warning.
 */
function shop_lead_form($type)
{
    $name = shop_lead_text('name', 100);
    $phone = shop_lead_text('phone', 30);
    $email = shop_lead_text('email', 96);
    $enquiry = isset($_POST['enquiry']) && is_string($_POST['enquiry']) ? trim(mb_substr($_POST['enquiry'], 0, 2000, 'UTF-8')) : '';
    $errors = array();
    $digits = strlen(preg_replace('/\D/', '', $phone));
    if ($type === 'choose' ? ($digits < 10 || $digits > 15) : ($phone !== '' && ($digits < 10 || $digits > 15))) {
        $errors['phone'] = 'Введите телефон с кодом страны.';
    }
    if ($type === 'contact') {
        if ($name === '') {
            $errors['name'] = 'Введите имя.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Введите корректную электронную почту, например name@mail.ru.';
        }
        if ($enquiry === '') {
            $errors['enquiry'] = 'Напишите ваш вопрос.';
        }
    }
    if (empty($_POST['privacy_consent'])) {
        $errors['privacy_consent'] = 'Нужно согласие на обработку данных.';
    }
    if (!$errors && !empty($_POST['website'])) {
        $errors['warning'] = 'Не удалось отправить. Обновите страницу и попробуйте еще раз.';
    }
    if (!$errors && !shop_lead_rate_ok()) {
        $errors['warning'] = 'Вы уже отправили несколько заявок. Попробуйте еще раз через 10 минут.';
    }
    if ($errors) {
        shop_json(array('error' => $errors));
        return;
    }
    $lines = array();
    foreach (array('Имя' => $name, 'Телефон' => $phone, 'Email' => $email, 'Вопрос' => $enquiry) as $label => $value) {
        if ($value !== '') {
            $lines[] = $label . ': ' . $value;
        }
    }
    $subject = $type === 'choose' ? 'Поможем выбрать аппарат: ' . $phone : 'Написать нам: ' . $email;
    if (!shop_lead_save($type, $subject, $lines, $email)) {
        shop_json(array('error' => array('warning' => 'Не удалось отправить. Попробуйте еще раз чуть позже.')));
        return;
    }
    shop_json(array('success' => true));
}

/** Подписка на новые статьи из шапки: адрес и согласие сохраняются вместе с заявками. */
function shop_subscribe()
{
    $email = shop_lead_text('email', 96);
    $error = '';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Введите корректную электронную почту, например name@mail.ru.';
    } elseif (empty($_POST['privacy_consent']) || empty($_POST['newsletter_consent'])) {
        $error = 'Для подписки нужны оба согласия.';
    } elseif (!empty($_POST['website'])) {
        $error = 'Не удалось отправить. Обновите страницу и попробуйте еще раз.';
    } elseif (!shop_lead_rate_ok()) {
        $error = 'Слишком много запросов. Попробуйте еще раз через 10 минут.';
    } elseif (!shop_lead_save('subscribe', 'Подписка на новые статьи: ' . $email, array('Email: ' . $email, 'Согласие на обработку данных и рассылку: да'), $email)) {
        $error = 'Не удалось отправить. Попробуйте еще раз чуть позже.';
    }
    shop_json($error === '' ? array('success' => true, 'message' => 'Готово, вы подписаны на новые статьи.') : array('success' => false, 'error' => $error));
}

/**
 * Комментарий к статье и отзыв о товаре. На сайт сами не попадают: сохраняются в storage/leads,
 * после проверки текст добавляют на страницу (админки у сайта нет).
 */
function shop_feedback($route)
{
    $review = $route === 'product/review.write';
    $author = shop_lead_text('author', 40);
    $field = $review ? 'text' : 'comment';
    $text = isset($_POST[$field]) && is_string($_POST[$field]) ? trim(mb_substr($_POST[$field], 0, 1000, 'UTF-8')) : '';
    $rating = isset($_POST['rating']) ? (int) $_POST['rating'] : 0;
    $errors = array();
    if (mb_strlen($author, 'UTF-8') < 2) {
        $errors['author'] = 'Введите имя или псевдоним.';
    }
    if (mb_strlen($text, 'UTF-8') < ($review ? 25 : 2)) {
        $errors[$field] = $review ? 'Напишите не меньше 25 символов.' : 'Напишите текст комментария.';
    }
    if ($review && ($rating < 1 || $rating > 5)) {
        $errors['rating'] = 'Поставьте оценку.';
    }
    if (empty($_POST['privacy_consent'])) {
        $errors['privacy_consent'] = 'Нужно согласие на обработку данных.';
    }
    if (!$errors && !empty($_POST['website'])) {
        $errors['warning'] = 'Не удалось отправить. Обновите страницу и попробуйте еще раз.';
    }
    if (!$errors && !shop_lead_rate_ok()) {
        $errors['warning'] = 'Вы уже отправили несколько сообщений. Попробуйте еще раз через 10 минут.';
    }
    if (!$errors) {
        $lines = array('Имя: ' . $author);
        if ($review) {
            $lines[] = 'Оценка: ' . $rating . ' из 5';
        } elseif (!empty($_GET['parent_id'])) {
            $lines[] = 'Ответ на комментарий №' . (int) $_GET['parent_id'];
        }
        $lines[] = 'Текст: ' . $text;
        $subject = $review ? 'Отзыв о товаре на проверку' : 'Комментарий к статье на проверку';
        if (!shop_lead_save($review ? 'review' : 'comment', $subject, $lines)) {
            $errors['warning'] = 'Не удалось отправить. Попробуйте еще раз чуть позже.';
        }
    }
    shop_json($errors ? array('error' => $errors) : array('success' => $review
        ? 'Отзыв получен и появится на странице после проверки модератором.'
        : 'Комментарий получен и появится на странице после проверки модератором.'));
}

/** Однострочное поле формы: без переносов и лишних пробелов. */
function shop_lead_text($field, $max)
{
    $value = isset($_POST[$field]) && is_string($_POST[$field]) ? $_POST[$field] : '';
    return trim(mb_substr((string) preg_replace('/\s+/u', ' ', $value), 0, $max, 'UTF-8'));
}

/** Записывает заявку в storage/leads и сообщает менеджеру. false, если записать не удалось. */
function shop_lead_save($type, $subject, array $lines, $reply = '')
{
    $fields = $lines;
    $page = isset($_POST['page_url']) ? mb_substr((string) $_POST['page_url'], 0, 500, 'UTF-8') : '';
    if ($page !== '') {
        $lines[] = 'Страница: ' . $page;
    }
    $utm = shop_utm();
    if ($utm) {
        $lines[] = shop_utm_line($utm);
    }
    $documents = array('soglasie-na-obrabotku-personalnyh-dannyh', 'policy');
    if ($type === 'subscribe') {
        $documents[] = 'soglasie-na-rassylku';
    }
    $lead = array('type' => $type, 'at' => date('c'), 'lines' => $lines, 'utm' => $utm, 'consent' => shop_consent_record($documents));
    if (!is_dir(ROOT . '/storage/leads')) {
        mkdir(ROOT . '/storage/leads', 0750, true);
    }
    $file = ROOT . '/storage/leads/' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.json';
    $saved = file_put_contents($file, json_encode($lead, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_INVALID_UTF8_SUBSTITUTE), LOCK_EX);
    if (!$saved) {
        shop_log('lead not saved: ' . $type);
        return false;
    }
    shop_send($subject, $lines, $reply);
    if (in_array($type, array('callback', 'question', 'product', 'contact', 'choose'), true)) {
        shop_lead_copy($subject, $lines);
    }
    shop_roistat_lead($type, $fields);
    return true;
}

/**
 * Копия заявки или заказа подрядчику по рекламе (lead_copy_email в config/secrets.php), только с боевого
 * сайта. Отдельным письмом: сбой копии не мешает письму менеджерам. Подписка, комментарии и отзывы не копируются.
 */
function shop_lead_copy($subject, array $lines)
{
    $to = shop_config('lead_copy_email');
    if (!$to || !shop_is_live()) {
        return;
    }
    $headers = 'From: =?UTF-8?B?' . base64_encode('Иммунитет.орг') . "?= <noreply@immunitet.org>\r\nContent-Type: text/plain; charset=UTF-8";
    if (!mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $subject . "\n\n" . implode("\n", $lines), $headers)) {
        shop_log('lead copy failed: ' . $subject);
    }
}

/**
 * Заявка с формы в Roistat, как на старом сайте. Названия форм прежние: по ним в Roistat настроены
 * отчеты. Подписка, комментарии и отзывы не передаются.
 */
function shop_roistat_lead($type, array $fields)
{
    $titles = array('callback' => 'Обратный звонок immunitet.org', 'question' => 'Новый вопрос immunitet.org',
        'product' => 'Заказать у производителя', 'contact' => 'Написать нам immunitet.org', 'choose' => 'Поможем выбрать аппарат immunitet.org');
    if (!isset($titles[$type])) {
        return;
    }
    $data = array('title' => $titles[$type], 'name' => '', 'phone' => '', 'email' => '', 'comment' => '');
    $keys = array('Имя' => 'name', 'Телефон' => 'phone', 'Email' => 'email', 'Вопрос' => 'comment', 'Товар' => 'comment');
    foreach ($fields as $line) {
        $part = explode(': ', $line, 2);
        if (count($part) === 2 && isset($keys[$part[0]])) {
            $data[$keys[$part[0]]] = $part[1];
        }
    }
    shop_roistat_send($data);
}

/** Заказ из корзины в Roistat: старый сайт их не передавал, включается отдельно (roistat_orders). */
function shop_roistat_order($order)
{
    if (!shop_config('roistat_orders')) {
        return;
    }
    $items = array();
    foreach ($order['items'] as $i) {
        $items[] = $i['name'] . ' x ' . $i['quantity'];
    }
    $c = $order['contact'];
    shop_roistat_send(array('title' => 'Заказ из корзины immunitet.org', 'name' => trim($c['firstname'] . ' ' . $c['lastname']),
        'phone' => $c['telephone'], 'email' => $c['email'], 'comment' => 'Заказ ' . $order['id'] . ' на ' . $order['total'] . ' руб.: ' . implode(', ', $items)));
}

/**
 * Только с рабочего сайта и только если в config/secrets.php есть roistat_key. Номер визита есть
 * лишь у тех, кто принял cookie. Письмо и файл заявки к этому времени уже готовы: сбой Roistat
 * покупателю не мешает и только попадает в журнал.
 */
function shop_roistat_send(array $data)
{
    if (!shop_config('roistat_key') || !shop_is_live()) {
        return;
    }
    $visit = isset($_COOKIE['roistat_visit']) ? preg_replace('/\D/', '', (string) $_COOKIE['roistat_visit']) : '';
    $ch = curl_init(shop_config('roistat_url') ?: 'https://cloud.roistat.com/api/proxy/1.0/leads/add');
    curl_setopt_array($ch, array(CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 5,
        CURLOPT_POSTFIELDS => http_build_query(array('roistat' => $visit !== '' ? $visit : 'nocookie', 'key' => shop_config('roistat_key')) + $data)));
    $response = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $json = json_decode((string) $response, true);
    if ($code !== 200 || (isset($json['status']) && $json['status'] !== 'success')) {
        // причина отказа без данных посетителя: только служебные поля ответа
        $why = array_intersect_key(is_array($json) ? $json : array(), array_flip(array('status', 'error', 'code')));
        shop_log('roistat: заявка не принята, код ' . $code . ', ответ: ' . mb_substr((string) json_encode($why, JSON_UNESCAPED_UNICODE), 0, 200, 'UTF-8'));
    }
}

/**
 * Подтверждение согласия: какие документы принял человек, их редакция, время, IP и браузер.
 * Хранится рядом с заявкой или заказом, менеджеру в письме не уходит.
 * Поменялся текст документа на сайте, поменяйте и дату редакции здесь.
 */
function shop_consent_record(array $documents)
{
    $editions = array('policy' => '30.12.2026', 'order-consent' => '30.12.2026', 'purchase-terms' => '25.12.2026',
        'soglasie-na-obrabotku-personalnyh-dannyh' => '30.12.2026', 'soglasie-na-rassylku' => '24.12.2026');
    return array(
        'at' => date('c'),
        'documents' => array_intersect_key($editions, array_flip($documents)),
        'ip' => isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '',
        'browser' => isset($_SERVER['HTTP_USER_AGENT']) ? mb_substr((string) $_SERVER['HTTP_USER_AGENT'], 0, 300, 'UTF-8') : '',
    );
}

/** Не больше 5 заявок за 10 минут с одного адреса: защита от спама. */
function shop_lead_rate_ok()
{
    $dir = ROOT . '/storage/rate';
    if (!is_dir($dir)) {
        mkdir($dir, 0750, true);
    }
    $file = $dir . '/' . md5(isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '') . '.json';
    $now = time();
    $hits = is_file($file) ? json_decode(file_get_contents($file), true) : array();
    $hits = array_values(array_filter((array) $hits, function ($t) use ($now) { return $t > $now - 600; }));
    if (count($hits) >= 5) {
        return false;
    }
    $hits[] = $now;
    file_put_contents($file, json_encode($hits), LOCK_EX);
    return true;
}

/* ---------- Рекламные метки (ТЗ, п. 33) ---------- */

/**
 * UTM-метки первого захода лежат в cookie imm_utm 90 дней и попадают в заявку и заказ.
 * Только с согласия на cookie (плашка, imm-consent.js): без него метки не сохраняются,
 * после отзыва согласия стираются.
 * Вызывается на каждой странице из templates/layout.php; уже сохранённые метки не меняются.
 */
function shop_utm_remember()
{
    if (headers_sent()) {
        return;
    }
    // счетчики и метки работают, пока посетитель не нажал "Отказаться" (просьба Данила 30.12.2026)
    $allowed = !isset($_COOKIE['imm_consent']) || $_COOKIE['imm_consent'] !== 'necessary';
    if (!$allowed && isset($_COOKIE['imm_utm'])) {
        setcookie('imm_utm', '', time() - 3600, B === '' ? '/' : B . '/');
    }
    if (!$allowed || isset($_COOKIE['imm_utm'])) {
        return;
    }
    $utm = shop_utm_clean($_GET);
    if ($utm) {
        setcookie('imm_utm', json_encode($utm, JSON_UNESCAPED_UNICODE), time() + 90 * 86400, B === '' ? '/' : B . '/', '', shop_https(), true);
    }
}

/** Сохранённые метки посетителя: utm_source => yandex, ... или пустой массив. */
function shop_utm()
{
    $saved = isset($_COOKIE['imm_utm']) && is_string($_COOKIE['imm_utm']) ? json_decode($_COOKIE['imm_utm'], true) : null;
    return is_array($saved) ? shop_utm_clean($saved) : array();
}

/** Оставляет только пять меток, по 100 знаков: иначе cookie не поместится в браузер. */
function shop_utm_clean(array $source)
{
    $utm = array();
    foreach (array('utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term') as $key) {
        if (!isset($source[$key]) || !is_string($source[$key])) {
            continue;
        }
        $value = mb_convert_encoding($source[$key], 'UTF-8', 'UTF-8');
        $value = trim(mb_substr(preg_replace('/[\p{C}\s]+/u', ' ', $value), 0, 100, 'UTF-8'));
        if ($value !== '') {
            $utm[$key] = $value;
        }
    }
    return $utm;
}

function shop_utm_line(array $utm)
{
    $parts = array();
    foreach ($utm as $key => $value) {
        $parts[] = $key . '=' . $value;
    }
    return 'Реклама: ' . implode(', ', $parts);
}

/* ---------- Страницы и ответы ---------- */

function shop_json($data, $code = 200)
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
}

function shop_page($title, $template, array $vars)
{
    shop_session();
    $page = array(
        'type' => 'commerce', 'title' => e($title) . ' — Иммунитет.орг', 'body_class' => '', 'ld' => '',
        'meta' => '<meta content="noindex, nofollow" name="robots"/>',
        'template' => $template, 'vars' => $vars + array('items' => shop_cart_items()),
    );
    render('layout', array('page' => $page, 'path' => '/'));
}

function shop_result_page($success, $message = '')
{
    shop_session();
    $order = shop_order_load(isset($_GET['order']) ? $_GET['order'] : '');
    if ($order && $message === '' && $order['ozon_id'] !== '') {
        $status = shop_ozon_status($order);
        if ($status !== '') {
            $order = shop_order_update($order, $status);
        }
    }
    // почту и ссылку на оплату видит только тот, кто оформлял: номер заказа можно подобрать
    if ($order && !in_array($order['id'], isset($_SESSION['orders']) ? $_SESSION['orders'] : array(), true)) {
        $order['contact']['email'] = '';
        $order['pay_link'] = '';
    }
    shop_page($success ? 'Спасибо за заказ' : 'Оплата не прошла', 'commerce/result',
        array('order' => $order, 'success' => $success, 'message' => $message));
}
