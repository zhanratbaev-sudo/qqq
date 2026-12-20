<?php
/**
 * 42.25–42.26: обучение зоонянь — презентация «как пользоваться приложением» + безопасность + тест.
 * Открывается внутри кабинета (кабинет → Профиль → «Обучение и тест», ?pg=learn), тест сдаётся там же,
 * результат сохраняется у зооняни (user meta petgo_learn). Администратор видит результаты:
 * кабинет → Сотрудники → «Обучение» (?pg=tests).
 * Сама страница — training/index.html, отдаётся по ?petgo=obuchenie только вошедшим (42.29: обычной страницей, без iframe).
 */
if (!defined('ABSPATH')) {
    exit;
}

define('PETGO_LEARN_TOTAL', 25);
define('PETGO_LEARN_NEED', 20);

/* значки в стиле приложения (24×24, линия 1.9) */
function petgo_learn_icons() {
    return array(
        'paw'      => '<circle cx="6" cy="11" r="1.8"/><circle cx="10" cy="6.5" r="1.8"/><circle cx="14.5" cy="6.5" r="1.8"/><circle cx="18.5" cy="11" r="1.8"/><path d="M12.2 12c-3 0-5.2 3-5.2 5 0 1.8 1.8 2.6 5.2 2.6s5.2-.8 5.2-2.6c0-2-2.2-5-5.2-5z"/>',
        'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'install'  => '<rect x="6" y="2.5" width="12" height="19" rx="3"/><path d="M12 7.5v7M9 12l3 3 3-3"/>',
        'shield'   => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/>',
        'done'     => '<circle cx="12" cy="12" r="9"/><path d="M8 12.5l3 3 5-6"/>',
        'check'    => '<path d="M5 12.5l4.5 4.5L19 7"/>',
        'map'      => '<path d="M9 4L3 6.5v13L9 17l6 2.5 6-2.5v-13L15 7z"/><path d="M9 4v13M15 7v12.5"/>',
        'star'     => '<path d="M12 3.2l2.6 5.4 5.9.8-4.3 4.1 1 5.9L12 16.6 6.8 19.4l1-5.9L3.5 9.4l5.9-.8z"/>',
        'play'     => '<circle cx="12" cy="12" r="9"/><path d="M10 8.5v7l5.5-3.5z"/>',
        'jobs'     => '<rect x="3.5" y="7" width="17" height="13" rx="2.5"/><path d="M9 7V5.5A1.5 1.5 0 0 1 10.5 4h3A1.5 1.5 0 0 1 15 5.5V7M3.5 12.5h17"/>',
        'idcard'   => '<rect x="3" y="5" width="18" height="14" rx="2.5"/><circle cx="9" cy="11" r="2.2"/><path d="M5.8 16c.6-1.6 1.8-2.4 3.2-2.4s2.6.8 3.2 2.4M14.5 10h4M14.5 13.5h3"/>',
        'pin'      => '<path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
        'qr'       => '<rect x="3.5" y="3.5" width="6.5" height="6.5" rx="1.2"/><rect x="14" y="3.5" width="6.5" height="6.5" rx="1.2"/><rect x="3.5" y="14" width="6.5" height="6.5" rx="1.2"/><path d="M14 14h3v3M20.5 14v.01M14 20.5h3M20.5 17.5v3h-3"/>',
        'route'    => '<circle cx="6" cy="18" r="2.5"/><circle cx="18" cy="6" r="2.5"/><path d="M8.5 18H16a3 3 0 0 0 0-6H8a3 3 0 0 1 0-6h7.5"/>',
        'edit'     => '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="M13.5 6.5l4 4"/>',
        'home'     => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V20a1 1 0 0 0 1 1h4v-6h4v6h4a1 1 0 0 0 1-1V9.5"/>',
        'link'     => '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>',
        'key'      => '<circle cx="8" cy="15" r="4"/><path d="M11 12l8-8M16 7l2.5 2.5M14 9l2 2"/>',
        'bell'     => '<path d="M6 9a6 6 0 0 1 12 0c0 6 2 7.5 2 7.5H4S6 15 6 9"/><path d="M10 20a2 2 0 0 0 4 0"/>',
        'ban'      => '<circle cx="12" cy="12" r="9"/><path d="M5.6 5.6l12.8 12.8"/>',
        'camera'   => '<path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/>',
        'cal'      => '<rect x="3" y="4.5" width="18" height="16.5" rx="3"/><path d="M3 9.5h18M8 2.5v4M16 2.5v4"/>',
        'scale'    => '<path d="M12 4v16M7 20h10M5 7h14"/><path d="M5 7l-2.5 6a2.5 2.5 0 0 0 5 0zM19 7l-2.5 6a2.5 2.5 0 0 0 5 0z"/>',
        'chat'     => '<path d="M21 11.5a8.5 8.5 0 0 1-12.3 7.6L3.5 20.5l1.4-4.8A8.5 8.5 0 1 1 21 11.5z"/>',
        'wallet'   => '<rect x="3" y="6" width="18" height="14" rx="3"/><path d="M3 10h18M16 15h2"/><path d="M6 6l9-3 1.5 3"/>',
        'user'     => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"/>',
        'info'     => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
        'alert'    => '<path d="M12 3.5 2.5 20h19z"/><path d="M12 10v4.5M12 17.2v.01"/>',
        'hash'     => '<path d="M5 9h15M4 15h15M10 3.5 8 20.5M16 3.5l-2 17"/>',
        'door'     => '<path d="M6 21V4.5A1.5 1.5 0 0 1 7.5 3h9A1.5 1.5 0 0 1 18 4.5V21M3.5 21h17"/><path d="M14.5 12v.01"/>',
        'hand'     => '<path d="M8 12V5.5a1.5 1.5 0 0 1 3 0V11M11 10.5V4a1.5 1.5 0 0 1 3 0v6.5M14 10.5V5.5a1.5 1.5 0 0 1 3 0V13M17 11a1.5 1.5 0 0 1 3 0v3a7 7 0 0 1-7 7h-1a6 6 0 0 1-5-2.7L4 14.5a1.6 1.6 0 0 1 2.6-1.8L8 14"/>',
        'zone'     => '<path d="M4 7l5-3 6 3 5-3v13l-5 3-6-3-5 3z" stroke-dasharray="2.5 2.5"/>',
        'lock'     => '<rect x="5" y="10.5" width="14" height="10" rx="2.5"/><path d="M8 10.5V8a4 4 0 0 1 8 0v2.5"/>',
        'smile'    => '<circle cx="12" cy="12" r="9"/><path d="M8.5 14.5a4.5 4.5 0 0 0 7 0M9 9.5v.01M15 9.5v.01"/>',
        'leash'    => '<circle cx="6.5" cy="17.5" r="3"/><path d="M8.7 15.3 18 6"/><path d="M15 4.5h4.5V9"/>',
        'swap'     => '<path d="M7 7h13M16 3l4 4-4 4M17 17H4M8 13l-4 4 4 4"/>',
        'phoneoff' => '<rect x="6" y="2.5" width="12" height="19" rx="3"/><path d="M3 3l18 18"/>',
        'sun'      => '<circle cx="12" cy="12" r="4"/><path d="M12 2.5v2M12 19.5v2M4.6 4.6l1.4 1.4M18 18l1.4 1.4M2.5 12h2M19.5 12h2M4.6 19.4 6 18M18 6l1.4-1.4"/>',
        'snow'     => '<path d="M12 2.5v19M3.8 7.2l16.4 9.6M3.8 16.8l16.4-9.6"/><path d="M9.5 4.5 12 6l2.5-1.5M9.5 19.5 12 18l2.5 1.5"/>',
        'phone'    => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/>',
        'battery'  => '<rect x="2.5" y="7" width="17" height="10" rx="2.5"/><path d="M22 10.5v3M6 10.5v3M9.5 10.5v3M13 10.5v3"/>',
        'drop'     => '<path d="M12 3s6 6.5 6 11a6 6 0 0 1-12 0c0-4.5 6-11 6-11z"/>',
        'back'     => '<path d="M15 5l-7 7 7 7"/>',
        'list'     => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'zoom'     => '<circle cx="11" cy="11" r="6.5"/><path d="M16 16l4.5 4.5M11 8.5v5M8.5 11h5"/>',
        'close'    => '<path d="M6 6l12 12M18 6 6 18"/>',
        'learn'    => '<path d="M2.5 9 12 4.5 21.5 9 12 13.5z"/><path d="M6.5 11v4.5c0 1.5 2.5 3 5.5 3s5.5-1.5 5.5-3V11M21.5 9v5"/>',
    );
}

