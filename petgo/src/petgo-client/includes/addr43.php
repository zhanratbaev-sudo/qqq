<?php
if (!defined('ABSPATH')) {
    exit;
}

/* ============================================================
   42.14 АДРЕС КЛИЕНТА — ГЛАВНОЕ
   При входе в кабинет: сначала «Включите уведомления», затем «Ваш адрес».
   Карта сразу находит, где клиент, булавка ставится на его дом, адрес подставляется сам;
   под картой — подъезд, этаж, квартира, домофон. Пока адреса нет — спрашиваем при каждом входе.
   На главной — карточка адреса и «Ближайшая зооняня — N км от вас».
   ============================================================ */

function petgo_cl_addrp($uid) {
    $a = get_user_meta((int) $uid, 'petgo_addr_parts', true);
    return is_array($a) ? $a : array();
}

function petgo_cl_addr_has($uid) {
    $a = petgo_cl_addrp($uid);
    return !empty($a['lat']) && !empty($a['lng']) && !empty($a['street']);
}

/* ближайшая к дому клиента зооняня (работающая, с отмеченным домом) */
function petgo_cl_nearest($uid) {
    $a = petgo_cl_addrp($uid);
    if (empty($a['lat']) || !function_exists('petgo_nn_active') || !function_exists('petgo_km') || !function_exists('petgo_nn_geo')) {
        return null;
    }
    $best = null;
    foreach (petgo_nn_active() as $id => $u) {
        $km = petgo_km(array((float) $a['lat'], (float) $a['lng']), petgo_nn_geo($id));
        if ($km !== null && ($best === null || $km < $best['km'])) {
            $best = array('id' => (int) $id, 'name' => $u->display_name, 'km' => $km);
        }
    }
    return $best;
}

function petgo_cl_addr_line($a) {
    $L = 'petgo_site_l';
    $x = array(isset($a['street']) ? (string) $a['street'] : '');
    foreach (array('ent' => 'подъезд', 'fl' => 'этаж', 'apt' => 'кв.', 'code' => 'домофон') as $k => $w) {
        if (!empty($a[$k])) {
            $x[] = $L($w) . ' ' . $a[$k];
        }
    }
    return implode(', ', array_filter($x, 'strlen'));
}

/* карточка на главной */
function petgo_cl_addr_card($uid) {
    $L = 'petgo_site_l';
    if (!petgo_cl_addr_has($uid)) {
        return '<button type="button" class="pg-b pgk-adc pgk-adc-need" data-k-addr><span class="pgk-adc-i">' . petgo_cl_icon('pin') . '</span><span class="pgk-adc-t"><b>' . esc_html($L('Укажите ваш адрес')) . '</b><small>' . esc_html($L('Покажем, какая зооняня ближе к вам, и как быстро она придёт')) . '</small></span>' . petgo_cl_icon('right', 'pg-i pgk-chev') . '</button>';
    }
    $a  = petgo_cl_addrp($uid);
    $n  = petgo_cl_nearest($uid);
    $nh = '';
    if ($n) {
        $min = max(5, (int) round($n['km'] / 4.5 * 60 / 5) * 5);
        $nh  = '<span class="pgk-adc-nn">' . petgo_cl_av(function_exists('petgo_user_avatar_url') ? petgo_user_avatar_url($n['id']) : '', $n['name']) . '<span><b>' . esc_html(petgo_site_lf('Ближайшая зооняня — %s км от вас', str_replace('.', ',', (string) $n['km']))) . '</b><small>' . esc_html($n['name'] . ' · ' . petgo_site_lf('около %s мин пешком', $min)) . '</small></span></span>';
    }
    return '<button type="button" class="pg-b pgk-adc" data-k-addr><span class="pgk-adc-i">' . petgo_cl_icon('pin') . '</span><span class="pgk-adc-t"><small>' . esc_html($L('Ваш адрес')) . '</small><b>' . esc_html(petgo_cl_addr_line($a)) . '</b></span><span class="pgk-adc-ed">' . esc_html($L('Изменить')) . '</span></button>' . $nh;
}

add_filter('petgo_cl_home_top', function ($h, $uid) {
    return $h . '<div class="pgk-adcw" data-k-adc>' . petgo_cl_addr_card($uid) . '</div>';
}, 10, 2);

