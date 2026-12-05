<?php
if (!defined('ABSPATH')) {
    exit;
}

/* ============================================================
   41.0 ОНЛАЙН-ОПЛАТА: ПОДГОТОВКА
   Что уже есть:
   - у каждого заказа из кабинета сохраняется сумма (_price) и статус оплаты (_pay: unpaid | pending | paid | refunded);
   - адрес для уведомлений банка: /wp-json/petgo/v1/pay/<провайдер> — банк сообщает сюда, что оплата прошла;
   - кнопка «Оплатить онлайн» после заказа появляется сама, как только подключён провайдер.
   Подключение провайдера (Kaspi Pay, Freedom Pay, CloudPayments, ioka и др.) — отдельный небольшой модуль
   по документации банка: два фильтра ниже. Пока провайдера нет — всё работает как раньше (оплата няне / переводом).
     add_filter('petgo_pay_link', function ($url, $oid, $amount, $uid) { … создать платёж у банка, вернуть ссылку … }, 10, 4);
     add_filter('petgo_pay_verify', function ($res, $provider, WP_REST_Request $req) {
         … проверить подпись банка …; return array('order' => 123, 'paid' => true, 'tx' => 'id платежа', 'amount' => 3000);
     }, 10, 3);
   Ключи банка храним в настройках WordPress (wp_options), не в коде:
     petgo_pay_provider — kaspi | freedom | cloudpayments | ioka (пусто — оплата онлайн выключена)
     petgo_pay_key, petgo_pay_secret — выдаёт банк после договора.
   ============================================================ */

function petgo_pay_provider() {
    return sanitize_key((string) get_option('petgo_pay_provider', ''));
}

/* оплата онлайн включена: выбран провайдер и подключён его модуль */
function petgo_pay_on() {
    return petgo_pay_provider() !== '' && has_filter('petgo_pay_link');
}

function petgo_order_price($oid) {
    return max(0, (int) get_post_meta((int) $oid, '_price', true));
}

function petgo_pay_status($oid) {
    $s = (string) get_post_meta((int) $oid, '_pay', true);
    return in_array($s, array('unpaid', 'pending', 'paid', 'refunded'), true) ? $s : 'unpaid';
}

function petgo_pay_label($s) {
    $m = array('unpaid' => 'Не оплачен', 'pending' => 'Ждём оплату', 'paid' => 'Оплачен онлайн', 'refunded' => 'Возврат');
    return isset($m[$s]) ? $m[$s] : $s;
}

/* сумма каждого заказа серии: выгул — по часам, визит — цена визита, неделя — цена недели по дням; скидка первого заказа — с первого */
function petgo_pay_prices($uid, $kind, $dur, $pid, $days, $fd) {
    $pr  = petgo_cl_book_prices($uid);
    $cat = (string) get_post_meta($pid, '_pf_species', true) === 'cat';
    $out = array();
    if ($kind === 'walk') {
        $out[] = (int) round($pr['walk'] * $dur / 60);
    } elseif ($kind === 'week') {
        $week = (int) ($cat ? $pr['week_cat'] : $pr['week_dog']);
        $one  = (int) floor($week / max(1, $days));
        for ($i = 0; $i < $days; $i++) {
            $out[] = $one + ($i === 0 ? $week - $one * $days : 0);
        }
    } else {
        $out[] = (int) $pr['visit'];
    }
    if ($fd && !empty($fd['cut'])) {
        $out[0] = max(0, $out[0] - (int) $fd['cut']);
    }
    return $out;
}

/* оплачено: отметка, уведомление офису и сообщение клиенту */
function petgo_pay_mark($oid, $tx, $amount, $provider) {
    if (get_post_type($oid) !== 'petgo_order' || petgo_pay_status($oid) === 'paid') {
        return false;
    }
    update_post_meta($oid, '_pay', 'paid');
    update_post_meta($oid, '_pay_tx', sanitize_text_field((string) $tx));
    update_post_meta($oid, '_pay_sum', (int) $amount);
    update_post_meta($oid, '_pay_by', sanitize_key((string) $provider));
    update_post_meta($oid, '_pay_at', time());
    petgo_audit('pay', 'order=' . (int) $oid . ' sum=' . (int) $amount . ' ' . $provider, 0);
    petgo_push_notify(petgo_push_users(array('owner', 'admin', 'manager')), 'Оплата онлайн', petgo_pet_name($oid) . ' · ' . petgo_money((int) $amount), petgo_page_url(array('pg' => 'orders', 'o' => (int) $oid)));
    $uid = (int) get_post_meta((int) petgo_o($oid, 'pet'), '_client', true);
    if ($uid) {
        petgo_cl_sys($uid, sprintf('Оплата %s получена. Спасибо!', petgo_money((int) $amount)));
    }
    do_action('petgo_paid', (int) $oid, (int) $amount, $provider);
    return true;
}

/* ссылка на оплату заказа (пусто — оплата онлайн не подключена) */
function petgo_pay_link($oid, $uid) {
    if (!petgo_pay_on() || petgo_pay_status($oid) === 'paid') {
        return '';
    }
    $sum = petgo_order_price($oid);
    if ($sum <= 0) {
        return '';
    }
    $url = (string) apply_filters('petgo_pay_link', '', (int) $oid, $sum, (int) $uid);
    if ($url !== '') {
        update_post_meta($oid, '_pay', 'pending');
    }
    return $url;
}

/* уведомление от банка: модуль провайдера проверяет подпись и возвращает заказ и сумму */
add_action('rest_api_init', function () {
    register_rest_route('petgo/v1', '/pay/(?P<p>[a-z0-9_-]+)', array(
        'methods'             => array('POST', 'GET'),
        'permission_callback' => '__return_true',
        'callback'            => function (WP_REST_Request $req) {
            $p = sanitize_key((string) $req['p']);
            if ($p === '' || $p !== petgo_pay_provider()) {
                return new WP_REST_Response(array('ok' => false), 404);
            }
            $r = apply_filters('petgo_pay_verify', null, $p, $req);
            if (!is_array($r) || empty($r['order'])) {
                return new WP_REST_Response(array('ok' => false), 400);
            }
            if (!empty($r['paid'])) {
                petgo_pay_mark((int) $r['order'], isset($r['tx']) ? $r['tx'] : '', isset($r['amount']) ? (int) $r['amount'] : petgo_order_price((int) $r['order']), $p);
            }
            /* некоторые банки ждут особый ответ — модуль провайдера может его задать */
            return isset($r['reply']) ? $r['reply'] : new WP_REST_Response(array('ok' => true), 200);
        },
    ));
});

/* клиент нажал «Оплатить онлайн» в кабинете */
add_action('petgo_cl_op', function ($op, $uid) {
    if ($op !== 'pay') {
        return;
    }
    $oid = (int) petgo_p('order');
    $pid = (int) petgo_o($oid, 'pet');
    if (get_post_type($oid) !== 'petgo_order' || !petgo_cl_owns($uid, $pid)) {
        petgo_cl_json(false, array('msg' => petgo_site_l('Заказ не найден.')));
    }
    $url = petgo_pay_link($oid, $uid);
    petgo_cl_json($url !== '', array('url' => $url, 'msg' => $url === '' ? petgo_site_l('Оплата онлайн пока недоступна — оплатите удобным способом, как обычно.') : ''));
}, 5, 2);