function petgo_learn_svg($n) {
    $P = petgo_learn_icons();
    if (!isset($P[$n])) {
        return '';
    }
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $P[$n] . '</svg>';
}

/* ---------- результаты ---------- */
function petgo_learn_attempts($uid) {
    $r = get_user_meta((int) $uid, 'petgo_learn', true);
    return is_array($r) ? $r : array();
}

function petgo_learn_best($uid) {
    $a    = petgo_learn_attempts($uid);
    $best = array('n' => count($a), 'best' => 0, 'total' => PETGO_LEARN_TOTAL, 'pass' => false, 'pass_at' => 0, 'last_at' => 0, 'review' => false);
    foreach ($a as $x) {
        $best['last_at'] = max($best['last_at'], (int) $x['at']);
        if ((int) $x['score'] > $best['best']) {
            $best['best']  = (int) $x['score'];
            $best['total'] = (int) $x['total'];
        }
        if (!empty($x['review'])) {
            $best['review'] = true;
        }
        if (!empty($x['pass']) && !$best['pass']) {
            $best['pass']    = true;
            $best['pass_at'] = (int) $x['at'];
        }
    }
    return $best;
}

function petgo_learn_cab_url($args = array()) {
    return function_exists('petgo_page_url') ? petgo_page_url($args) : home_url('/');
}

