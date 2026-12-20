<?php
if (!defined('ABSPATH')) {
    exit;
}

/* ============================================================
   41.0 ПРИЛОЖЕНИЕ ЗООНЯНИ: нижнее меню на всю ширину — Заказы · Выполненные · Взять · Доход · Профиль
   - «Профиль»: фото, «О себе» (видно на сайте), график по неделям, адрес на карте, до скольких кг, породы.
   - «Доход»: сколько заработано (сегодня, неделя, месяц), график по дням, список заказов.
   - «Взять»: заказы без зооняни, которые можно взять себе (клиент согласился на любую свободную зооняню).
   - «Для зоонянь»: объявления и опросы от администратора.
   Для администратора: «Доход зоонянь» (таблица как в Excel + выгрузка) и «Для зоонянь» (объявления, опросы, ответы).
   ============================================================ */

/* ставки: за час прогулки и за визит */
function petgo_rate_hour() {
    return max(0, (int) get_option('petgo_rate_hour', 2600));
}

function petgo_rate_visit() {
    return max(0, (int) get_option('petgo_rate_visit', 2600));
}

function petgo_money($n) {
    return number_format((int) $n, 0, '', "\u{00A0}") . "\u{00A0}₸";
}

/* заработок зооняни за заказ: прогулка — ставка × заказанные часы (сколько выбрал клиент, а не сколько гуляли), визит — ставка за визит.
   Записывается в заказ при завершении: если ставку потом поменяют, старые заказы не пересчитываются */
function petgo_order_earn($oid) {
    $e = get_post_meta($oid, '_earn', true);
    if ($e !== '' && $e !== false) {
        return (int) $e;
    }
    return petgo_order_earn_calc($oid);
}

function petgo_order_earn_calc($oid) {
    if (petgo_o($oid, 'service') === 'walk') {
        return (int) round(petgo_rate_hour() * max(60, (int) petgo_o($oid, 'dur')) / 60);
    }
    return petgo_rate_visit();
}

function petgo_order_hours($oid) {
    return petgo_o($oid, 'service') === 'walk' ? max(60, (int) petgo_o($oid, 'dur')) / 60 : 0;
}

add_action('petgo_order_event', function ($oid, $ev) {
    if ($ev === 'done' && get_post_meta($oid, '_earn', true) === '') {
        update_post_meta($oid, '_earn', petgo_order_earn_calc($oid));
    }
}, 5, 2);

/* выполненные заказы (завершены или подтверждены) за период; $uid = 0 — все зооняни */
function petgo_earn_orders($from, $to, $uid = 0) {
    $mq = array('relation' => 'AND',
        array('key' => '_status', 'value' => array('done', 'confirmed'), 'compare' => 'IN'),
        array('key' => '_ts', 'value' => array((int) $from, (int) $to), 'compare' => 'BETWEEN', 'type' => 'NUMERIC'),
    );
    if ($uid) {
        $mq[] = array('key' => '_nanny', 'value' => (int) $uid);
    }
    $os = petgo_orders(array('numberposts' => -1, 'meta_query' => $mq));
    usort($os, 'petgo_cmp_ts_desc');
    return $os;
}

function petgo_day_start($ts = null) {
    $d = new DateTime('@' . (int) ($ts === null ? time() : $ts));
    $d->setTimezone(petgo_tz());
    $d->setTime(0, 0, 0);
    return $d->getTimestamp();
}

/* ---------- значки для новых пунктов ---------- */
add_filter('petgo_icon_svg', function ($svg, $n) {
    $P = array(
        'wallet' => '<rect x="3" y="6" width="18" height="14" rx="3"/><path d="M3 10h18M16 15h2"/><path d="M6 6l9-3 1.5 3"/>',
        'jobs'   => '<rect x="3.5" y="7" width="17" height="13" rx="2.5"/><path d="M9 7V5.5A1.5 1.5 0 0 1 10.5 4h3A1.5 1.5 0 0 1 15 5.5V7M3.5 12.5h17"/>',
        'info'   => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
        'zone'   => '<path d="M4 7l5-3 6 3 5-3v13l-5 3-6-3-5 3z" stroke-dasharray="2.5 2.5"/>',
        'clock'  => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'sheet'  => '<rect x="3.5" y="4" width="17" height="16" rx="2"/><path d="M3.5 9h17M3.5 14h17M9 4v16M15 4v16"/>',
    );
    return isset($P[$n]) ? petgo_svg($P[$n]) : $svg;
}, 10, 2);

/* ---------- меню зооняни ---------- */
add_filter('petgo_nanny_nav', function ($items) {
    if (isset($items['done'])) {
        $items['done'][0] = 'Выполнено';
    }
    $items['jobs'] = array('Взять', petgo_page_url(array('pg' => 'jobs')), 'jobs', 'm');
    $items['earn'] = array('Доход', petgo_page_url(array('pg' => 'earn')), 'wallet', 'm');
    $items['me']   = array('Профиль', petgo_page_url(array('pg' => 'me')), 'user', 'm');
    return $items;
});

add_filter('petgo_nav_badge', function ($n, $k) {
    if ($k === 'me' && petgo_is_nanny()) {
        return $n + petgo_ninfo_unread(get_current_user_id());
    }
    if ($k === 'jobs' && petgo_is_nanny()) {
        return $n + count(petgo_jobs_for(get_current_user_id()));
    }
    return $n;
}, 10, 2);

/* ---------- администратору: «Доход зоонянь» и «Для зоонянь» ---------- */
add_filter('petgo_nav_items', function ($items, $adm) {
    if ($adm && petgo_can('admin')) {
        $items['payroll'] = array('Доход зоонянь', petgo_page_url(array('pg' => 'payroll')), 'sheet', 'd');
    }
    if ($adm) {
        $items['ninfo'] = array('Для зоонянь', petgo_page_url(array('pg' => 'ninfo')), 'info', 'd');
    }
    return $items;
}, 10, 2);

add_filter('petgo_app_title', function ($t, $pg) {
    $m = array('me' => 'Профиль', 'earn' => 'Доход', 'jobs' => 'Взять заказ', 'info' => 'Для зоонянь', 'payroll' => 'Доход зоонянь', 'ninfo' => 'Для зоонянь', 'sched' => 'График');
    return isset($m[$pg]) ? $m[$pg] : $t;
}, 10, 2);

add_filter('petgo_app_page', function ($done, $pg) {
    if ($done) {
        return $done;
    }
    if ($pg === 'me' && petgo_can('worker')) {
        petgo_page_nn_me();
        return true;
    }
    if ($pg === 'earn' && petgo_can('worker')) {
        petgo_page_nn_earn();
        return true;
    }
    if ($pg === 'jobs' && petgo_can('worker')) {
        petgo_page_nn_jobs();
        return true;
    }
    if ($pg === 'info' && petgo_can('worker')) {
        petgo_page_nn_info();
        return true;
    }
    if ($pg === 'payroll' && petgo_can('admin')) {
        petgo_page_payroll();
        return true;
    }
    if ($pg === 'ninfo' && petgo_can('office')) {
        petgo_page_ninfo();
        return true;
    }
    return false;
}, 10, 2);

/* стили страниц 41.0 */
add_filter('petgo_head_extra', function ($h) {
    return $h . '<link rel="stylesheet" href="' . esc_url(petgo_asset_url('nanny.css')) . '"><script src="' . esc_url(petgo_asset_url('nanny.js')) . '" defer></script>';
});

/* ============================================================
   ПРОФИЛЬ ЗООНЯНИ
   ============================================================ */
function petgo_nn_edit_uid() {
    $me  = get_current_user_id();
    $uid = isset($_GET['uid']) ? (int) $_GET['uid'] : $me;
    if ($uid !== $me && !petgo_can('office')) {
        $uid = $me;
    }
    return $uid;
}

function petgo_leaflet_urls() {
    $js  = petgo_asset_url('leaflet/leaflet.js');
    $css = petgo_asset_url('leaflet/leaflet.css');
    if (petgo_asset_where('leaflet/leaflet.js') === PETGO_FILE && !is_readable(dirname(PETGO_FILE) . '/assets/leaflet/leaflet.js')) {
        $js  = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
        $css = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
    }
    return array('js' => $js, 'css' => $css);
}

function petgo_week_monday($ymd = '') {
    try {
        $d = new DateTime($ymd !== '' ? $ymd : 'now', petgo_tz());
    } catch (Exception $e) {
        $d = new DateTime('now', petgo_tz());
    }
    $d->setTime(0, 0, 0);
    $d->modify('-' . ((int) $d->format('N') - 1) . ' day');
    return $d;
}

