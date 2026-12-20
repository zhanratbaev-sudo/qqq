<?php
if (!defined('ABSPATH')) {
    exit;
}

/* ============================================================
   42.18 ЗАКАЗЫ: УДОБНЫЙ СПИСОК
   Сверху — «Сейчас идут», «Без зооняни», «Проверить»; дальше — по дням («Сегодня», «Завтра», «Пн, 8 дек»).
   В карточке только время (дата — в заголовке дня). Быстрые фильтры без перезагрузки.
   Заказ без зооняни — назначить прямо из списка: свободные подходящие зооняни, ближайшие сверху.
   ============================================================ */

function petgo_ogroup_dm($ts) {
    $m = array(1 => 'января', 'февраля', 'марта', 'апреля', 'мая', 'июня', 'июля', 'августа', 'сентября', 'октября', 'ноября', 'декабря');
    return wp_date('j', $ts, petgo_tz()) . ' ' . $m[(int) wp_date('n', $ts, petgo_tz())];
}

function petgo_ogroup_day($ts) {
    $tz  = petgo_tz();
    $d   = wp_date('Y-m-d', $ts, $tz);
    $now = time();
    if ($d === wp_date('Y-m-d', $now, $tz)) {
        return 'Сегодня, ' . petgo_ogroup_dm($ts);
    }
    if ($d === wp_date('Y-m-d', $now + DAY_IN_SECONDS, $tz)) {
        return 'Завтра, ' . petgo_ogroup_dm($ts);
    }
    if ($d < wp_date('Y-m-d', $now, $tz)) {
        return 'Прошедшие';
    }
    $wd = array(1 => 'Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб', 'Вс');
    return $wd[(int) wp_date('N', $ts, $tz)] . ', ' . petgo_ogroup_dm($ts);
}

/* «Пн 8 дек» / «Сегодня» / «Завтра» — для групп без дней */
function petgo_ogroup_short($ts) {
    $tz = petgo_tz();
    $d  = wp_date('Y-m-d', $ts, $tz);
    if ($d === wp_date('Y-m-d', time(), $tz)) {
        return 'Сегодня';
    }
    if ($d === wp_date('Y-m-d', time() + DAY_IN_SECONDS, $tz)) {
        return 'Завтра';
    }
    $wd = array(1 => 'Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб', 'Вс');
    return $wd[(int) wp_date('N', $ts, $tz)] . ' ' . wp_date('j.m', $ts, $tz);
}

/* к какой группе-фильтру относится заказ */
function petgo_ord_kind($id) {
    $st = petgo_o($id, 'status');
    if ($st === 'arrived' || $st === 'picked') {
        return 'run';
    }
    if ($st === 'new') {
        return 'new';
    }
    if ($st === 'done') {
        return 'chk';
    }
    if ($st === 'assigned' && function_exists('petgo_nn_reply_need') && petgo_nn_reply_need($id)) {
        return 'ask';
    }
    return 'plan';
}

/* свободные и подходящие зооняни для заказа: ближайшие к дому питомца сверху */
function petgo_free_for($oid) {
    $ts  = (int) petgo_o($oid, 'ts');
    $dur = max(1, (int) petgo_o($oid, 'dur'));
    $pid = (int) petgo_o($oid, 'pet');
    $pg  = function_exists('petgo_pet_geo') ? petgo_pet_geo($pid) : null;
    $out = array();
    if (!function_exists('petgo_nn_free')) {
        return $out;
    }
    $ok = petgo_assignees();
    foreach (petgo_nn_active() as $id => $u) {
        if (!isset($ok[$id]) || !petgo_nn_free($id, $ts, $dur, $oid) || (function_exists('petgo_nn_fits') && !petgo_nn_fits($id, $pid))) {
            continue;
        }
        $km    = $pg ? petgo_km($pg, petgo_nn_geo($id)) : null;
        $out[] = array('u' => $u, 'km' => $km, 'ct' => !function_exists('petgo_nct_block') || !petgo_nct_block($id));
    }
    usort($out, function ($a, $b) {
        $x = $a['km'] === null ? 9999 : $a['km'];
        $y = $b['km'] === null ? 9999 : $b['km'];
        return $x <=> $y;
    });
    return $out;
}

