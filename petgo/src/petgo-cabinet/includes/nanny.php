<?php
if (!defined('ABSPATH')) {
    exit;
}

/* ============================================================
   41.0 ЗООНЯНЯ: график, адрес на карте, вес и породы, «О себе», свободные зооняни для клиента
   - Рабочее время PetGo: 08:30–20:30 (заказ должен закончиться не позже 20:30).
   - Зооняня в приложении («Профиль») отмечает дни и часы, когда свободна: обычная неделя (повторяется)
     и любая конкретная неделя отдельно (выходной, другие часы). Клиенту видны только свободные зооняни.
   - Свой адрес зооняня ставит точкой на карте — клиенту сначала предлагаются ближайшие зооняни.
   - «До скольких кг» и «Какие породы» — собаки тяжелее или других пород этой зооняне не предлагаются.
   ============================================================ */

/* рабочее время в минутах от полуночи */
function petgo_work_open() {
    return (int) apply_filters('petgo_work_open', 8 * 60 + 30);
}

function petgo_work_close() {
    return (int) apply_filters('petgo_work_close', 20 * 60 + 30);
}

function petgo_hm($min) {
    $min = max(0, (int) $min);
    return sprintf('%02d:%02d', intdiv($min, 60) % 24, $min % 60);
}

function petgo_hm_parse($s) {
    return preg_match('/^(\d{1,2}):(\d{2})$/', trim((string) $s), $m) ? (int) $m[1] * 60 + (int) $m[2] : -1;
}

/* минуты от полуночи и дата (Y-m-d) по времени Алматы */
function petgo_ts_parts($ts) {
    return array(wp_date('Y-m-d', (int) $ts, petgo_tz()), (int) wp_date('G', (int) $ts, petgo_tz()) * 60 + (int) wp_date('i', (int) $ts, petgo_tz()));
}

/* начало и конец заказа укладываются в рабочее время */
function petgo_in_work_hours($ts, $dur) {
    list(, $m) = petgo_ts_parts($ts);
    return $m >= petgo_work_open() && $m + max(0, (int) $dur) <= petgo_work_close();
}

/* ---------- 42.32 заказ заранее ----------
   Считаются только рабочие часы (08:30–20:30): ночь не идёт в счёт, отсчёт начинается с 08:30.
   - минимум — 3 рабочих часа (раньше заказать нельзя);
   - меньше 6 рабочих часов — СРОЧНЫЙ заказ: уходит всем зооняням, клиента предупреждаем, что зооняня может не успеть;
   - советуем заказывать заранее — за 12 часов. */
function petgo_lead_hours() {
    return max(0, (int) apply_filters('petgo_lead_hours', (int) get_option('petgo_lead_min_hours', 3)));
}

function petgo_lead_soft_hours() {
    return max(petgo_lead_hours(), (int) apply_filters('petgo_lead_soft_hours', 6));
}

function petgo_lead_reco_hours() {
    return (int) apply_filters('petgo_lead_reco_hours', 12);
}

/* самое раннее время, на которое клиент может заказать сейчас (по умолчанию — минимум, 3 рабочих часа) */
function petgo_lead_from($now = 0, $hours = null) {
    $now  = $now ? (int) $now : time();
    $need = (int) ($hours === null ? petgo_lead_hours() : $hours) * 60;
    $o    = petgo_work_open();
    $c    = petgo_work_close();
    $d    = new DateTime('@' . $now);
    $d->setTimezone(petgo_tz());
    $m    = (int) $d->format('G') * 60 + (int) $d->format('i');
    $d->setTime(0, 0);
    for ($i = 0; $i < 30; $i++) {
        if ($m < $o) {
            $m = $o;
        }
        if ($m < $c) {
            $av = $c - $m;
            if ($av >= $need) {
                $m += $need;
                break;
            }
            $need -= $av;
        }
        $d->modify('+1 day');
        $m = $o;
    }
    return $d->getTimestamp() + $m * 60;
}

/* срочный заказ: меньше 6 рабочих часов до начала */
function petgo_lead_urgent($ts, $now = 0) {
    return (int) $ts < petgo_lead_from($now, petgo_lead_soft_hours()) - 60;
}

function petgo_order_urgent($oid) {
    return (string) get_post_meta((int) $oid, '_urgent', true) === '1';
}

function petgo_lead_ok($ts) {
    return (int) $ts >= petgo_lead_from() - 60;
}

/* ---------- график зооняни ---------- */
function petgo_nn_week_default() {
    $w = array();
    for ($d = 1; $d <= 7; $d++) {
        $w[$d] = array('on' => 1, 'f' => petgo_work_open(), 't' => petgo_work_close());
    }
    return $w;
}

/* 42.15: день делится на часы (08:30, 09:30 … 19:30) — зооняня отмечает каждый час отдельно.
   'm' — какие часы отмечены (биты); старый график «с … до» переводится в часы сам */
function petgo_nn_slots() {
    return max(1, (int) ceil((petgo_work_close() - petgo_work_open()) / 60));
}