function petgo_time_opts($sel) {
    $h = '';
    for ($m = petgo_work_open(); $m <= petgo_work_close(); $m += 30) {
        $h .= '<option value="' . petgo_hm($m) . '"' . selected((int) $sel, $m, false) . '>' . petgo_hm($m) . '</option>';
    }
    return $h;
}

function petgo_page_nn_me() {
    $uid = petgo_nn_edit_uid();
    $u   = get_userdata($uid);
    if (!$u) {
        echo '<p class="mu">Нет доступа</p>';
        return;
    }
    $own   = $uid === get_current_user_id();
    $nanny = petgo_role_of($u) === 'nanny';
    $q     = $own ? array() : array('uid' => $uid);
    echo '<div class="pgn">';
    /* шапка: фото, имя, уровень */
    $rv   = function_exists('petgo_nanny_rating') ? petgo_nanny_rating($uid) : array(0, 0);
    $done = count(petgo_orders(array('numberposts' => -1, 'meta_query' => array('relation' => 'AND', array('key' => '_nanny', 'value' => $uid), array('key' => '_status', 'value' => 'confirmed')))));
    $lvl  = petgo_nn_level($done, (float) $rv[0], (int) $rv[1]);
    echo '<div class="pgc-card pgn-hero">' . petgo_av(petgo_user_avatar_url($uid), $u->display_name, 'lg') . '<div><b>' . esc_html($u->display_name) . ($lvl ? ' <span class="pgn-chk" title="' . esc_attr(petgo_nn_level_text($lvl)) . '">' . str_repeat('✓', $lvl) . '</span>' : '') . '</b><small>' . esc_html(($rv[1] ? '★ ' . number_format((float) $rv[0], 1, ',', '') . ' · ' . (int) $rv[1] . ' отз. · ' : '') . 'выполнено ' . $done) . '</small>';
    if ($own) {
        echo '<button type="button" class="pgn-lnk" data-open="pgc-m-prof">Фото, имя, телефон ›</button>';
    }
    echo '</div></div>';

    if ($own) {
        $un = petgo_ninfo_unread($uid);
        echo '<a class="pgc-card pgn-row" href="' . esc_url(petgo_page_url(array('pg' => 'info'))) . '"><span class="pgn-ri">' . petgo_icon('info') . '</span><span class="pgn-rt"><b>Для зоонянь</b><small>Объявления и опросы от PetGo</small></span>' . ($un ? '<i class="pgc-bd">' . (int) $un . '</i>' : '') . petgo_icon('right') . '</a>';
        echo '<a class="pgc-card pgn-row" href="' . esc_url(petgo_page_url(array('pg' => 'badge'))) . '"><span class="pgn-ri">' . petgo_icon('idcard') . '</span><span class="pgn-rt"><b>Мой бейдж</b><small>ID-карта сотрудника для клиента</small></span>' . petgo_icon('right') . '</a>';
    }
    if (!$nanny) {
        echo '<p class="mu">График, адрес и породы заполняют зооняни.</p></div>';
        return;
    }

    /* «О себе», вес, породы, адрес */
    $geo = petgo_nn_geo($uid);
    $ll  = petgo_leaflet_urls();
    echo petgo_form_open('nn_save', 'class="pgn-form" data-pgn-form') . '<input type="hidden" name="uid" value="' . (int) $uid . '">';
    echo '<h3 class="pgn-h">О себе <small>— видно клиентам на сайте</small></h3><div class="pgc-card pgn-pad"><textarea name="bio" rows="4" maxlength="400" placeholder="Например: люблю собак, 3 года опыта, у меня свой лабрадор. Гуляю в Бостандыкском районе.">' . esc_textarea((string) get_user_meta($uid, 'petgo_bio', true)) . '</textarea></div>';

    echo '<h3 class="pgn-h">С какими собаками гуляю</h3><div class="pgc-card pgn-pad">';
    $kg = petgo_nn_kg($uid);
    echo '<label class="pgn-l"><span>До какого веса</span><select name="kg"><option value="0"' . selected($kg, 0, false) . '>Любой вес</option>';
    foreach (array(5, 10, 15, 20, 25, 30, 40, 50, 60) as $k) {
        echo '<option value="' . $k . '"' . selected($kg, $k, false) . '>до ' . $k . ' кг</option>';
    }
    echo '</select></label>';
    /* 42.3: породы выбираются из списка (без ввода текста): «хочу гулять» и «не гуляю». Оба поля необязательные */
    echo petgo_nn_breed_pick('breeds', 'Хочу гулять с породами', petgo_nn_breeds($uid), 'Если выбрать — вам будут предлагать только эти породы. Пусто — любые.');
    echo petgo_nn_breed_pick('breeds_no', 'Не гуляю с породами', petgo_nn_breeds_no($uid), 'Собак этих пород вам не предложат.');
    echo '</div>';

    echo '<h3 class="pgn-h">Мой адрес <small>— клиентам рядом вы показываетесь первой</small></h3><div class="pgc-card pgn-pad"><div class="pgn-map" data-pgn-map data-js="' . esc_attr($ll['js']) . '" data-css="' . esc_attr($ll['css']) . '"' . ($geo ? ' data-lat="' . esc_attr($geo[0]) . '" data-lng="' . esc_attr($geo[1]) . '"' : '') . '></div>';
    echo '<input type="hidden" name="lat" value="' . esc_attr($geo ? $geo[0] : '') . '"><input type="hidden" name="lng" value="' . esc_attr($geo ? $geo[1] : '') . '">';
    echo '<div class="pgn-maprow"><button type="button" class="pgc-btn sec sm" data-pgn-locate>' . petgo_icon('pin') . 'Где я сейчас</button><span class="mu" data-pgn-geo>' . esc_html($geo ? 'Точка отмечена' : 'Нажмите на карту, чтобы отметить') . '</span></div>';
    echo '<input type="text" name="addr" maxlength="160" placeholder="Район или ориентир (необязательно)" value="' . esc_attr((string) get_user_meta($uid, 'petgo_nn_addr', true)) . '"></div>';
    echo '<button type="submit" class="pgc-btn wide lg">Сохранить</button></form>';

    /* график по неделям */
    $wk  = isset($_GET['wk']) ? sanitize_text_field(wp_unslash($_GET['wk'])) : '';
    $mon = petgo_week_monday($wk);
    $cur = petgo_week_monday();
    if ($mon < $cur) {
        $mon = $cur;
    }
    $prev = clone $mon;
    $prev->modify('-7 day');
    $next = clone $mon;
    $next->modify('+7 day');
    $end  = clone $mon;
    $end->modify('+6 day');
    $M    = petgo_months();
    $WD   = array(1 => 'Понедельник', 'Вторник', 'Среда', 'Четверг', 'Пятница', 'Суббота', 'Воскресенье');
    echo '<h3 class="pgn-h" id="sched">Когда я свободна <small>— клиенты видят вас только в это время</small></h3>';
    echo '<div class="pgn-wk">' . ($mon > $cur ? '<a class="pgc-iconb" href="' . esc_url(petgo_page_url(array_merge($q, array('pg' => 'me', 'wk' => $prev->format('Y-m-d'))))) . '#sched" aria-label="Предыдущая неделя">' . petgo_svg('<path d="M15 6l-6 6 6 6"/>') . '</a>' : '<span class="pgc-iconb off"></span>');
    echo '<b>' . esc_html((int) $mon->format('j') . ' ' . $M[1][(int) $mon->format('n') - 1] . ' – ' . (int) $end->format('j') . ' ' . $M[1][(int) $end->format('n') - 1]) . ($mon == $cur ? ' · эта неделя' : '') . '</b>';
    echo '<a class="pgc-iconb" href="' . esc_url(petgo_page_url(array_merge($q, array('pg' => 'me', 'wk' => $next->format('Y-m-d'))))) . '#sched" aria-label="Следующая неделя">' . petgo_svg('<path d="M9 6l6 6-6 6"/>') . '</a></div>';
    echo petgo_form_open('nn_sched', 'class="pgn-form"') . '<input type="hidden" name="uid" value="' . (int) $uid . '"><input type="hidden" name="wk" value="' . esc_attr($mon->format('Y-m-d')) . '"><div class="pgc-card pgn-days">';
    $today = wp_date('Y-m-d', time(), petgo_tz());
    for ($i = 0; $i < 7; $i++) {
        $d = clone $mon;
        $d->modify('+' . $i . ' day');
        $ymd = $d->format('Y-m-d');
        $x   = petgo_nn_day($uid, $ymd);
        $past = $ymd < $today;
        echo '<div class="pgn-day' . ($x['on'] ? '' : ' off') . ($past ? ' past' : '') . '" data-pgn-day><label class="pgn-dn"><input type="checkbox" name="on[' . $i . ']" value="1"' . checked($x['on'], 1, false) . ($past ? ' disabled' : '') . ' data-pgn-on><i></i><span><b>' . esc_html($WD[$i + 1]) . '</b><small>' . esc_html((int) $d->format('j') . ' ' . $M[1][(int) $d->format('n') - 1] . ($ymd === $today ? ' · сегодня' : '')) . '</small></span></label>';
        /* 42.15: часы дня — каждый час отмечается отдельно (нажали — выбран, ещё раз — убран) */
        $ch = '';
        for ($k = 0; $k < petgo_nn_slots(); $k++) {
            $a   = petgo_work_open() + $k * 60;
            $ch .= '<label class="pgn-hr"><input type="checkbox" name="h[' . $i . '][]" value="' . $k . '"' . checked(($x['m'] & (1 << $k)) > 0, true, false) . ($past ? ' disabled' : '') . ' data-pgn-hr><span>' . petgo_hm($a) . '</span></label>';
        }
        echo '<span class="pgn-offt">Выходной</span><span class="pgn-sum" data-pgn-sum></span>';
        if (!$past) {
            echo '<button type="button" class="pgn-all" data-pgn-all>Весь день</button>';
        }
        echo '<div class="pgn-hrs">' . $ch . '</div></div>';
    }
    /* 42.3: «Повторять каждую неделю» — внутри того же блока, состояние запоминается (по умолчанию включено) */
    $rep = get_user_meta($uid, 'petgo_nn_repeat', true);
    $rep = $rep === '' ? true : (bool) $rep;
    echo '<label class="pgn-rep"><span><b>Повторять каждую неделю</b><small>Выключено — только для этой недели</small></span><input type="checkbox" name="repeat" value="1"' . checked($rep, true, false) . '></label></div>';
    echo '<button type="submit" class="pgc-btn wide lg">Сохранить график</button><p class="mu pgn-note">Нажмите на час, чтобы отметить его, ещё раз — чтобы убрать. Каждый час — с указанного времени на час вперёд. Работаем с ' . petgo_hm(petgo_work_open()) . ' до ' . petgo_hm(petgo_work_close()) . '. Уже назначенные заказы график не отменяет.</p></form>';
    echo '</div>';
}

