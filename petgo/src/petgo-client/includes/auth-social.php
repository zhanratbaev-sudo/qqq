<?php
if (!defined('ABSPATH')) {
    exit;
}

/* ============================================================
   42.41 ВХОД ЧЕРЕЗ GOOGLE, APPLE И TELEGRAM
   Кнопки стоят под «Войти по коду из почты» — на экране входа и на экране регистрации.
   Кнопка появляется, только когда способ настроен в «Настройках сайта → Прочее»:
   - Google: Client ID (публичный);
   - Apple: Services ID (публичный; нужен Apple Developer Program);
   - Telegram: токен бота (секретный; хранится в отдельной настройке и в браузер не попадает).
   Каждый ответ провайдера проверяется на сервере: Google — его собственной службой проверки,
   Apple — подписью токена по открытым ключам Apple, Telegram — подписью HMAC токеном бота.
   ============================================================ */

function petgo_cl_g_client() {
    $c = function_exists('petgo_site_cfg') ? petgo_site_cfg() : array();
    return isset($c['g_client']) ? (string) $c['g_client'] : '';
}
function petgo_cl_a_client() {
    $c = function_exists('petgo_site_cfg') ? petgo_site_cfg() : array();
    return isset($c['a_client']) ? (string) $c['a_client'] : '';
}
function petgo_cl_tg_token() {
    $t = (string) get_option('petgo_tg_login', '');
    return preg_match('/^\d{5,15}:[A-Za-z0-9_-]{30,60}$/', $t) ? $t : '';
}
/* публичный номер бота — часть токена до двоеточия; сам токен не показываем */
function petgo_cl_tg_bot() {
    $t = petgo_cl_tg_token();
    return $t === '' ? '' : (string) strstr($t, ':', true);
}

/* какие способы настроены */
function petgo_cl_social_list() {
    $o = array();
    if (petgo_cl_g_client() !== '') {
        $o['google'] = 1;
    }
    if (petgo_cl_a_client() !== '') {
        $o['apple'] = 1;
    }
    if (petgo_cl_tg_bot() !== '') {
        $o['tg'] = 1;
    }
    return $o;
}

function petgo_cl_social_icon($k) {
    if ($k === 'google') {
        return '<svg class="pg-i pgk-soc-i" viewBox="0 0 24 24" aria-hidden="true"><path fill="#4285F4" d="M23.5 12.27c0-.85-.08-1.67-.22-2.45H12v4.64h6.45a5.52 5.52 0 0 1-2.39 3.62v3h3.87c2.26-2.09 3.57-5.16 3.57-8.81z"/><path fill="#34A853" d="M12 24c3.24 0 5.96-1.07 7.94-2.91l-3.87-3c-1.07.72-2.45 1.15-4.07 1.15-3.13 0-5.78-2.11-6.73-4.95H1.27v3.1A12 12 0 0 0 12 24z"/><path fill="#FBBC05" d="M5.27 14.29A7.2 7.2 0 0 1 4.89 12c0-.8.14-1.57.38-2.29V6.61h-4A12 12 0 0 0 0 12c0 1.94.46 3.77 1.27 5.39l4-3.1z"/><path fill="#EA4335" d="M12 4.77c1.76 0 3.34.61 4.59 1.8l3.43-3.43A11.5 11.5 0 0 0 12 0 12 12 0 0 0 1.27 6.61l4 3.1C6.22 6.88 8.87 4.77 12 4.77z"/></svg>';
    }
    if ($k === 'apple') {
        return '<svg class="pg-i pgk-soc-i" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M16.37 12.73c-.03-2.6 2.13-3.86 2.22-3.92-1.21-1.77-3.1-2.01-3.77-2.04-1.6-.16-3.13.95-3.94.95-.82 0-2.07-.93-3.4-.9-1.75.02-3.37 1.02-4.27 2.58-1.82 3.16-.47 7.83 1.31 10.39.87 1.25 1.9 2.66 3.25 2.61 1.31-.05 1.8-.84 3.38-.84 1.58 0 2.02.84 3.4.82 1.4-.03 2.29-1.28 3.15-2.54.99-1.45 1.4-2.86 1.42-2.93-.03-.01-2.72-1.05-2.75-4.18zM13.78 5.09c.72-.87 1.2-2.08 1.07-3.29-1.03.04-2.29.69-3.03 1.56-.66.77-1.25 2-1.09 3.18 1.15.09 2.33-.58 3.05-1.45z"/></svg>';
    }
    return '<svg class="pg-i pgk-soc-i" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="12" fill="#2AABEE"/><path fill="#fff" d="M5.43 11.87c3.5-1.52 5.83-2.53 7-3.02 3.33-1.39 4.02-1.63 4.47-1.64.1 0 .32.02.47.14.12.1.15.23.17.33.02.09.04.3.02.47-.18 1.9-.96 6.5-1.36 8.62-.17.9-.5 1.2-.82 1.23-.7.06-1.23-.46-1.9-.9-1.06-.7-1.66-1.13-2.69-1.81-1.19-.78-.42-1.21.26-1.92.18-.18 3.27-3 3.33-3.25 0-.03.01-.15-.06-.21s-.17-.04-.25-.02c-.1.02-1.79 1.14-5.06 3.35-.48.33-.91.49-1.3.48-.43-.01-1.25-.24-1.86-.44-.75-.24-1.35-.37-1.3-.79.03-.22.33-.44.89-.66z"/></svg>';
}

