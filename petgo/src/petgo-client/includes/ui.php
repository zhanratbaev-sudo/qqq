<?php
if (!defined('ABSPATH')) {
    exit;
}

/* ============================================================
   КАБИНЕТ КЛИЕНТА — разметка (34.3)
   Стиль iPhone в цветах PetGo: крупные заголовки, сгруппированные списки, нижняя панель вкладок на всю ширину,
   плотные блоки без размытия. Светлая и тёмная тема. Оформление — assets/client.css, поведение — assets/client.js.
   ============================================================ */

function petgo_cl_sheet($id, $title, $body, $sub = '', $cls = '') {
    return '<div class="pgk-sheet' . ($cls !== '' ? ' ' . esc_attr($cls) : '') . '" id="pgk-' . esc_attr($id) . '" hidden role="dialog" aria-modal="true" aria-label="' . esc_attr($title) . '"><div class="pgk-sbg" data-k-close></div><div class="pgk-sin"><div class="pgk-sh" data-k-drag><i class="pgk-grab" aria-hidden="true"></i><div class="pgk-sht"><h3 data-k-sht>' . esc_html($title) . '</h3>' . ($sub !== '' ? '<p>' . esc_html($sub) . '</p>' : '') . '</div><button type="button" class="pg-b pgk-x" data-k-close aria-label="' . esc_attr(petgo_site_l('Закрыть')) . '">' . petgo_cl_icon('x') . '</button></div><div class="pgk-sc">' . $body . '</div></div></div>';
}

function petgo_cl_field($name, $label, $type = 'text', $val = '', $attr = '') {
    return '<label class="pgk-f"><span>' . esc_html($label) . '</span><input type="' . esc_attr($type) . '" name="' . esc_attr($name) . '" value="' . esc_attr($val) . '"' . $attr . '></label>';
}

function petgo_cl_av($url, $name, $cls = '') {
    $c = 'pgk-av' . ($cls !== '' ? ' ' . $cls : '');
    if ($url) {
        return '<span class="' . esc_attr($c) . '"><img src="' . esc_url($url) . '" alt="" loading="lazy" decoding="async"></span>';
    }
    return '<span class="' . esc_attr($c) . '"><b>' . esc_html(mb_strtoupper(mb_substr(trim($name) !== '' ? trim($name) : '?', 0, 1))) . '</b></span>';
}

function petgo_cl_month($ts) {
    $m  = (int) wp_date('n', $ts, petgo_tz());
    $ru = array(1 => 'Январь', 'Февраль', 'Март', 'Апрель', 'Май', 'Июнь', 'Июль', 'Август', 'Сентябрь', 'Октябрь', 'Ноябрь', 'Декабрь');
    return petgo_site_l($ru[$m]) . ' ' . wp_date('Y', $ts, petgo_tz());
}

/* строка списка (как в «Настройках» iPhone) */
function petgo_cl_row($icon, $text, $attrs, $tag = 'button', $right = '') {
    $open = $tag === 'a' ? '<a class="pgk-row" ' . $attrs . '>' : '<button type="button" class="pg-b pgk-row" ' . $attrs . '>';
    return $open . '<span class="pgk-row-i">' . petgo_cp_icon($icon) . '</span><span class="pgk-row-t">' . esc_html($text) . '</span>' . $right . petgo_cl_icon('right', 'pg-i pgk-chev') . ($tag === 'a' ? '</a>' : '</button>');
}

/* ============================================================
   ГОСТЬ: вход, регистрация, «забыли пароль»
   ============================================================ */
function petgo_cl_guest($app = false) {
    $L   = 'petgo_site_l';
    $hp  = '<div class="pg-hp" aria-hidden="true"><input type="text" name="pgr_web" tabindex="-1" autocomplete="off"></div><input type="hidden" name="lang" value="' . esc_attr(petgo_site_lang()) . '">';
    $eye = '<button type="button" class="pg-b pgk-eye" data-eye aria-label="' . esc_attr($L('Показать пароль')) . '">' . petgo_cl_icon('eye') . '</button>';
    /* 42.31: один экран входа для клиентов и сотрудников; внизу — другие способы входа и маленькая «Регистрация» */
    /* 42.41: Google, Apple, Telegram — под «Войти по коду из почты», и на входе, и на регистрации */
    $soc_in = function_exists('petgo_cl_social_html') ? petgo_cl_social_html('in') : '';
    $soc_up = function_exists('petgo_cl_social_html') ? petgo_cl_social_html('up') : '';
    $h   = '<div class="pgk-auth pgk-auth50"' . ($soc_in !== '' ? petgo_cl_social_attrs() : '') . '>';
    $h  .= '<div class="pgk-sg pgk-auth-sg" role="tablist" hidden><i class="pgk-sgi" aria-hidden="true"></i><button type="button" class="pg-b on" data-auth="in" role="tab" aria-selected="true">' . esc_html($L('Вход')) . '</button><button type="button" class="pg-b" data-auth="up" role="tab" aria-selected="false">' . esc_html($L('Регистрация')) . '</button></div>';
    $h  .= '<div class="pgk-auth-pages">';
    $h  .= '<form class="pgk-form pgk-auth-p on" data-auth-p="in" data-op="petgo_cl_login" novalidate><div class="pgk-auth-in">' . $hp;
    /* 42.33: заголовок и переключатель «Регистрация» — в одну строку */
    $h  .= '<div class="pgk-auth-h"><div class="pgk-auth-ht"><h1>' . esc_html($L('Вход')) . '</h1><button type="button" class="pg-b pgk-auth-sw" data-auth="up">' . esc_html($L('Регистрация')) . '</button></div><p>' . esc_html($L('Для клиентов и сотрудников')) . '</p></div>';
    $h  .= '<div class="pgk-list">' . petgo_cl_field('login', $L('Логин'), 'text', '', ' autocomplete="username" autocapitalize="none" spellcheck="false" placeholder="' . esc_attr($L('логин, почта или телефон')) . '" required') . '<label class="pgk-f"><span>' . esc_html($L('Пароль')) . '</span><input type="password" name="pass" autocomplete="current-password" placeholder="' . esc_attr($L('ваш пароль')) . '" required>' . $eye . '</label></div>';
    $h  .= '<p class="pgk-err" role="alert" hidden></p><button type="submit" class="pg-b pgk-btn pgk-btn-p pgk-go"><span>' . esc_html($L('Войти')) . '</span><i class="pg-spin" aria-hidden="true"></i></button><button type="button" class="pg-b pgk-link" data-k-open="forgot">' . esc_html($L('Забыли пароль?')) . '</button>';
    $h  .= '<div class="pgk-alt50"><div class="pgk-or"><span>' . esc_html($L('или')) . '</span></div>';
    $h  .= '<button type="button" class="pg-b pgk-btn pgk-btn-o pgk-alt-btn" data-k-open="ecode">' . '<svg class="pg-i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3.5" y="5.5" width="17" height="13" rx="2.5"/><path d="m4.5 7 7.5 6 7.5-6"/></svg>' . '<span>' . esc_html($L('Войти по коду из почты')) . '</span></button>' . $soc_in;
    $h  .= '<p class="pgk-switch">' . esc_html($L('Нет аккаунта?')) . ' <button type="button" class="pg-b" data-auth="up">' . esc_html($L('Регистрация')) . '</button></p></div>';
    $h  .= '</div></form>';
    /* 42.33: подсказки для проверки до отправки — уже на языке страницы */
    $pm  = function_exists('petgo_cl_pw_msg') ? ' data-m-len="' . esc_attr(petgo_cl_pw_msg('len')) . '" data-m-abc="' . esc_attr(petgo_cl_pw_msg('abc')) . '" data-m-num="' . esc_attr(petgo_cl_pw_msg('num')) . '"' : '';
    $h  .= '<form class="pgk-form pgk-auth-p" data-auth-p="up" data-op="petgo_cl_reg" novalidate inert' . $pm . ' data-m-consent="' . esc_attr($L('Нужно согласие на обработку данных.')) . '"><div class="pgk-auth-in">' . $hp;
    $h  .= '<div class="pgk-auth-h"><div class="pgk-auth-ht"><h1>' . esc_html($L('Регистрация')) . '</h1><button type="button" class="pg-b pgk-auth-sw" data-auth="in">' . esc_html($L('Вход')) . '</button></div><p>' . esc_html($L('Прогулки, фото и отчёты о питомце')) . '</p></div>';
    $h  .= '<div class="pgk-list">' . petgo_cl_field('name', $L('Имя'), 'text', '', ' autocomplete="name" maxlength="60" placeholder="' . esc_attr($L('как к вам обращаться')) . '" required') . petgo_cl_field('phone', $L('Телефон'), 'tel', '', ' autocomplete="tel" inputmode="tel" maxlength="20" placeholder="+7 700 000 00 00" required') . '</div>';
    $h  .= '<div class="pgk-list">' . petgo_cl_field('login', $L('Логин'), 'text', '', ' autocomplete="username" autocapitalize="none" spellcheck="false" maxlength="30" placeholder="' . esc_attr($L('например, aigerim')) . '" required') . '<label class="pgk-f"><span>' . esc_html($L('Пароль')) . '</span><input type="password" name="pass" autocomplete="new-password" minlength="8" placeholder="' . esc_attr($L('придумайте пароль')) . '" required>' . $eye . '</label></div>';
    $h  .= function_exists('petgo_cl_pw_rules_html') ? petgo_cl_pw_rules_html() : '';
    $h  .= '<label class="pgk-check"><input type="checkbox" name="consent" value="1"><i aria-hidden="true">' . petgo_cl_icon('check') . '</i><span>' . sprintf(esc_html($L('Даю согласие на %s')), '<a href="' . esc_url(petgo_site_url('privacy')) . '" target="_blank" rel="noopener" data-ext>' . esc_html($L('обработку данных')) . '</a>') . '</span></label>';
    $h  .= '<p class="pgk-err" role="alert" hidden></p><button type="submit" class="pg-b pgk-btn pgk-btn-p pgk-go"><span>' . esc_html($L('Создать кабинет')) . '</span><i class="pg-spin" aria-hidden="true"></i></button><p class="pgk-note">' . esc_html($L('Питомцы из нашей базы появятся сами')) . '</p>';
    if ($soc_up !== '') {
        $h .= '<div class="pgk-alt50 pgk-alt-up"><div class="pgk-or"><span>' . esc_html($L('или')) . '</span></div>' . $soc_up . '<p class="pgk-note pgk-soc-note">' . sprintf(esc_html($L('Продолжая, вы даёте согласие на %s')), '<a href="' . esc_url(petgo_site_url('privacy')) . '" target="_blank" rel="noopener" data-ext>' . esc_html($L('обработку данных')) . '</a>') . '</p></div>';
    }
    $h  .= '<p class="pgk-switch">' . esc_html($L('Уже есть аккаунт?')) . ' <button type="button" class="pg-b" data-auth="in">' . esc_html($L('Войти')) . '</button></p></div></form>';
    $h  .= '</div></div>';
    /* 42.33: без «Анкеты питомца без входа» и «Стать зооняней PetGo» — заявку можно оставить на сайте */
    /* вход по коду из почты */
    $e   = '<form class="pgk-form" data-op="petgo_cl_ecode" data-step2-btn="' . esc_attr($L('Войти')) . '" novalidate>' . $hp . '<p class="pgk-note pgk-note-l">' . esc_html($L('Пришлём код из 6 цифр на почту.')) . '</p><div class="pgk-list">' . petgo_cl_field('email', $L('Почта'), 'email', '', ' autocomplete="email" autocapitalize="none" inputmode="email" placeholder="name@mail.kz" required') . '<label class="pgk-f" data-step2 hidden><span>' . esc_html($L('Код из письма')) . '</span><input type="text" name="code" inputmode="numeric" maxlength="6" autocomplete="one-time-code" placeholder="••••••"></label></div>';
    $e  .= '<p class="pgk-err" role="alert" hidden></p><button type="submit" class="pg-b pgk-btn pgk-btn-p pgk-go"><span>' . esc_html($L('Получить код')) . '</span><i class="pg-spin" aria-hidden="true"></i></button></form>';
    $h  .= petgo_cl_sheet('ecode', $L('Вход по коду из почты'), $e);
    /* 42.28: через почту — код из письма и новый пароль (если почта привязана к кабинету) */
    $f   = '<form class="pgk-form" data-op="petgo_cl_ereset" novalidate>' . $hp . '<p class="pgk-note pgk-note-l">' . esc_html($L('Пришлём код на почту из кабинета.')) . '</p><div class="pgk-list">' . petgo_cl_field('email', $L('Почта'), 'email', '', ' autocomplete="email" autocapitalize="none" inputmode="email" required') . '<label class="pgk-f" data-step2 hidden><span>' . esc_html($L('Код из письма')) . '</span><input type="text" name="code" inputmode="numeric" maxlength="6" autocomplete="one-time-code" placeholder="••••••"></label><label class="pgk-f" data-step2 hidden><span>' . esc_html($L('Новый пароль')) . '</span><input type="password" name="np" autocomplete="new-password" minlength="8" placeholder="' . esc_attr($L('придумайте пароль')) . '">' . $eye . '</label></div>' . (function_exists('petgo_cl_pw_rules_html') ? str_replace('<ul class="pgk-pw', '<ul data-step2 hidden class="pgk-pw', petgo_cl_pw_rules_html()) : '');
    $f  .= '<p class="pgk-err" role="alert" hidden></p><button type="submit" class="pg-b pgk-btn pgk-btn-p pgk-go"><span>' . esc_html($L('Получить код')) . '</span><i class="pg-spin" aria-hidden="true"></i></button></form>';
    $f  .= '<h4 class="pgk-gt">' . esc_html($L('Почта не привязана?')) . '</h4>';
    $f  .= '<form class="pgk-form" data-op="petgo_cl_forgot" novalidate>' . $hp . '<p class="pgk-note pgk-note-l">' . esc_html($L('Оставьте номер — менеджер поможет.')) . '</p><div class="pgk-list">' . petgo_cl_field('phone', $L('Телефон'), 'tel', '', ' inputmode="tel" maxlength="20" placeholder="+7 700 000 00 00" required') . petgo_cl_field('who', $L('Имя'), 'text', '', ' maxlength="80" placeholder="' . esc_attr($L('или логин')) . '"') . '</div>';
    $f  .= '<p class="pgk-err" role="alert" hidden></p><button type="submit" class="pg-b pgk-btn pgk-btn-p pgk-go"><span>' . esc_html($L('Написать менеджеру')) . '</span><i class="pg-spin" aria-hidden="true"></i></button></form>';
    $f  .= '<div class="pgk-done" hidden><span class="pgk-done-i">' . petgo_cl_icon('check') . '</span><b>' . esc_html($L('Менеджер уже знает')) . '</b><p>' . esc_html($L('Скоро свяжемся с вами. Можно сразу написать нам в WhatsApp:')) . '</p><a class="pg-b pgk-btn pgk-btn-s" data-wa target="_blank" rel="noopener" href="https://wa.me/' . esc_attr(petgo_site_wa()) . '">' . petgo_cl_icon('chat') . 'WhatsApp</a></div>';
    $h  .= petgo_cl_sheet('forgot', $L('Восстановить доступ'), $f);
    return $app ? $h : '<section class="pg-sec pg-sec-tight"><div class="pg-wrap">' . $h . '</div></section>';
}