add_action('admin_post_petgo_nn_save', function () {
    petgo_guard('worker');
    $uid = (int) petgo_p('uid');
    if ($uid !== get_current_user_id() && !petgo_can('office')) {
        wp_die('403', '', array('response' => 403));
    }
    $u = get_userdata($uid);
    if (!$u || petgo_role_of($u) !== 'nanny') {
        petgo_fail('err_na', 'me');
    }
    update_user_meta($uid, 'petgo_bio', mb_substr(sanitize_textarea_field((string) petgo_p('bio')), 0, 400));
    update_user_meta($uid, 'petgo_nn_kg', max(0, min(100, (int) petgo_p('kg'))));
    foreach (array('breeds' => 'petgo_nn_breeds', 'breeds_no' => 'petgo_nn_breeds_no') as $fld => $meta) {
        $br = array();
        foreach ((array) petgo_p($fld, array()) as $b) {
            $b = mb_substr(sanitize_text_field((string) $b), 0, 60);
            if ($b !== '' && !in_array($b, $br, true)) {
                $br[] = $b;
            }
        }
        update_user_meta($uid, $meta, array_slice($br, 0, 60));
    }
    $la = petgo_p('lat');
    $lo = petgo_p('lng');
    if (is_numeric($la) && is_numeric($lo) && abs((float) $la) <= 90 && abs((float) $lo) <= 180) {
        update_user_meta($uid, 'petgo_nn_geo', array(round((float) $la, 5), round((float) $lo, 5)));
    }
    update_user_meta($uid, 'petgo_nn_addr', mb_substr(sanitize_text_field((string) petgo_p('addr')), 0, 160));
    if (function_exists('petgo_site_flush_cache')) {
        petgo_site_flush_cache();
    }
    petgo_bump();
    petgo_flash(petgo_t('ok_saved'));
    petgo_back('me', $uid !== get_current_user_id() ? array('uid' => $uid) : array());
});

add_action('admin_post_petgo_nn_sched', function () {
    petgo_guard('worker');
    $uid = (int) petgo_p('uid');
    if ($uid !== get_current_user_id() && !petgo_can('office')) {
        wp_die('403', '', array('response' => 403));
    }
    $mon   = petgo_week_monday((string) petgo_p('wk'));
    $on    = (array) petgo_p('on', array());
    $f     = (array) petgo_p('f', array());
    $t     = (array) petgo_p('t', array());
    $hrs   = (array) petgo_p('h', array());
    $today = wp_date('Y-m-d', time(), petgo_tz());
    $days  = petgo_nn_days($uid);
    $week  = petgo_nn_week($uid);
    $rep   = (bool) petgo_p('repeat');
    update_user_meta($uid, 'petgo_nn_repeat', $rep ? 1 : 0);
    for ($i = 0; $i < 7; $i++) {
        $d = clone $mon;
        $d->modify('+' . $i . ' day');
        $ymd = $d->format('Y-m-d');
        if ($ymd < $today) {
            continue;
        }
        $mask = 0;
        foreach ((array) (isset($hrs[$i]) ? $hrs[$i] : array()) as $k) {
            $k = (int) $k;
            if ($k >= 0 && $k < petgo_nn_slots()) {
                $mask |= 1 << $k;
            }
        }
        $x = petgo_nn_day_clean(array('on' => !empty($on[$i]), 'm' => $mask));
        if ($rep) {
            $week[$i + 1] = $x;
            unset($days[$ymd]);
        } else {
            $days[$ymd] = $x;
        }
    }
    /* прошедшие дни больше не нужны */
    foreach (array_keys($days) as $k) {
        if ($k < $today) {
            unset($days[$k]);
        }
    }
    update_user_meta($uid, 'petgo_nn_days', $days);
    if ($rep) {
        update_user_meta($uid, 'petgo_nn_week', $week);
    }
    petgo_bump();
    petgo_flash('График сохранён');
    petgo_back('me', array_merge(array('wk' => $mon->format('Y-m-d')), $uid !== get_current_user_id() ? array('uid' => $uid) : array()));
});

/* в карточке сотрудника у администратора — ссылка на профиль зооняни (график, адрес, породы) */
add_filter('petgo_staff_card_extra', function ($h, $u) {
    if ($u && petgo_role_of($u) === 'nanny') {
        $h .= '<a class="pgc-btn sec" href="' . esc_url(petgo_page_url(array('pg' => 'me', 'uid' => (int) $u->ID))) . '">' . petgo_icon('cal') . 'График, адрес и породы</a>';
    }
    return $h;
}, 10, 2);

/* ============================================================
   ДОХОД ЗООНЯНИ
   ============================================================ */
