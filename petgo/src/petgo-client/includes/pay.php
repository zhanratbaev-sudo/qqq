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
   41.1: встроен модуль Freedom Pay (pay-freedom.php). Ключи вводятся в кабинете: «Настройки» → «Оплата онлайн».
   Другой банк — такой же небольшой модуль по его документации: два фильтра ниже. Пока провайдера нет — всё работает как раньше (оплата зооняне / переводом).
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
    $p = petgo_pay_provider();
    if ($p === 'freedom') {
        return function_exists('petgo_fp_on') && petgo_fp_on();
    }
    return $p !== '' && has_filter('petgo_pay_link');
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

/* заказы одной записи (неделя визитов — 7 заказов): оплачиваются одним платежом */
function petgo_pay_group($oid) {
    $sid = (int) get_post_meta((int) $oid, '_series', true);
    if (!$sid) {
        return array((int) $oid);
    }
    $ids = get_posts(array('post_type' => 'petgo_order', 'post_status' => 'publish', 'numberposts' => 20, 'fields' => 'ids', 'meta_key' => '_series', 'meta_value' => $sid, 'orderby' => 'ID', 'order' => 'ASC'));
    return $ids ? array_map('intval', $ids) : array((int) $oid);
}

/* сколько осталось оплатить по записи (без отменённых и уже оплаченных) */
function petgo_pay_due($oid) {
    $sum = 0;
    foreach (petgo_pay_group($oid) as $id) {
        if (petgo_pay_status($id) !== 'paid' && petgo_o($id, 'status') !== 'cancelled') {
            $sum += petgo_order_price($id);
        }
    }
    return $sum;
}

/* оплачено: отметка у всех заказов записи, уведомление офису и сообщение клиенту */
function petgo_pay_mark($oid, $tx, $amount, $provider) {
    if (get_post_type($oid) !== 'petgo_order') {
        return false;
    }
    $done = 0;
    foreach (petgo_pay_group($oid) as $id) {
        if (petgo_pay_status($id) === 'paid' || petgo_o($id, 'status') === 'cancelled') {
            continue;
        }
        update_post_meta($id, '_pay', 'paid');
        update_post_meta($id, '_pay_tx', sanitize_text_field((string) $tx));
        update_post_meta($id, '_pay_by', sanitize_key((string) $provider));
        update_post_meta($id, '_pay_at', time());
        $done++;
    }
    if (!$done) {
        return false;
    }
    update_post_meta($oid, '_pay_sum', (int) $amount);
    petgo_audit('pay', 'order=' . (int) $oid . ' sum=' . (int) $amount . ' ' . $provider . ' tx=' . $tx, 0);
    petgo_push_notify(petgo_push_users(array('owner', 'admin', 'manager')), 'Оплата онлайн', petgo_pet_name($oid) . ' · ' . petgo_money((int) $amount), petgo_page_url(array('pg' => 'orders', 'o' => (int) $oid)));
    $uid = (int) get_post_meta((int) petgo_o($oid, 'pet'), '_client', true);
    if ($uid) {
        petgo_cl_sys($uid, sprintf('Оплата %s получена. Спасибо!', petgo_money((int) $amount)));
    }
    do_action('petgo_paid', (int) $oid, (int) $amount, $provider);
    return true;
}

/* ссылка на оплату записи (пусто — оплата онлайн не подключена или уже оплачено) */
function petgo_pay_link($oid, $uid) {
    if (!petgo_pay_on()) {
        return '';
    }
    $sum = petgo_pay_due($oid);
    if ($sum <= 0) {
        return '';
    }
    $url = (string) apply_filters('petgo_pay_link', '', (int) $oid, $sum, (int) $uid);
    if ($url !== '') {
        foreach (petgo_pay_group($oid) as $id) {
            if (petgo_pay_status($id) === 'unpaid') {
                update_post_meta($id, '_pay', 'pending');
            }
        }
    }
    return $url;
}