/* кнопки других способов — такие же, как «Войти по коду из почты» */
function petgo_cl_social_html($mode = 'in') {
    $L   = 'petgo_site_l';
    $on  = petgo_cl_social_list();
    $nm  = array('google' => 'Google', 'apple' => 'Apple', 'tg' => 'Telegram');
    $pat = $mode === 'up' ? $L('Продолжить с %s') : $L('Войти через %s');
    $h   = '';
    foreach (array('google', 'apple', 'tg') as $k) {
        /* 42.41.1: Google и Apple видны всегда; пока владелец их не настроил, кнопка объясняет, что вход скоро появится.
           Telegram — только когда указан токен бота. */
        $off = '';
        if (empty($on[$k])) {
            /* 42.35.2: Apple и Telegram — только когда настроены (Apple платный, владелец решил без него) */
            if ($k !== 'google') {
                continue;
            }
            $off = ' data-soc-off="' . esc_attr(sprintf($L('Вход через %s скоро появится. Пока войдите по логину или по коду из почты.'), $nm[$k])) . '"';
        }
        $h .= '<button type="button" class="pg-b pgk-btn pgk-btn-o pgk-alt-btn pgk-soc" data-soc="' . $k . '"' . $off . '>' . petgo_cl_social_icon($k) . '<span>' . esc_html(sprintf($pat, $nm[$k])) . '</span><i class="pg-spin" aria-hidden="true"></i></button>';
    }
    return $h;
}

/* настройки для браузера: только публичные значения */
function petgo_cl_social_attrs() {
    $a = ' data-soc-lang="' . esc_attr(function_exists('petgo_site_lang') ? petgo_site_lang() : 'ru') . '"';
    /* подписи ошибок — сразу на языке страницы */
    foreach (array('fail' => 'Не получилось войти.', 'net' => 'Не получилось — проверьте интернет.', 'pop' => 'Браузер заблокировал окно входа. Разрешите всплывающие окна.') as $k => $m) {
        $a .= ' data-soc-m' . $k . '="' . esc_attr(petgo_site_l($m)) . '"';
    }
    if (($g = petgo_cl_g_client()) !== '') {
        $a .= ' data-soc-g="' . esc_attr($g) . '"';
    }
    if (($ap = petgo_cl_a_client()) !== '') {
        $a .= ' data-soc-a="' . esc_attr($ap) . '" data-soc-ar="' . esc_attr(home_url('/')) . '"';
    }
    if (($b = petgo_cl_tg_bot()) !== '') {
        $a .= ' data-soc-t="' . esc_attr($b) . '"';
    }
    return $a;
}