/* лист «Ваш адрес» */
add_filter('petgo_cl_sheets', function ($h, $uid) {
    $L = 'petgo_site_l';
    $f = function ($n, $t, $m, $im = '') {
        return '<label class="pgk-f"><small>' . esc_html($t) . '</small><input type="text" name="' . $n . '" maxlength="' . $m . '"' . ($im !== '' ? ' inputmode="' . $im . '"' : '') . ' autocomplete="off"></label>';
    };
    $b  = '<form class="pgk-addrf" data-k-addrf novalidate><input type="hidden" name="lat"><input type="hidden" name="lng">';
    $b .= '<div class="pgk-aw" data-k-aw></div>';
    $b .= '<h4 class="pgk-gt">' . esc_html($L('Уточните, как к вам попасть')) . '</h4>';
    $b .= '<div class="pgk-list pgk-adr-more">' . $f('a_ent', $L('Подъезд'), 10, 'numeric') . $f('a_fl', $L('Этаж'), 10, 'numeric') . $f('a_apt', $L('Квартира'), 10) . $f('a_code', $L('Домофон'), 20) . '</div>';
    $b .= '<p class="pgk-err" role="alert" hidden></p>';
    $b .= '<button type="submit" class="pg-b pgk-btn pgk-btn-p pgk-go"><span>' . esc_html($L('Сохранить адрес')) . '</span><i class="pg-spin" aria-hidden="true"></i></button>';
    $b .= '<button type="button" class="pg-b pgk-link" data-k-addr-later>' . esc_html($L('Позже')) . '</button></form>';
    return $h . petgo_cl_sheet('addr', $L('Ваш адрес'), $b, $L('Отметьте дом на карте — покажем, какая зооняня ближе к вам.'), 'pgk-sheet-addr');
}, 12, 2);

add_filter('petgo_cl_cfg', function ($cfg, $uid = 0) {
    $cfg['addrAsk'] = $uid && !petgo_cl_addr_has($uid) ? 1 : 0;
    foreach (array('Сначала подпишите договор — без него заказ оформить нельзя. Это один раз, 1 минута.', 'Сохранить адрес', 'Адрес сохранён', 'Отметьте дом на карте.', 'Ищем, где вы…') as $x) {
        $cfg['tr'][$x] = petgo_site_l($x);
    }
    return $cfg;
}, 30, 2);

add_action('petgo_cl_op', function ($op, $uid) {
    if ($op !== 'addr_save') {
        return;
    }
    $L  = 'petgo_site_l';
    $la = petgo_p('lat');
    $lo = petgo_p('lng');
    $st = trim(mb_substr(sanitize_text_field((string) petgo_p('a_street')), 0, 160));
    if (!is_numeric($la) || !is_numeric($lo) || abs((float) $la) > 90 || abs((float) $lo) > 180 || ((float) $la === 0.0 && (float) $lo === 0.0) || $st === '') {
        petgo_cl_json(false, array('msg' => $L('Отметьте дом на карте.')));
    }
    $p = array('street' => $st);
    foreach (array('ent' => 'a_ent', 'fl' => 'a_fl', 'apt' => 'a_apt', 'code' => 'a_code') as $k => $fn) {
        $p[$k] = mb_substr(sanitize_text_field((string) petgo_p($fn)), 0, 20);
    }
    $p['lat'] = round((float) $la, 6);
    $p['lng'] = round((float) $lo, 6);
    $old  = (string) get_user_meta($uid, 'petgo_addr', true);
    $addr = mb_substr(petgo_cl_addr_line($p), 0, 200);
    update_user_meta($uid, 'petgo_addr_parts', $p);
    update_user_meta($uid, 'petgo_addr', $addr);
    /* питомцам без адреса или со старым адресом профиля — новый адрес и точка дома */
    if (function_exists('petgo_cl_pets')) {
        foreach (petgo_cl_pets($uid) as $pt) {
            $pid = is_object($pt) ? (int) $pt->ID : (int) $pt;
            $cur = trim((string) get_post_meta($pid, '_pf_address', true));
            if ($cur === '' || $cur === $old) {
                update_post_meta($pid, '_pf_address', $addr);
                update_post_meta($pid, '_home_geo', array(round((float) $la, 5), round((float) $lo, 5), md5($addr)));
            }
        }
    }
    if (function_exists('petgo_event')) {
        petgo_event('cl_profile', array('user' => (int) $uid));
    }
    petgo_cl_json(true, array('msg' => $L('Адрес сохранён'), 'parts' => $p, 'addr' => $addr, 'card' => petgo_cl_addr_card($uid)));
}, 10, 2);

