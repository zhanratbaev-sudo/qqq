<?php
if (!defined('ABSPATH')) {
    exit;
}

/* ============================================================
   41.1 FREEDOM PAY — приём оплаты картой, Apple Pay, Google Pay
   1. Клиент нажимает «Оплатить онлайн» → сайт создаёт платёж (init_payment.php) и открывает страницу Freedom Pay.
   2. Клиент платит → Freedom Pay присылает уведомление на /wp-json/petgo/v1/pay/freedom (Result URL).
   3. Сайт проверяет подпись (pg_sig) секретным ключом и сумму → отмечает заказ «Оплачен онлайн» и отвечает
      банку XML с подписью. Без верной подписи заказ оплаченным не становится.
   Подпись Freedom Pay: md5( имя_скрипта ; значения параметров по алфавиту ключей ; секретный_ключ ).
   ============================================================ */

function petgo_fp_api() {
    return 'https://' . (string) apply_filters('petgo_fp_host', 'api.freedompay.kz');
}

function petgo_fp_on() {
    return petgo_pay_provider() === 'freedom' && get_option('petgo_pay_key', '') !== '' && get_option('petgo_pay_secret', '') !== '';
}

/* вложенные параметры раскладываются в один ряд (так считает Freedom Pay) */
function petgo_fp_flat($a, $pre = '') {
    $o = array();
    foreach ($a as $k => $v) {
        $kk = $pre . $k;
        if (is_array($v)) {
            $o = array_merge($o, petgo_fp_flat($v, $kk));
        } else {
            $o[$kk] = (string) $v;
        }
    }
    return $o;
}

function petgo_fp_sig($script, $params, $secret) {
    unset($params['pg_sig']);
    ksort($params);
    $vals = array();
    foreach ($params as $v) {
        $vals[] = is_array($v) ? implode(';', petgo_fp_flat($v)) : (string) $v;
    }
    return md5(implode(';', array_merge(array($script), $vals, array($secret))));
}

function petgo_fp_salt() {
    return wp_generate_password(16, false);
}

/* создать платёж: вернуть ссылку на страницу оплаты (или '' и причину в petgo_pay_err) */
function petgo_fp_init($order_ref, $amount, $desc, $extra = array()) {
    $secret = (string) get_option('petgo_pay_secret', '');
    $p = array_merge(array(
        'pg_merchant_id' => (string) get_option('petgo_pay_key', ''),
        'pg_order_id'    => (string) $order_ref,
        'pg_amount'      => (string) (int) $amount,
        'pg_currency'    => 'KZT',
        'pg_description' => mb_substr($desc, 0, 250),
        'pg_salt'        => petgo_fp_salt(),
        'pg_language'    => petgo_site_lang() === 'en' ? 'en' : (petgo_site_lang() === 'kz' ? 'kz' : 'ru'),
        'pg_result_url'  => petgo_pay_hook_url('freedom'),
        'pg_request_method' => 'POST',
        'pg_success_url' => add_query_arg('pay', 'ok', petgo_site_url('account')),
        'pg_failure_url' => add_query_arg('pay', 'fail', petgo_site_url('account')),
        'pg_lifetime'    => '3600',
    ), $extra);
    if (get_option('petgo_pay_test', 1)) {
        $p['pg_testing_mode'] = '1';
    }
    $p['pg_sig'] = petgo_fp_sig('init_payment.php', $p, $secret);
    $r = wp_remote_post(petgo_fp_api() . '/init_payment.php', array('timeout' => 20, 'body' => $p));
    if (is_wp_error($r)) {
        set_transient('petgo_pay_err', 'нет связи с Freedom Pay (' . $r->get_error_message() . ')', 300);
        return '';
    }
    $body = (string) wp_remote_retrieve_body($r);
    $x    = function_exists('simplexml_load_string') ? @simplexml_load_string($body) : false; // phpcs:ignore
    if (!$x || (string) $x->pg_status !== 'ok' || (string) $x->pg_redirect_url === '') {
        $err = $x ? trim((string) $x->pg_error_description . ' ' . (string) $x->pg_error_code) : mb_substr(wp_strip_all_tags($body), 0, 200);
        set_transient('petgo_pay_err', $err !== '' ? $err : 'ответ Freedom Pay не распознан', 300);
        petgo_audit('pay_err', 'freedom init ' . $order_ref . ': ' . $err, 0);
        return '';
    }
    /* ответ тоже подписан — проверяем */
    $rx = array();
    foreach ($x->children() as $k => $v) {
        $rx[(string) $k] = (string) $v;
    }
    if (isset($rx['pg_sig']) && !hash_equals(petgo_fp_sig('init_payment.php', $rx, $secret), $rx['pg_sig'])) {
        set_transient('petgo_pay_err', 'подпись ответа не совпала — проверьте секретный ключ', 300);
        return '';
    }
    return (string) $x->pg_redirect_url;
}