/* 42.33: вход и регистрация — обычная страница сайта (шапка, меню и подвал на месте).
   На компьютере слева фото, справа форма; на телефоне — только форма, всё по левому краю. */
function petgo_cl_auth_page() {
    $c  = petgo_site_cfg();
    $hm = '';
    foreach ((array) $c['hero_media'] as $m) {
        if (!empty($m['u']) && !preg_match('/\.(mp4|webm|mov|m4v|ogv)(\?|#|$)/i', $m['u'])) {
            $hm = $m['u'];
            break;
        }
    }
    $art = '';
    if ($hm !== '' && strpos($hm, 'art:') !== 0) {
        $src = function_exists('petgo_site_fast') ? petgo_site_fast($hm, 1200) : $hm;
        $art = '<img src="' . esc_url($src) . '" alt="" loading="lazy" decoding="async">';
    }
    $h  = '<section class="pg-sec pg-auth60"><div class="pg-wrap"><div class="pg-auth60-in">';
    $h .= '<div class="pg-auth60-art" aria-hidden="true"' . ($art === '' ? ' data-k-art="' . esc_attr($hm !== '' ? $hm : 'art:walk-gold') . '"' : '') . '>' . $art . '</div>';
    $h .= '<div class="pg-auth60-col">' . petgo_cl_guest(true) . '</div>';
    return $h . '</div></div></section>';
}

/* 36.1: «My PetGo» — вход и регистрация отдельным экраном приложения: без меню, подвала и кнопок сайта,
   в теме телефона (тёмная — чёрный экран, как в кабинете). Сюда же попадает клиент после «Выйти». */
function petgo_cl_gate() {
    $L  = 'petgo_site_l';
    $c  = petgo_site_cfg();
    /* 38.1: первый экран по макету — лапка, «PetGo», картинка с питомцами, «Начать» и «Войти» */
    $hm = 'art:walk-gold';
    foreach ((array) $c['hero_media'] as $m) {
        if (!empty($m['u']) && !preg_match('/\.(mp4|webm|mov|m4v|ogv)(\?|#|$)/i', $m['u'])) {
            $hm = $m['u'];
            break;
        }
    }
    /* 38.2: из приложения сайт не открывается — внизу только выбор языка */
    $foot = '<div class="pgk-gate-foot">' . petgo_site_lang_switch('pgk-gate-lang') . '</div>';
    /* 42.31: сразу экран входа (без приветствия «Начать / Войти»): поля, «Войти», внизу — другие способы и «Регистрация» */
    $h  = '<div class="pgk pgk-gate pgk-gate50 pgk-gate51" id="pgk-gate" data-gv="form"><div class="pgk-gate-in">';
    $h .= '<div class="pgk-wl"><div class="pgk-wl-top"><span class="pgk-wl-logo">' . petgo_cl_ic('paw') . '</span><h1>PetGo</h1><p>' . esc_html($L('Забота. Доверие. Вместе.')) . '</p></div>';
    $h .= '<div class="pgk-wl-art" data-k-art="' . esc_attr($hm) . '" aria-hidden="true"></div>';
    $h .= '<div class="pgk-wl-go"><button type="button" class="pg-b pgk-btn pgk-btn-p" data-gate="up">' . esc_html($L('Начать')) . '</button><button type="button" class="pg-b pgk-btn pgk-btn-o" data-gate="in">' . esc_html($L('Войти')) . '</button></div>' . $foot . '</div>';
    /* 42.32: логотип PetGo целиком; на компьютере слева — фото с главной, справа — форма */
    $logo = function_exists('petgo_site_logo') ? petgo_site_logo() : petgo_cl_ic('paw');
    $art  = (strpos($hm, 'art:') !== 0 && function_exists('petgo_site_fast')) ? petgo_site_fast($hm, 1200) : $hm;
    $h .= '<div class="pgk-gform"><div class="pgk-gart" data-k-art="' . esc_attr($art) . '" aria-hidden="true"></div><div class="pgk-gcol">';
    $h .= '<div class="pgk-gate-top"><a class="pgk-glogo" href="' . esc_url(petgo_site_url('home')) . '" aria-label="PetGo">' . $logo . '</a></div>';
    $h .= petgo_cl_guest(true) . $foot . '</div></div>';
    return $h . '</div></div>';
}

/* ============================================================
   ВОШЕДШИЙ КЛИЕНТ
   ============================================================ */

/* последний завершённый заказ без отзыва — кабинет сам предложит оценить зооняню */
function petgo_cl_rv_due($uid) {
    foreach (petgo_cl_orders($uid, 10) as $o) {
        $st = petgo_o($o->ID, 'status');
        if (!in_array($st, array('done', 'confirmed'), true)) {
            continue;
        }
        $at = (int) petgo_o($o->ID, 'done_at');
        if ($at && time() - $at > 7 * DAY_IN_SECONDS) {
            break;
        }
        if (petgo_rv_by_order($o->ID) || get_user_meta($uid, 'petgo_rv_skip_' . $o->ID, true)) {
            continue;
        }
        $n = (int) petgo_o($o->ID, 'nanny');
        return array('o' => (int) $o->ID, 'n' => petgo_nanny_label($o->ID), 'av' => $n ? petgo_user_avatar_url($n) : '', 'pet' => petgo_pet_name($o->ID));
    }
    return null;
}