/* адрес, куда банк сообщает об оплате */
function petgo_pay_hook_url($provider) {
    return rest_url('petgo/v1/pay/' . sanitize_key($provider));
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
            if (!is_array($r) || !isset($r['order'])) {
                return new WP_REST_Response(array('ok' => false), 400);
            }
            if (!empty($r['paid']) && (int) $r['order'] > 0) {
                petgo_pay_mark((int) $r['order'], isset($r['tx']) ? $r['tx'] : '', isset($r['amount']) ? (int) $r['amount'] : petgo_pay_due((int) $r['order']), $p);
            }
            /* банк ждёт свой ответ (у Freedom Pay — XML с подписью) */
            if (isset($r['reply_xml'])) {
                while (ob_get_level()) {
                    ob_end_clean();
                }
                status_header(200);
                header('Content-Type: application/xml; charset=utf-8');
                echo $r['reply_xml']; // phpcs:ignore
                exit;
            }
            return new WP_REST_Response(array('ok' => true), 200);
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
    if (petgo_pay_due($oid) <= 0) {
        petgo_cl_json(false, array('msg' => petgo_site_l('Этот заказ уже оплачен.')));
    }
    $url = petgo_pay_link($oid, $uid);
    petgo_cl_json($url !== '', array('url' => $url, 'msg' => $url === '' ? petgo_site_l('Оплата онлайн сейчас недоступна — попробуйте позже или оплатите удобным способом.') : ''));
}, 5, 2);

/* ============================================================
   НАСТРОЙКИ: «Настройки» → «Оплата онлайн» (только администратор)
   ============================================================ */
add_filter('petgo_settings_rows', function ($rows) {
    if (petgo_can('admin')) {
        $on     = petgo_pay_provider() !== '';
        $rows[] = array('icon' => 'wallet', 'title' => 'Оплата онлайн', 'sub' => $on ? 'Включена · ' . petgo_pay_provider_name(petgo_pay_provider()) : 'Выключена', 'url' => petgo_page_url(array('pg' => 'pay')));
    }
    return $rows;
});

function petgo_pay_providers() {
    return (array) apply_filters('petgo_pay_providers', array('freedom' => 'Freedom Pay'));
}

function petgo_pay_provider_name($k) {
    $p = petgo_pay_providers();
    return isset($p[$k]) ? $p[$k] : $k;
}

add_filter('petgo_app_title', function ($t, $pg) {
    return $pg === 'pay' ? 'Оплата онлайн' : $t;
}, 10, 2);

/* 42.13: секретный ключ оплаты хранится в базе зашифрованным (libsodium). Ключ шифрования берётся
   из солей wp-config.php, а не из базы: утёкшая копия базы ключа не раскрывает */
function petgo_seal_key() {
    return hash('sha256', wp_salt('secure_auth') . '|petgo-seal', true);
}
function petgo_seal($s) {
    $s = (string) $s;
    if ($s === '' || !function_exists('sodium_crypto_secretbox')) {
        return $s;
    }
    $n = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    return 'pgs1:' . base64_encode($n . sodium_crypto_secretbox($s, $n, petgo_seal_key()));
}
function petgo_unseal($s) {
    $s = (string) $s;
    if (strpos($s, 'pgs1:') !== 0) {
        return $s;
    }
    $b = base64_decode(substr($s, 5), true);
    if ($b === false || strlen($b) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES || !function_exists('sodium_crypto_secretbox_open')) {
        return '';
    }
    $o = sodium_crypto_secretbox_open(substr($b, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), substr($b, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), petgo_seal_key());
    return $o === false ? '' : $o;
}
function petgo_pay_secret() {
    return petgo_unseal((string) get_option('petgo_pay_secret', ''));
}
/* старый ключ, сохранённый открытым текстом, один раз шифруется */
add_action('admin_init', function () {
    $v = (string) get_option('petgo_pay_secret', '');
    if ($v !== '' && strpos($v, 'pgs1:') !== 0 && function_exists('sodium_crypto_secretbox')) {
        update_option('petgo_pay_secret', petgo_seal($v), false);
    }
});