function petgo_page_nn_earn() {
    $uid = get_current_user_id();
    if (petgo_can('admin') && isset($_GET['uid'])) {
        $uid = (int) $_GET['uid'];
    }
    $t0    = petgo_day_start();
    $mon   = petgo_week_monday()->getTimestamp();
    $m0    = (new DateTime(wp_date('Y-m-01', time(), petgo_tz()), petgo_tz()))->getTimestamp();
    $per   = isset($_GET['p']) && in_array($_GET['p'], array('w', 'm', 'q'), true) ? $_GET['p'] : 'm';
    $from  = $per === 'w' ? $t0 - 6 * DAY_IN_SECONDS : ($per === 'm' ? $t0 - 29 * DAY_IN_SECONDS : $t0 - 89 * DAY_IN_SECONDS);
    $all   = petgo_earn_orders(min($from, $m0, $mon), $t0 + DAY_IN_SECONDS, $uid);
    $sum   = array('d' => 0, 'w' => 0, 'm' => 0, 'dn' => 0, 'wn' => 0, 'mn' => 0, 'wait' => 0);
    $bars  = array();
    $step  = $per === 'q' ? 7 : 1;
    $nb    = $per === 'w' ? 7 : ($per === 'm' ? 30 : 13);
    $start = $per === 'q' ? petgo_week_monday(wp_date('Y-m-d', $t0 - 84 * DAY_IN_SECONDS, petgo_tz()))->getTimestamp() : $from;
    for ($i = 0; $i < $nb; $i++) {
        $bars[$i] = 0;
    }
    foreach ($all as $o) {
        $ts = (int) petgo_o($o->ID, 'ts');
        $e  = petgo_order_earn($o->ID);
        if ($ts >= $t0) {
            $sum['d'] += $e;
            $sum['dn']++;
        }
        if ($ts >= $mon) {
            $sum['w'] += $e;
            $sum['wn']++;
        }
        if ($ts >= $m0) {
            $sum['m'] += $e;
            $sum['mn']++;
        }
        if (petgo_o($o->ID, 'status') === 'done') {
            $sum['wait'] += $e;
        }
        $i = (int) floor(($ts - $start) / ($step * DAY_IN_SECONDS));
        if ($i >= 0 && $i < $nb) {
            $bars[$i] += $e;
        }
    }
    echo '<div class="pgn">';
    echo '<div class="pgc-card pgn-earn"><small>Заработано в этом месяце</small><b>' . esc_html(petgo_money($sum['m'])) . '</b><span>' . (int) $sum['mn'] . ' ' . esc_html(petgo_plural_ru($sum['mn'], 'заказ', 'заказа', 'заказов')) . ($sum['wait'] ? ' · ' . esc_html(petgo_money($sum['wait'])) . ' ждут подтверждения' : '') . '</span></div>';
    echo '<div class="pgn-tiles"><div class="pgc-card"><small>Сегодня</small><b>' . esc_html(petgo_money($sum['d'])) . '</b><span>' . (int) $sum['dn'] . ' зак.</span></div><div class="pgc-card"><small>Эта неделя</small><b>' . esc_html(petgo_money($sum['w'])) . '</b><span>' . (int) $sum['wn'] . ' зак.</span></div></div>';
    /* график */
    $mx = max(1, max($bars));
    echo '<div class="pgc-card pgn-chart"><div class="pgn-seg">';
    foreach (array('w' => '7 дней', 'm' => '30 дней', 'q' => '3 месяца') as $k => $t) {
        echo '<a href="' . esc_url(petgo_page_url(array_merge(array('pg' => 'earn', 'p' => $k), $uid !== get_current_user_id() ? array('uid' => $uid) : array()))) . '"' . ($per === $k ? ' class="on"' : '') . '>' . esc_html($t) . '</a>';
    }
    echo '</div><div class="pgn-bars" role="img" aria-label="Доход по ' . ($step > 1 ? 'неделям' : 'дням') . '">';
    foreach ($bars as $i => $v) {
        $ts  = $start + $i * $step * DAY_IN_SECONDS;
        $lab = $step > 1 ? wp_date('d.m', $ts, petgo_tz()) : wp_date('j', $ts, petgo_tz());
        echo '<div class="pgn-bar' . ($v ? '' : ' z') . '" title="' . esc_attr(($step > 1 ? 'Неделя с ' : '') . wp_date('d.m', $ts, petgo_tz()) . ': ' . petgo_money($v)) . '"><i style="height:' . max(2, round($v / $mx * 100)) . '%"></i><small>' . esc_html(($nb <= 13 || $i % 5 === 0 || $i === $nb - 1) ? $lab : '') . '</small></div>';
    }
    echo '</div><p class="mu">Ставка: ' . esc_html(petgo_money(petgo_rate_hour())) . ' за час прогулки (считаются часы, которые заказал клиент), ' . esc_html(petgo_money(petgo_rate_visit())) . ' за визит.</p></div>';
    /* список */
    $list = array_filter($all, function ($o) use ($from) {
        return (int) petgo_o($o->ID, 'ts') >= $from;
    });
    echo '<h3 class="pgn-h">Заказы</h3>';
    if (!$list) {
        echo '<div class="pgc-card pgn-pad mu">За этот период выполненных заказов нет.</div>';
    } else {
        echo '<div class="pgc-card pgn-list">';
        foreach ($list as $o) {
            $id = (int) $o->ID;
            $hh = petgo_order_hours($id);
            echo '<div class="pgn-li" data-ov="' . $id . '" role="button" tabindex="0"><span><b>' . esc_html(petgo_pet_name($id)) . '</b><small>' . esc_html(petgo_fmt((int) petgo_o($id, 'ts')) . ' · ' . (petgo_o($id, 'service') === 'walk' ? 'выгул ' . str_replace('.', ',', (string) $hh) . ' ч' : 'визит') . (petgo_o($id, 'status') === 'done' ? ' · ждёт подтверждения' : '')) . '</small></span><b>' . esc_html(petgo_money(petgo_order_earn($id))) . '</b></div>';
        }
        echo '</div>';
    }
    echo '</div>';
}

function petgo_plural_ru($n, $a, $b, $c) {
    $n = abs((int) $n) % 100;
    $m = $n % 10;
    return ($n > 10 && $n < 20) ? $c : ($m === 1 ? $a : ($m >= 2 && $m <= 4 ? $b : $c));
}

/* ============================================================
   ДОХОД ЗООНЯНЬ (администратор): таблица, итоги, выгрузка в Excel, ставки
   ============================================================ */
function petgo_payroll_range() {
    $m = isset($_REQUEST['m']) ? sanitize_text_field(wp_unslash($_REQUEST['m'])) : wp_date('Y-m', time(), petgo_tz());
    if (!preg_match('/^\d{4}-\d{2}$/', $m)) {
        $m = wp_date('Y-m', time(), petgo_tz());
    }
    $a = new DateTime($m . '-01', petgo_tz());
    $b = clone $a;
    $b->modify('+1 month');
    return array($m, $a->getTimestamp(), $b->getTimestamp() - 1);
}

/* $all — все заказы месяца (новые, назначенные, отменённые…); заработок — только у выполненных */
function petgo_payroll_rows($from, $to, $nn, $all = false) {
    $rows = array();
    $stl  = array('new' => 'Новый', 'assigned' => 'Назначен', 'arrived' => 'Зооняня на месте', 'picked' => 'Гуляют', 'done' => 'Ждёт подтверждения', 'confirmed' => 'Подтверждён', 'cancelled' => 'Отменён');
    if ($all) {
        $mq = array('relation' => 'AND', array('key' => '_ts', 'value' => array((int) $from, (int) $to), 'compare' => 'BETWEEN', 'type' => 'NUMERIC'));
        if ($nn) {
            $mq[] = array('key' => '_nanny', 'value' => (int) $nn);
        }
        $list = petgo_orders(array('numberposts' => -1, 'meta_query' => $mq));
        usort($list, 'petgo_cmp_ts_desc');
    } else {
        $list = petgo_earn_orders($from, $to, $nn);
    }
    foreach ($list as $o) {
        $id  = (int) $o->ID;
        $pid = (int) petgo_o($id, 'pet');
        $cu  = (int) get_post_meta($pid, '_client', true);
        $cl  = $cu ? get_userdata($cu) : null;
        $rows[] = array(
            'id' => $id, 'ts' => (int) petgo_o($id, 'ts'), 'nanny' => (petgo_nanny_label($id) !== '' ? petgo_nanny_label($id) : 'не назначена'), 'nid' => (int) petgo_o($id, 'nanny'), 'pet' => petgo_pet_name($id),
            'client' => $cl ? $cl->display_name : (string) get_post_meta($pid, '_pf_owner', true), 'svc' => petgo_o($id, 'service') === 'walk' ? 'Выгул' : 'Визит',
            'h' => petgo_order_hours($id), 'st' => isset($stl[petgo_o($id, 'status')]) ? $stl[petgo_o($id, 'status')] : petgo_o($id, 'status'),
            'sum' => in_array(petgo_o($id, 'status'), array('done', 'confirmed'), true) ? petgo_order_earn($id) : 0,
            'addr' => (string) petgo_o($id, 'addr'),
        );
    }
    return $rows;
}