/* 42.29: обучение открывается обычной страницей (не в iframe) — иначе в браузере Google на iPhone срезается верх */
function petgo_learn_deck_url() {
    return add_query_arg('petgo', 'obuchenie', home_url('/'));
}

/* ============================================================
   42.30: КОНТРОЛЬ ТЕСТА
   - перед тестом согласие + доступ к камере; без камеры тест не начать
   - 42.31: кадр с камеры каждые 30 с и снимок экрана теста каждые 20 с -> чат «Зооняни» (видят только админ/владелец; у самой зооняни скрыто)
   - выход со страницы фиксируется, на 3-й раз попытка аннулируется
   - автоматический браузер / ИИ-агент / нет фото с камеры -> попытка не засчитывается, уходит «на проверку» администратору
   ============================================================ */
define('PETGO_LEARN_HIDE', 999999999); /* subject_id сообщений теста: не 0 и не id зооняни -> зооняне не видно */
define('PETGO_LEARN_MIN_SHOTS', 2);
define('PETGO_LEARN_MIN_SECS', 90);

function petgo_learn_cur($uid) {
    $c = get_user_meta((int) $uid, 'petgo_learn_cur', true);
    return is_array($c) && !empty($c['tok']) ? $c : null;
}

function petgo_learn_tok_ok($uid) {
    $c   = petgo_learn_cur($uid);
    $tok = isset($_POST['tok']) ? sanitize_key(wp_unslash($_POST['tok'])) : '';
    return ($c && $tok !== '' && hash_equals($c['tok'], $tok)) ? $c : null;
}

/* сообщение в чат «Зооняни», скрытое от зоонянь */
function petgo_learn_chat($body, $photo = '') {
    if (!function_exists('petgo_chat_id') || !function_exists('petgo_tb')) {
        return;
    }
    $cid = petgo_chat_id('sys_nannies');
    if (!$cid) {
        return;
    }
    global $wpdb;
    $wpdb->insert(petgo_tb('msgs'), array('chat_id' => $cid, 'user_id' => 0, 'subject_id' => PETGO_LEARN_HIDE, 'kind' => 'learn', 'body' => $body, 'photo' => (string) $photo, 'ts' => time()), array('%d', '%d', '%d', '%s', '%s', '%s', '%d'));
}

function petgo_learn_push_attempt($uid, $x) {
    $a   = petgo_learn_attempts($uid);
    $a[] = $x;
    if (count($a) > 30) {
        $a = array_slice($a, -30);
    }
    update_user_meta($uid, 'petgo_learn', $a);
}

/* начало теста: выдаём токен попытки; брошенная прошлая попытка (были фото) записывается как «прервана» */
add_action('wp_ajax_petgo_learn_start', function () {
    if (!check_ajax_referer('petgo_learn', 'n', false) || !petgo_learn_is_staff()) {
        wp_send_json_error('nonce', 403);
    }
    $uid = get_current_user_id();
    $ph  = (isset($_POST['ph']) && $_POST['ph'] === 'test') ? 'test' : 'page';
    $old = petgo_learn_cur($uid);
    /* 42.32: сессия начинается при открытии обучения; тест — внутри неё (qat = начало теста) */
    $same = petgo_learn_tok_ok($uid);
    if ($same && $ph === 'test') {
        if (!empty($same['qat']) && (!empty($same['shots']) || !empty($same['lv']))) {
            petgo_learn_push_attempt($uid, array('at' => (int) $same['qat'], 'score' => 0, 'total' => PETGO_LEARN_TOTAL, 'pass' => false, 'secs' => max(0, time() - (int) $same['qat']), 'wrong' => array(), 'shots' => (array) $same['shots'], 'scr' => isset($same['scr']) ? (array) $same['scr'] : array(), 'lv' => (int) $same['lv'], 'flags' => array('abort')));
        }
        $same['qat']   = time();
        $same['shots'] = array();
        $same['scr']   = array();
        $same['lv']    = 0;
        update_user_meta($uid, 'petgo_learn_cur', $same);
        wp_send_json_success(array('tok' => $same['tok']));
    }
    if ($old && !empty($old['qat']) && (!empty($old['shots']) || !empty($old['lv']))) {
        $old['at'] = (int) $old['qat'];
        petgo_learn_push_attempt($uid, array('at' => (int) $old['at'], 'score' => 0, 'total' => PETGO_LEARN_TOTAL, 'pass' => false, 'secs' => max(0, time() - (int) $old['at']), 'wrong' => array(), 'shots' => (array) $old['shots'], 'scr' => isset($old['scr']) ? (array) $old['scr'] : array(), 'lv' => (int) $old['lv'], 'flags' => array('abort')));
    }
    $tok = strtolower(wp_generate_password(24, false));
    update_user_meta($uid, 'petgo_learn_cur', array('tok' => $tok, 'at' => time(), 'qat' => $ph === 'test' ? time() : 0, 'shots' => array(), 'scr' => array(), 'lv' => 0, 'last' => 0, 'last_s' => 0, 'tn' => 0));
    wp_send_json_success(array('tok' => $tok));
});

