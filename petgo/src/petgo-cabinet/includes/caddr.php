<?php
if (!defined('ABSPATH')) {
    exit;
}

/* ============================================================
   42.25 АДРЕС КЛИЕНТА — УКАЗЫВАЕТ АДМИНИСТРАТОР
   Клиент не отметил адрес — администратор открывает питомца (или заказ), находит улицу или
   нажимает на карту, дописывает подъезд, этаж, квартиру, домофон. Адрес сохраняется питомцу
   (точка дома — для «ближайшей зооняни» и карты) и в профиль клиента.
   ============================================================ */

function petgo_ca_parts($pid) {
    $cid = (int) get_post_meta($pid, '_client', true);
    $p   = $cid ? get_user_meta($cid, 'petgo_addr_parts', true) : array();
    $p   = is_array($p) ? $p : array();
    $g   = function_exists('petgo_pet_geo') ? petgo_pet_geo($pid) : null;
    if ($g) {
        $p['lat'] = $g[0];
        $p['lng'] = $g[1];
    }
    if (empty($p['street'])) {
        $p['street'] = (string) get_post_meta($pid, '_pf_address', true);
    }
    return $p;
}

function petgo_ca_url($pid, $oid = 0) {
    return petgo_page_url(array_filter(array('pg' => 'caddr', 'pet' => (int) $pid, 'back' => (int) $oid)));
}

add_filter('petgo_app_title', function ($t, $pg) {
    return $pg === 'caddr' ? 'Адрес клиента' : $t;
}, 10, 2);

add_filter('petgo_app_page', function ($done, $pg) {
    if ($done || $pg !== 'caddr' || !petgo_can('office')) {
        return $done;
    }
    $pid = isset($_GET['pet']) ? (int) $_GET['pet'] : 0;
    if (!$pid || get_post_type($pid) !== 'petgo_pet') {
        echo petgo_empty('pets', 'Питомец не найден');
        return true;
    }
    $a   = petgo_ca_parts($pid);
    $cid = (int) get_post_meta($pid, '_client', true);
    $cu  = $cid ? get_userdata($cid) : null;
    $ll  = petgo_leaflet_urls();
    $has = !empty($a['lat']) && !empty($a['lng']);
    $f   = function ($n, $t, $v, $im = '') {
        return '<label class="pgf-row"><span>' . esc_html($t) . '</span><input type="text" name="' . $n . '" value="' . esc_attr((string) $v) . '" maxlength="20" autocomplete="off"' . ($im ? ' inputmode="' . $im . '"' : '') . '></label>';
    };
    echo petgo_form_open('caddr_save', 'class="pgca" data-pgca') . '<input type="hidden" name="pet" value="' . $pid . '"><input type="hidden" name="back" value="' . (isset($_GET['back']) ? (int) $_GET['back'] : 0) . '">';
    echo '<input type="hidden" name="lat" value="' . esc_attr($has ? $a['lat'] : '') . '"><input type="hidden" name="lng" value="' . esc_attr($has ? $a['lng'] : '') . '">';
    echo '<div class="pgc-card pgca-c"><div class="pgca-who">' . petgo_av(petgo_pet_avatar_url($pid), get_the_title($pid), 'md') . '<div><b>' . esc_html(get_the_title($pid)) . '</b><small class="mu">' . esc_html($cu ? 'Клиент: ' . $cu->display_name : 'Хозяин: ' . get_post_meta($pid, '_pf_owner', true)) . '</small></div></div>';
    echo '<div class="pgca-sec"><b>Улица и дом</b><div class="pgca-find"><input type="text" name="street" value="' . esc_attr(isset($a['street']) ? $a['street'] : '') . '" maxlength="160" placeholder="Например: проспект Абая, 150" autocomplete="off" required><button type="button" class="pgc-btn sm" data-pgca-find>Найти</button></div>';
    echo '<div class="pgca-map" data-pgca-map data-js="' . esc_attr($ll['js']) . '" data-css="' . esc_attr($ll['css']) . '"' . ($has ? ' data-lat="' . esc_attr($a['lat']) . '" data-lng="' . esc_attr($a['lng']) . '"' : '') . '></div>';
    echo '<p class="mu pgca-st" data-pgca-st>' . esc_html($has ? 'Дом отмечен. Нажмите на карту, чтобы поправить.' : 'Найдите улицу или нажмите на карте на дом клиента.') . '</p></div>';
    echo '<div class="pgca-sec"><b>Как попасть</b><div class="pgf-list">' . $f('ent', 'Подъезд', isset($a['ent']) ? $a['ent'] : '', 'numeric') . $f('fl', 'Этаж', isset($a['fl']) ? $a['fl'] : '', 'numeric') . $f('apt', 'Квартира', isset($a['apt']) ? $a['apt'] : '') . $f('code', 'Домофон', isset($a['code']) ? $a['code'] : '') . '</div></div>';
    if ($cu) {
        echo '<div class="pgca-sec"><label class="pgc-ck"><input type="checkbox" name="to_client" value="1" checked> <span>Сохранить и в профиль клиента (клиент увидит этот адрес у себя)</span></label></div>';
    }
    echo '<div class="pgca-sec"><button type="submit" class="pgc-btn wide lg">Сохранить адрес</button></div></div></form>';
    return true;
}, 10, 2);