function petgo_page_payroll() {
    list($m, $from, $to) = petgo_payroll_range();
    $nn   = isset($_GET['nn']) ? (int) $_GET['nn'] : 0;
    $alo  = !empty($_GET['all']);
    $rows = petgo_payroll_rows($from, $to, $nn, $alo);
    $tot  = array();
    foreach ($rows as $r) {
        if (!$r['sum']) {
            continue;
        }
        $k = $r['nid'];
        if (!isset($tot[$k])) {
            $tot[$k] = array('n' => $r['nanny'], 'c' => 0, 'h' => 0, 's' => 0);
        }
        $tot[$k]['c']++;
        $tot[$k]['h'] += $r['h'];
        $tot[$k]['s'] += $r['sum'];
    }
    uasort($tot, function ($a, $b) {
        return $b['s'] <=> $a['s'];
    });
    $M = petgo_months();
    echo '<div class="pgn pgn-wide">';
    echo '<form class="pgn-filter" method="get" action="' . esc_url(petgo_page_url()) . '"><input type="hidden" name="pg" value="payroll"><select name="m" data-autosubmit>';
    for ($i = 0; $i < 13; $i++) {
        $d = new DateTime(wp_date('Y-m-01', time(), petgo_tz()), petgo_tz());
        $d->modify('-' . $i . ' month');
        echo '<option value="' . esc_attr($d->format('Y-m')) . '"' . selected($m, $d->format('Y-m'), false) . '>' . esc_html($M[0][(int) $d->format('n') - 1] . ' ' . $d->format('Y')) . '</option>';
    }
    echo '</select><select name="nn" data-autosubmit><option value="0">Все зооняни</option>';
    foreach (petgo_nannies() as $u) {
        echo '<option value="' . (int) $u->ID . '"' . selected($nn, (int) $u->ID, false) . '>' . esc_html($u->display_name) . '</option>';
    }
    echo '</select><select name="all" data-autosubmit><option value="0">Выполненные</option><option value="1"' . selected($alo, true, false) . '>Все заказы</option></select><noscript><button class="pgc-btn sm">Показать</button></noscript>';
    echo '<a class="pgc-btn sm" data-ext href="' . esc_url(wp_nonce_url(add_query_arg(array('action' => 'petgo_payroll_csv', 'm' => $m, 'nn' => $nn, 'all' => $alo ? 1 : 0), admin_url('admin-post.php')), 'petgo_exp')) . '" download>' . petgo_icon('download') . 'Скачать для Excel</a></form>';

    $all = 0;
    foreach ($tot as $t) {
        $all += $t['s'];
    }
    echo '<div class="pgc-card pgn-earn"><small>Итого к выплате · ' . esc_html($M[0][(int) substr($m, 5, 2) - 1] . ' ' . substr($m, 0, 4)) . '</small><b>' . esc_html(petgo_money($all)) . '</b><span>' . (int) array_sum(wp_list_pluck($tot, 'c')) . ' ' . esc_html(petgo_plural_ru((int) array_sum(wp_list_pluck($tot, 'c')), 'заказ', 'заказа', 'заказов')) . ' выполнено' . ($alo ? ' · всего в месяце: ' . count($rows) : '') . '</span></div>';
    if ($tot) {
        echo '<div class="pgc-card pgn-list">';
        foreach ($tot as $k => $t) {
            echo '<a class="pgn-li" href="' . esc_url(petgo_page_url(array('pg' => 'payroll', 'm' => $m, 'nn' => $k))) . '"><span><b>' . esc_html($t['n']) . '</b><small>' . (int) $t['c'] . ' зак. · ' . esc_html(str_replace('.', ',', (string) $t['h'])) . ' ч прогулок</small></span><b>' . esc_html(petgo_money($t['s'])) . '</b></a>';
        }
        echo '</div>';
    }
    echo '<div class="pgn-xl"><table><thead><tr><th>№</th><th>Дата</th><th>Время</th><th>Зооняня</th><th>Питомец</th><th>Клиент</th><th>Услуга</th><th>Часы</th><th>Статус</th><th>Сумма, ₸</th></tr></thead><tbody>';
    if (!$rows) {
        echo '<tr><td colspan="10" class="mu">Нет выполненных заказов за этот месяц.</td></tr>';
    }
    foreach ($rows as $r) {
        echo '<tr data-ov="' . (int) $r['id'] . '"><td>' . (int) $r['id'] . '</td><td>' . esc_html(wp_date('d.m.Y', $r['ts'], petgo_tz())) . '</td><td>' . esc_html(wp_date('H:i', $r['ts'], petgo_tz())) . '</td><td>' . esc_html($r['nanny']) . '</td><td>' . esc_html($r['pet']) . '</td><td>' . esc_html($r['client']) . '</td><td>' . esc_html($r['svc']) . '</td><td>' . esc_html($r['h'] ? str_replace('.', ',', (string) $r['h']) : '—') . '</td><td>' . esc_html($r['st']) . '</td><td class="n">' . esc_html(number_format($r['sum'], 0, '', ' ')) . '</td></tr>';
    }
    echo '</tbody>' . ($rows ? '<tfoot><tr><td colspan="9">Итого</td><td class="n">' . esc_html(number_format($all, 0, '', ' ')) . '</td></tr></tfoot>' : '') . '</table></div>';

    echo '<h3 class="pgn-h">Ставки зоонянь</h3>' . petgo_form_open('rates', 'class="pgc-card pgn-pad pgn-rates"') . '<label class="pgn-l"><span>За 1 час прогулки, ₸</span><input type="number" name="hour" min="0" step="100" value="' . (int) petgo_rate_hour() . '"></label><label class="pgn-l"><span>За визит, ₸</span><input type="number" name="visit" min="0" step="100" value="' . (int) petgo_rate_visit() . '"></label><button class="pgc-btn" type="submit">Сохранить</button><p class="mu">Новая ставка — для заказов, которые завершатся после сохранения. Считаются заказанные клиентом часы.</p></form>';
    echo '</div>';
}

add_action('admin_post_petgo_rates', function () {
    petgo_guard('admin');
    update_option('petgo_rate_hour', max(0, (int) petgo_p('hour')));
    update_option('petgo_rate_visit', max(0, (int) petgo_p('visit')));
    petgo_flash(petgo_t('ok_saved'));
    petgo_back('payroll');
});

add_action('admin_post_petgo_payroll_csv', function () {
    check_admin_referer('petgo_exp');
    if (!petgo_can('admin')) {
        wp_die('403', '', array('response' => 403));
    }
    list($m, $from, $to) = petgo_payroll_range();
    $rows = petgo_payroll_rows($from, $to, isset($_GET['nn']) ? (int) $_GET['nn'] : 0, !empty($_GET['all']));
    nocache_headers();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="petgo-dohod-nyan-' . $m . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    $put = function ($a) use ($out) {
        fputcsv($out, array_map(function ($v) {
            $v = (string) $v;
            /* формулы в ячейках Excel не выполняются */
            return preg_match('/^[=+\-@]/', $v) ? "'" . $v : $v;
        }, $a), ';');
    };
    $put(array('№ заказа', 'Дата', 'Время', 'Зооняня', 'Питомец', 'Клиент', 'Адрес', 'Услуга', 'Часы', 'Статус', 'Сумма, ₸'));
    $sum = 0;
    foreach ($rows as $r) {
        $sum += $r['sum'];
        $put(array($r['id'], wp_date('d.m.Y', $r['ts'], petgo_tz()), wp_date('H:i', $r['ts'], petgo_tz()), $r['nanny'], $r['pet'], $r['client'], $r['addr'], $r['svc'], $r['h'] ? str_replace('.', ',', (string) $r['h']) : '', $r['st'], $r['sum']));
    }
    $put(array('', '', '', '', '', '', '', '', '', 'Итого', $sum));
    fclose($out);
    petgo_audit('export', 'payroll ' . $m);
    exit;
});

/* ============================================================
   ВЗЯТЬ ЗАКАЗ: заказы без зооняни, где клиент согласился на любую свободную зооняню
   ============================================================ */
function petgo_jobs_open() {
    static $c = null;
    if ($c !== null) {
        return $c;
    }
    $c = petgo_orders(array('numberposts' => 100, 'meta_query' => array('relation' => 'AND',
        array('key' => '_status', 'value' => 'new'),
        array('key' => '_ts', 'value' => time(), 'compare' => '>', 'type' => 'NUMERIC'),
    )));
    usort($c, 'petgo_cmp_ts_asc');
    return $c;
}

/* 42.26: «Взять» — все новые заказы без зооняни (кроме тех, от которых зооняня отказалась).
   Почему заказ нельзя взять: 'kg' — питомец не подходит по весу/породе, 'busy' — в это время уже есть заказ.
   Вне графика заказ взять можно — только пометка. */
function petgo_job_why($uid, $oid) {
    if (!petgo_nn_fits($uid, (int) petgo_o($oid, 'pet'))) {
        return 'kg';
    }
    if (petgo_conflict($uid, (int) petgo_o($oid, 'ts'), max(1, (int) petgo_o($oid, 'dur')), $oid)) {
        return 'busy';
    }
    return '';
}