/* фото с камеры во время теста */
add_action('wp_ajax_petgo_learn_shot', function () {
    if (!check_ajax_referer('petgo_learn', 'n', false)) {
        wp_send_json_error('nonce', 403);
    }
    $uid = get_current_user_id();
    $c   = petgo_learn_tok_ok($uid);
    if (!$c || !function_exists('petgo_save_image') || empty($_FILES['photo'])) {
        wp_send_json_error('bad', 400);
    }
    $type = (isset($_POST['type']) && $_POST['type'] === 'scr') ? 'scr' : 'cam';
    $u    = wp_get_current_user();
    if (empty($c['qat'])) {
        /* обучение (до теста): только кадры с камеры -> чат, потолок ~40 минут */
        if ($type !== 'cam' || (int) (isset($c['tn']) ? $c['tn'] : 0) >= 80 || time() - (int) $c['last'] < 5) {
            wp_send_json_success(array('skip' => 1));
        }
        $r = petgo_save_image($_FILES['photo'], 640, 70);
        if (!is_array($r)) {
            wp_send_json_error('photo', 400);
        }
        $c['tn']   = (int) (isset($c['tn']) ? $c['tn'] : 0) + 1;
        $c['last'] = time();
        update_user_meta($uid, 'petgo_learn_cur', $c);
        $sl = isset($_POST['sl']) ? (int) $_POST['sl'] : 0;
        petgo_learn_chat('Камера · обучение · ' . $u->display_name . ($sl > 0 ? ' · слайд ' . $sl : ''), $r['url']);
        wp_send_json_success(array('n' => $c['tn']));
    }
    $key  = $type === 'scr' ? 'scr' : 'shots';
    $lk   = $type === 'scr' ? 'last_s' : 'last';
    if (!isset($c[$key]) || !is_array($c[$key])) {
        $c[$key] = array();
    }
    /* потолок ~30 минут теста: камера 60 кадров, экран 90 снимков */
    if (count($c[$key]) >= ($type === 'scr' ? 90 : 60) || time() - (int) (isset($c[$lk]) ? $c[$lk] : 0) < 5) {
        wp_send_json_success(array('skip' => 1));
    }
    $r = petgo_save_image($_FILES['photo'], $type === 'scr' ? 900 : 640, $type === 'scr' ? 62 : 70);
    if (!is_array($r)) {
        wp_send_json_error('photo', 400);
    }
    $c[$key][] = $r['url'];
    $c[$lk]    = time();
    $c['lv']      = max((int) $c['lv'], min(99, isset($_POST['lv']) ? (int) $_POST['lv'] : 0));
    update_user_meta($uid, 'petgo_learn_cur', $c);
    $q  = isset($_POST['q']) ? (int) $_POST['q'] : 0;
    $why = isset($_POST['why']) ? sanitize_key(wp_unslash($_POST['why'])) : '';
    $t  = ($type === 'scr' ? 'Экран' : 'Камера') . ' · тест · ' . $u->display_name . ' · ' . ($q > 0 ? 'вопрос ' . min($q, PETGO_LEARN_TOTAL) . ' из ' . PETGO_LEARN_TOTAL : 'начало') . ($why === 'back' ? ' · вернулся(ась) на страницу после выхода' : '') . ($why === 'end' ? ' · конец теста' : '');
    petgo_learn_chat($t, $r['url']);
    wp_send_json_success(array('n' => count($c[$key])));
});