/* «Оплатить онлайн» по заказу */
add_filter('petgo_pay_link', function ($url, $oid, $amount, $uid) {
    if ($url !== '' || !petgo_fp_on()) {
        return $url;
    }
    $n    = count(petgo_pay_group($oid));
    $desc = 'PetGo: ' . (petgo_o($oid, 'service') === 'walk' ? 'выгул' : ($n > 1 ? 'неделя визитов' : 'визит')) . ', ' . petgo_pet_name($oid) . ', ' . wp_date('d.m H:i', (int) petgo_o($oid, 'ts'), petgo_tz());
    $u    = get_userdata((int) $uid);
    $ph   = preg_replace('/\D/', '', (string) get_user_meta((int) $uid, 'petgo_phone', true));
    $ex   = array();
    if (strlen($ph) >= 11) {
        $ex['pg_user_phone'] = $ph;
    }
    if ($u && is_email($u->user_email) && strpos($u->user_email, '@petgo.local') === false) {
        $ex['pg_user_contact_email'] = $u->user_email;
    }
    /* номер платежа: заказ + попытка (банк не принимает один номер дважды) */
    $try = (int) get_post_meta($oid, '_pay_try', true) + 1;
    update_post_meta($oid, '_pay_try', $try);
    return petgo_fp_init($oid . '-' . $try, $amount, $desc, $ex);
}, 10, 4);

add_filter('petgo_pay_check', function ($url, $amount) {
    if ($url !== '' || petgo_pay_provider() !== 'freedom') {
        return $url;
    }
    if (!petgo_fp_on()) {
        set_transient('petgo_pay_err', 'укажите ID магазина и секретный ключ', 300);
        return '';
    }
    return petgo_fp_init('check-' . time(), $amount, 'PetGo: проверка подключения');
}, 10, 2);

/* ответ банку: XML с подписью; status — ok (принять) или rejected (отказать, банк вернёт деньги) */
function petgo_fp_reply($script, $status, $desc) {
    $r = array('pg_status' => $status, 'pg_description' => $desc, 'pg_salt' => petgo_fp_salt());
    $r['pg_sig'] = petgo_fp_sig($script, $r, (string) get_option('petgo_pay_secret', ''));
    $x = '<?xml version="1.0" encoding="utf-8"?><response>';
    foreach ($r as $k => $v) {
        $x .= '<' . $k . '>' . esc_html($v) . '</' . $k . '>';
    }
    return $x . '</response>';
}

/* уведомление Freedom Pay об оплате */
add_filter('petgo_pay_verify', function ($res, $provider, $req) {
    if ($provider !== 'freedom' || !petgo_fp_on()) {
        return $res;
    }
    $p = $req->get_body_params();
    if (!$p) {
        $p = $req->get_query_params();
    }
    $p = is_array($p) ? wp_unslash($p) : array();
    /* имя скрипта для подписи — последняя часть адреса уведомления */
    $script = 'freedom';
    $sig    = isset($p['pg_sig']) ? (string) $p['pg_sig'] : '';
    if ($sig === '' || !hash_equals(petgo_fp_sig($script, $p, (string) get_option('petgo_pay_secret', '')), $sig)) {
        petgo_audit('pay_err', 'freedom: неверная подпись уведомления', 0);
        return null;
    }
    $ref = isset($p['pg_order_id']) ? (string) $p['pg_order_id'] : '';
    $oid = (int) strtok($ref, '-');
    /* проверка подключения из настроек — заказа нет, просто подтверждаем */
    if (strpos($ref, 'check-') === 0) {
        return array('order' => 0, 'paid' => false, 'reply_xml' => petgo_fp_reply($script, 'ok', 'Проверка'));
    }
    if (!$oid || get_post_type($oid) !== 'petgo_order') {
        return array('order' => -1, 'paid' => false, 'reply_xml' => petgo_fp_reply($script, 'rejected', 'Заказ не найден'));
    }
    $paid = isset($p['pg_result']) && (string) $p['pg_result'] === '1';
    $sum  = isset($p['pg_amount']) ? (int) round((float) $p['pg_amount']) : 0;
    $due  = petgo_pay_due($oid);
    if ($paid && petgo_pay_status($oid) === 'paid') {
        return array('order' => $oid, 'paid' => false, 'reply_xml' => petgo_fp_reply($script, 'ok', 'Уже оплачен'));
    }
    if ($paid && $sum < $due) {
        petgo_audit('pay_err', 'freedom: сумма ' . $sum . ' меньше ' . $due . ' (заказ ' . $oid . ')', 0);
        return array('order' => $oid, 'paid' => false, 'reply_xml' => petgo_fp_reply($script, 'rejected', 'Неверная сумма'));
    }
    if (!$paid) {
        foreach (petgo_pay_group($oid) as $id) {
            if (petgo_pay_status($id) === 'pending') {
                update_post_meta($id, '_pay', 'unpaid');
            }
        }
    }
    return array('order' => $oid, 'paid' => $paid, 'tx' => isset($p['pg_payment_id']) ? (string) $p['pg_payment_id'] : '', 'amount' => $sum, 'reply_xml' => petgo_fp_reply($script, 'ok', $paid ? 'Оплата принята' : 'Отказ учтён'));
}, 10, 3);