function petgo_job_offsched($uid, $oid) {
    return !petgo_nn_free($uid, (int) petgo_o($oid, 'ts'), (int) petgo_o($oid, 'dur'), $oid);
}

function petgo_jobs_all($uid) {
    $o = array();
    foreach (petgo_jobs_open() as $x) {
        if ((int) petgo_o($x->ID, 'nanny')) {
            continue;
        }
        if (in_array((string) $uid, array_map('strval', (array) get_post_meta($x->ID, '_nn_declined')), true)) {
            continue;
        }
        $o[] = $x;
    }
    return $o;
}

/* какие заказы зооняня может взять прямо сейчас */
function petgo_jobs_for($uid) {
    static $cache = array();
    if (isset($cache[$uid])) {
        return $cache[$uid];
    }
    $o = array();
    foreach (petgo_jobs_all($uid) as $x) {
        if (petgo_job_why($uid, $x->ID) === '') {
            $o[] = $x;
        }
    }
    return $cache[$uid] = $o;
}

function petgo_page_nn_jobs() {
    $uid  = get_current_user_id();
    $all  = petgo_jobs_all($uid);
    $geo  = petgo_nn_geo($uid);
    echo '<div class="pgn"><p class="mu pgn-note">Здесь все заказы без зооняни. Нажмите «Взять» — заказ сразу станет вашим. Если заказ вне вашего графика, его всё равно можно взять.</p>';
    if (!$all) {
        echo petgo_empty('jobs', 'Свободных заказов сейчас нет. Мы пришлём уведомление, когда появится новый.');
        echo '</div>';
        return;
    }
    $why_t = array('kg' => 'Не подходит вам по весу или породе', 'busy' => 'В это время у вас уже есть заказ');
    foreach (array(true, false) as $can) {
        foreach ($all as $o) {
            $id  = (int) $o->ID;
            $why = petgo_job_why($uid, $id);
            if (($why === '') !== $can) {
                continue;
            }
            $pid = (int) petgo_o($id, 'pet');
            $km  = petgo_km($geo, petgo_pet_geo($pid));
            $sv  = petgo_o($id, 'service') === 'walk';
            $br  = (string) get_post_meta($pid, '_pf_breed', true);
            $kg  = petgo_pet_kg($pid);
            $off = $can && petgo_job_offsched($uid, $id);
            echo '<div class="pgc-card pgn-job' . ($can ? '' : ' off') . '">' . petgo_av(petgo_pet_avatar_url($pid), petgo_pet_name($id), 'md') . '<div class="pgn-jt"><b>' . esc_html(petgo_pet_name($id)) . (function_exists('petgo_order_urgent') && petgo_order_urgent($id) ? ' <span class="pgn-urg">Срочно</span>' : '') . '</b><small>' . esc_html(petgo_fmt((int) petgo_o($id, 'ts')) . ' · ' . ($sv ? 'выгул ' . (int) petgo_o($id, 'dur') . ' мин' : 'визит')) . '</small><small>' . esc_html(trim(($br !== '' ? $br : '') . ($kg ? ' · ' . str_replace('.', ',', (string) $kg) . ' кг' : '') . ($km !== null ? ' · ' . str_replace('.', ',', (string) $km) . ' км от вас' : ''), ' ·')) . '</small>'
                . ($why !== '' ? '<small class="pgn-why">' . esc_html($why_t[$why]) . '</small>' : ($off ? '<small class="pgn-why soft">Вне вашего графика</small>' : ''))
                . '<em>' . esc_html(petgo_money(petgo_order_earn_calc($id))) . '</em></div>';
            if ($can) {
                echo petgo_form_open('nn_take', 'class="pgn-take"') . '<input type="hidden" name="order" value="' . $id . '"><button class="pgc-btn" type="submit" onclick="return confirm(\'Взять заказ: ' . esc_js(petgo_pet_name($id) . ', ' . petgo_fmt((int) petgo_o($id, 'ts'))) . '?\')">Взять</button></form>';
            }
            echo '</div>';
        }
    }
    echo '</div>';
}

add_action('admin_post_petgo_nn_take', function () {
    petgo_guard('nanny');
    $uid = get_current_user_id();
    $oid = (int) petgo_p('order');
    /* 42.18: без подписанного договора заказы не берутся */
    if (function_exists('petgo_nct_block') && petgo_nct_block($uid)) {
        petgo_flash('Сначала подпишите договор с PetGo (через eGov)', false);
        petgo_back('ncontract');
    }
    /* одновременно двое — заказ получает первый */
    if (!add_post_meta($oid, '_taking', $uid, true)) {
        petgo_fail('err_na', 'jobs');
    }
    $ok = get_post_type($oid) === 'petgo_order' && petgo_o($oid, 'status') === 'new' && !(int) petgo_o($oid, 'nanny')
        && (int) petgo_o($oid, 'ts') > time() && petgo_job_why($uid, $oid) === '';
    if (!$ok) {
        delete_post_meta($oid, '_taking');
        petgo_flash('Этот заказ уже недоступен', false);
        petgo_back('jobs');
    }
    $u = wp_get_current_user();
    update_post_meta($oid, '_nanny', $uid);
    update_post_meta($oid, '_nanny_name', $u->display_name);
    update_post_meta($oid, '_status', 'assigned');
    update_post_meta($oid, '_taken_by_self', time());
    delete_post_meta($oid, '_open');
    delete_post_meta($oid, '_taking');
    do_action('petgo_order_event', $oid, 'assigned');
    petgo_push_notify(petgo_push_users(array('owner', 'admin', 'manager')), 'Зооняня взяла заказ', $u->display_name . ' · ' . petgo_pet_name($oid) . ' · ' . petgo_fmt((int) petgo_o($oid, 'ts')), petgo_page_url(array('pg' => 'orders', 'o' => $oid)));
    petgo_flash('Заказ ваш: ' . petgo_pet_name($oid) . ', ' . petgo_fmt((int) petgo_o($oid, 'ts')));
    petgo_back('orders', array('o' => $oid));
});

/* новый открытый заказ — уведомление подходящим свободным зооняням */
function petgo_jobs_notify($oid) {
    $to = array();
    foreach (petgo_nn_active() as $id => $u) {
        if (petgo_nn_fits($id, (int) petgo_o($oid, 'pet')) && petgo_nn_free($id, (int) petgo_o($oid, 'ts'), (int) petgo_o($oid, 'dur'), $oid)) {
            $to[] = $id;
        }
    }
    if ($to) {
        petgo_push_notify($to, 'Новый заказ — можно взять', petgo_pet_name($oid) . ' · ' . petgo_fmt((int) petgo_o($oid, 'ts')) . ' · ' . petgo_money(petgo_order_earn_calc($oid)), petgo_page_url(array('pg' => 'jobs')));
    }
}

/* ============================================================
   ДЛЯ ЗООНЯНЬ: объявления и опросы
   ============================================================ */
function petgo_ninfo_all() {
    $x = get_option('petgo_ninfo', array());
    return is_array($x) ? $x : array();
}

function petgo_ninfo_ans() {
    $x = get_option('petgo_ninfo_a', array());
    return is_array($x) ? $x : array();
}

/* непрочитанные объявления + опросы без ответа */
function petgo_ninfo_unread($uid) {
    $seen = (int) get_user_meta($uid, 'petgo_ninfo_seen', true);
    $ans  = petgo_ninfo_ans();
    $n    = 0;
    foreach (petgo_ninfo_all() as $x) {
        if ($x['type'] === 'poll' ? !isset($ans[$x['id']][$uid]) : (int) $x['ts'] > $seen) {
            $n++;
        }
    }
    return $n;
}