/* общие проверки запроса */
function petgo_cl_social_begin($key) {
    nocache_headers();
    petgo_cl_lang_from_post();
    $L = 'petgo_site_l';
    if (!petgo_guard_same_origin()) {
        petgo_cl_json(false, array('msg' => $L('Страница устарела. Обновите её и попробуйте ещё раз.')));
    }
    if (!petgo_cl_ip_limit($key, 20, HOUR_IN_SECONDS)) {
        petgo_cl_json(false, array('msg' => $L('Слишком много попыток. Попробуйте позже.')));
    }
}

function petgo_cl_social_get($url, $headers = array()) {
    $r = wp_remote_get($url, array('timeout' => 10, 'headers' => $headers));
    if (is_wp_error($r) || (int) wp_remote_retrieve_response_code($r) !== 200) {
        return null;
    }
    $j = json_decode((string) wp_remote_retrieve_body($r), true);
    return is_array($j) ? $j : null;
}

/* найти или создать кабинет и войти.
   $sub — постоянный номер человека у провайдера; $email — только подтверждённая провайдером почта */
function petgo_cl_social_login($via, $sub, $email, $name, $hint = '') {
    $L    = 'petgo_site_l';
    $mk   = 'petgo_' . $via . '_sub';
    $sub  = substr(preg_replace('/[^A-Za-z0-9._-]/', '', (string) $sub), 0, 100);
    $nm   = array('google' => 'Google', 'apple' => 'Apple', 'tg' => 'Telegram');
    if ($sub === '') {
        petgo_cl_json(false, array('msg' => sprintf($L('Не получилось войти через %s.'), $nm[$via])));
    }
    $email = $email !== '' ? strtolower(sanitize_email($email)) : '';
    $u     = null;
    $found = get_users(array('meta_key' => $mk, 'meta_value' => $sub, 'number' => 1, 'fields' => 'all'));
    if ($found) {
        $u = $found[0];
    } elseif ($email !== '' && is_email($email)) {
        $u = get_user_by('email', $email);
    }
    if ($u) {
        /* администратор сайта входит только по паролю */
        if (user_can($u, 'manage_options')) {
            petgo_cl_json(false, array('msg' => $L('Для администратора вход только по логину и паролю.')));
        }
        if (get_user_meta($u->ID, 'petgo_disabled', true)) {
            petgo_cl_json(false, array('msg' => $L('Доступ отключён. Напишите менеджеру.')));
        }
        if (get_user_meta($u->ID, $mk, true) !== $sub) {
            update_user_meta($u->ID, $mk, $sub);
        }
    } else {
        /* новый клиент: кабинет создаётся сам, телефон спросим при первом заказе */
        $name = mb_substr(trim(sanitize_text_field((string) $name)), 0, 60);
        $base = $email !== '' ? strtolower((string) strstr($email, '@', true)) : strtolower((string) ($hint !== '' ? $hint : $name));
        $base = preg_replace('/[^a-z0-9]/', '', $base);
        $base = $base !== '' ? substr($base, 0, 20) : ($via === 'tg' ? 'tg' : 'client');
        $login = $base;
        for ($i = 0; (username_exists($login) || strlen($login) < 3) && $i < 30; $i++) {
            $login = $base . wp_rand(10, 99999);
        }
        $uid = wp_insert_user(array('user_login' => $login, 'user_pass' => wp_generate_password(24, true, true), 'user_email' => $email, 'display_name' => $name !== '' ? $name : $login, 'first_name' => $name, 'role' => 'petgo_client'));
        if (is_wp_error($uid)) {
            petgo_cl_json(false, array('msg' => $L('Не получилось создать кабинет. Напишите нам в WhatsApp — поможем.')));
        }
        update_user_meta($uid, 'petgo_cl_since', time());
        if ($email !== '') {
            update_user_meta($uid, 'petgo_email_ok', time());
        }
        update_user_meta($uid, 'petgo_via', $via);
        update_user_meta($uid, $mk, $sub);
        if (function_exists('petgo_site_lang')) {
            update_user_meta($uid, 'petgo_cl_lang', petgo_site_lang());
        }
        if (function_exists('petgo_cl_chat')) {
            petgo_cl_chat($uid);
        }
        if (function_exists('petgo_audit')) {
            petgo_audit('client_reg', $login . ' ' . $via, $uid);
        }
        if (function_exists('petgo_event')) {
            petgo_event('sign_up', array('user' => (int) $uid));
        }
        $u = get_userdata($uid);
    }
    wp_set_current_user($u->ID);
    wp_set_auth_cookie($u->ID, true, is_ssl());
    petgo_cl_json(true, array('go' => petgo_cl_is($u) ? petgo_site_url('account') : petgo_page_url()));
}