/* сохранить попытку (только вошедший сотрудник, с токеном попытки) */
add_action('wp_ajax_petgo_learn_save', function () {
    if (!check_ajax_referer('petgo_learn', 'n', false)) {
        wp_send_json_error('nonce', 403);
    }
    $uid   = get_current_user_id();
    $c     = petgo_learn_tok_ok($uid);
    if (!$c || empty($c['qat'])) {
        wp_send_json_error('tok', 400);
    }
    $total = isset($_POST['total']) ? (int) $_POST['total'] : 0;
    $score = isset($_POST['score']) ? (int) $_POST['score'] : -1;
    if ($total !== PETGO_LEARN_TOTAL || $score < 0 || $score > $total) {
        wp_send_json_error('bad', 400);
    }
    $wrong = array();
    if (isset($_POST['wrong']) && is_array($_POST['wrong'])) {
        foreach (array_slice(wp_unslash($_POST['wrong']), 0, $total) as $w) {
            $wrong[] = mb_substr(sanitize_text_field((string) $w), 0, 240);
        }
    }
    $annul = !empty($_POST['annul']);
    if (!$annul && count($wrong) !== $total - $score) {
        wp_send_json_error('bad', 400);
    }
    $secs  = max(0, time() - (int) $c['qat']);
    $lv    = max((int) $c['lv'], min(99, isset($_POST['lv']) ? (int) $_POST['lv'] : 0));
    $shots = (array) $c['shots'];
    $scr   = isset($c['scr']) ? (array) $c['scr'] : array();
    $flags = array();
    if ($annul || $lv >= 3) {
        $flags[] = 'leave3';
    }
    if (!empty($_POST['wd'])) {
        $flags[] = 'auto';
    }
    if (!empty($_POST['ut'])) {
        $flags[] = 'synth';
    }
    if (!empty($_POST['cam'])) {
        $flags[] = 'camoff';
    }
    if (count($shots) < PETGO_LEARN_MIN_SHOTS) {
        $flags[] = 'noshot';
    }
    if (!$annul && $secs < PETGO_LEARN_MIN_SECS) {
        $flags[] = 'fast';
    }
    $ok     = !$annul && $score >= PETGO_LEARN_NEED;
    $review = $ok && array_diff($flags, array('leave3')) ? true : false;
    $pass   = $ok && !$flags;
    $x      = array('at' => time(), 'score' => $annul ? 0 : $score, 'total' => $total, 'pass' => $pass, 'secs' => $secs, 'wrong' => $wrong, 'shots' => $shots, 'scr' => $scr, 'lv' => $lv, 'flags' => $flags, 'review' => $review);
    if ($annul) {
        $x['raw'] = $score;
    }
    petgo_learn_push_attempt($uid, $x);
    delete_user_meta($uid, 'petgo_learn_cur');
    $u  = wp_get_current_user();
    $st = $pass ? 'СДАН' : ($review ? 'НА ПРОВЕРКЕ' : ($annul ? 'АННУЛИРОВАН (3 выхода со страницы)' : 'не сдан'));
    $fl = array_diff($flags, array('leave3'));
    petgo_learn_chat('Тест · ' . $u->display_name . ' · ' . ($annul ? $score . ' верных до аннулирования' : $score . ' из ' . $total) . ' · ' . $st
        . "\nВремя: " . floor($secs / 60) . ' мин ' . ($secs % 60) . ' с · выходов со страницы: ' . $lv . ' · кадров с камеры: ' . count($shots) . ' · снимков экрана: ' . count($scr)
        . ($fl ? "\nПроверьте: " . implode('; ', array_map('petgo_learn_flag_label', $fl)) . '. Засчитать можно в «Сотрудники → Обучение».' : ''));
    wp_send_json_success(array('best' => petgo_learn_best($uid), 'pass' => $pass, 'review' => $review, 'annul' => $annul));
});

function petgo_learn_flag_label($f) {
    $m = array(
        'auto'   => 'похоже на автоматический браузер / ИИ-агента',
        'synth'  => 'ответы нажаты программно, не рукой',
        'camoff' => 'камера отключалась',
        'noshot' => 'нет кадров с камеры',
        'fast'   => 'слишком быстро (меньше ' . PETGO_LEARN_MIN_SECS . ' с)',
        'leave3' => '3 выхода со страницы',
        'abort'  => 'тест брошен на середине',
        'ok'     => 'засчитан администратором',
    );
    return isset($m[$f]) ? $m[$f] : $f;
}

/* администратор засчитывает попытку «на проверке» */
add_action('admin_post_petgo_learn_ok', function () {
    $uid = isset($_GET['u']) ? (int) $_GET['u'] : 0;
    $at  = isset($_GET['at']) ? (int) $_GET['at'] : 0;
    if (!function_exists('petgo_can') || !petgo_can('admin') || !check_admin_referer('petgo_learn_ok_' . $uid . '_' . $at)) {
        wp_die('Нет доступа', 403);
    }
    $a = petgo_learn_attempts($uid);
    foreach ($a as &$x) {
        if ((int) $x['at'] === $at && !empty($x['review'])) {
            $x['pass']    = true;
            $x['review']  = false;
            $x['flags'][] = 'ok';
        }
    }
    unset($x);
    update_user_meta($uid, 'petgo_learn', $a);
    wp_safe_redirect(petgo_learn_cab_url(array('pg' => 'tests')));
    exit;
});

/* тестовый заказ (тренажёр) пройден — только отметка времени, настоящий заказ не создаётся и никому ничего не отправляется */
add_action('wp_ajax_petgo_learn_demo', function () {
    if (!check_ajax_referer('petgo_learn', 'n', false)) {
        wp_send_json_error('nonce', 403);
    }
    $t = time();
    update_user_meta(get_current_user_id(), 'petgo_learn_demo', $t);
    wp_send_json_success(array('at' => $t));
});