/* в карточке заказа без зооняни — «Назначить» прямо из списка */
add_filter('petgo_order_card_extra', function ($h, $id, $admin) {
    if (!$admin || !petgo_can('office') || petgo_o($id, 'status') !== 'new' || empty($GLOBALS['petgo_qa_on'])) {
        return $h;
    }
    $fr = petgo_free_for($id);
    if (!$fr) {
        return $h . '<div class="pgc-qa"><span class="mu">Свободных подходящих зоонянь нет — откройте заказ</span></div>';
    }
    $o = '';
    foreach (array_slice($fr, 0, 12) as $i => $x) {
        $o .= '<option value="' . (int) $x['u']->ID . '"' . ($i === 0 ? ' selected' : '') . '>' . esc_html($x['u']->display_name . ($x['km'] !== null ? ' · ' . str_replace('.', ',', (string) $x['km']) . ' км' : '') . ($x['ct'] ? '' : ' · нет договора')) . '</option>';
    }
    return $h . petgo_form_open('order_assign', 'class="pgc-qa"') . '<input type="hidden" name="order" value="' . (int) $id . '"><select name="nanny" aria-label="Зооняня">' . $o . '</select><button class="pgc-btn sm" type="submit">Назначить</button></form>';
}, 10, 3);

/* список по группам: $admin — список администратора, иначе — «Текущие» зооняни */
function petgo_orders_grouped($list, $admin) {
    $G = array('run' => array(), 'new' => array(), 'chk' => array(), 'days' => array());
    $C = array('run' => 0, 'new' => 0, 'chk' => 0, 'ask' => 0, 'plan' => 0);
    foreach ($list as $o) {
        $k = petgo_ord_kind($o->ID);
        $C[$k]++;
        if ($k === 'run' || ($admin && ($k === 'new' || $k === 'chk'))) {
            $G[$k][] = $o;
        } else {
            $G['days'][petgo_ogroup_day((int) petgo_o($o->ID, 'ts'))][] = $o;
        }
    }
    if ($admin && count($list) > 3) {
        $F = array('*' => array('Все', count($list)), 'run' => array('Сейчас идут', $C['run']), 'new' => array('Без зооняни', $C['new']), 'ask' => array('Зооняня не приняла', $C['ask']), 'chk' => array('Проверить', $C['chk']));
        echo '<div class="pgc-chips pgc-of">';
        foreach ($F as $k => $v) {
            if ($k === '*' || $v[1]) {
                echo '<button type="button" class="pgc-chip' . ($k === '*' ? ' on' : '') . '" data-of-f="' . $k . '">' . esc_html($v[0]) . '<i>' . (int) $v[1] . '</i></button>';
            }
        }
        echo '</div>';
    }
    $GLOBALS['petgo_qa_on'] = $admin;
    $sec = function ($title, $arr, $cls = '') use ($admin) {
        if (!$arr) {
            return;
        }
        echo '<div class="pgc-og' . $cls . '" data-og><h3 class="pgc-ogh">' . esc_html($title) . '<i>' . count($arr) . '</i></h3>';
        foreach ($arr as $o) {
            $c = petgo_order_card($o, $admin, 0, strpos($cls, 'need') !== false ? 'd' : true);
            echo preg_replace('/^<div class="pgc-ord/', '<div data-of="' . petgo_ord_kind($o->ID) . '" class="pgc-ord', $c, 1);
        }
        echo '</div>';
    };
    petgo_prime($list);
    $sec('Сейчас идут', $G['run'], ' run');
    $sec('Нужно назначить зооняню', $G['new'], ' need');
    $sec('Проверить и подтвердить', $G['chk'], ' need');
    foreach ($G['days'] as $t => $arr) {
        $sec($t, $arr);
    }
    $GLOBALS['petgo_qa_on'] = false;
}