/* ---------- Google ---------- */
add_action('wp_ajax_nopriv_petgo_cl_google', 'petgo_cl_google');
add_action('wp_ajax_petgo_cl_google', 'petgo_cl_google');
function petgo_cl_google() {
    $L   = 'petgo_site_l';
    $cid = petgo_cl_g_client();
    if ($cid === '') {
        petgo_cl_json(false, array('msg' => $L('Вход через Google пока не настроен. Войдите по логину и паролю.')));
    }
    petgo_cl_social_begin('g');
    $at  = preg_replace('/[^A-Za-z0-9._\-\/+=]/', '', (string) petgo_p('access_token'));
    $idt = preg_replace('/[^A-Za-z0-9._-]/', '', (string) petgo_p('credential'));
    $bad = $L('Не удалось проверить вход через Google. Проверьте интернет и попробуйте ещё раз.');
    if ($at !== '' && strlen($at) <= 4096) {
        /* кнопка-окно Google: токен доступа выдан нашему Client ID? */
        $j = petgo_cl_social_get('https://oauth2.googleapis.com/tokeninfo?access_token=' . rawurlencode($at));
        if (!$j) {
            petgo_cl_json(false, array('msg' => $bad));
        }
        $aud = isset($j['aud']) ? (string) $j['aud'] : (isset($j['azp']) ? (string) $j['azp'] : '');
        if ($aud !== $cid || (int) (isset($j['expires_in']) ? $j['expires_in'] : 0) <= 0) {
            petgo_cl_json(false, array('msg' => $bad));
        }
        $p = petgo_cl_social_get('https://openidconnect.googleapis.com/v1/userinfo', array('Authorization' => 'Bearer ' . $at));
        if (!$p || empty($p['sub']) || (string) $p['sub'] !== (string) (isset($j['sub']) ? $j['sub'] : $p['sub'])) {
            petgo_cl_json(false, array('msg' => $bad));
        }
        $ok = !empty($p['email']) && ($p['email_verified'] === true || $p['email_verified'] === 'true');
        if (!$ok) {
            petgo_cl_json(false, array('msg' => $L('Google не подтвердил почту. Войдите по логину и паролю.')));
        }
        petgo_cl_social_login('google', $p['sub'], (string) $p['email'], isset($p['name']) ? (string) $p['name'] : '');
    }
    if ($idt !== '' && strlen($idt) <= 4096) {
        /* подписанный токен Google (старая кнопка) — Google сам проверяет подпись */
        $j = petgo_cl_social_get('https://oauth2.googleapis.com/tokeninfo?id_token=' . rawurlencode($idt));
        if (!$j) {
            petgo_cl_json(false, array('msg' => $bad));
        }
        $iss_ok = in_array(isset($j['iss']) ? $j['iss'] : '', array('accounts.google.com', 'https://accounts.google.com'), true);
        if (!$iss_ok || (isset($j['aud']) ? $j['aud'] : '') !== $cid || (int) (isset($j['exp']) ? $j['exp'] : 0) < time() || (string) (isset($j['email_verified']) ? $j['email_verified'] : '') !== 'true' || empty($j['email'])) {
            petgo_cl_json(false, array('msg' => $L('Google не подтвердил почту. Войдите по логину и паролю.')));
        }
        petgo_cl_social_login('google', isset($j['sub']) ? $j['sub'] : '', (string) $j['email'], isset($j['name']) ? (string) $j['name'] : '');
    }
    petgo_cl_json(false, array('msg' => $L('Google не прислал данные входа. Попробуйте ещё раз.')));
}