function petgo_nn_mask_from($f, $t) {
    $m = 0;
    for ($k = 0; $k < petgo_nn_slots(); $k++) {
        $a = petgo_work_open() + $k * 60;
        if ($a >= $f && min($a + 60, petgo_work_close()) <= $t) {
            $m |= 1 << $k;
        }
    }
    return $m;
}

function petgo_nn_day_clean($x) {
    $f = isset($x['f']) ? (int) $x['f'] : petgo_work_open();
    $t = isset($x['t']) ? (int) $x['t'] : petgo_work_close();
    $f = max(petgo_work_open(), min(petgo_work_close(), $f));
    $t = max(petgo_work_open(), min(petgo_work_close(), $t));
    $all = (1 << petgo_nn_slots()) - 1;
    $m   = isset($x['m']) ? ((int) $x['m'] & $all) : petgo_nn_mask_from($f, max($f, $t));
    if ($m) {
        /* «с … до» — от первого до последнего отмеченного часа (для подписей) */
        $lo = 0;
        while (!($m & (1 << $lo))) {
            $lo++;
        }
        $hi = petgo_nn_slots() - 1;
        while (!($m & (1 << $hi))) {
            $hi--;
        }
        $f = petgo_work_open() + $lo * 60;
        $t = min(petgo_work_close(), petgo_work_open() + ($hi + 1) * 60);
    }
    return array('on' => !empty($x['on']) && $m ? 1 : 0, 'f' => $f, 't' => max($f, $t), 'm' => $m);
}

/* все ли часы заказа отмечены у зооняни */
function petgo_nn_day_covers($d, $from, $to) {
    if (!$d['on']) {
        return false;
    }
    for ($k = 0; $k < petgo_nn_slots(); $k++) {
        $a = petgo_work_open() + $k * 60;
        if ($a < $to && $a + 60 > $from && !($d['m'] & (1 << $k))) {
            return false;
        }
    }
    return $from >= petgo_work_open() && $to <= petgo_work_close();
}

/* обычная неделя (1 — понедельник … 7 — воскресенье) */
function petgo_nn_week($uid) {
    $w = get_user_meta((int) $uid, 'petgo_nn_week', true);
    $d = petgo_nn_week_default();
    if (!is_array($w)) {
        return array_map('petgo_nn_day_clean', $d);
    }
    foreach ($d as $k => $v) {
        $d[$k] = isset($w[$k]) && is_array($w[$k]) ? petgo_nn_day_clean($w[$k]) : $v;
    }
    return $d;
}

/* отдельные дни (конкретная неделя): array('2026-12-07' => array(on, f, t)) */
function petgo_nn_days($uid) {
    $x = get_user_meta((int) $uid, 'petgo_nn_days', true);
    return is_array($x) ? $x : array();
}

/* график на конкретный день */
function petgo_nn_day($uid, $ymd) {
    $x = petgo_nn_days($uid);
    if (isset($x[$ymd]) && is_array($x[$ymd])) {
        return petgo_nn_day_clean($x[$ymd]);
    }
    $w = petgo_nn_week($uid);
    $n = (int) (new DateTime($ymd, petgo_tz()))->format('N');
    return $w[$n];
}

/* свободна ли зооняня: по графику и без других заказов в это время */
function petgo_nn_free($uid, $ts, $dur, $exclude = 0) {
    list($ymd, $m) = petgo_ts_parts($ts);
    $d = petgo_nn_day($uid, $ymd);
    if (!petgo_nn_day_covers($d, $m, $m + max(1, (int) $dur))) {
        return false;
    }
    return !petgo_conflict($uid, (int) $ts, max(1, (int) $dur), $exclude);
}

/* ---------- адрес зооняни, вес, породы ---------- */
function petgo_nn_geo($uid) {
    $g = get_user_meta((int) $uid, 'petgo_nn_geo', true);
    return is_array($g) && isset($g[0], $g[1]) && is_numeric($g[0]) && is_numeric($g[1]) ? array((float) $g[0], (float) $g[1]) : null;
}

function petgo_nn_kg($uid) {
    return max(0, (int) get_user_meta((int) $uid, 'petgo_nn_kg', true));
}

/* породы, с которыми зооняня гуляет (пусто — со всеми) */
function petgo_nn_breeds($uid) {
    $b = get_user_meta((int) $uid, 'petgo_nn_breeds', true);
    return is_array($b) ? array_values(array_filter(array_map('strval', $b))) : array();
}

/* 42.3: породы, с которыми зооняня не гуляет */
function petgo_nn_breeds_no($uid) {
    $b = get_user_meta((int) $uid, 'petgo_nn_breeds_no', true);
    return is_array($b) ? array_values(array_filter(array_map('strval', $b))) : array();
}

function petgo_pet_kg($pid) {
    $w = str_replace(',', '.', (string) get_post_meta((int) $pid, '_pf_weight', true));
    return preg_match('/\d+(\.\d+)?/', $w, $m) ? (float) $m[0] : 0.0;
}

