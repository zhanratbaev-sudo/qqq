<?php
if (!defined('ABSPATH')) {
    exit;
}

/* ============================================================
   ЗООНЯНИ НА САЙТЕ
   Страница «Зооняни» показывает сотрудников с ролью «Зооняня» из приложения: фото, имя, рейтинг клиентов,
   сколько заказов выполнено и «О себе». Добавили зооняню в приложении — она сразу на сайте.
   Не показываются: отключённые и те, у кого в приложении снята галочка «Показывать на сайте».
   Телефон, почта и логин на сайт не попадают.
   ============================================================ */

function petgo_site_nannies() {
    static $out = null;
    if ($out !== null) {
        return $out;
    }
    $out = array();
    if (!function_exists('petgo_nannies')) {
        return $out;
    }
    /* выполненные заказы — одним запросом (по всем, кто выгуливал: зооняни, а также админ или менеджер, если сам выходил на заказ) */
    global $wpdb;
    $done = array();
    $rows = $wpdb->get_results("SELECT n.meta_value uid, COUNT(*) c FROM {$wpdb->postmeta} n JOIN {$wpdb->postmeta} s ON s.post_id=n.post_id AND s.meta_key='_status' AND s.meta_value IN ('done','confirmed') JOIN {$wpdb->posts} p ON p.ID=n.post_id AND p.post_type='petgo_order' AND p.post_status='publish' WHERE n.meta_key='_nanny' GROUP BY n.meta_value"); // phpcs:ignore
    foreach ((array) $rows as $r) {
        if ((int) $r->uid > 0) {
            $done[(int) $r->uid] = (int) $r->c;
        }
    }
    /* 42.9: на сайте — зооняни, а также владелец и сотрудники офиса, которые сами выходят на заказы
       (кто именно — решает petgo_staff_on_site: у каждого галочка «Показывать меня на сайте» в профиле) */
    $users = array();
    $pool  = (array) petgo_nannies();
    if (function_exists('petgo_staff_users')) {
        $pool = array_merge($pool, (array) petgo_staff_users());
    }
    $pool = array_merge($pool, (array) get_users(array('role' => 'administrator', 'number' => 20)));
    foreach ($pool as $u) {
        $id = (int) $u->ID;
        if (isset($users[$id])) {
            continue;
        }
        $ok = function_exists('petgo_staff_on_site')
            ? petgo_staff_on_site($u, isset($done[$id]) ? $done[$id] : 0)
            : (in_array('petgo_nanny', (array) $u->roles, true) && !get_user_meta($id, 'petgo_disabled', true) && !get_user_meta($id, 'petgo_site_hide', true));
        if ($ok) {
            $users[$id] = $u;
        }
    }
    if (!$users) {
        return $out;
    }
    foreach ($users as $id => $u) {
        $rv    = function_exists('petgo_nanny_rating') ? petgo_nanny_rating($id) : array(0, 0);
        $out[] = array(
            'id'   => $id,
            'name' => trim((string) $u->display_name),
            'img'  => petgo_site_nanny_img($id),
            'bio'  => trim((string) get_user_meta($id, 'petgo_bio', true)),
            'rate' => (float) $rv[0],
            'rn'   => (int) $rv[1],
            'done' => isset($done[$id]) ? $done[$id] : 0,
            'new'  => strtotime((string) $u->user_registered) > time() - 30 * DAY_IN_SECONDS,
            'kg'   => function_exists('petgo_nn_kg') ? petgo_nn_kg($id) : 0,
            'ok'   => function_exists('petgo_staff_verified') ? petgo_staff_verified($u) : false,
        );
        $i = count($out) - 1;
        $out[$i]['lvl'] = function_exists('petgo_nn_level') ? petgo_nn_level($out[$i]['done'], $out[$i]['rate'], $out[$i]['rn']) : 0;
    }
    /* 42.29: рейтинг считается сам — фото, «О себе», подтверждение, заказы, отзывы (см. petgo_site_nn_parts) */
    foreach ($out as $i => $n) {
        $out[$i]['score'] = petgo_site_nn_score($n);
    }
    if (function_exists('petgo_site_nanny_pub_prune')) {
        petgo_site_nanny_pub_prune(wp_list_pluck($out, 'id'));
    }
    usort($out, function ($a, $b) {
        if ($a['score'] != $b['score']) {
            return $a['score'] < $b['score'] ? 1 : -1;
        }
        return $b['done'] === $a['done'] ? strcmp($a['name'], $b['name']) : ($b['done'] > $a['done'] ? 1 : -1);
    });
    foreach ($out as $i => $n) {
        $out[$i]['place'] = $i + 1;
    }
    return $out;
}