/* ---------- сама страница обучения ---------- */
add_action('parse_request', function ($wp) {
    $req = isset($wp->request) ? trim((string) $wp->request, '/') : '';
    $q   = isset($_GET['petgo']) ? sanitize_key(wp_unslash($_GET['petgo'])) : '';
    $ok  = array('obuchenie', 'training');
    if (!in_array($req, $ok, true) && !in_array($q, $ok, true)) {
        return;
    }
    nocache_headers();
    /* без входа — в кабинет (там вход, потом «Обучение» снова ведёт сюда) */
    if (!is_user_logged_in()) {
        if (function_exists('petgo_page_url')) {
            wp_safe_redirect(petgo_page_url(array('pg' => 'learn')));
            exit;
        }
    }
    $file = dirname(__DIR__) . '/training/index.html';
    if (!is_readable($file)) {
        return;
    }
    $html = (string) file_get_contents($file);
    $ver  = rawurlencode(PETGO_SITE_VER);
    $html = preg_replace('/((?:src|poster)="(?:img|vid|sim)\/[^"?]+)"/', '$1?v=' . $ver . '"', $html);
    $html = preg_replace_callback('/<i class="ic([^"]*)" data-ic="([a-z]+)"><\/i>/', function ($m) {
        return '<i class="ic' . $m[1] . '" data-ic="' . $m[2] . '">' . petgo_learn_svg($m[2]) . '</i>';
    }, $html);
    $cfg = null;
    if (is_user_logged_in()) {
        $u   = wp_get_current_user();
        $cfg = array(
            'uid'   => (int) $u->ID,
            'name'  => $u->display_name,
            'ajax'  => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('petgo_learn'),
            'staff' => petgo_learn_is_staff(),
            'gate'  => function_exists('petgo_is_nanny') && petgo_is_nanny(), /* 42.32: камера и согласие — сразу при открытии обучения */
            'back'  => petgo_learn_cab_url(array('pg' => 'me')),
            'best'  => petgo_learn_best($u->ID),
            'demo'  => (int) get_user_meta($u->ID, 'petgo_learn_demo', true),
        );
    }
    $html = str_replace('/*__LEARN__*/null', wp_json_encode($cfg, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) . '; window.LEARN_V = "?v=' . $ver . '"', $html);
    $html = preg_replace('/<head>/', '<head>' . "\n" . '<base href="' . esc_url(plugins_url('training/', PETGO_SITE_FILE)) . '">', $html, 1);
    status_header(200);
    header('Content-Type: text/html; charset=utf-8');
    header('X-Robots-Tag: noindex, nofollow');
    header('Cache-Control: private, no-store, max-age=0');
    echo $html; // phpcs:ignore
    exit;
}, 0);

/* ============================================================
   В КАБИНЕТЕ
   ============================================================ */
function petgo_learn_is_staff() {
    return function_exists('petgo_can') && (petgo_can('worker') || petgo_can('office'));
}

/* меню администратора: Сотрудники → «Обучение» */
add_filter('petgo_nav_items', function ($items, $adm) {
    if ($adm && function_exists('petgo_can') && petgo_can('office')) {
        $items['tests'] = array('Обучение', petgo_learn_cab_url(array('pg' => 'tests')), 'reviews', 'd');
    }
    return $items;
}, 10, 2);

add_filter('petgo_app_title', function ($t, $pg) {
    if ($pg === 'learn') {
        return 'Обучение';
    }
    return $pg === 'tests' ? 'Обучение зоонянь' : $t;
}, 10, 2);

add_filter('petgo_app_page', function ($done, $pg) {
    if ($done) {
        return $done;
    }
    if ($pg === 'learn' && petgo_learn_is_staff()) {
        $src = petgo_learn_deck_url();
        echo '<div class="pgc-card pglearn-open"><span class="pgn-ri">' . petgo_learn_svg('learn') . '</span><b>Обучение и тест</b><p>Открываем обучение…</p>'
            . '<a class="pgc-btn" data-ext href="' . esc_url($src) . '">Открыть обучение</a></div>';
        echo '<script>location.replace(' . wp_json_encode($src) . ');</script>';
        return true;
    }
    if ($pg === 'tests' && function_exists('petgo_can') && petgo_can('office')) {
        petgo_learn_admin();
        return true;
    }
    return false;
}, 10, 2);

/* строка в «Профиле» зооняни и напоминание, пока тест не сдан */
add_action('petgo_app_top', function () {
    if (!function_exists('petgo_is_nanny') || !petgo_is_nanny()) {
        return;
    }
    $pg = isset($_GET['pg']) ? sanitize_key(wp_unslash($_GET['pg'])) : '';
    $b  = petgo_learn_best(get_current_user_id());
    $ic = '<span class="pgn-ri">' . petgo_learn_svg('learn') . '</span>';
    if ($pg === 'me') {
        $sub = $b['pass'] ? 'Сдано · ' . $b['best'] . ' из ' . $b['total'] . ' · ' . wp_date('d.m.Y', $b['pass_at'], function_exists('petgo_tz') ? petgo_tz() : null) : (!empty($b['review']) ? 'Результат на проверке у администратора' : ($b['n'] ? 'Не сдано · лучший результат ' . $b['best'] . ' из ' . $b['total'] : 'Как работать в приложении и безопасность · 10 минут'));
        echo '<a class="pgc-card pgn-row pglearn-row" data-ext href="' . esc_url(petgo_learn_deck_url()) . '">' . $ic . '<span class="pgn-rt"><b>Обучение и тест</b><small>' . esc_html($sub) . '</small></span>' . ($b['pass'] ? '<span class="pgc-badge ok">Сдан</span>' : '<i class="pgc-bd">1</i>') . (function_exists('petgo_icon') ? petgo_icon('right') : '') . '</a>';
        return;
    }
    if ($b['pass'] || in_array($pg, array('learn', 'ncontract', 'badge'), true)) {
        return;
    }
    echo '<a class="pgc-card pgn-row pglearn-call" data-ext href="' . esc_url(petgo_learn_deck_url()) . '">' . $ic . '<span class="pgn-rt"><b>Пройдите обучение и тест</b><small>Как работать в приложении и правила безопасности · 10 минут</small></span>' . (function_exists('petgo_icon') ? petgo_icon('right') : '') . '</a>';
}, 6);