/* ---------- Apple: проверка подписи токена (RS256) по открытым ключам Apple ---------- */
function petgo_cl_b64u($s) {
    $s = strtr((string) $s, '-_', '+/');
    $p = strlen($s) % 4;
    return (string) base64_decode($p ? $s . str_repeat('=', 4 - $p) : $s, true);
}
function petgo_cl_der_len($n) {
    if ($n < 128) {
        return chr($n);
    }
    $b = ltrim(pack('N', $n), "\0");
    return chr(0x80 | strlen($b)) . $b;
}
function petgo_cl_der_int($x) {
    $x = ltrim($x, "\0");
    if ($x === '' || (ord($x[0]) & 0x80)) {
        $x = "\0" . $x;
    }
    return "\x02" . petgo_cl_der_len(strlen($x)) . $x;
}
/* открытый ключ RSA из n и e (формат JWK) → PEM */
function petgo_cl_jwk_pem($n, $e) {
    $seq  = petgo_cl_der_int(petgo_cl_b64u($n)) . petgo_cl_der_int(petgo_cl_b64u($e));
    $rsa  = "\x30" . petgo_cl_der_len(strlen($seq)) . $seq;
    $bit  = "\x03" . petgo_cl_der_len(strlen($rsa) + 1) . "\0" . $rsa;
    $alg  = "\x30\x0d\x06\x09\x2a\x86\x48\x86\xf7\x0d\x01\x01\x01\x05\x00";
    $spki = "\x30" . petgo_cl_der_len(strlen($alg . $bit)) . $alg . $bit;
    return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($spki), 64, "\n") . "-----END PUBLIC KEY-----\n";
}
function petgo_cl_apple_keys($fresh = false) {
    $k = $fresh ? false : get_transient('petgo_apple_jwks');
    if (!is_array($k)) {
        $j = petgo_cl_social_get('https://appleid.apple.com/auth/keys');
        $k = ($j && isset($j['keys']) && is_array($j['keys'])) ? $j['keys'] : array();
        if ($k) {
            set_transient('petgo_apple_jwks', $k, 12 * HOUR_IN_SECONDS);
        }
    }
    return $k;
}
/* содержимое токена, если подпись верна; иначе null */
function petgo_cl_apple_verify($jwt) {
    $p = explode('.', (string) $jwt);
    if (count($p) !== 3 || !function_exists('openssl_verify')) {
        return null;
    }
    $hd  = json_decode(petgo_cl_b64u($p[0]), true);
    $cl  = json_decode(petgo_cl_b64u($p[1]), true);
    $sig = petgo_cl_b64u($p[2]);
    if (!is_array($hd) || !is_array($cl) || $sig === '' || (isset($hd['alg']) ? $hd['alg'] : '') !== 'RS256' || empty($hd['kid'])) {
        return null;
    }
    foreach (array(false, true) as $fresh) {
        foreach (petgo_cl_apple_keys($fresh) as $key) {
            if (!is_array($key) || (isset($key['kid']) ? $key['kid'] : '') !== $hd['kid'] || empty($key['n']) || empty($key['e'])) {
                continue;
            }
            $pub = openssl_pkey_get_public(petgo_cl_jwk_pem($key['n'], $key['e']));
            if ($pub && openssl_verify($p[0] . '.' . $p[1], $sig, $pub, OPENSSL_ALGO_SHA256) === 1) {
                return $cl;
            }
            return null;
        }
    }
    return null;
}