/* 42.29 ОЧКИ РЕЙТИНГА ЗООНЯНИ
   фото +20 · «О себе» +15 (коротко, меньше 40 знаков, +5) · подтверждена +10
   заказы: +2 за каждый выполненный, до +40
   отзывы: (средняя оценка − 4) × число отзывов (до 5) × 15 за хорошие или × 40 за плохие — 5★ поднимают, ниже 4★ сильно опускают.
   Нет отзывов — 0: такая зооняня выше той, у кого плохие отзывы, даже если у той всё заполнено. */
function petgo_site_nn_parts($n) {
    $bio = (string) $n['bio'];
    $bl  = function_exists('mb_strlen') ? mb_strlen($bio) : strlen($bio);
    $rn  = min(5, (int) $n['rn']);
    return array(
        'Фото'          => $n['img'] !== '' ? 20 : 0,
        'О себе'        => $bl >= 40 ? 15 : ($bl > 0 ? 5 : 0),
        'Подтверждена'  => !empty($n['ok']) ? 10 : 0,
        'Заказы'        => min(40, 2 * (int) $n['done']),
        'Отзывы'        => $rn ? (int) round(((float) $n['rate'] - 4) * ((float) $n['rate'] < 4 ? 40 : 15) * $rn) : 0,
    );
}

function petgo_site_nn_score($n) {
    return (int) array_sum(petgo_site_nn_parts($n));
}

/* значок места в рейтинге */
function petgo_site_nn_place($n, $cls = '') {
    if (empty($n['place'])) {
        return '';
    }
    return '<span class="pg-nn-place' . ($cls !== '' ? ' ' . $cls : '') . ($n['place'] <= 3 ? ' pg-top' . (int) $n['place'] : '') . '" title="' . esc_attr(petgo_site_l('Место в рейтинге зоонянь')) . '">№' . (int) $n['place'] . '</span>';
}

/* фото зооняни для сайта: отдельная открытая ссылка только на аватар зооняни (фото клиентов остаются закрытыми) */
function petgo_site_nanny_sig($uid, $file) {
    return substr(hash_hmac('sha256', 'nimg|' . (int) $uid . '|' . $file, wp_salt('auth')), 0, 16);
}

function petgo_site_nanny_img($uid) {
    $a = get_user_meta($uid, 'petgo_avatar', true);
    if (!is_array($a) || empty($a['file'])) {
        return '';
    }
    $f = basename((string) $a['file']);
    /* 42.34: обычный файл — грузится сразу, без запуска WordPress на каждое фото */
    if (function_exists('petgo_site_nanny_pub')) {
        $pub = petgo_site_nanny_pub($uid, $f, petgo_site_nanny_sig($uid, $f));
        if ($pub !== '') {
            return petgo_rel_url($pub);
        }
    }
    return petgo_rel_url(add_query_arg(array('action' => 'petgo_nimg', 'u' => (int) $uid, 's' => petgo_site_nanny_sig($uid, $f)), admin_url('admin-post.php')));
}