add_filter('petgo_head_extra', function ($h) {
    return $h . '<style>.pglearn-row .pgn-ri svg,.pglearn-call .pgn-ri svg{width:22px;height:22px}.pglearn-call{border:1.5px solid var(--ac,#024C46)}.pglearn-row .pgc-badge{margin-left:auto}'
        . '.pgl-sh{display:flex;flex-wrap:wrap;gap:6px;margin:6px 0}.pgl-sh img{width:84px;height:63px;object-fit:cover;border-radius:8px;display:block}.pgl-sh.s img{width:auto;height:110px;max-width:160px;object-fit:contain;background:#eee}.pgl-fl{margin:4px 0;display:flex;flex-wrap:wrap;gap:4px}.pgl-top{display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin:0 0 14px}.pgl-top p{flex:1 1 260px;margin:0;color:var(--mu);font-size:14px;line-height:1.45}'
        . '.pgl-card{display:block}.pgl-h{display:flex;align-items:center;gap:12px}.pgl-h>div{flex:1;min-width:0}.pgl-h b{display:block}.pgl-h small{color:var(--mu);font-size:13px}'
        . '.pgl-sc{font-weight:800;font-size:18px;white-space:nowrap}.pgl-card details{margin-top:10px}.pgl-card summary{cursor:pointer;color:var(--ac);font-weight:600;font-size:14px}'
        . '.pgl-at{background:var(--so);border-radius:12px;padding:10px 12px;margin-top:8px;font-size:14px}.pgl-at ul{margin:6px 0 0 18px;color:var(--mu)}.pgl-at .r{font-weight:700}'
        . '</style>';
});