/* подходит ли питомец зооняне: вес не больше её предела, порода — из её списка (кошкам порода не важна) */
function petgo_nn_fits($uid, $pid) {
    if (!$pid) {
        return true;
    }
    if ((string) get_post_meta((int) $pid, '_pf_species', true) !== 'dog') {
        return true;
    }
    $kg  = petgo_nn_kg($uid);
    $pkg = petgo_pet_kg($pid);
    if ($kg > 0 && $pkg > $kg) {
        return false;
    }
    $pb = (string) get_post_meta((int) $pid, '_pf_breed', true);
    $no = petgo_nn_breeds_no($uid);
    if ($no && petgo_breed_key($pb) !== '' && petgo_breed_match($pb, $no)) {
        return false;
    }
    $br = petgo_nn_breeds($uid);
    return !$br || petgo_breed_match($pb, $br);
}

/* место питомца (дом клиента) */
function petgo_pet_geo($pid) {
    $g = get_post_meta((int) $pid, '_home_geo', true);
    return is_array($g) && isset($g[0], $g[1]) && is_numeric($g[0]) && is_numeric($g[1]) ? array((float) $g[0], (float) $g[1]) : null;
}

function petgo_km($a, $b) {
    if (!$a || !$b) {
        return null;
    }
    $r  = 6371.0;
    $dl = deg2rad($b[0] - $a[0]);
    $dn = deg2rad($b[1] - $a[1]);
    $x  = sin($dl / 2) * sin($dl / 2) + cos(deg2rad($a[0])) * cos(deg2rad($b[0])) * sin($dn / 2) * sin($dn / 2);
    return round($r * 2 * atan2(sqrt($x), sqrt(1 - $x)), 1);
}

/* все зооняни, которые работают (не отключены) */
function petgo_nn_active() {
    $o = array();
    foreach (petgo_nannies() as $u) {
        if (!get_user_meta($u->ID, 'petgo_disabled', true)) {
            $o[(int) $u->ID] = $u;
        }
    }
    return $o;
}

/* свободные и подходящие зооняни на это время — ближайшие первыми.
   $days — сколько дней подряд (неделя визитов), $pid — питомец (вес, порода, адрес) */
function petgo_free_nannies($ts, $dur, $days = 1, $pid = 0, $exclude = 0) {
    $out = array();
    $pg  = $pid ? petgo_pet_geo($pid) : null;
    foreach (petgo_nn_active() as $id => $u) {
        if ($pid && !petgo_nn_fits($id, $pid)) {
            continue;
        }
        $ok = true;
        for ($i = 0; $i < max(1, (int) $days); $i++) {
            if (!petgo_nn_free($id, (int) $ts + $i * DAY_IN_SECONDS, $dur, $exclude)) {
                $ok = false;
                break;
            }
        }
        if ($ok) {
            $out[] = array('id' => $id, 'name' => $u->display_name, 'km' => petgo_km($pg, petgo_nn_geo($id)));
        }
    }
    usort($out, function ($a, $b) {
        if ($a['km'] === null || $b['km'] === null) {
            return $a['km'] === null ? ($b['km'] === null ? strcmp($a['name'], $b['name']) : 1) : -1;
        }
        return $a['km'] <=> $b['km'];
    });
    return $out;
}

/* ---------- уровень зооняни на сайте: галочки ---------- */
/* ✓ — проверенная: от 10 выполненных заказов и рейтинг от 4,5.
   ✓✓ — опытная: от 50 выполненных заказов, от 10 отзывов и рейтинг от 4,8. */
function petgo_nn_level($done, $rate, $rn) {
    if ($done >= 50 && $rn >= 10 && $rate >= 4.8) {
        return 2;
    }
    if ($done >= 10 && ($rn === 0 || $rate >= 4.5)) {
        return 1;
    }
    return 0;
}

function petgo_nn_level_text($l) {
    return $l >= 2 ? 'Опытная зооняня: от 50 заказов и 10 отзывов, рейтинг от 4,8' : ($l === 1 ? 'Проверенная зооняня: от 10 выполненных заказов, рейтинг от 4,5' : '');
}

/* краткий график на ближайшие дни (для сайта и кабинета клиента): «Сегодня 10:00–18:00», «Пн выходной» */
function petgo_nn_week_text($uid, $days = 7) {
    $o  = array();
    $wd = array(1 => 'Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб', 'Вс');
    for ($i = 0; $i < $days; $i++) {
        $ts  = time() + $i * DAY_IN_SECONDS;
        $ymd = wp_date('Y-m-d', $ts, petgo_tz());
        $d   = petgo_nn_day($uid, $ymd);
        $o[] = array('d' => $ymd, 'w' => $wd[(int) wp_date('N', $ts, petgo_tz())], 'on' => $d['on'], 'f' => petgo_hm($d['f']), 't' => petgo_hm($d['t']));
    }
    return $o;
}