add_action('admin_post_petgo_caddr_save', function () {
    petgo_guard('office');
    $pid = (int) petgo_p('pet');
    $oid = (int) petgo_p('back');
    if (!$pid || get_post_type($pid) !== 'petgo_pet') {
        petgo_flash('Питомец не найден', false);
        petgo_back('pets');
    }
    $la = petgo_p('lat');
    $lo = petgo_p('lng');
    $st = trim(mb_substr(sanitize_text_field((string) petgo_p('street')), 0, 160));
    if (!is_numeric($la) || !is_numeric($lo) || abs((float) $la) > 90 || abs((float) $lo) > 180 || $st === '') {
        petgo_flash('Укажите улицу и отметьте дом на карте', false);
        petgo_back('caddr', array('pet' => $pid));
    }
    $p = array('street' => $st);
    foreach (array('ent', 'fl', 'apt', 'code') as $k) {
        $p[$k] = mb_substr(sanitize_text_field((string) petgo_p($k)), 0, 20);
    }
    $p['lat'] = round((float) $la, 6);
    $p['lng'] = round((float) $lo, 6);
    $x = array($st);
    foreach (array('ent' => 'подъезд', 'fl' => 'этаж', 'apt' => 'кв.', 'code' => 'домофон') as $k => $w) {
        if ($p[$k] !== '') {
            $x[] = $w . ' ' . $p[$k];
        }
    }
    $addr = mb_substr(implode(', ', $x), 0, 200);
    update_post_meta($pid, '_pf_address', $addr);
    update_post_meta($pid, '_home_geo', array(round((float) $la, 5), round((float) $lo, 5), md5($addr)));
    $cid = (int) get_post_meta($pid, '_client', true);
    if ($cid && petgo_p('to_client') === '1') {
        update_user_meta($cid, 'petgo_addr_parts', $p);
        update_user_meta($cid, 'petgo_addr', $addr);
    }
    if (function_exists('petgo_audit')) {
        petgo_audit('pet_save', 'Адрес питомца «' . get_the_title($pid) . '» указан на карте: ' . $addr);
    }
    petgo_bump();
    petgo_flash('Адрес сохранён');
    if ($oid) {
        petgo_back('orders', array('o' => $oid));
    }
    petgo_back('pets');
});

/* в окне заказа у администратора — адрес и «Изменить на карте» / «Указать на карте» */
add_filter('petgo_order_detail_top', function ($h, $oid, $admin) {
    if (!$admin || !petgo_can('office')) {
        return $h;
    }
    $pid = (int) petgo_o($oid, 'pet');
    if (!$pid) {
        return $h;
    }
    $g = function_exists('petgo_pet_geo') ? petgo_pet_geo($pid) : null;
    return $h . '<a class="pgc-card pgca-link' . ($g ? '' : ' need') . '" href="' . esc_url(petgo_ca_url($pid, $oid)) . '">' . petgo_icon('map') . '<span><b>' . esc_html($g ? 'Адрес на карте отмечен' : 'Клиент не отметил дом на карте') . '</b><small>' . esc_html($g ? 'Изменить адрес клиента' : 'Указать адрес клиента на карте') . '</small></span>' . petgo_icon('right') . '</a>';
}, 30, 3);

add_filter('petgo_head_extra', function ($h) {
    if (!petgo_can('office')) {
        return $h;
    }
    return $h . '<script src="' . esc_url(petgo_asset_url('caddr.js')) . '" defer></script>';
});