function petgo_page_nn_info() {
    $uid = get_current_user_id();
    $all = petgo_ninfo_all();
    $ans = petgo_ninfo_ans();
    $seen = (int) get_user_meta($uid, 'petgo_ninfo_seen', true);
    update_user_meta($uid, 'petgo_ninfo_seen', time());
    echo '<div class="pgn">';
    if (!$all) {
        echo petgo_empty('info', 'Здесь будут объявления и опросы от PetGo.') . '</div>';
        return;
    }
    foreach ($all as $x) {
        $new = $x['type'] === 'poll' ? !isset($ans[$x['id']][$uid]) : (int) $x['ts'] > $seen;
        echo '<div class="pgc-card pgn-info' . ($new ? ' new' : '') . '"><small>' . esc_html(($x['type'] === 'poll' ? 'Опрос · ' : '') . wp_date('d.m.Y H:i', (int) $x['ts'], petgo_tz())) . '</small><b>' . esc_html($x['t']) . '</b>' . ($x['b'] !== '' ? '<p>' . nl2br(esc_html($x['b'])) . '</p>' : '');
        if ($x['type'] === 'poll') {
            $my = isset($ans[$x['id']][$uid]) ? $ans[$x['id']][$uid] : null;
            echo petgo_form_open('ninfo_answer', 'class="pgn-poll"') . '<input type="hidden" name="id" value="' . esc_attr($x['id']) . '">';
            if ($x['opts']) {
                foreach ($x['opts'] as $i => $op) {
                    echo '<label class="pgn-opt"><input type="radio" name="a" value="' . esc_attr($op) . '"' . checked($my && $my['a'] === $op, true, false) . ' required><span>' . esc_html($op) . '</span></label>';
                }
            } else {
                echo '<textarea name="a" rows="2" maxlength="600" placeholder="Ваш ответ" required>' . esc_textarea($my ? $my['a'] : '') . '</textarea>';
            }
            echo '<button class="pgc-btn" type="submit">' . esc_html($my ? 'Изменить ответ' : 'Ответить') . '</button>' . ($my ? '<small class="mu">Ваш ответ отправлен ' . esc_html(wp_date('d.m H:i', (int) $my['ts'], petgo_tz())) . '</small>' : '') . '</form>';
        }
        echo '</div>';
    }
    echo '</div>';
}

add_action('admin_post_petgo_ninfo_answer', function () {
    petgo_guard('worker');
    $id  = sanitize_key((string) petgo_p('id'));
    $a   = mb_substr(sanitize_textarea_field((string) petgo_p('a')), 0, 600);
    $all = petgo_ninfo_all();
    $hit = null;
    foreach ($all as $x) {
        if ($x['id'] === $id && $x['type'] === 'poll') {
            $hit = $x;
        }
    }
    if (!$hit || $a === '' || ($hit['opts'] && !in_array($a, $hit['opts'], true))) {
        petgo_fail('err_fields', 'info');
    }
    $ans = petgo_ninfo_ans();
    $ans[$id][get_current_user_id()] = array('a' => $a, 'ts' => time());
    update_option('petgo_ninfo_a', $ans, false);
    petgo_bump();
    petgo_flash('Спасибо, ответ отправлен');
    petgo_back('info');
});

function petgo_page_ninfo() {
    $all = petgo_ninfo_all();
    $ans = petgo_ninfo_ans();
    $nn  = petgo_nn_active();
    echo '<div class="pgn pgn-wide">';
    echo '<h3 class="pgn-h">Новое сообщение зооняням</h3>' . petgo_form_open('ninfo_add', 'class="pgc-card pgn-pad pgn-nf"');
    echo '<div class="pgn-seg pgn-segr"><label><input type="radio" name="type" value="note" checked><span>Объявление</span></label><label><input type="radio" name="type" value="poll"><span>Опрос</span></label></div>';
    echo '<input type="text" name="t" maxlength="140" placeholder="Заголовок или вопрос" required><textarea name="b" rows="3" maxlength="2000" placeholder="Текст (необязательно)"></textarea>';
    echo '<textarea name="opts" rows="3" maxlength="1000" placeholder="Варианты ответа — каждый с новой строки. Пусто — зооняня отвечает своими словами." data-pgn-opts hidden></textarea>';
    echo '<button class="pgc-btn" type="submit">' . petgo_icon('send') . 'Отправить всем зооняням</button><p class="mu">Зооняням придёт уведомление на телефон, сообщение будет в «Профиль → Для зоонянь».</p></form>';
    if ($all) {
        echo '<h3 class="pgn-h">Отправлено</h3>';
    }
    foreach ($all as $x) {
        echo '<div class="pgc-card pgn-info"><small>' . esc_html(($x['type'] === 'poll' ? 'Опрос · ' : 'Объявление · ') . wp_date('d.m.Y H:i', (int) $x['ts'], petgo_tz())) . '</small><b>' . esc_html($x['t']) . '</b>' . ($x['b'] !== '' ? '<p>' . nl2br(esc_html($x['b'])) . '</p>' : '');
        if ($x['type'] === 'poll') {
            $a = isset($ans[$x['id']]) ? $ans[$x['id']] : array();
            echo '<div class="pgn-res"><small>Ответили ' . count($a) . ' из ' . count($nn) . '</small>';
            if ($x['opts']) {
                foreach ($x['opts'] as $op) {
                    $who = array();
                    foreach ($a as $u => $v) {
                        if ($v['a'] === $op) {
                            $uu    = get_userdata($u);
                            $who[] = $uu ? $uu->display_name : '#' . $u;
                        }
                    }
                    $pc = $a ? round(count($who) / count($a) * 100) : 0;
                    echo '<div class="pgn-rb"><span><b>' . esc_html($op) . '</b><em>' . count($who) . '</em></span><i style="width:' . (int) $pc . '%"></i>' . ($who ? '<small>' . esc_html(implode(', ', $who)) . '</small>' : '') . '</div>';
                }
            } else {
                foreach ($a as $u => $v) {
                    $uu = get_userdata($u);
                    echo '<div class="pgn-ra"><b>' . esc_html($uu ? $uu->display_name : '#' . $u) . '</b><span>' . esc_html($v['a']) . '</span></div>';
                }
            }
            $no = array();
            foreach ($nn as $id => $u) {
                if (!isset($a[$id])) {
                    $no[] = $u->display_name;
                }
            }
            echo $no ? '<small class="mu">Не ответили: ' . esc_html(implode(', ', $no)) . '</small>' : '';
            echo '</div>';
        }
        echo petgo_btn_form('ninfo_del', array('id' => $x['id']), 'Удалить', 'pgc-btn sec sm', 'Удалить сообщение?') . '</div>';
    }
    echo '</div>';
}

add_action('admin_post_petgo_ninfo_add', function () {
    petgo_guard('office');
    $type = petgo_p('type') === 'poll' ? 'poll' : 'note';
    $t    = mb_substr(sanitize_text_field((string) petgo_p('t')), 0, 140);
    if ($t === '') {
        petgo_fail('err_fields', 'ninfo');
    }
    $opts = array();
    if ($type === 'poll') {
        foreach (preg_split('/\r?\n/', (string) petgo_p('opts')) as $o) {
            $o = mb_substr(sanitize_text_field($o), 0, 80);
            if ($o !== '' && !in_array($o, $opts, true)) {
                $opts[] = $o;
            }
        }
    }
    $all = petgo_ninfo_all();
    array_unshift($all, array('id' => 'n' . strtolower(wp_generate_password(8, false)), 'type' => $type, 't' => $t, 'b' => mb_substr(sanitize_textarea_field((string) petgo_p('b')), 0, 2000), 'opts' => array_slice($opts, 0, 10), 'ts' => time(), 'by' => get_current_user_id()));
    update_option('petgo_ninfo', array_slice($all, 0, 100), false);
    petgo_push_notify(array_keys(petgo_nn_active()), $type === 'poll' ? 'Опрос от PetGo' : 'Объявление PetGo', $t, petgo_page_url(array('pg' => 'info')));
    petgo_bump();
    petgo_flash('Отправлено зооняням');
    petgo_back('ninfo');
});

add_action('admin_post_petgo_ninfo_del', function () {
    petgo_guard('office');
    $id  = sanitize_key((string) petgo_p('id'));
    update_option('petgo_ninfo', array_values(array_filter(petgo_ninfo_all(), function ($x) use ($id) {
        return $x['id'] !== $id;
    })), false);
    $a = petgo_ninfo_ans();
    unset($a[$id]);
    update_option('petgo_ninfo_a', $a, false);
    petgo_flash(petgo_t('ok_saved'));
    petgo_back('ninfo');
});

/* ============================================================
   БЕЙДЖ КАК УВЕДОМЛЕНИЕ: за 15 минут до заказа (и пока зооняня не отметила приход) сверху появляется
   ID-карта, как уведомление на iPhone. Нажать — бейдж на весь экран и «Я на месте». Смахнуть вверх или в сторону — убрать.
   Карточка стоит в начале страницы (не поверх), поэтому кнопки не закрывает.
   ============================================================ */