add_filter('petgo_app_page', function ($done, $pg) {
    if ($done || $pg !== 'pay' || !petgo_can('admin')) {
        return $done;
    }
    $pv  = petgo_pay_provider();
    $mid = (string) get_option('petgo_pay_key', '');
    $sec = petgo_pay_secret();
    echo '<div class="pgn">';
    echo petgo_form_open('pay_save', 'class="pgc-card pgn-pad pgn-rates"');
    echo '<label class="pgn-l"><span>Платёжная система</span><select name="provider"><option value="">Выключено — оплата как раньше</option>';
    foreach (petgo_pay_providers() as $k => $n) {
        echo '<option value="' . esc_attr($k) . '"' . selected($pv, $k, false) . '>' . esc_html($n) . '</option>';
    }
    echo '<option value="" disabled>Kaspi.kz — скоро</option></select></label>';
    echo '<label class="pgn-l"><span>ID магазина (merchant ID)</span><input type="text" name="key" value="' . esc_attr($mid) . '" autocomplete="off" inputmode="numeric"></label>';
    echo '<label class="pgn-l"><span>Секретный ключ' . ($sec !== '' ? ' (сохранён: ••••' . esc_html(substr($sec, -4)) . ')' : '') . '</span><input type="password" name="secret" value="" autocomplete="new-password" placeholder="' . esc_attr($sec !== '' ? 'Оставьте пустым, чтобы не менять' : 'Ключ для приёма платежей') . '"></label>';
    echo '<label class="pgc-ck"><input type="checkbox" name="test" value="1"' . checked((bool) get_option('petgo_pay_test', 1), true, false) . '> <span>Тестовый режим (деньги не списываются)</span></label>';
    echo '<button class="pgc-btn" type="submit">Сохранить</button></form>';
    if ($pv !== '') {
        echo '<div class="pgc-card pgn-pad"><b>Адрес для уведомлений об оплате</b><p class="mu">Укажите его в личном кабинете ' . esc_html(petgo_pay_provider_name($pv)) . ' (Result URL), если банк попросит:</p><p><code style="word-break:break-all">' . esc_html(petgo_pay_hook_url($pv)) . '</code></p>';
        echo '<p class="mu">Сайт сам передаёт этот адрес в каждом платеже. Ключи хранятся только на сервере сайта.</p></div>';
        echo petgo_form_open('pay_check', 'class="pgc-card pgn-pad"') . '<b>Проверить подключение</b><p class="mu">Сайт создаст тестовый платёж на 100 ₸ и откроет страницу оплаты. В тестовом режиме деньги не списываются.</p><button class="pgc-btn sec" type="submit">Проверить</button></form>';
    }
    echo '<div class="pgc-card pgn-pad"><b>Как это работает</b><p class="mu">После заказа клиент видит «Оплатить онлайн» (и в карточке заказа). Оплата прошла — заказ отмечается «Оплачен онлайн», вам приходит уведомление, клиенту — сообщение. Неделя визитов оплачивается одним платежом.</p></div>';
    echo '</div>';
    return true;
}, 10, 2);

add_action('admin_post_petgo_pay_save', function () {
    petgo_guard('admin');
    $pv = sanitize_key((string) petgo_p('provider'));
    update_option('petgo_pay_provider', isset(petgo_pay_providers()[$pv]) ? $pv : '', false);
    update_option('petgo_pay_key', trim(sanitize_text_field((string) petgo_p('key'))), false);
    $sec = trim((string) petgo_p('secret'));
    if ($sec !== '') {
        update_option('petgo_pay_secret', petgo_seal(sanitize_text_field($sec)), false);
    }
    update_option('petgo_pay_test', petgo_p('test') === '1' ? 1 : 0, false);
    petgo_audit('pay_settings', 'provider=' . $pv . ' test=' . (petgo_p('test') === '1' ? 1 : 0), get_current_user_id());
    petgo_flash('Сохранено');
    petgo_back('pay');
});

/* проверка ключей: тестовый платёж на 100 ₸ без заказа */
add_action('admin_post_petgo_pay_check', function () {
    petgo_guard('admin');
    $url = petgo_pay_provider() !== '' ? (string) apply_filters('petgo_pay_check', '', 100) : '';
    if ($url === '') {
        $err = (string) get_transient('petgo_pay_err');
        petgo_flash('Не получилось: ' . ($err !== '' ? $err : 'проверьте ID магазина и ключ'), false);
        petgo_back('pay');
    }
    wp_redirect($url); // phpcs:ignore — страница оплаты банка
    exit;
});