add_action('admin_post_petgo_nimg', 'petgo_site_nanny_img_serve');
add_action('admin_post_nopriv_petgo_nimg', 'petgo_site_nanny_img_serve');
function petgo_site_nanny_img_serve() {
    $uid = isset($_GET['u']) ? (int) $_GET['u'] : 0;
    $sig = isset($_GET['s']) ? (string) wp_unslash($_GET['s']) : '';
    $u   = $uid ? get_userdata($uid) : false;
    $a   = $u ? get_user_meta($uid, 'petgo_avatar', true) : false;
    /* только зооняня, которая показывается на сайте */
    $vis = false;
    foreach (petgo_site_nannies() as $n) {
        if ((int) $n['id'] === $uid) {
            $vis = true;
            break;
        }
    }
    if (!$u || !$vis || !is_array($a) || empty($a['file'])) {
        status_header(404);
        exit;
    }
    $f = basename((string) $a['file']);
    if (!petgo_media_name_ok($f) || !hash_equals(petgo_site_nanny_sig($uid, $f), $sig)) {
        status_header(404);
        exit;
    }
    $root = realpath(petgo_media_dir());
    $real = $root ? realpath($root . '/' . $f) : false;
    if (!$real || strpos(wp_normalize_path($real), wp_normalize_path($root) . '/') !== 0 || !is_file($real)) {
        status_header(404);
        exit;
    }
    $ext  = strtolower(pathinfo($real, PATHINFO_EXTENSION));
    $mime = array('webp' => 'image/webp', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png');
    while (ob_get_level()) {
        ob_end_clean();
    }
    header_remove('Expires');
    header_remove('Pragma');
    header('Content-Type: ' . $mime[$ext]);
    header('Content-Length: ' . filesize($real));
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: public, max-age=86400');
    header("Content-Security-Policy: default-src 'none'; sandbox");
    readfile($real);
    exit;
}

/* блок зоонянь на странице.
   41.0: карточка как у услуг — большое фото, имя, галочки (✓ проверенная, ✓✓ опытная — по заказам и отзывам),
   рейтинг, «О себе». «Выбрать зооняню»: клиент, который вошёл, сразу попадает в заказ с этой зооняней,
   остальные — в короткую заявку с именем зооняни. Зооняни на сайте не пропадают, даже когда заняты.
   $limit — сколько показать (0 — всех), $head — заголовок блока на главной */
function petgo_site_b_nannies($list, $limit = 0, $head = false) {
    if (!$list) {
        return '';
    }
    $L   = 'petgo_site_l';
    $all = count($list);
    if ($limit) {
        $list = array_slice($list, 0, $limit);
    }
    $book = function_exists('petgo_cl_uid') && petgo_cl_uid() > 0;
    $h = '<section class="pg-sec pg-sec-tight pg-nn41' . ($head ? ' pg-nn-row' : '') . '" id="pg-nannies"><div class="pg-wrap">';
    if ($head) {
        $h .= '<div class="pg-sec-head pg-sec-row"><div><h2 class="pg-h">' . esc_html($L('Наши зооняни')) . '</h2><p class="pg-sub">' . esc_html($L('Выберите зооняню или доверьте выбор нам.')) . '</p></div>';
        $h .= $limit && $all > $limit ? '<a class="pg-more" href="' . esc_url(petgo_site_url('nannies')) . '">' . esc_html($L('Все зооняни')) . '<span class="pg-more-n">' . (int) $all . '</span>' . petgo_site_icon('right') . '</a>' : '';
        $h .= '</div>';
    }
    $h .= '<div class="pg-nannies pg-nn43-list">';
    foreach ($list as $n) {
        $h .= petgo_site_nanny_card($n);
    }
    return $h . '</div></div></section>';
}

/* 42.36 карточка зооняни: фото целиком на всю карточку; внизу — стекло, плотнее у края и плавно прозрачное вверх.
   На стекле: имя с галочкой «проверено», звёзды рейтинга, коротко «О себе», «Подробнее». Нажатие — страница зооняни. */
function petgo_site_stars($r) {
    $r = max(0, min(5, (float) $r));
    $h = '<span class="pg-stars" role="img" aria-label="' . esc_attr(number_format($r, 1, ',', '') . ' / 5') . '">';
    for ($i = 1; $i <= 5; $i++) {
        $fill = max(0, min(1, $r - ($i - 1)));
        $h .= '<i style="--f:' . (int) round($fill * 100) . '%"></i>';
    }
    return $h . '</span>';
}

function petgo_site_nanny_card($n) {
    $L   = 'petgo_site_l';
    $url = add_query_arg('nanny', (int) $n['id'], petgo_site_url('nannies'));
    $lq  = ($n['img'] !== '' && function_exists('petgo_site_lqip')) ? petgo_site_lqip($n['img']) : array();
    $h   = '<article class="pg-nn50" data-nanny="' . (int) $n['id'] . '"><a class="pg-nn50-in" href="' . esc_url($url) . '" aria-label="' . esc_attr($n['name']) . '">';
    $h  .= '<span class="pg-nn50-ph">';
    if ($n['img'] !== '') {
        $h .= (isset($lq[$n['img']]) ? '<img class="pg-lqi" src="' . esc_attr($lq[$n['img']]) . '" alt="" aria-hidden="true">' : '') . '<img src="' . esc_url($n['img']) . '" alt="" decoding="async">';
    } else {
        $h .= '<span class="pg-nn49-noav">' . esc_html(mb_strtoupper(mb_substr($n['name'] !== '' ? $n['name'] : '?', 0, 1))) . '</span>';
    }
    $h .= '</span>' . petgo_site_nn_place($n, 'pg-nn49-place') . '<span class="pg-nn50-glass" aria-hidden="true"></span>';
    $h .= '<span class="pg-nn50-info"><span class="pg-nn49-nm"><b class="pg-nn-name">' . esc_html($n['name']) . '</b>' . ($n['ok'] ? '<span class="pg-nn49-ok" title="' . esc_attr($L('Проверено PetGo')) . '">' . petgo_site_icon('check') . '</span>' : '') . '</span>';
    $h .= '<span class="pg-nn50-rate">' . ($n['rn'] ? petgo_site_stars($n['rate']) . '<b>' . esc_html(number_format($n['rate'], 1, ',', '')) . '</b><small>' . esc_html($n['rn'] . ' ' . petgo_site_n($n['rn'], array('отзыв', 'отзыва', 'отзывов'))) . '</small>' : '<small>' . esc_html($L($n['new'] ? 'Новая зооняня' : 'Зооняня PetGo')) . '</small>') . '</span>';
    $bio = trim((string) preg_replace('/\s+/u', ' ', $n['bio']));
    $h  .= $bio !== '' ? '<span class="pg-nn50-bio">' . esc_html(mb_strlen($bio) > 90 ? rtrim(mb_substr($bio, 0, 86)) . '…' : $bio) . '</span>' : '';
    $h  .= '<span class="pg-nn50-more">' . esc_html($L('Подробнее')) . petgo_site_icon('right') . '</span></span>';
    return $h . '</a></article>';
}

/* фото целиком: под ним то же фото размыто — если пропорции другие, полей не видно, а фото не обрезается */
function petgo_site_nanny_photo($n, $cls = 'pg-nn-ph') {
    if ($n['img'] === '') {
        return '<span class="' . $cls . ' pg-nn-noph"><b aria-hidden="true">' . esc_html(mb_strtoupper(mb_substr($n['name'] !== '' ? $n['name'] : '?', 0, 1))) . '</b></span>';
    }
    return '<span class="' . $cls . '"><img class="pg-nn-bg" src="' . esc_url($n['img']) . '" alt="" aria-hidden="true" decoding="async"><img class="pg-nn-img" src="' . esc_url($n['img']) . '" alt="' . esc_attr($n['name']) . '" decoding="async"></span>';
}

function petgo_site_nanny_meta($n) {
    $L = 'petgo_site_l';
    $x = array();
    if ($n['rn']) {
        $x[] = petgo_site_icon('star') . '<b>' . esc_html(number_format($n['rate'], 1, ',', '')) . '</b>';
    }
    $x[] = esc_html($n['done'] ? $n['done'] . ' ' . petgo_site_n($n['done'], array('заказ', 'заказа', 'заказов')) : $L($n['new'] ? 'Новая зооняня' : 'Зооняня PetGo'));
    if ($n['kg']) {
        $x[] = esc_html(petgo_site_lf('до %d кг', $n['kg']));
    }
    return implode('<i>·</i>', $x);
}

/* отзывы о зооняне */
function petgo_site_nanny_reviews($uid, $limit = 30) {
    global $wpdb;
    if (!function_exists('petgo_tb')) {
        return array();
    }
    $out = array();
    foreach ((array) $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . petgo_tb('reviews') . " WHERE status='ok' AND nanny_id=%d ORDER BY id DESC LIMIT %d", (int) $uid, (int) $limit)) as $r) {
        $out[] = array('n' => (string) $r->name, 'r' => (int) $r->rating, 'd' => function_exists('petgo_rv_ago') ? petgo_rv_ago((int) $r->ts) : '', 't' => (string) $r->body);
    }
    return $out;
}