add_action('petgo_app_top', function ($adm) {
    if ($adm || !petgo_is_nanny()) {
        return;
    }
    $uid  = get_current_user_id();
    $soon = array();
    foreach (petgo_orders(array('numberposts' => 10, 'meta_query' => array('relation' => 'AND',
        array('key' => '_nanny', 'value' => $uid),
        array('key' => '_status', 'value' => 'assigned'),
        array('key' => '_ts', 'value' => array(time() - 3 * HOUR_IN_SECONDS, time() + 6 * HOUR_IN_SECONDS), 'compare' => 'BETWEEN', 'type' => 'NUMERIC'),
    ))) as $o) {
        $soon[] = $o;
    }
    if (!$soon) {
        return;
    }
    usort($soon, 'petgo_cmp_ts_asc');
    $o  = $soon[0];
    $id = (int) $o->ID;
    $ts = (int) petgo_o($id, 'ts');
    $u  = wp_get_current_user();
    echo '<div class="pgn-ntf" data-pgn-ntf="' . $id . '" data-ts="' . $ts . '" data-walk="' . (petgo_o($id, 'service') === 'walk' ? 1 : 0) . '" hidden role="button" tabindex="0" aria-label="Показать бейдж клиенту">';
    echo '<span class="pgn-ntf-ic">' . petgo_icon('idcard') . '</span><span class="pgn-ntf-t"><span class="pgn-ntf-h"><b>PetGo · бейдж</b><time>' . esc_html(wp_date('H:i', $ts, petgo_tz())) . '</time></span><b>' . esc_html(petgo_pet_name($id)) . ' — вы почти на месте</b><span>Нажмите, чтобы показать ID-карту клиенту</span></span></div>';
    if (function_exists('petgo_badge_card')) {
        echo '<template data-pgn-badge><style>' . petgo_badge_css() . '</style>' . petgo_badge_card($u) . '</template>';
        echo petgo_badge_qr_js();
    }
});

/* ============================================================
   ПРОГУЛКА НЕ РАНЬШЕ ЗАКАЗАННОГО ВРЕМЕНИ: «Вернул(а)» и QR открываются только когда прошли все часы,
   которые выбрал клиент (отсчёт — с момента, когда зооняня забрала собаку)
   ============================================================ */
function petgo_walk_end_at($oid) {
    $st = (int) petgo_o($oid, 'picked_at');
    if (!$st) {
        $st = (int) petgo_o($oid, 'arrived_at');
    }
    return $st ? $st + max(60, (int) petgo_o($oid, 'dur')) * 60 : 0;
}

function petgo_walk_locked($oid) {
    if (petgo_o($oid, 'service') !== 'walk' || petgo_o($oid, 'status') !== 'picked') {
        return false;
    }
    $end = petgo_walk_end_at($oid);
    return $end && time() < $end;
}

function petgo_walk_lock_html($oid) {
    $end = petgo_walk_end_at($oid);
    return '<div class="pgc-card pgn-lock" data-pgn-lock="' . (int) $end . '"><span class="pgn-lock-ic">' . petgo_icon('clock') . '</span><span><b>Завершить можно в ' . esc_html(wp_date('H:i', $end, petgo_tz())) . '</b><small>Клиент заказал ' . esc_html(str_replace('.', ',', (string) (max(60, (int) petgo_o($oid, 'dur')) / 60))) . ' ч. Осталось <em data-pgn-left></em>. Тогда откроются фото, отчёт и QR.</small></span></div>';
}

/* защита на сервере: раньше времени завершить нельзя, даже если кнопку как-то нажали */
add_action('admin_post_petgo_finish', function () {
    $oid = (int) petgo_p('order');
    if ($oid && petgo_walk_locked($oid)) {
        petgo_flash('Ещё рано: завершить прогулку можно в ' . wp_date('H:i', petgo_walk_end_at($oid), petgo_tz()), false);
        petgo_back('orders', array('o' => $oid));
    }
}, 1);

/* ============================================================
   ЗОНА ПРОГУЛКИ: клиент рисует её на карте, зооняня видит и получает предупреждения
   ============================================================ */
function petgo_pet_zone($pid) {
    $z = get_post_meta((int) $pid, '_zone', true);
    return is_array($z) && count($z) >= 3 ? $z : array();
}

/* точка внутри многоугольника */
function petgo_in_zone($pt, $poly) {
    $in = false;
    $n  = count($poly);
    for ($i = 0, $j = $n - 1; $i < $n; $j = $i++) {
        $yi = $poly[$i][0];
        $xi = $poly[$i][1];
        $yj = $poly[$j][0];
        $xj = $poly[$j][1];
        if ((($yi > $pt[0]) !== ($yj > $pt[0])) && ($pt[1] < ($xj - $xi) * ($pt[0] - $yi) / (($yj - $yi) ?: 1e-12) + $xi)) {
            $in = !$in;
        }
    }
    return $in;
}

function petgo_zone_block($oid) {
    $z = petgo_pet_zone((int) petgo_o($oid, 'pet'));
    if (!$z) {
        return '';
    }
    $ll = petgo_leaflet_urls();
    return '<div class="pgc-card pgn-zone"><div class="pgn-zone-h">' . petgo_icon('zone') . '<b>Зона прогулки</b><small data-pgz-st>Гуляйте внутри зоны</small></div><div class="pgn-zmap" data-pgz="' . esc_attr(wp_json_encode($z)) . '" data-order="' . (int) $oid . '" data-js="' . esc_attr($ll['js']) . '" data-css="' . esc_attr($ll['css']) . '"></div><p class="mu">Хозяин отметил, где гулять. Выйдете за границу — приложение предупредит, хозяину придёт сообщение.</p></div>';
}

add_action('wp_ajax_petgo_zone', function () {
    check_ajax_referer('petgo_ord', 'n');
    $oid = (int) petgo_p('order');
    $uid = get_current_user_id();
    if (!petgo_can('worker') || !petgo_order_of_nanny($oid, $uid) || petgo_o($oid, 'status') !== 'picked') {
        wp_send_json(array('ok' => false));
    }
    $lat = (float) petgo_p('lat');
    $lng = (float) petgo_p('lng');
    $z   = petgo_pet_zone((int) petgo_o($oid, 'pet'));
    /* сервер проверяет сам: телефон мог ошибиться */
    if (!$z || petgo_in_zone(array($lat, $lng), $z)) {
        wp_send_json(array('ok' => true, 'out' => false));
    }
    $ev   = get_post_meta($oid, '_zone_out', true);
    $ev   = is_array($ev) ? $ev : array();
    $last = $ev ? (int) $ev[count($ev) - 1][2] : 0;
    $ev[] = array(round($lat, 6), round($lng, 6), time());
    update_post_meta($oid, '_zone_out', array_slice($ev, -200));
    if (time() - $last > 10 * MINUTE_IN_SECONDS) {
        $cu = (int) get_post_meta((int) petgo_o($oid, 'pet'), '_client', true);
        if ($cu && function_exists('petgo_cl_sys')) {
            petgo_cl_sys($cu, sprintf('Зооняня %s вышла за зону прогулки с %s. Мы уже напомнили ей вернуться.', petgo_nanny_label($oid), petgo_pet_name($oid)), 'loc', $oid);
        }
        petgo_push_notify(petgo_push_users(array('owner', 'admin', 'manager')), 'Зооняня вышла из зоны прогулки', petgo_nanny_label($oid) . ' · ' . petgo_pet_name($oid), petgo_page_url(array('pg' => 'orders', 'o' => $oid)));
    }
    wp_send_json(array('ok' => true, 'out' => true));
});

/* 42.3: выбор пород из списка: выбранные — «таблетки» с крестиком, ниже — список (на телефоне открывается колесо выбора, без клавиатуры) */
function petgo_nn_breed_pick($name, $title, $sel, $note) {
    $h = '<div class="pgn-br" data-pgn-brbox="' . esc_attr($name) . '"><b class="pgn-brt">' . esc_html($title) . ' <small>— необязательно</small></b><div class="pgn-tags" data-pgn-tags>';
    foreach ($sel as $b) {
        $h .= '<span class="pgn-tag">' . esc_html($b) . '<input type="hidden" name="' . esc_attr($name) . '[]" value="' . esc_attr($b) . '"><button type="button" aria-label="Убрать">×</button></span>';
    }
    $h .= '</div><select class="pgn-brsel" data-pgn-brsel><option value="">+ Выбрать породу</option>';
    foreach (petgo_dog_breeds() as $b) {
        $h .= '<option value="' . esc_attr($b) . '">' . esc_html($b) . '</option>';
    }
    return $h . '</select><p class="mu">' . esc_html($note) . '</p></div>';
}