add_action('wp_ajax_nopriv_petgo_cl_apple', 'petgo_cl_apple');
add_action('wp_ajax_petgo_cl_apple', 'petgo_cl_apple');
function petgo_cl_apple() {
    $L   = 'petgo_site_l';
    $cid = petgo_cl_a_client();
    if ($cid === '') {
        petgo_cl_json(false, array('msg' => $L('Вход через Apple пока не настроен. Войдите по логину и паролю.')));
    }
    petgo_cl_social_begin('a');
    $tok   = preg_replace('/[^A-Za-z0-9._-]/', '', (string) petgo_p('id_token'));
    $nonce = preg_replace('/[^A-Za-z0-9]/', '', (string) petgo_p('nonce'));
    $bad   = $L('Не удалось проверить вход через Apple. Попробуйте ещё раз.');
    if ($tok === '' || strlen($tok) > 8192 || strlen($nonce) < 16) {
        petgo_cl_json(false, array('msg' => $bad));
    }
    $c = petgo_cl_apple_verify($tok);
    $aud = $c && isset($c['aud']) ? (is_array($c['aud']) ? $c['aud'] : array($c['aud'])) : array();
    if (!$c || (isset($c['iss']) ? $c['iss'] : '') !== 'https://appleid.apple.com' || !in_array($cid, $aud, true) || (int) (isset($c['exp']) ? $c['exp'] : 0) < time() || !hash_equals($nonce, (string) (isset($c['nonce']) ? $c['nonce'] : '')) || empty($c['sub'])) {
        petgo_cl_json(false, array('msg' => $bad));
    }
    /* один токен — один вход */
    $once = 'petgo_ao_' . md5($tok);
    if (get_transient($once)) {
        petgo_cl_json(false, array('msg' => $bad));
    }
    set_transient($once, 1, 20 * MINUTE_IN_SECONDS);
    $ev    = isset($c['email_verified']) ? $c['email_verified'] : false;
    $email = (!empty($c['email']) && ($ev === true || $ev === 'true')) ? (string) $c['email'] : '';
    /* имя Apple присылает только при первом входе и не в токене, а рядом */
    $name = '';
    $uj   = json_decode((string) wp_unslash(isset($_POST['user']) ? $_POST['user'] : ''), true);
    if (is_array($uj) && isset($uj['name']) && is_array($uj['name'])) {
        $name = trim((isset($uj['name']['firstName']) ? (string) $uj['name']['firstName'] : '') . ' ' . (isset($uj['name']['lastName']) ? (string) $uj['name']['lastName'] : ''));
    }
    petgo_cl_social_login('apple', $c['sub'], $email, $name);
}

/* ---------- Telegram: данные подписаны токеном бота ---------- */
add_action('wp_ajax_nopriv_petgo_cl_tg', 'petgo_cl_tg');
add_action('wp_ajax_petgo_cl_tg', 'petgo_cl_tg');
function petgo_cl_tg() {
    $L   = 'petgo_site_l';
    $tok = petgo_cl_tg_token();
    if ($tok === '') {
        petgo_cl_json(false, array('msg' => $L('Вход через Telegram пока не настроен. Войдите по логину и паролю.')));
    }
    petgo_cl_social_begin('t');
    $bad = $L('Не удалось проверить вход через Telegram. Попробуйте ещё раз.');
    $d   = array();
    foreach (array('id', 'first_name', 'last_name', 'username', 'photo_url', 'auth_date', 'hash') as $k) {
        if (isset($_POST['tg_' . $k]) && is_scalar($_POST['tg_' . $k]) && (string) $_POST['tg_' . $k] !== '') {
            $d[$k] = (string) wp_unslash($_POST['tg_' . $k]);
        }
    }
    if (empty($d['hash']) || empty($d['id']) || empty($d['auth_date']) || !ctype_digit($d['id'])) {
        petgo_cl_json(false, array('msg' => $bad));
    }
    $hash = strtolower($d['hash']);
    unset($d['hash']);
    ksort($d);
    $lines = array();
    foreach ($d as $k => $v) {
        $lines[] = $k . '=' . $v;
    }
    $calc = hash_hmac('sha256', implode("\n", $lines), hash('sha256', $tok, true));
    if (!hash_equals($calc, $hash)) {
        petgo_cl_json(false, array('msg' => $bad));
    }
    if (time() - (int) $d['auth_date'] > DAY_IN_SECONDS) {
        petgo_cl_json(false, array('msg' => $L('Вход устарел. Нажмите «Войти через Telegram» ещё раз.')));
    }
    $name = trim((isset($d['first_name']) ? $d['first_name'] : '') . ' ' . (isset($d['last_name']) ? $d['last_name'] : ''));
    if ($name === '' && !empty($d['username'])) {
        $name = $d['username'];
    }
    petgo_cl_social_login('tg', $d['id'], '', $name, isset($d['username']) ? $d['username'] : '');
}