/* 42.0 страница зооняни: фото целиком, имя, галочки, сколько заказов, рейтинг, «О себе», отзывы, «Выбрать зооняню» */
function petgo_site_b_nanny_page($n) {
    $L     = 'petgo_site_l';
    $first = preg_split('/\s+/u', $n['name']);
    $first = $first ? $first[0] : $n['name'];
    $book  = function_exists('petgo_cl_uid') && petgo_cl_uid() > 0;
    /* 42.36: те же поля, что на главной; слева фото, справа имя, цифры, «О себе» и кнопка; ниже — отзывы карточками */
    $h  = '<section class="pg-sec pg-nnp pg-nnp50"><div class="pg-wrap">';
    $h .= '<a class="pg-more pg-nnp-back" href="' . esc_url(petgo_site_url('nannies')) . '">' . petgo_site_icon('left') . esc_html($L('Все зооняни')) . '</a>';
    $h .= '<div class="pg-nnp-top">' . petgo_site_nanny_photo($n, 'pg-nn-ph pg-nnp-ph');
    $h .= '<div class="pg-nnp-who"><h1 class="pg-h pg-nnp-nm"><span>' . esc_html($n['name']) . '</span>' . ($n['ok'] ? '<span class="pg-nn49-ok" title="' . esc_attr($L('Проверено PetGo')) . '">' . petgo_site_icon('check') . '</span>' : '') . petgo_site_nn_place($n) . '</h1>';
    $h .= '<div class="pg-nn50-rate pg-nnp-rate">' . ($n['rn'] ? petgo_site_stars($n['rate']) . '<b>' . esc_html(number_format($n['rate'], 1, ',', '')) . '</b><small>' . esc_html($n['rn'] . ' ' . petgo_site_n($n['rn'], array('отзыв', 'отзыва', 'отзывов'))) . '</small>' : '<small>' . esc_html($L($n['new'] ? 'Новая зооняня' : 'Зооняня PetGo')) . '</small>') . '</div>';
    $h .= '<ul class="pg-nnp-stats">';
    $h .= '<li><b>' . (int) $n['done'] . '</b><span>' . esc_html(petgo_site_n((int) $n['done'], array('заказ', 'заказа', 'заказов'))) . '</span></li>';
    $h .= '<li><b>' . ($n['rn'] ? esc_html(number_format($n['rate'], 1, ',', '')) : '—') . '</b><span>' . esc_html($L('рейтинг')) . '</span></li>';
    if ($n['kg']) {
        $h .= '<li><b>' . (int) $n['kg'] . ' ' . esc_html($L('кг')) . '</b><span>' . esc_html($L('собаки до')) . '</span></li>';
    }
    $h .= '</ul>';
    if ($n['bio'] !== '') {
        $h .= '<div class="pg-nnp-bio"><h2 class="pg-h3">' . esc_html($L('О себе')) . '</h2><p class="pg-p">' . nl2br(esc_html($n['bio'])) . '</p></div>';
    }
    if ($book) {
        $h .= '<a class="pg-btn pg-btn-primary" data-ext href="' . esc_url(add_query_arg(array('book' => 1, 'nanny' => (int) $n['id']), petgo_site_url('account'))) . '">' . esc_html(petgo_site_lf('Заказать у %s', $first)) . '</a>';
    } else {
        $h .= '<button type="button" class="pg-b pg-btn pg-btn-primary" data-sheet="request" data-nanny="' . (int) $n['id'] . '" data-note="' . esc_attr(petgo_site_lf('Хочу зооняню: %s', $first)) . '">' . esc_html($L('Выбрать зооняню')) . '</button>';
    }
    $h .= '</div></div>';
    $rv = petgo_site_nanny_reviews((int) $n['id']);
    $h .= '<div class="pg-nnp-revs"><h2 class="pg-h3">' . esc_html($L('Отзывы')) . ($rv ? ' · ' . count($rv) : '') . '</h2>';
    if (!$rv) {
        $h .= '<p class="pg-p pg-muted">' . esc_html($L('Отзывов пока нет. Они появятся после первых прогулок.')) . '</p>';
    } else {
        $h .= '<div class="pg-nnp-rvgrid">';
        foreach ($rv as $r) {
            $who = $r['n'] !== '' ? $r['n'] : $L('Клиент');
            $h  .= '<article class="pg-nnp-rv"><div class="pg-nnp-rvh"><span class="pg-nnp-av" aria-hidden="true">' . esc_html(mb_strtoupper(mb_substr($who, 0, 1))) . '</span><span class="pg-nnp-rvw"><b>' . esc_html($who) . '</b><small>' . esc_html($r['d']) . '</small></span>' . petgo_site_stars((int) $r['r']) . '</div>' . ($r['t'] !== '' ? '<p>' . esc_html($r['t']) . '</p>' : '') . '</article>';
        }
        $h .= '</div>';
    }
    return $h . '</div></div></section>';
}