/* страница администратора: кто как сдал тест */
function petgo_learn_admin() {
    $f = isset($_GET['ls']) ? sanitize_key(wp_unslash($_GET['ls'])) : 'all';
    $users = get_users(array('role__in' => array('petgo_nanny'), 'number' => 500, 'orderby' => 'display_name'));
    $extra = get_users(array('meta_key' => 'petgo_learn', 'number' => 500, 'fields' => 'all'));
    $seen  = array();
    $rows  = array();
    foreach (array_merge($users, $extra) as $u) {
        if (isset($seen[$u->ID])) {
            continue;
        }
        $seen[$u->ID] = 1;
        $rows[]       = array($u, petgo_learn_best($u->ID));
    }
    $cnt = array('all' => count($rows), 'pass' => 0, 'fail' => 0, 'none' => 0);
    foreach ($rows as $r) {
        $cnt[$r[1]['pass'] ? 'pass' : ($r[1]['n'] ? 'fail' : 'none')]++;
    }
    usort($rows, function ($a, $b) {
        return $b[1]['last_at'] - $a[1]['last_at'];
    });
    $tz = function_exists('petgo_tz') ? petgo_tz() : null;
    echo '<div class="pgl-top"><p>Зооняня открывает обучение в своём кабинете: Профиль → «Обучение и тест». В конце — тестовый заказ на экранах приложения (настоящий заказ не создаётся) и тест: ' . PETGO_LEARN_TOTAL . ' вопросов, сдан при ' . PETGO_LEARN_NEED . '+ правильных. Перед тестом зооняня даёт согласие и включает камеру. Кадр с камеры каждые 30 с и снимок экрана теста каждые 20 с приходят в чат «Зооняни» (зооняни их не видят) и видны здесь. Выход со страницы фиксируется, 3 выхода — попытка аннулируется. Если похоже на ИИ-агента или нет кадров с камеры — попытка «на проверке», засчитать можно кнопкой.</p>'
        . '<a class="pgc-btn sm sec" data-ext href="' . esc_url(petgo_learn_deck_url()) . '">Открыть обучение</a></div>';
    echo '<div class="pgc-chips" style="margin-bottom:14px">';
    foreach (array('all' => 'Все', 'pass' => 'Сдали', 'fail' => 'Не сдали', 'none' => 'Не проходили') as $k => $l) {
        echo '<a class="pgc-chip' . ($f === $k ? ' on' : '') . '" href="' . esc_url(petgo_learn_cab_url(array('pg' => 'tests', 'ls' => $k))) . '">' . esc_html($l) . ' <i>' . (int) $cnt[$k] . '</i></a>';
    }
    echo '</div>';
    $any = false;
    foreach ($rows as $r) {
        list($u, $b) = $r;
        $k = $b['pass'] ? 'pass' : ($b['n'] ? 'fail' : 'none');
        if ($f !== 'all' && $f !== $k) {
            continue;
        }
        $any = true;
        $av  = function_exists('petgo_av') && function_exists('petgo_user_avatar_url') ? petgo_av(petgo_user_avatar_url($u->ID), $u->display_name) : '';
        $bd  = $b['pass'] ? '<span class="pgc-badge ok">Сдал(а)</span>' : (!empty($b['review']) ? '<span class="pgc-badge late">На проверке</span>' : ($b['n'] ? '<span class="pgc-badge late">Не сдал(а)</span>' : '<span class="pgc-badge">Не проходил(а)</span>'));
        $sub = $b['n'] ? ('Попыток: ' . $b['n'] . ' · последняя ' . wp_date('d.m.Y H:i', $b['last_at'], $tz) . ($b['pass'] ? ' · сдан ' . wp_date('d.m.Y', $b['pass_at'], $tz) : '')) : 'Ещё не открывал(а) тест';
        $dm  = (int) get_user_meta($u->ID, 'petgo_learn_demo', true);
        $bd .= ' ' . ($dm ? '<span class="pgc-badge ok">Тестовый заказ ' . esc_html(wp_date('d.m', $dm, $tz)) . '</span>' : '<span class="pgc-badge">Тестовый заказ — нет</span>');
        echo '<div class="pgc-card pgl-card"><div class="pgl-h">' . $av . '<div><b>' . esc_html($u->display_name) . '</b><small>' . esc_html($sub) . '</small><div style="margin-top:4px">' . $bd . '</div></div>' . ($b['n'] ? '<span class="pgl-sc">' . (int) $b['best'] . '/' . (int) $b['total'] . '</span>' : '') . '</div>';
        $at = array_reverse(petgo_learn_attempts($u->ID));
        if ($at) {
            echo '<details><summary>Все попытки и ошибки</summary>';
            foreach ($at as $x) {
                $m = (int) floor($x['secs'] / 60);
                $rv = !empty($x['review']);
                $fl = isset($x['flags']) ? (array) $x['flags'] : array();
                $sc = in_array('leave3', $fl, true) ? (isset($x['raw']) ? (int) $x['raw'] : 0) . ' верных — аннулирован' : (in_array('abort', $fl, true) ? 'брошен' : (int) $x['score'] . ' из ' . (int) $x['total'] . (!empty($x['pass']) ? ' — сдан' : ($rv ? ' — на проверке' : ' — не сдан')));
                echo '<div class="pgl-at"><span class="r" style="color:' . (!empty($x['pass']) ? '#0B6B5C' : ($rv ? '#9A6B00' : '#D63B2F')) . '">' . esc_html($sc) . '</span> · ' . esc_html(wp_date('d.m.Y H:i', (int) $x['at'], $tz)) . ($x['secs'] ? ' · ' . $m . ' мин ' . ((int) $x['secs'] % 60) . ' с' : '');
                if (isset($x['lv']) || isset($x['shots'])) {
                    echo '<br><small class="mu">Выходов со страницы: ' . (int) (isset($x['lv']) ? $x['lv'] : 0) . ' · кадров с камеры: ' . count(isset($x['shots']) ? (array) $x['shots'] : array()) . ' · снимков экрана: ' . count(isset($x['scr']) ? (array) $x['scr'] : array()) . '</small>';
                }
                if ($fl) {
                    echo '<div class="pgl-fl">';
                    foreach ($fl as $f1) {
                        echo '<span class="pgc-badge' . ($f1 === 'ok' ? ' ok' : ' late') . '">' . esc_html(petgo_learn_flag_label($f1)) . '</span> ';
                    }
                    echo '</div>';
                }
                if ($rv && petgo_can('admin')) {
                    $ok = wp_nonce_url(add_query_arg(array('action' => 'petgo_learn_ok', 'u' => (int) $u->ID, 'at' => (int) $x['at']), admin_url('admin-post.php')), 'petgo_learn_ok_' . (int) $u->ID . '_' . (int) $x['at']);
                    echo '<div style="margin:6px 0"><a class="pgc-btn sm" data-ext href="' . esc_url($ok) . '">Засчитать — проверил(а) фото</a></div>';
                }
                foreach (array('shots' => 'Камера', 'scr' => 'Экран') as $sk => $sl) {
                    if (empty($x[$sk]) || !function_exists('petgo_media')) {
                        continue;
                    }
                    echo '<small class="mu">' . $sl . '</small><div class="pgl-sh' . ($sk === 'scr' ? ' s' : '') . '">';
                    foreach ((array) $x[$sk] as $sh) {
                        $mu = petgo_media($sh);
                        if ($mu) {
                            echo '<a href="' . esc_url($mu) . '"><img loading="lazy" src="' . esc_url($mu) . '" alt="' . $sl . '"></a>';
                        }
                    }
                    echo '</div>';
                }
                if (!empty($x['wrong'])) {
                    echo '<ul>';
                    foreach ((array) $x['wrong'] as $w) {
                        echo '<li>' . esc_html($w) . '</li>';
                    }
                    echo '</ul>';
                } else {
                    echo '<br><small class="mu">Без ошибок</small>';
                }
                echo '</div>';
            }
            echo '</details>';
        }
        echo '</div>';
    }
    if (!$any) {
        echo '<p class="mu">Пока никого.</p>';
    }
}