/* переводы */
add_filter('petgo_site_dict_more', function ($d) {
    return array_merge((array) $d, array(
        'Войти через %s'     => array('%s арқылы кіру', 'Sign in with %s'),
        'Продолжить с %s'    => array('%s арқылы жалғастыру', 'Continue with %s'),
        'Не получилось войти через %s.' => array('%s арқылы кіру сәтсіз болды.', 'Could not sign in with %s.'),
        'Продолжая, вы даёте согласие на %s' => array('Жалғастыра отырып, %s келісім бересіз', 'By continuing, you consent to %s'),
        'Вход через Apple пока не настроен. Войдите по логину и паролю.'    => array('Apple арқылы кіру әлі бапталмаған. Логин мен құпиясөзбен кіріңіз.', 'Apple sign-in is not set up yet. Use your login and password.'),
        'Вход через Telegram пока не настроен. Войдите по логину и паролю.' => array('Telegram арқылы кіру әлі бапталмаған. Логин мен құпиясөзбен кіріңіз.', 'Telegram sign-in is not set up yet. Use your login and password.'),
        'Вход через Google пока не настроен. Войдите по логину и паролю.'   => array('Google арқылы кіру әлі бапталмаған. Логин мен құпиясөзбен кіріңіз.', 'Google sign-in is not set up yet. Use your login and password.'),
        'Не удалось проверить вход через Google. Проверьте интернет и попробуйте ещё раз.' => array('Google арқылы кіруді тексеру мүмкін болмады. Интернетті тексеріп, қайталаңыз.', 'Could not verify Google sign-in. Check your connection and try again.'),
        'Не удалось проверить вход через Apple. Попробуйте ещё раз.'    => array('Apple арқылы кіруді тексеру мүмкін болмады. Қайталап көріңіз.', 'Could not verify Apple sign-in. Please try again.'),
        'Не удалось проверить вход через Telegram. Попробуйте ещё раз.' => array('Telegram арқылы кіруді тексеру мүмкін болмады. Қайталап көріңіз.', 'Could not verify Telegram sign-in. Please try again.'),
        'Вход устарел. Нажмите «Войти через Telegram» ещё раз.' => array('Кіру ескірді. «Telegram арқылы кіру» батырмасын қайта басыңыз.', 'Sign-in expired. Tap “Sign in with Telegram” again.'),
        'Google не подтвердил почту. Войдите по логину и паролю.' => array('Google поштаны растамады. Логин мен құпиясөзбен кіріңіз.', 'Google did not confirm the email. Use your login and password.'),
        'Google не прислал данные входа. Попробуйте ещё раз.'     => array('Google кіру деректерін жібермеді. Қайталап көріңіз.', 'Google sent no sign-in data. Please try again.'),
        'Для администратора вход только по логину и паролю.'      => array('Әкімші тек логин мен құпиясөзбен кіреді.', 'Administrators sign in with login and password only.'),
        'Вход через %s скоро появится. Пока войдите по логину или по коду из почты.' => array('%s арқылы кіру жақында қосылады. Әзірге логинмен немесе поштадағы кодпен кіріңіз.', 'Sign-in with %s is coming soon. For now, use your login or an email code.'),
        'Окно входа закрыто.' => array('Кіру терезесі жабылды.', 'The sign-in window was closed.'),
        'Браузер заблокировал окно входа. Разрешите всплывающие окна.' => array('Браузер кіру терезесін бұғаттады. Қалқымалы терезелерге рұқсат беріңіз.', 'The browser blocked the sign-in window. Allow pop-ups.'),
    ));
});

add_filter('petgo_site_dict_more', function ($d) {
    return array_merge((array) $d, array('Не получилось войти.' => array('Кіру сәтсіз болды.', 'Could not sign in.')));
});
