<?php
if (!defined('ABSPATH')) {
    exit;
}

/* ============================================================
   42.18 КАРТА ЗООНЯНЬ (для офиса)
   Где каждая зооняня сейчас: во время заказа — живое место с телефона (обновляется само),
   вне заказа — только отмеченный ею район дома (следить за людьми вне работы нельзя).
   Красные точки — заказы без зооняни: нажмите — видно ближайших зоонянь и кто свободен.
   Нажмите в любом месте карты — список зоонянь по расстоянию до этой точки.
   ============================================================ */

function petgo_nmap_data() {
    $now = time();
    $NN  = array();
    foreach (petgo_nn_active() as $id => $u) {
        $NN[$id] = array('id' => (int) $id, 'name' => $u->display_name, 'av' => petgo_user_avatar_url($id), 'home' => petgo_nn_geo($id), 'live' => null, 'next' => '', 'ct' => !function_exists('petgo_nct_block') || !petgo_nct_block($id));
    }
    /* живые точки: заказы «на месте» / «с питомцем» */
    foreach (petgo_orders(array('numberposts' => 60, 'meta_query' => array(array('key' => '_status', 'value' => array('arrived', 'picked'), 'compare' => 'IN')))) as $o) {
        $n = (int) petgo_o($o->ID, 'nanny');
        if (!isset($NN[$n])) {
            continue;
        }
        $t = petgo_trk_points($o->ID);
        $p = $t ? end($t) : null;
        if (!$p && petgo_o($o->ID, 'lat') !== '') {
            $p = array((float) petgo_o($o->ID, 'lat'), (float) petgo_o($o->ID, 'lng'), (int) petgo_o($o->ID, 'arrived_at'));
        }
        if ($p) {
            $NN[$n]['live'] = array('lat' => (float) $p[0], 'lng' => (float) $p[1], 'ago' => max(0, (int) round(($now - (int) $p[2]) / 60)), 'pet' => petgo_pet_name($o->ID), 'st' => petgo_o($o->ID, 'status'), 'oid' => (int) $o->ID);
        }
    }
    /* следующий заказ каждой зооняни и заказы без зооняни на 7 дней */
    $ORD = array();
    $up  = petgo_orders(array('numberposts' => 300, 'meta_query' => array(array('key' => '_status', 'value' => array('new', 'assigned'), 'compare' => 'IN'))));
    usort($up, 'petgo_cmp_ts_asc');
    foreach ($up as $o) {
        $ts = (int) petgo_o($o->ID, 'ts');
        if ($ts < $now - 3 * HOUR_IN_SECONDS || $ts > $now + 7 * DAY_IN_SECONDS) {
            continue;
        }
        $n = (int) petgo_o($o->ID, 'nanny');
        if ($n && isset($NN[$n]) && $NN[$n]['next'] === '') {
            $NN[$n]['next'] = petgo_ogroup_short($ts) . ' ' . wp_date('H:i', $ts, petgo_tz()) . ' · ' . petgo_pet_name($o->ID);
        }
        if (petgo_o($o->ID, 'status') === 'new') {
            $g = petgo_pet_geo((int) petgo_o($o->ID, 'pet'));
            if ($g) {
                $free = array();
                foreach (petgo_free_for($o->ID) as $x) {
                    $free[] = (int) $x['u']->ID;
                }
                $ORD[] = array('id' => (int) $o->ID, 'pet' => petgo_pet_name($o->ID), 'when' => petgo_ogroup_short($ts) . ' ' . wp_date('H:i', $ts, petgo_tz()), 'lat' => $g[0], 'lng' => $g[1], 'free' => $free);
            }
        }
    }
    return array('nn' => array_values($NN), 'ord' => $ORD, 't' => $now);
}

add_filter('petgo_app_title', function ($t, $pg) {
    return $pg === 'nmap' ? 'Карта зоонянь' : $t;
}, 10, 2);

add_filter('petgo_app_page', function ($done, $pg) {
    if ($done || $pg !== 'nmap' || !petgo_can('office')) {
        return $done;
    }
    $ll = petgo_leaflet_urls();
    echo '<div class="pgm">';
    echo '<div class="pgm-legend"><span><i class="pgm-dot live"></i>На заказе — сейчас</span><span><i class="pgm-dot home"></i>Район дома</span><span><i class="pgm-dot ord"></i>Заказ без зооняни</span></div>';
    echo '<p class="pgm-hint mu" data-pgm-hint>Нажмите на карте любое место или красную точку заказа — покажем, какая зооняня ближе.</p>';
    echo '<div class="pgm-map" data-pgm data-js="' . esc_attr($ll['js']) . '" data-css="' . esc_attr($ll['css']) . '"><script type="application/json" data-pgm-d>' . wp_json_encode(petgo_nmap_data()) . '</script></div>';
    echo '<div class="pgc-card pgm-list" data-pgm-list></div>';
    echo '<p class="mu pgm-note">Живое место видно только во время заказа («на месте» и «с питомцем»), пока у зооняни открыто приложение. Вне работы — только район, который зооняня сама отметила в профиле.</p>';
    echo '</div>';
    return true;
}, 10, 2);

add_action('wp_ajax_petgo_nmap', function () {
    check_ajax_referer('petgo_ord', 'n');
    if (!petgo_can('office')) {
        wp_send_json(array('ok' => false));
    }
    wp_send_json(array_merge(array('ok' => true), petgo_nmap_data()));
});

/* вход: строка в «Настройках» и кнопка над списком заказов */
add_filter('petgo_settings_rows', function ($rows) {
    if (petgo_can('office')) {
        $rows[] = array('icon' => 'map', 'title' => 'Карта зоонянь', 'sub' => 'Кто где сейчас и кто ближе к заказу', 'url' => petgo_page_url(array('pg' => 'nmap')));
    }
    return $rows;
}, 5);

add_filter('petgo_head_extra', function ($h) {
    if (!petgo_can('office')) {
        return $h;
    }
    return $h . '<link rel="stylesheet" href="' . esc_url(petgo_asset_url('nmap.css')) . '"><script src="' . esc_url(petgo_asset_url('nmap.js')) . '" defer></script>';
});