/* ближайшие заказы (ждут подтверждения, подтверждены, идут сейчас) */
function petgo_cl_upcoming($uid, $n = 3) {
    $out = array();
    foreach (array_reverse(petgo_cl_orders($uid, 40)) as $o) {
        $st = petgo_o($o->ID, 'status');
        $ts = (int) petgo_o($o->ID, 'ts');
        $end = $ts + max(30, (int) petgo_o($o->ID, 'dur')) * MINUTE_IN_SECONDS;
        /* 36.0: «идёт сейчас», но конец был больше 6 часов назад — зооняня забыла завершить; это уже не «ближайшие» */
        if ((in_array($st, array('arrived', 'picked'), true) && $end + 6 * HOUR_IN_SECONDS > time()) || ($st === 'assigned' && $end > time() - HOUR_IN_SECONDS) || ($st === 'new' && $ts > time() - 30 * MINUTE_IN_SECONDS)) {
            $out[] = $o;
        }
    }
    usort($out, function ($a, $b) {
        return (int) petgo_o($a->ID, 'ts') - (int) petgo_o($b->ID, 'ts');
    });
    return array_slice($out, 0, $n);
}

function petgo_cl_status_label($st) {
    $m = array('expired' => 'Не подтверждён', 'new' => 'Ждёт подтверждения', 'assigned' => 'Подтверждён', 'arrived' => 'Зооняня на месте', 'picked' => 'Гуляют сейчас', 'done' => 'Завершён', 'confirmed' => 'Завершён', 'cancelled' => 'Отменён');
    return petgo_site_l(isset($m[$st]) ? $m[$st] : $st);
}

function petgo_cl_svc_label($sv) {
    $m = array('walk' => 'Выгул', 'visit' => 'Визит домой', 'other' => 'Услуга');
    return petgo_site_l(isset($m[$sv]) ? $m[$sv] : 'Услуга');
}