add_filter('petgo_site_dict_more', function ($d) {
    return array_merge($d, array(
        'Укажите ваш адрес' => array('Мекенжайыңызды көрсетіңіз', 'Add your address'),
        'Покажем, какая зооняня ближе к вам, и как быстро она придёт' => array('Қай күтуші сізге жақын екенін және қаншалықты тез келетінін көрсетеміз', 'We will show which sitter is closest and how fast they can come'),
        'Ближайшая зооняня — %s км от вас' => array('Ең жақын күтуші — сізден %s км', 'Nearest sitter — %s km away'),
        'около %s мин пешком' => array('жаяу шамамен %s мин', 'about %s min on foot'),
        'Ваш адрес' => array('Мекенжайыңыз', 'Your address'),
        'Изменить' => array('Өзгерту', 'Edit'),
        'Уточните, как к вам попасть' => array('Сізге қалай кіруге болатынын нақтылаңыз', 'How to get to you'),
        'Сохранить адрес' => array('Мекенжайды сақтау', 'Save address'),
        'Адрес сохранён' => array('Мекенжай сақталды', 'Address saved'),
        'Отметьте дом на карте.' => array('Үйіңізді картадан белгілеңіз.', 'Mark your home on the map.'),
        'Отметьте дом на карте — покажем, какая зооняня ближе к вам.' => array('Үйіңізді картадан белгілеңіз — қай күтуші жақын екенін көрсетеміз.', 'Mark your home on the map — we will show the nearest sitter.'),
        'Сначала подпишите договор — без него заказ оформить нельзя. Это один раз, 1 минута.' => array('Алдымен шартқа қол қойыңыз — онсыз тапсырыс беру мүмкін емес. Бір рет, 1 минут.', 'Please sign the contract first — bookings are not possible without it. Once, 1 minute.'),
        'Позже' => array('Кейінірек', 'Later'),
        'Проверьте заказ' => array('Тапсырысты тексеріңіз', 'Check your order'),
        'Завтра' => array('Ертең', 'Tomorrow'),
        'Питомец' => array('Үй жануары', 'Pet'),
        'Услуга' => array('Қызмет', 'Service'),
        'Адрес' => array('Мекенжай', 'Address'),
        'Зооняня' => array('Күтуші', 'Sitter'),
        'Сумма' => array('Сома', 'Total'),
        'любая свободная' => array('кез келген бос', 'any available'),
        'Срочный заказ: зооняня может не успеть.' => array('Шұғыл тапсырыс: күтуші үлгермеуі мүмкін.', 'Urgent order: the sitter may not make it.'),
        'Да, всё верно — заказать' => array('Иә, бәрі дұрыс — тапсырыс беру', 'Yes, all correct — book'),
        'Изменить день или время' => array('Күнін немесе уақытын өзгерту', 'Change day or time'),
        'воскресенье' => array('жексенбі', 'Sunday'), 'понедельник' => array('дүйсенбі', 'Monday'), 'вторник' => array('сейсенбі', 'Tuesday'), 'среда' => array('сәрсенбі', 'Wednesday'), 'четверг' => array('бейсенбі', 'Thursday'), 'пятница' => array('жұма', 'Friday'), 'суббота' => array('сенбі', 'Saturday'),
        'Лучше заказывать заранее — за 12 часов. Срочный заказ можно оформить за 3 рабочих часа (рабочее время 08:30–20:30, ночь не считается), но зооняня может не успеть.' => array('Алдын ала тапсырыс берген дұрыс — 12 сағат бұрын. Шұғыл тапсырысты 3 жұмыс сағаты бұрын беруге болады (жұмыс уақыты 08:30–20:30, түн есептелмейді), бірақ күтуші үлгермеуі мүмкін.', 'Best to book ahead — 12 hours before. An urgent order is possible 3 working hours ahead (working hours 08:30–20:30, night time does not count), but the sitter may not make it.'),
        'Срочный заказ' => array('Шұғыл тапсырыс', 'Urgent order'),
        'До начала меньше 6 часов. Отправим заказ всем зооняням сразу — зооняня может успеть, а может и не успеть. Если никто не возьмёт, мы сообщим.' => array('Басталуына 6 сағаттан аз қалды. Тапсырысты барлық күтушілерге бірден жібереміз — күтуші үлгеруі де, үлгермеуі де мүмкін. Ешкім алмаса, хабарлаймыз.', 'Less than 6 hours to start. We will send the order to all sitters at once — a sitter may or may not make it. If nobody takes it, we will let you know.'),
        'Срочный заказ: отправили всем зооняням. Зооняня может не успеть — если никто не возьмёт, мы сообщим.' => array('Шұғыл тапсырыс: барлық күтушілерге жібердік. Күтуші үлгермеуі мүмкін — ешкім алмаса, хабарлаймыз.', 'Urgent order: sent to all sitters. A sitter may not make it — if nobody takes it, we will let you know.'),
        'Ищем, где вы…' => array('Қайда екеніңізді іздеп жатырмыз…', 'Finding you…'),
        'Заказ — минимум за %s рабочих часов: рабочее время 08:30–20:30, ночь не считается.' => array('Тапсырыс — кемінде %s жұмыс сағаты бұрын: жұмыс уақыты 08:30–20:30, түн есептелмейді.', 'Book at least %s working hours ahead: working hours are 08:30–20:30, night time does not count.'),
        'Заказ принимаем минимум за %s рабочих часов (рабочее время 08:30–20:30, ночь не считается). Ближайшее время для заказа: %s.' => array('Тапсырысты кемінде %s жұмыс сағаты бұрын қабылдаймыз (жұмыс уақыты 08:30–20:30, түн есептелмейді). Ең жақын уақыт: %s.', 'We accept bookings at least %s working hours ahead (08:30–20:30, night does not count). Earliest time: %s.'),
    ));
});