/* ---------- в приложении: «О себе» и «Показывать на сайте» в карточке сотрудника ---------- */
function petgo_staff_site_fields($u) {
    if (!$u || petgo_role_of($u) === '') {
        return '';
    }
    $bio = (string) get_user_meta($u->ID, 'petgo_bio', true);
    $on  = function_exists('petgo_staff_site_checked') ? petgo_staff_site_checked($u) : !get_user_meta($u->ID, 'petgo_site_hide', true);
    $h   = '<label class="pgc-f"><span>О себе — для сайта</span><textarea name="bio" rows="3" maxlength="400" placeholder="Например: люблю собак, 3 года опыта, есть свой кот">' . esc_textarea($bio) . '</textarea></label>';
    $h  .= '<input type="hidden" name="site_f" value="1"><label class="pgc-ck"><input type="checkbox" name="site_show" value="1"' . checked($on, true, false) . '> <span>Показывать на сайте (страница «Зооняни»)</span></label>';
    return $h;
}

function petgo_staff_site_save($uid) {
    if (function_exists('petgo_sp_save')) {
        petgo_sp_save($uid);
    }
}

/* ---------- сброс кэша страниц: изменения в приложении сразу видны на сайте ---------- */
function petgo_site_flush_cache() {
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    do_action('litespeed_purge_all');
    if (function_exists('rocket_clean_domain')) {
        rocket_clean_domain();
    }
    if (function_exists('w3tc_flush_all')) {
        w3tc_flush_all();
    }
    if (function_exists('wp_cache_clear_cache')) {
        wp_cache_clear_cache();
    }
    if (function_exists('sg_cachepress_purge_cache')) {
        sg_cachepress_purge_cache();
    }
    if (class_exists('autoptimizeCache') && method_exists('autoptimizeCache', 'clearall')) {
        autoptimizeCache::clearall();
    }
    do_action('breeze_clear_all_cache');
    do_action('wpfc_clear_all_cache');
    if (has_action('cache_enabler_clear_complete_cache')) {
        do_action('cache_enabler_clear_complete_cache');
    }
}

/* сотрудники, настройки сайта, отзывы — после изменений сайт показывает свежие данные */
foreach (array('admin_post_petgo_staff_new', 'admin_post_petgo_staff_save', 'admin_post_petgo_staff_del', 'admin_post_petgo_site_save') as $petgo_hk) {
    add_action($petgo_hk, 'petgo_site_flush_cache', 1);
}
add_action('profile_update', function ($uid) {
    $u = get_userdata($uid);
    if ($u && in_array('petgo_nanny', (array) $u->roles, true)) {
        petgo_site_flush_cache();
    }
});
add_action('set_user_role', function ($uid, $role) {
    if ($role === 'petgo_nanny') {
        petgo_site_flush_cache();
    }
}, 10, 2);