function petgo_cl_dashboard() {
    $uid  = petgo_cl_uid();
    $u    = get_userdata($uid);
    $L    = 'petgo_site_l';
    $pets = petgo_cl_pets($uid);
    $st   = petgo_cl_pets_state($uid);
    $un   = petgo_cl_unread($uid);
    $first = explode(' ', trim($u->display_name));
    $live  = null;
    foreach ($st as $s) {
        if ($s['live']) {
            $live = $s;
            break;
        }
    }
    $pre = array();
    foreach ($pets as $p) {
        $x = array('title' => $p->post_title);
        foreach (petgo_pet_fields() as $k => $f) {
            $x[$k] = (string) get_post_meta($p->ID, '_pf_' . $k, true);
        }
        $pre[(int) $p->ID] = $x;
    }
    /* 38.1: зооняни с отзывами и опытом — для заказа, списка «Наши зооняни» и профиля зооняни */
    $nn = petgo_cl_nannies38();
    $svcs = array();
    foreach (petgo_cl_book_svcs() as $k => $v) {
        $svcs[$k] = array('t' => $L($v['t']), 'durs' => $v['durs'], 'dur' => $v['dur'], 'days' => $v['days']);
    }
    $cfg = array(
        'aj' => petgo_rel_url(admin_url('admin-ajax.php')), 'n' => wp_create_nonce('petgo_cl'), 'lang' => petgo_site_lang(), 'uid' => $uid,
        'pets' => $st, 'pre' => (object) $pre, 'gkey' => trim((string) get_option('petgo_gmaps_key', '')),
        'leaflet' => array('css' => petgo_asset_url('leaflet/leaflet.css'), 'js' => petgo_asset_url('leaflet/leaflet.js')),
        'nannies' => $nn, 'svcs' => $svcs, 'ok' => petgo_cl_confirmed($uid), 'lead' => function_exists('petgo_lead_from') ? array('h' => petgo_lead_hours(), 'at' => wp_date('Y-m-d H:i', petgo_lead_from(), petgo_tz()), 'soft' => function_exists('petgo_lead_soft_hours') ? wp_date('Y-m-d H:i', petgo_lead_from(0, petgo_lead_soft_hours()), petgo_tz()) : '') : null,
        /* 41.0: зоны прогулки питомцев (клиент рисует на карте) */
        'zones' => (object) array_filter(array_combine(wp_list_pluck($pets, 'ID'), array_map(function ($p) {
            return function_exists('petgo_pet_zone') ? petgo_pet_zone($p->ID) : array();
        }, $pets ? $pets : array())) ?: array()), 'price' => petgo_cl_book_prices($uid), 'addr' => (string) get_user_meta($uid, 'petgo_addr', true), 'addrp' => (object) (array) get_user_meta($uid, 'petgo_addr_parts', true), 'tasks' => array('cat' => array_map('petgo_site_l', array('Покормит', 'Нальёт свежую воду', 'Почистит лоток', 'Немного уберёт')), 'dog' => array_map('petgo_site_l', array('Покормит', 'Нальёт свежую воду', 'Немного уберёт за питомцем'))), 'rv' => petgo_cl_rv_due($uid), 'ai' => petgo_cl_ai_on(),
        'tr' => petgo_cl_js_dict(),
        'qrjs' => petgo_asset_url('vendor/qrcode.min.js'),
        'fav' => petgo_cl_favs($uid), 'nlast' => petgo_cl_notif_last($uid), 'wa' => petgo_site_wa(),
    );
    /* 36.0: зооняня у двери — QR открывается сам сразу при входе в кабинет */
    $cfg = array_merge($cfg, petgo_cl_door_state($uid));
    /* 34.5: плагины добавляют свои данные для скриптов кабинета (window.PGK.cfg) */
    $cfg = (array) apply_filters('petgo_cl_cfg', $cfg, $uid);
    $h  = '<div class="pgk" id="pgk" data-tab="home">';
    $h .= '<script type="application/json" id="pgk-cfg">' . wp_json_encode($cfg, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script><div class="pgk-panes">';

    /* ГЛАВНАЯ */
    $h .= '<section class="pgk-pane on" data-pane="home"><div class="pg-wrap">';
    /* 36.1: «Доброе утро, Айгерим» — по времени суток (скрипт уточняет по часам телефона) */
    $hr = (int) wp_date('G', time(), petgo_tz());
    $hi = $hr >= 5 && $hr < 12 ? 'Доброе утро,' : ($hr >= 12 && $hr < 17 ? 'Добрый день,' : ($hr >= 17 && $hr < 23 ? 'Добрый вечер,' : 'Доброй ночи,'));
    /* 38.1: по макету — город и колокольчик, «Добрый вечер, Айгерим 👋», поиск зооняни */
    $h .= petgo_cl_home38_top($u, $hi);
    /* 36.0: «Сейчас» — самое важное одной карточкой (обновляется само) */
    /* 42.14: адрес клиента и ближайшая зооняня — сразу под приветствием */
    $h .= (string) apply_filters('petgo_cl_home_top', '', $uid);
    $h .= '<div class="pgk-nowbox" data-k-now>' . petgo_cl_now_html($uid) . '</div>';
    $h .= '<button type="button" class="pg-b pgk-live" data-k-tab="map"' . ($live ? '' : ' hidden') . '><span class="pgk-live-av">' . petgo_cl_av($live ? $live['av'] : '', $live ? $live['name'] : '') . '</span><span class="pgk-live-t"><b data-k-live-name>' . esc_html($live ? $live['name'] : '') . '</b><span data-k-live-text>' . esc_html($live ? $live['text'] : '') . '</span></span><span class="pgk-live-go">' . esc_html($L('На карте')) . petgo_cl_icon('right') . '</span></button>';
    /* 38.1: услуги плитками (заказ сразу с нужной услугой) и акция */
    $h .= petgo_cl_home38_svcs() . petgo_cl_home38_promo($uid);
    /* 39.0: место для разделов других плагинов (например, баннер «Магазин») — сразу после услуг и акции */
    $h .= (string) apply_filters('petgo_cl_home_mid', '', $uid);
    $h .= '<h2 class="pgk-h2" id="pgk-mypets">' . esc_html($L('Мои питомцы')) . '</h2><div class="pgk-list pgk-pets">';
    foreach ($st as $s) {
        $pid = $s['id'];
        $h  .= '<button type="button" class="pg-b pgk-row pgk-petrow" data-k-petpage="' . $pid . '"><span class="pgk-pet-av' . ($s['live'] ? ' live' : '') . '">' . petgo_cl_av($s['av'], $s['name']) . '</span><span class="pgk-row-t"><b>' . esc_html($s['name']) . '</b><small class="pgk-st st-' . esc_attr($s['st']) . '" data-k-st="' . $pid . '"><i></i><span>' . ($s['hi'] !== '' && $s['live'] ? esc_html($s['hi']) . ' ' : '') . esc_html($s['text']) . '</span></small></span>' . petgo_cl_icon('right', 'pg-i pgk-chev') . '</button>';
        $h  .= '<template id="pgk-pp-' . $pid . '">' . petgo_cl_petpage($pid, $s) . '</template>';
    }
    $h .= '<button type="button" class="pg-b pgk-row pgk-row-add" data-k-pet="0"><span class="pgk-row-i">' . petgo_cl_icon('plus') . '</span><span class="pgk-row-t">' . esc_html($L('Добавить питомца')) . '</span></button></div>';
    /* 34.6: «Ближайшие» обновляются сами (заказ подтвердили, выполнили, отменили) — без перезагрузки */
    $h .= '<div data-k-up>' . petgo_cl_upcoming_html($uid) . '</div>';
    $h .= petgo_cl_home38_nannies($uid, $nn);
    $h .= '</div>';
    /* 34.6: вторая часть главной — «Для вас»: акции, групповые прогулки, блог — на своём тоне фона */
    /* 35.0: petgo_cl_home_first — самое важное в «Для вас» (например, договор) идёт первым */
    $feed = (string) apply_filters('petgo_cl_home_first', '', $uid) . petgo_cl_for_html($uid) . (string) apply_filters('petgo_cl_home_html', '', $uid);
    if ($feed !== '') {
        $h .= '<div class="pgk-feed"><div class="pg-wrap"><h2 class="pgk-feed-t">' . esc_html($L('Для вас')) . '</h2>' . $feed . '</div></div>';
    }
    $h .= '</section>';

    /* КАРТА */
    $h .= '<section class="pgk-pane" data-pane="map"><div class="pg-wrap"><header class="pgk-hd pgk-hd-map"><h1>' . esc_html($L('Карта')) . '</h1></header></div><div class="pgk-mapw"><div class="pgk-map" id="pgk-map"><div class="pgk-map-load"><i class="pg-spin"></i></div></div><div class="pgk-map-ui">';
    if (count($st) > 1) {
        $h .= '<div class="pgk-mchips">';
        foreach ($st as $s) {
            $h .= '<button type="button" class="pg-b pgk-mchip" data-k-mpet="' . (int) $s['id'] . '">' . petgo_cl_av($s['av'], $s['name'], 'xs') . '<span>' . esc_html($s['name']) . '</span></button>';
        }
        $h .= '</div>';
    }
    $h .= '<div class="pgk-sg pgk-mseg"><i class="pgk-sgi" aria-hidden="true"></i><button type="button" class="pg-b on" data-k-mmode="now">' . esc_html($L('Сейчас')) . '</button><button type="button" class="pg-b" data-k-mmode="all">' . esc_html($L('Все места')) . '</button><button type="button" class="pg-b" data-k-mmode="photos">' . esc_html($L('Фото')) . '</button></div></div>';
    $h .= '<div class="pgk-mcard" data-k-mcard hidden></div><button type="button" class="pg-b pgk-mzone" data-k-mzone><span aria-hidden="true">✎</span>' . esc_html($L('Зона прогулки')) . '</button><button type="button" class="pg-b pgk-mloc" data-k-mfit aria-label="' . esc_attr($L('Показать всё')) . '">' . petgo_cl_icon('locate') . '</button><span class="pgk-mattr" data-k-mattr></span></div></section>';

    /* МОИ ЗАКАЗЫ (38.1: открываются из профиля, «назад» — в профиль) */
    $h .= '<section class="pgk-pane" data-pane="walks"><div class="pg-wrap"><button type="button" class="pg-b pgk-back" data-k-tab="acc">' . petgo_cl_ic('back') . '<span>' . esc_html($L('Профиль')) . '</span></button><header class="pgk-hd"><h1>' . esc_html($L('Мои заказы')) . '</h1><button type="button" class="pg-b pgk-hd-btn" data-k-book="walk">' . petgo_cl_icon('plus') . esc_html($L('Заказать')) . '</button></header><div data-k-walks data-sig="' . esc_attr(petgo_cl_walks_sig($uid)) . '">' . petgo_cl_walks_html($uid) . '</div></div></section>';

    /* ПРОФИЛЬ (38.1: шапка, скидка, меню, затем настройки) */
    $h .= '<section class="pgk-pane" data-pane="acc"><div class="pg-wrap"><header class="pgk-hd"><h1>' . esc_html($L('Профиль')) . '</h1></header>' . petgo_cl_profile38($u) . petgo_cl_account_html($u, $un) . (string) apply_filters('petgo_cl_account_html', '', $uid) . '</div></section>';
    $h .= '</div>';

    /* 38.1: нижняя панель по макету — белая парящая капсула, по центру зелёная лапка «Заказать» */
    $tab = function ($k, $ic, $t, $on = false, $extra = '') use ($L) {
        return '<button type="button" class="pg-b' . ($on ? ' on' : '') . '" ' . ($k === 'chat' ? 'data-k-open="chat"' : 'data-k-tab="' . $k . '"') . '><i>' . $ic . $extra . '</i><span>' . esc_html($L($t)) . '</span></button>';
    };
    /* 38.2: под лапкой — подпись «Заказать», как у остальных вкладок */
    $paw = '<button type="button" class="pg-b pgk-tb-paw" data-k-book="walk"><i>' . petgo_cl_ic('paw') . '</i><span>' . esc_html(petgo_site_lang() === 'kz' ? 'Тапсырыс' : $L('Заказать')) . '</span></button>';
    $h .= '<nav class="pgk-tabbar pgk-tb38" aria-label="' . esc_attr($L('Кабинет')) . '">' . $tab('home', petgo_cp_icon('home'), 'Главная', true) . $tab('map', petgo_cp_icon('map'), 'Карта') . $paw . $tab('chat', petgo_cp_icon('chat'), 'Сообщения', false, '<em class="pgk-bd" data-k-unread' . ($un ? '' : ' hidden') . '>' . (int) $un . '</em>') . $tab('acc', petgo_cp_icon('user'), 'Профиль') . '</nav>';

    /* листы */
    $h .= petgo_cl_sheet('petp', '', '<div data-k-pp-body></div>', '', 'pgk-sheet-tall');
    $h .= petgo_cl_sheet('pet', $L('Новый питомец'), '<div data-k-pet-body></div>', $L('Карточки листаются — заполните, что знаете'), 'pgk-sheet-tall');
    $h .= '<template id="pgk-tpl-pet">' . petgo_pf_wizard('client') . '</template>';
    $h .= petgo_cl_sheet('book', $L('Заказ'), petgo_cl_book_form(), '', 'pgk-sheet-tall pgk-sheet-book');
    $chat  = '<div class="pgk-chat"><div class="pgk-msgs" data-k-msgs><div class="pgk-msgs-in" data-k-msgs-in><div class="pgk-chat-hi"><span class="pgk-empty-i">' . petgo_cl_icon('chat') . '</span><b>' . esc_html($L('Менеджер PetGo')) . '</b><p>' . esc_html($cfg['ai'] ? $L('Помощник ответит сразу и может записать на свободное время. Менеджер подключится, если нужно.') : $L('Время прогулки, перенос, оплата, пожелания зооняне — пишите.')) . '</p></div></div></div>';
    $chat .= '<form class="pgk-cf" data-k-send><label class="pg-b pgk-clip" aria-label="' . esc_attr($L('Фото')) . '"><input type="file" accept="image/*" class="pgw-vh" name="photo">' . petgo_cl_icon('clip') . '</label><textarea name="body" rows="1" maxlength="2000" data-kb-send placeholder="' . esc_attr($L('Сообщение')) . '"></textarea><button type="submit" class="pg-b pgk-send" aria-label="' . esc_attr($L('Отправить')) . '">' . petgo_cl_icon('send') . '</button></form></div>';
    /* 40.0: под заголовком чата — WhatsApp (открывается по нажатию) */
    $wa   = 'WhatsApp ' . petgo_site_phone_fmt(petgo_site_wa());
    $sh   = petgo_cl_sheet('chat', $cfg['ai'] ? $L('Помощник PetGo') : $L('Менеджер'), $chat, $wa, 'pgk-sheet-tall pgk-sheet-chat');
    $h   .= str_replace('<p>' . esc_html($wa) . '</p>', '<p class="pgk-chat-links"><a class="pgk-chat-wa" href="https://wa.me/' . esc_attr(petgo_site_wa()) . '" target="_blank" rel="noopener" data-ext>' . petgo_cl_icon('chat') . esc_html($wa) . '</a></p>', $sh);
    $rv  = '<form class="pgk-form pgk-rvf" data-k-rvform novalidate><input type="hidden" name="order" value=""><p class="pgk-rv-for" data-k-rv-for></p><div class="pgk-stars" role="radiogroup" aria-label="' . esc_attr($L('Оценка')) . '">';
    for ($i = 5; $i >= 1; $i--) {
        $rv .= '<input type="radio" name="rating" id="pgk-r' . $i . '" value="' . $i . '"' . ($i === 5 ? ' checked' : '') . '><label for="pgk-r' . $i . '">' . petgo_cl_icon('star') . '</label>';
    }
    $rv .= '</div><div class="pgk-list"><label class="pgk-f pgk-fa"><span>' . esc_html($L('Как всё прошло?')) . '</span><textarea name="text" rows="4" maxlength="1500" placeholder="' . esc_attr($L('Что понравилось, что можно сделать лучше')) . '"></textarea></label></div><p class="pgk-err" role="alert" hidden></p><button type="submit" class="pg-b pgk-btn pgk-btn-p pgk-go"><span>' . esc_html($L('Отправить отзыв')) . '</span><i class="pg-spin" aria-hidden="true"></i></button><button type="button" class="pg-b pgk-link" data-k-rvlater>' . esc_html($L('Позже')) . '</button></form>';
    $h .= petgo_cl_sheet('review', $L('Оцените зооняню'), $rv);
    $h .= petgo_cl_sheet('post', '', '<article class="pgk-post" data-k-post-body></article>', '', 'pgk-sheet-tall');
    /* 34.7: заказ — QR-код для зооняни появляется, когда нажимаешь на заказ */
    $h .= petgo_cl_sheet('order', $L('Заказ'), '<div class="pgk-ord" data-k-order-body><div class="pgk-map-load"><i class="pg-spin"></i></div></div>');
    /* 38.1: зооняни (список, поиск, избранные), профиль зооняни, уведомления, личные данные */
    /* 39.0: поиск и фильтр — разные: поиск ищет по имени, фильтр — сортировка, оценка, избранные */
    $h .= petgo_cl_sheet('nannies', $L('Наши зооняни'), '<div class="pgk-nsrch"><label class="pgk-sbar pgk-sbar-in">' . petgo_cl_ic('search') . '<input type="search" data-k-nq placeholder="' . esc_attr($L('Поиск зооняни…')) . '" autocomplete="off" enterkeyhint="search"></label><button type="button" class="pg-b pgk-sfilt pgk-nf-b" data-k-nfilter aria-label="' . esc_attr($L('Фильтр')) . '">' . petgo_cl_ic('sliders') . '<i data-k-nf-n hidden></i></button></div><div class="pgk-nf-on" data-k-nf-on hidden></div><p class="pgk-nf-note">' . esc_html($L('Места — по хорошим отзывам: чем их больше, тем выше зооняня.')) . '</p><div class="pgk-ncs" data-k-nlist></div>', '', 'pgk-sheet-tall');
    $nf  = '<div class="pgk-nf"><h4 class="pgk-gt">' . esc_html($L('Сначала')) . '</h4><div class="pgk-chips" data-nf="sort">';
    foreach (array('place' => 'По месту', 'rate' => 'По оценке', 'rn' => 'По отзывам', 'done' => 'По опыту') as $k => $t) {
        $nf .= '<button type="button" class="pg-b" data-v="' . $k . '">' . esc_html($L($t)) . '</button>';
    }
    $nf .= '</div><h4 class="pgk-gt">' . esc_html($L('Оценка')) . '</h4><div class="pgk-chips" data-nf="min"><button type="button" class="pg-b" data-v="0">' . esc_html($L('Любая')) . '</button><button type="button" class="pg-b" data-v="4.5">4,5 ' . esc_html($L('и выше')) . '</button><button type="button" class="pg-b" data-v="4.8">4,8 ' . esc_html($L('и выше')) . '</button></div>';
    $nf .= '<div class="pgk-list pgk-nf-ck"><label class="pgk-row"><span class="pgk-row-t">' . esc_html($L('Только избранные')) . '</span><input type="checkbox" class="pgk-sw" data-nf="fav"></label><label class="pgk-row"><span class="pgk-row-t">' . esc_html($L('Только с отзывами')) . '</span><input type="checkbox" class="pgk-sw" data-nf="rv"></label></div>';
    $nf .= '<div class="pgk-nf-go"><button type="button" class="pg-b pgk-btn pgk-btn-o" data-k-nf-reset>' . esc_html($L('Сбросить')) . '</button><button type="button" class="pg-b pgk-btn pgk-btn-p" data-k-nf-apply><span data-k-nf-cnt></span></button></div></div>';
    $h .= petgo_cl_sheet('nfilter', $L('Фильтр'), $nf);
    $h .= petgo_cl_sheet('nanny', '', '<div data-k-nanny-body></div>', '', 'pgk-sheet-tall pgk-sheet-nanny');
    $h .= petgo_cl_sheet('notifs', $L('Уведомления'), '<div data-k-notifs-body></div>', '', 'pgk-sheet-tall');
    $h .= petgo_cl_sheet('me', $L('Личные данные'), petgo_cl_me_form($u));
    /* 34.5: листы других плагинов: petgo_cl_sheet('id', 'Заголовок', $html) — открываются кнопкой data-k-open="id" */
    $h .= (string) apply_filters('petgo_cl_sheets', '', $uid);
    $h .= '<div class="pgk-lb" data-k-lb hidden><button type="button" class="pg-b pgk-x" data-k-lbx aria-label="' . esc_attr($L('Закрыть')) . '">' . petgo_cl_icon('x') . '</button><img alt=""><span></span></div>';
    $h .= '<div class="pgk-toast" data-k-toast role="status" aria-live="polite"></div>';
    return $h . '</div>';
}

/* ============================================================
   36.0 «СЕЙЧАС»: одна карточка с самым важным заказом и одной большой кнопкой.
   Зооняня пришла — «Показать QR-код»; гуляют — «Где сейчас»; скоро прогулка — «QR-код для зооняни».
   ============================================================ */
function petgo_cl_now_order($uid) {
    $best = null;
    $rank = 0;
    foreach (petgo_cl_upcoming($uid, 12) as $o) {
        $st  = petgo_o($o->ID, 'status');
        $ts  = (int) petgo_o($o->ID, 'ts');
        $end = $ts + max(30, (int) petgo_o($o->ID, 'dur')) * MINUTE_IN_SECONDS;
        $r   = 0;
        if (function_exists('petgo_door_open') && petgo_door_open($o->ID)) {
            $r = 5;
        } elseif ($st === 'arrived') {
            $r = 4;
        } elseif ($st === 'picked') {
            $r = 3;
        } elseif ($st === 'assigned' && $ts - 3 * HOUR_IN_SECONDS <= time() && $end + HOUR_IN_SECONDS >= time()) {
            $r = 2;
        }
        if ($r > $rank) {
            $rank = $r;
            $best = $o;
        }
    }
    return $best;
}

function petgo_cl_now_html($uid) {
    $o = petgo_cl_now_order($uid);
    if (!$o) {
        return '';
    }
    $L    = 'petgo_site_l';
    $id   = (int) $o->ID;
    $st   = petgo_o($id, 'status');
    $walk = petgo_o($id, 'service') === 'walk';
    $pid  = (int) petgo_o($id, 'pet');
    $pn   = petgo_cl_title($pid);
    $nn   = petgo_nanny_label($id);
    $nid  = (int) petgo_o($id, 'nanny');
    $ts   = (int) petgo_o($id, 'ts');
    $end  = $ts + max(30, (int) petgo_o($id, 'dur')) * MINUTE_IN_SECONDS;
    $door = function_exists('petgo_door_open') ? petgo_door_open($id) : null;
    $qrb  = function ($t, $cls = 'pgk-btn-p') use ($id) {
        return '<button type="button" class="pg-b pgk-btn ' . $cls . ' pgk-now-qr" data-k-order="' . $id . '">' . petgo_cl_qr_icon() . esc_html($t) . '</button>';
    };
    if ($door || $st === 'arrived' && $walk) {
        $back  = $door && in_array($door['ph'], array('back', 'leave'), true);
        $title = $back ? ($walk ? $L('Зооняня привела питомца') : $L('Зооняня уходит')) : $L('Зооняня пришла');
        $sub   = $nn . ' · ' . $pn;
        $btn   = $qrb($L('Показать QR-код зооняне'));
        $cls   = 'hot';
    } elseif ($st === 'picked') {
        $title = petgo_site_lf('%s гуляет', $pn);
        $sub   = ($nn !== '' ? petgo_site_lf('с зооняней %s', $nn) . ' · ' : '') . petgo_site_lf('до %s', wp_date('H:i', $end, petgo_tz()));
        $btn   = '<button type="button" class="pg-b pgk-btn pgk-btn-p" data-k-tab="map" data-k-focus="' . $pid . '">' . petgo_cl_icon('map') . esc_html($L('Где сейчас')) . '</button>' . $qrb($L('QR-код для возврата'), 'pgk-btn-s');
        $cls   = 'live';
    } elseif ($st === 'arrived') {
        $title = $L('Зооняня у питомца');
        $sub   = $nn . ' · ' . petgo_site_lf('до %s', wp_date('H:i', $end, petgo_tz()));
        $btn   = $qrb($L('QR-код, когда зооняня уходит'), 'pgk-btn-s');
        $cls   = 'live';
    } else {
        $day   = wp_date('Y-m-d', $ts, petgo_tz()) === wp_date('Y-m-d', time(), petgo_tz()) ? $L('Сегодня') : $L('Завтра');
        $title = $day . ' ' . wp_date('H:i', $ts, petgo_tz());
        $sub   = $pn . ' · ' . petgo_cl_svc_label(petgo_o($id, 'service')) . ($nn !== '' ? ' · ' . petgo_site_lf('зооняня %s', $nn) : '');
        $btn   = $qrb($L('QR-код для зооняни'));
        $cls   = '';
    }
    $av = $nid ? petgo_cl_av(petgo_user_avatar_url($nid), $nn) : petgo_cl_av(petgo_pet_avatar_url($pid), $pn);
    return '<section class="pgk-card pgk-now ' . $cls . '" data-k-now-id="' . $id . '"><div class="pgk-now-h">' . $av . '<div><b>' . esc_html($title) . '</b><small>' . esc_html($sub) . '</small></div></div><div class="pgk-now-b">' . $btn . '</div></section>';
}

function petgo_cl_title($pid) {
    $t = get_the_title($pid);
    return $t !== '' ? $t : '—';
}

/* ближайшие заказы на главной (ждут подтверждения, подтверждены, идут сейчас) */
function petgo_cl_upcoming_html($uid) {
    $L  = 'petgo_site_l';
    $up  = petgo_cl_upcoming($uid);
    /* 36.0: заказ из карточки «Сейчас» здесь не повторяем */
    $now = function_exists('petgo_cl_now_order') ? petgo_cl_now_order($uid) : null;
    $up  = array_values(array_filter($up, function ($o) use ($now) {
        return !$now || (int) $o->ID !== (int) $now->ID;
    }));
    if (!$up) {
        return '';
    }
    $h = '<h2 class="pgk-h2">' . esc_html($L('Ближайшие')) . '</h2><div class="pgk-list">';
    foreach ($up as $o) {
        $ts  = (int) petgo_o($o->ID, 'ts');
        $ost = petgo_o($o->ID, 'status');
        $h  .= '<button type="button" class="pg-b pgk-row pgk-uprow" data-k-order="' . (int) $o->ID . '"><span class="pgk-date"><b>' . esc_html(wp_date('d', $ts, petgo_tz())) . '</b><small>' . esc_html(wp_date('H:i', $ts, petgo_tz())) . '</small></span><span class="pgk-row-t"><b>' . esc_html(petgo_pet_name($o->ID) . ' · ' . petgo_cl_svc_label(petgo_o($o->ID, 'service'))) . '</b><small class="pgk-st st-' . esc_attr($ost) . '"><i></i><span>' . esc_html(petgo_cl_status_label($ost) . (petgo_nanny_label($o->ID) !== '' ? ' · ' . petgo_nanny_label($o->ID) : '')) . '</span></small></span>' . petgo_cl_icon('right', 'pg-i pgk-chev') . '</button>';
    }
    return $h . '</div>';
}

/* «отпечаток» прогулок: изменился статус, отзыв, отчёт — кабинет перерисует вкладку «Прогулки» */
function petgo_cl_walks_sig($uid) {
    $x = '';
    foreach (petgo_cl_orders($uid, 60) as $o) {
        $x .= $o->ID . ':' . petgo_o($o->ID, 'status') . ':' . (petgo_rv_by_order($o->ID) ? 1 : 0) . ':' . (get_post_meta($o->ID, '_report', true) ? 1 : 0) . ';';
    }
    return substr(md5($x), 0, 12);
}

/* «Для вас» на главной: рекомендация менеджера, блог, групповые прогулки, акции — только то, что есть */
function petgo_cl_for_html($uid) {
    $L    = 'petgo_site_l';
    $h    = '';
    $my   = trim((string) get_user_meta($uid, 'petgo_cl_rec', true));
    $blog = $groups = $promos = array();
    foreach (array_reverse(petgo_board()) as $b) {
        if ($b['type'] === 'group') {
            $groups[] = $b;
        } elseif ($b['type'] === 'promo') {
            $promos[] = $b;
        } else {
            $blog[] = $b;
        }
    }
    /* 39.4: акция, которая уже стоит наверху главной, здесь не повторяется; скидки первого заказа здесь нет */
    $top = function_exists('petgo_cl_top_promo') ? petgo_cl_top_promo($uid) : null;
    if ($top && $top['id'] !== 'first') {
        $promos = array_values(array_filter($promos, function ($b) use ($top) {
            return $b['id'] !== $top['id'];
        }));
    }
    if ($my !== '') {
        $h .= '<h2 class="pgk-h2">' . esc_html($L('От менеджера')) . '</h2><div class="pgk-card pgk-rec"><span class="pgk-row-i">' . petgo_cl_icon('chat') . '</span><p>' . nl2br(esc_html($my)) . '</p></div>';
    }
    if ($promos) {
        $h .= '<h2 class="pgk-h2">' . esc_html($L('Акции')) . '</h2><div class="pgk-hscroll' . (count($promos) === 1 ? ' one' : '') . '">';
        foreach ($promos as $b) {
            $h .= '<article class="pgk-card pgk-promo"><span class="pgk-promo-i">' . petgo_cl_icon('tag') . '</span><b>' . esc_html($L($b['title'])) . '</b>' . ($b['text'] !== '' ? '<p>' . esc_html($L($b['text'])) . '</p>' : '') . ($b['when'] !== '' ? '<small>' . esc_html(petgo_site_lf('До %s', $b['when'])) . '</small>' : '') . '<button type="button" class="pg-b pgk-btn pgk-btn-s pgk-btn-sm" data-k-book="walk">' . esc_html($L('Заказать')) . '</button></article>';
        }
        $h .= '</div>';
    }
    if ($groups) {
        $h .= '<h2 class="pgk-h2">' . esc_html($L('Групповые прогулки')) . '</h2><div class="pgk-hscroll' . (count($groups) === 1 ? ' one' : '') . '">';
        foreach ($groups as $b) {
            $joined = (bool) get_user_meta($uid, 'petgo_join_' . $b['id'], true);
            $h .= '<article class="pgk-card pgk-ev">' . ($b['photo'] !== '' ? '<img class="pgk-ev-img" src="' . esc_url(petgo_media($b['photo'])) . '" alt="" loading="lazy">' : '') . '<div class="pgk-ev-b"><b>' . esc_html($L($b['title'])) . '</b>';
            $h .= ($b['when'] !== '' ? '<span>' . petgo_cp_icon('calendar') . esc_html($b['when']) . '</span>' : '') . ($b['place'] !== '' ? '<span>' . petgo_cl_icon('pin') . esc_html($L($b['place'])) . '</span>' : '') . ($b['text'] !== '' ? '<p>' . esc_html($L($b['text'])) . '</p>' : '');
            $h .= '<button type="button" class="pg-b pgk-btn ' . ($joined ? 'pgk-btn-s' : 'pgk-btn-p') . ' pgk-btn-sm pgk-join" data-k-join="' . esc_attr($b['id']) . '"' . ($joined ? ' disabled' : '') . '>' . esc_html($L($joined ? 'Вы записаны' : 'Записаться')) . '</button></div></article>';
        }
        $h .= '</div>';
    }
    if ($blog) {
        $h .= '<h2 class="pgk-h2">' . esc_html($L('Блог')) . '</h2><div class="pgk-blog">';
        foreach ($blog as $b) {
            $img  = $b['photo'] !== '' ? petgo_media($b['photo']) : '';
            $date = $b['t'] ? wp_date('d.m.Y', (int) $b['t'], petgo_tz()) : '';
            $full = ($img ? '<img class="pgk-post-img" src="' . esc_url($img) . '" alt="">' : '') . '<small>' . esc_html($date) . '</small><h3>' . esc_html($L($b['title'])) . '</h3><div class="pgk-post-t">' . nl2br(esc_html($L($b['text']))) . '</div>';
            /* 34.6: запись блога — большая карточка: картинка во всю ширину, заголовок, начало текста */
            $h   .= '<button type="button" class="pg-b pgk-card pgk-bcard" data-k-post="' . esc_attr($b['id']) . '">' . ($img ? '<span class="pgk-bc-img"><img src="' . esc_url($img) . '" alt="" loading="lazy" decoding="async"></span>' : '') . '<span class="pgk-bc-b">' . ($date !== '' ? '<small>' . esc_html($date) . '</small>' : '') . '<b>' . esc_html($L($b['title'])) . '</b><span>' . esc_html(wp_trim_words($L($b['text']), 26, '…')) . '</span><em>' . esc_html($L('Читать')) . petgo_cl_icon('right') . '</em></span><template>' . $full . '</template></button>';
        }
        $h .= '</div>';
    }
    return $h;
}

/* страница питомца: фото, где он, прогулки и отчёты */
function petgo_cl_petpage($pid, $s) {
    $L   = 'petgo_site_l';
    $sp  = $s['sp'] === 'dog' ? $L('Собака') : ($s['sp'] === 'cat' ? $L('Кошка') : (string) get_post_meta($pid, '_pf_species_other', true));
    $sub = array_filter(array($sp, (string) get_post_meta($pid, '_pf_breed', true), (string) get_post_meta($pid, '_pf_age', true)), 'strlen');
    $h   = '<div class="pgk-pp"><label class="pgk-pp-av' . ($s['live'] ? ' live' : '') . '">' . petgo_cl_av($s['av'], $s['name']) . '<input type="file" accept="image/*" class="pgw-vh" data-crop="1:1" data-k-petav="' . (int) $pid . '"><i class="pgk-cam">' . petgo_cl_icon('camera') . '</i></label>';
    $h  .= '<b>' . esc_html($s['name']) . '</b><small>' . esc_html(implode(' · ', $sub)) . '</small></div>';
    $h  .= '<div class="pgk-pp-acts"><button type="button" class="pg-b pgk-btn pgk-btn-p" data-k-book="walk" data-k-bpet="' . (int) $pid . '">' . petgo_cp_icon('calendar') . esc_html($L('Заказать')) . '</button><button type="button" class="pg-b pgk-btn pgk-btn-s" data-k-pet="' . (int) $pid . '">' . petgo_cl_icon('edit') . esc_html($L('Анкета')) . '</button></div>';
    $h  .= '<div class="pgk-list"><button type="button" class="pg-b pgk-row" data-k-tab="map" data-k-focus="' . (int) $pid . '"><span class="pgk-row-i">' . petgo_cl_icon('map') . '</span><span class="pgk-row-t"><b>' . esc_html($L('Где сейчас')) . '</b><small class="pgk-st st-' . esc_attr($s['st']) . '" data-k-st="' . (int) $pid . '"><i></i><span>' . ($s['hi'] !== '' && $s['live'] ? esc_html($s['hi']) . ' ' : '') . esc_html($s['text']) . '</span></small></span>' . petgo_cl_icon('right', 'pg-i pgk-chev') . '</button></div>';
    /* 40.3: QR-адресник и другие разделы от модулей */
    $h .= (string) apply_filters('petgo_cl_petpage_extra', '', (int) $pid);
    $ph = array_reverse(petgo_photos($pid));
    if ($ph) {
        $h .= '<h4 class="pgk-gt">' . esc_html($L('Фото')) . ' · ' . count($ph) . '</h4><div class="pgk-grid">';
        foreach (array_slice($ph, 0, 60) as $x) {
            $u  = petgo_media($x['url']);
            $h .= '<button type="button" class="pg-b" data-k-photo="' . esc_url($u) . '" data-k-cap="' . esc_attr(wp_date('d.m.Y H:i', (int) $x['t'], petgo_tz())) . '"><img src="' . esc_url($u) . '" alt="" loading="lazy" decoding="async"></button>';
        }
        $h .= '</div>';
    }
    $ol = petgo_orders(array('numberposts' => 8, 'meta_key' => '_ts', 'orderby' => 'meta_value_num', 'order' => 'DESC', 'meta_query' => array(array('key' => '_pet', 'value' => (int) $pid))));
    if ($ol) {
        $h .= '<h4 class="pgk-gt">' . esc_html($L('Прогулки и визиты')) . '</h4><div class="pgk-walks">';
        foreach ($ol as $o) {
            $h .= petgo_cl_walk_item($o->ID);
        }
        $h .= '</div>';
    }
    return $h . '<p class="pgk-ids">@' . esc_html(petgo_pet_nick($pid)) . ' · ID ' . esc_html(petgo_pet_code($pid)) . '</p>';
}

/* отчёт зооняни для клиента */
function petgo_rep_html($oid) {
    $r = get_post_meta($oid, '_report', true);
    if (!is_array($r)) {
        return '';
    }
    $L   = 'petgo_site_l';
    $M   = petgo_rep_moods();
    $all = petgo_rep_did(petgo_o($oid, 'service'));
    $h   = '<div class="pgk-rep">';
    if (!empty($r['mood']) && isset($M[(int) $r['mood']])) {
        $h .= '<span class="pgk-rep-m m' . (int) $r['mood'] . '">' . petgo_cp_icon('m' . (int) $r['mood']) . esc_html($L($M[(int) $r['mood']])) . '</span>';
    }
    foreach ((array) $r['did'] as $d) {
        if (isset($all[$d])) {
            $h .= '<span class="pgk-rep-d">' . petgo_cl_icon('check') . esc_html($L($all[$d])) . '</span>';
        }
    }
    $h .= '</div>';
    if (!empty($r['note'])) {
        $h .= '<p class="pgk-rep-n">«' . esc_html($r['note']) . '»</p>';
    }
    return $h;
}

function petgo_cl_qr_icon() {
    return '<svg class="pg-i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3.5" y="3.5" width="6.5" height="6.5" rx="1.2"/><rect x="14" y="3.5" width="6.5" height="6.5" rx="1.2"/><rect x="3.5" y="14" width="6.5" height="6.5" rx="1.2"/><path d="M14 14h3v3M20.5 14v.01M14 20.5h3M20.5 17.5v3h-3"/></svg>';
}

/* одна прогулка (визит) */
function petgo_cl_walk_item($id) {
    $L   = 'petgo_site_l';
    $st  = petgo_o($id, 'status');
    $ts  = (int) petgo_o($id, 'ts');
    /* 34.6: заявку так и не подтвердили, а время прошло — не «ждёт», а «не подтверждён» */
    if ($st === 'new' && $ts < time() - HOUR_IN_SECONDS) {
        $st = 'expired';
    }
    $pid = (int) petgo_o($id, 'pet');
    $nid = (int) petgo_o($id, 'nanny');
    $nn  = petgo_nanny_label($id);
    $dur = max(1, (int) petgo_o($id, 'dur'));
    $h   = '<article class="pgk-card pgk-walk st-' . esc_attr($st) . '"><div class="pgk-walk-h"><span class="pgk-date"><b>' . esc_html(wp_date('d', $ts, petgo_tz())) . '</b><small>' . esc_html(wp_date('H:i', $ts, petgo_tz())) . '</small></span><span class="pgk-row-t"><b>' . esc_html(get_the_title($pid) . ' · ' . petgo_cl_svc_label(petgo_o($id, 'service'))) . '</b><small>' . esc_html($dur . ' ' . $L('мин') . ($nn !== '' ? ' · ' . $nn : '')) . '</small></span><span class="pgk-badge st-' . esc_attr($st) . '">' . esc_html(petgo_cl_status_label($st)) . '</span></div>' . petgo_rep_html($id);
    $ph  = petgo_cl_order_photos($id, $pid);
    $rp  = petgo_o($id, 'rphoto');
    if (!$ph && is_array($rp) && !empty($rp['url'])) {
        $ph = array(array('u' => petgo_media($rp['url']), 't' => ''));
    }
    if ($ph) {
        $h .= '<div class="pgk-strip">';
        foreach (array_slice($ph, 0, 6) as $x) {
            $h .= '<button type="button" class="pg-b" data-k-photo="' . esc_url($x['u']) . '" data-k-cap="' . esc_attr($x['t']) . '"><img src="' . esc_url($x['u']) . '" alt="" loading="lazy" decoding="async"></button>';
        }
        $h .= '</div>';
    }
    $acts = '';
    if (in_array($st, array('done', 'confirmed'), true)) {
        $rv = petgo_rv_by_order($id);
        if ($rv) {
            $h .= '<div class="pgk-myrv">' . str_repeat(petgo_cl_icon('star', 'pg-i on'), (int) $rv->rating) . str_repeat(petgo_cl_icon('star'), 5 - (int) $rv->rating) . '<small>' . esc_html($L('Ваш отзыв')) . '</small></div>';
        } elseif ($ts > time() - 14 * DAY_IN_SECONDS) {
            /* 36.0: оценить — тихая кнопка и только у недавних прогулок (старые без отзыва не напоминают) */
            $acts .= '<button type="button" class="pg-b pgk-btn pgk-btn-s pgk-btn-sm" data-k-review="' . $id . '" data-k-rv-name="' . esc_attr($nn) . '" data-k-rv-av="' . esc_url($nid ? petgo_user_avatar_url($nid) : '') . '">' . petgo_cl_icon('star') . esc_html($L('Оценить')) . '</button>';
        }
        if (petgo_trk_points($id)) {
            $acts .= '<button type="button" class="pg-b pgk-btn pgk-btn-s pgk-btn-sm" data-k-tab="map" data-k-walk="' . $id . '">' . petgo_cl_icon('route') . esc_html($L('Маршрут')) . '</button>';
        }
    } elseif (in_array($st, array('arrived', 'picked'), true)) {
        $acts .= '<button type="button" class="pg-b pgk-btn pgk-btn-p pgk-btn-sm" data-k-tab="map" data-k-focus="' . $pid . '">' . petgo_cl_icon('map') . esc_html($L('Смотреть на карте')) . '</button>';
    }
    /* 34.7: пока зооняня не забрала питомца (не пришла на визит) — QR-код для неё */
    $walk = petgo_o($id, 'service') === 'walk';
    if (in_array($st, array('new', 'assigned', 'arrived'), true) || ($walk && $st === 'picked')) {
        $acts .= '<button type="button" class="pg-b pgk-btn pgk-btn-s pgk-btn-sm" data-k-order="' . (int) $id . '">' . petgo_cl_qr_icon() . esc_html($L('QR-код для зооняни')) . '</button>';
    }
    return $h . ($acts !== '' ? '<div class="pgk-wacts">' . $acts . '</div>' : '') . '</article>';
}

function petgo_cl_walks_html($uid) {
    $L    = 'petgo_site_l';
    $list = petgo_cl_orders($uid, 60);
    if (!$list) {
        return '<div class="pgk-card pgk-empty"><span class="pgk-empty-i">' . petgo_cl_icon('route') . '</span><b>' . esc_html($L('Прогулок ещё не было')) . '</b><p>' . esc_html($L('Здесь появятся время, фото, маршрут, отчёт зооняни и оценка.')) . '</p><button type="button" class="pg-b pgk-btn pgk-btn-p" data-k-book="walk">' . esc_html($L('Заказать выгул')) . '</button></div>';
    }
    $h   = '<div class="pgk-walks">';
    $mon = '';
    foreach ($list as $o) {
        $m = wp_date('m.Y', (int) petgo_o($o->ID, 'ts'), petgo_tz());
        if ($m !== $mon) {
            $mon = $m;
            $h  .= '<h4 class="pgk-gt">' . esc_html(petgo_cl_month((int) petgo_o($o->ID, 'ts'))) . '</h4>';
        }
        $h .= petgo_cl_walk_item($o->ID);
    }
    return $h . '</div>';
}

/* заказ: каркас; содержимое (питомцы, дни, колёса времени, зооняни) рисует client.js */
function petgo_cl_book_form() {
    $L  = 'petgo_site_l';
    $g  = function ($title, $inner) {
        return '<div class="pgk-g"><h4 class="pgk-gt">' . esc_html($title) . '</h4>' . $inner . '</div>';
    };
    /* 42.2: заказ по шагам, как «Новый питомец»: 1) когда и кто, 2) где гулять (только выгул), 3) адрес на карте */
    $h  = '<form class="pgk-bk" data-k-bookform novalidate><div class="pgk-steps-top" data-k-stepbar><span data-k-stept></span><i class="pgk-dots" data-k-stepdots></i></div>';
    $h .= '<div class="pgk-step" data-step="1">';
    $h .= $g($L('Питомец'), '<div class="pgk-bk-pets" data-b="pet"></div>');
    $h .= $g($L('Услуга'), '<div class="pgk-sg" data-b="kind"></div>');
    $h .= $g($L('День'), '<div class="pgk-bk-days" data-b="date"></div>' . (function_exists('petgo_lead_hours') && petgo_lead_hours() ? '<p class="pgk-hint">' . esc_html($L('Лучше заказывать заранее — за 12 часов. Срочный заказ можно оформить за 3 рабочих часа (рабочее время 08:30–20:30, ночь не считается), но зооняня может не успеть.')) . '</p>' : ''));
    $h .= $g($L('Время'), '<div class="pgk-card pgk-wheel" data-b="time"><i class="pgk-wh-band" aria-hidden="true"></i><div class="pgk-wh-col" data-w="h" tabindex="0" aria-label="' . esc_attr($L('Часы')) . '"></div><span class="pgk-wh-sep">:</span><div class="pgk-wh-col" data-w="m" tabindex="0" aria-label="' . esc_attr($L('Минуты')) . '"></div></div><p class="pgk-urg" data-b="urg" hidden><b>' . esc_html($L('Срочный заказ')) . '</b><span>' . esc_html($L('До начала меньше 6 часов. Отправим заказ всем зооняням сразу — зооняня может успеть, а может и не успеть. Если никто не возьмёт, мы сообщим.')) . '</span></p>');
    /* 39.4: длительность — только у выгула; у визита и недели — что сделает зооняня */
    $h .= str_replace('<div class="pgk-g">', '<div class="pgk-g" data-bg="dur">', $g($L('Длительность'), '<div class="pgk-sg" data-b="dur"></div>'));
    $h .= str_replace('<div class="pgk-g">', '<div class="pgk-g" data-bg="tasks" hidden>', $g($L('Что сделает зооняня'), '<div class="pgk-card pgk-bk-tasks" data-b-tasks></div>'));
    /* 41.0: зооняня — после времени: показываются только свободные в это время, ближайшие первыми */
    $h .= $g($L('Свободные зооняни на это время'), '<div class="pgk-list" data-b="nanny"></div>');
    $h .= '</div>';
    /* шаг 2: зона прогулки — карта сразу открыта, карандаш на карте */
    $h .= '<div class="pgk-step" data-step="2" hidden><h3 class="pgk-step-h">' . esc_html($L('Где гулять')) . '</h3><p class="pgk-step-p">' . esc_html($L('Необязательно. Нажмите карандаш на карте и обведите пальцем, где можно гулять. Зооняня получит предупреждение, если выйдет за границу.')) . '</p><div class="pgk-zw" data-k-zw></div></div>';
    /* шаг 3: адрес — карта с булавкой сразу открыта; подъезд, этаж, квартира, домофон — под картой */
    $h .= '<div class="pgk-step" data-step="3" hidden><h3 class="pgk-step-h">' . esc_html($L('Адрес')) . '</h3><div data-b-addr><input type="hidden" name="addr"><input type="hidden" name="lat"><input type="hidden" name="lng"><div class="pgk-aw" data-k-aw></div>'
        . '<div class="pgk-list pgk-adr-more"><label class="pgk-f"><small>' . esc_html($L('Подъезд')) . '</small><input type="text" name="a_ent" maxlength="10" inputmode="numeric"></label><label class="pgk-f"><small>' . esc_html($L('Этаж')) . '</small><input type="text" name="a_fl" maxlength="10" inputmode="numeric"></label>'
        . '<label class="pgk-f"><small>' . esc_html($L('Квартира')) . '</small><input type="text" name="a_apt" maxlength="10"></label><label class="pgk-f"><small>' . esc_html($L('Домофон')) . '</small><input type="text" name="a_code" maxlength="20"></label></div></div>';
    $h .= $g($L('Комментарий'), '<div class="pgk-list"><label class="pgk-f pgk-fa"><textarea name="note" rows="2" maxlength="500" placeholder="' . esc_attr($L('Пожелания зооняне, как попасть и т. п.')) . '"></textarea></label></div>');
    $h .= '</div>';
    $h .= '<div class="pgk-bk-bar"><div class="pgk-bk-sum" data-b="sum"></div><p class="pgk-err" role="alert" hidden></p><div class="pgk-bk-btns"><button type="button" class="pg-b pgk-btn pgk-bk-back" data-k-back hidden>' . esc_html($L('Назад')) . '</button><button type="button" class="pg-b pgk-btn pgk-btn-p pgk-bk-next" data-k-next>' . esc_html($L('Далее')) . '</button><button type="submit" class="pg-b pgk-btn pgk-btn-p pgk-go" hidden><span>' . esc_html($L(petgo_cl_uid() && petgo_cl_confirmed(petgo_cl_uid()) ? 'Заказать' : 'Отправить заявку')) . '<em data-b="price"></em></span><i class="pg-spin" aria-hidden="true"></i></button></div></div></form>';
    $h .= '<div class="pgk-done" hidden><span class="pgk-done-i">' . petgo_cl_icon('check') . '</span><b>' . esc_html($L('Заявка отправлена')) . '</b><p>' . esc_html($L('Менеджер подтвердит время или предложит другое — ответ придёт в чат «Менеджер».')) . '</p><button type="button" class="pg-b pgk-btn pgk-btn-p" data-k-bookdone>' . esc_html($L('Готово')) . '</button></div>';
    return $h;
}

/* аккаунт */
function petgo_cl_account_html($u, $un = 0) {
    $L  = 'petgo_site_l';
    /* 38.1: шапка профиля и меню — petgo_cl_profile38(); здесь настройки. Личные данные — в листе «me» (карандаш в шапке) */
    $h  = '';
    $h .= '<h4 class="pgk-gt">' . esc_html($L('Оформление')) . '</h4><div class="pgk-sg pgk-theme" role="radiogroup"><i class="pgk-sgi" aria-hidden="true"></i>';
    foreach (array('auto' => 'Авто', 'light' => 'Светлая', 'dark' => 'Тёмная') as $k => $t) {
        $h .= '<button type="button" class="pg-b" data-k-theme="' . $k . '">' . esc_html($L($t)) . '</button>';
    }
    $h .= '</div>';
    /* 36.2: язык кабинета — запоминается, при следующем входе кабинет откроется на нём же */
    $h .= '<h4 class="pgk-gt">' . esc_html($L('Язык')) . '</h4><div class="pgk-sg pgk-lang" role="radiogroup"><i class="pgk-sgi" aria-hidden="true"></i>';
    foreach (petgo_site_langs() as $k => $v) {
        $h .= '<button type="button" class="pg-b' . ($k === petgo_site_lang() ? ' on' : '') . '" data-k-lang="' . esc_attr($k) . '" data-url="' . esc_url($k === 'ru' ? add_query_arg('lang', 'ru', petgo_site_url('account', 'ru')) : petgo_site_url('account', $k)) . '" lang="' . esc_attr($v[2]) . '">' . esc_html($v[1]) . '</button>';
    }
    $h .= '</div>';
    $h .= '<h4 class="pgk-gt">' . esc_html($L('Безопасность')) . '</h4><details class="pgk-list pgk-more-d"><summary class="pgk-row"><span class="pgk-row-i">' . petgo_cl_icon('key') . '</span><span class="pgk-row-t">' . esc_html($L('Сменить пароль')) . '</span>' . petgo_cl_icon('right', 'pg-i pgk-chev') . '</summary><form class="pgk-form pgk-in" data-k-op="pass" novalidate><div class="pgk-list"><label class="pgk-f"><span>' . esc_html($L('Старый')) . '</span><input type="password" name="old" autocomplete="current-password" required></label><label class="pgk-f"><span>' . esc_html($L('Новый')) . '</span><input type="password" name="new" autocomplete="new-password" minlength="8" placeholder="' . esc_attr($L('не короче 8 символов')) . '" required></label></div><p class="pgk-err" role="alert" hidden></p><button type="submit" class="pg-b pgk-btn pgk-btn-s pgk-go"><span>' . esc_html($L('Изменить пароль')) . '</span><i class="pg-spin" aria-hidden="true"></i></button><p class="pgk-note">' . esc_html($L('После смены пароля вход на других телефонах закроется.')) . '</p></form></details>';
    $h .= '<div class="pgk-list pgk-acc-l">' . petgo_cl_row('chat', 'WhatsApp', 'target="_blank" rel="noopener" data-ext href="https://wa.me/' . esc_attr(petgo_site_wa()) . '"', 'a') . '<a class="pgk-row pgk-red" data-ext href="' . esc_url(wp_logout_url(petgo_site_url('account'))) . '"><span class="pgk-row-i">' . petgo_cl_icon('logout') . '</span><span class="pgk-row-t">' . esc_html($L('Выйти')) . '</span></a></div>';
    $h .= '<details class="pgk-list pgk-more-d"><summary class="pgk-row pgk-red"><span class="pgk-row-i">' . petgo_cp_icon('trash') . '</span><span class="pgk-row-t">' . esc_html($L('Удалить кабинет')) . '</span>' . petgo_cl_icon('right', 'pg-i pgk-chev') . '</summary><form class="pgk-form pgk-in" data-k-op="del_acc" novalidate><p class="pgk-note pgk-note-l">' . esc_html($L('Кабинет и ваши данные входа будут удалены. История заказов останется у нас для отчётности.')) . '</p><div class="pgk-list"><label class="pgk-f"><span>' . esc_html($L('Пароль')) . '</span><input type="password" name="pass" autocomplete="current-password" required></label></div><p class="pgk-err" role="alert" hidden></p><button type="submit" class="pg-b pgk-btn pgk-btn-s pgk-go pgk-red"><span>' . esc_html($L('Удалить навсегда')) . '</span><i class="pg-spin" aria-hidden="true"></i></button></form></details>';
    return $h;
}

/* 38.1: личные данные — лист «me» */
function petgo_cl_me_form($u) {
    $L  = 'petgo_site_l';
    $em = function_exists('petgo_real_email') ? petgo_real_email($u) : $u->user_email;
    $h  = '<form class="pgk-form" data-k-op="profile" novalidate><div class="pgk-list">' . petgo_cl_field('name', $L('Имя'), 'text', $u->display_name, ' maxlength="60" autocomplete="name" required') . petgo_cl_field('phone', $L('Телефон'), 'tel', petgo_site_phone_fmt((string) get_user_meta($u->ID, 'petgo_phone', true)), ' maxlength="20" inputmode="tel" required') . petgo_cl_field('email', $L('Почта'), 'email', ($pe = (function_exists('petgo_email_pending') ? petgo_email_pending($u->ID) : '')) !== '' ? $pe : $em, ' maxlength="100" placeholder="' . esc_attr($L('необязательно')) . '" autocomplete="email"') . '<label class="pgk-f" data-ecode' . ($pe !== '' ? '' : ' hidden') . '><span>' . esc_html($L('Код из письма')) . '</span><input type="text" name="ecode" value="" inputmode="numeric" maxlength="6" autocomplete="one-time-code" placeholder="••••••"></label>' . petgo_cl_field('addr', $L('Адрес'), 'text', (string) get_user_meta($u->ID, 'petgo_addr', true), ' maxlength="200" placeholder="' . esc_attr($L('Улица, дом, ЖК, подъезд, квартира')) . '" autocomplete="street-address"') . '</div>';
    $h .= '<p class="pgk-err" role="alert" hidden></p><button type="submit" class="pg-b pgk-btn pgk-btn-p pgk-go"><span>' . esc_html($L('Сохранить')) . '</span><i class="pg-spin" aria-hidden="true"></i></button></form>';
    $h .= '<p class="pgk-ids">@' . esc_html($u->user_login) . ' · ID ' . esc_html(petgo_cl_code($u->ID)) . '</p>';
    return $h;
}

function petgo_cl_js_dict() {
    $o = array();
    foreach (array('Сейчас', 'мин', 'ч', 'Последнее место', 'Фото', 'обновлено', 'только что', 'назад', 'Маршрут появится здесь, когда зооняня начнёт прогулку.', 'Сохранено', 'Не получилось — проверьте интернет.',
        'Новый питомец', 'Анкета питомца', 'Зооняня', 'Прогулка', 'Прогулки', 'Все места', 'Отправлено', 'Отзыв для зооняни %s', 'Сохранить', 'Блог', 'ещё', 'Дома',
        'Сегодня', 'Завтра', 'Любая свободная', 'Свободна', 'Занята в это время', 'Выберите питомца.', 'Выберите день и время.', 'Примерно', 'за неделю', 'Цену подтвердит менеджер', 'Помощник PetGo', 'печатает…', 'Оценить зооняню', 'Менеджер',
        'пн', 'вт', 'ср', 'чт', 'пт', 'сб', 'вс', 'января', 'февраля', 'марта', 'апреля', 'мая', 'июня', 'июля', 'августа', 'сентября', 'октября', 'ноября', 'декабря', 'Нет зоонянь в списке — подберёт менеджер', 'Вчера', 'дней', 'Вы записаны', 'Ваш отзыв', 'Спасибо за оценку',
        'Дайте зооняне отсканировать QR-код, когда она забирает питомца.', 'Дайте зооняне отсканировать QR-код, когда она придёт. Если вас не будет дома — зооняня отметит приход без QR, а вы увидите её место на карте.',
        'Укажите фамилию и имя, как в документе.', 'Отметьте, что прочитали договор и согласны.', 'Договор подписан', 'Подписан через eGov', 'Подписан в кабинете', 'Слишком много попыток. Попробуйте позже.', 'eGov сейчас не отвечает. Попробуйте ещё раз или подпишите без eGov.', 'Подпишите в eGov mobile', 'Откроется eGov mobile с договором. Подпишите его и вернитесь сюда — договор сохранится сам.', 'Открыть eGov mobile', 'Открыть eGov Business', 'Подписать с другого телефона', 'Отсканируйте QR-код в eGov mobile', 'Откройте eGov mobile на телефоне', 'Нажмите значок QR-сканера', 'Наведите камеру на код и подпишите договор', 'Ждём подпись…', 'Отмена', 'Договор открыт в eGov mobile — подпишите его там', 'Подпись отменена в eGov mobile.', 'Проверяем подпись…', 'Время на подпись вышло. Нажмите «Подписать через eGov» ещё раз.', 'Связь с eGov прервалась. Нажмите «Подписать через eGov» ещё раз.', 'Остался один шаг — договор', 'Подпишите его один раз — через eGov или прямо в кабинете. Он действует для всех заказов.', 'Подписать договор',
        'Покажите QR-код зооняне', 'Когда зооняня забирает питомца', 'Когда зооняня возвращает питомца', 'Когда зооняня приходит', 'Когда зооняня уходит', 'Нет дома? Зооняня отметит без QR — вы увидите её на карте', 'Нет дома? Зооняня завершит без QR, заказ подтвердит менеджер', 'Камера не сработала — зооняня введёт эти цифры',
        'Доброе утро,', 'Добрый день,', 'Добрый вечер,', 'Доброй ночи,',
        '%s дома', 'Визит завершён', 'Вернули в', 'Зооняня ушла в', 'ждёт подтверждения администратора', 'подтверждено QR-кодом', 'подтверждено', 'Прогулка началась', 'Зооняня пришла', '%s и зооняня %s', 'без QR — место отмечено на карте', 'Отчёт зооняни', 'QR-код для возврата', 'QR-код, когда зооняня уходит',
        'Код для зооняни', 'Действует до', 'Зооняня ещё не назначена', 'Где сейчас', 'Заказ', 'мин', 'QR-код для зооняни', 'Передача подтверждена QR-кодом', 'Без QR — место отмечено на карте', 'Если вас не будет дома, зооняня заберёт питомца без QR, а вы увидите её место на карте.',
        'Дайте зооняне отсканировать QR-код, когда она вернёт питомца.', 'Дайте зооняне отсканировать QR-код, когда она будет уходить.', 'Если вас не будет дома, зооняня завершит без QR, а заказ подтвердит администратор.', 'Питомец дома — подтверждено QR-кодом', 'Питомец дома — ждёт подтверждения администратора') as $s) {
        $o[$s] = petgo_site_l($s);
    }
    return $o;
}
