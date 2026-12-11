<?php
if (!defined('ABSPATH')) {
    exit;
}

/* ============================================================
   42.36 ПОЧТА
   - все письма уходят от «PetGo <no-reply@домен>», адрес возврата тот же (иначе почтовики часто режут письмо);
   - письма в нашем стиле (petgo_mail_html);
   - свой SMTP почты домена (Настройки → PetGo Кабинет) — если хостинг сам письма не доставляет;
   - тестовое письмо и последняя ошибка отправки — там же;
   - подтверждение новой почты кодом (petgo_email_verify_step) и восстановление пароля кодом.
   ============================================================ */

function petgo_mail_domain() {
    $h = (string) wp_parse_url(home_url('/'), PHP_URL_HOST);
    return preg_replace('/^www\./', '', $h);
}

function petgo_mail_from() {
    $s = petgo_smtp_cfg();
    if ($s['from'] !== '' && is_email($s['from'])) {
        return $s['from'];
    }
    return 'no-reply@' . petgo_mail_domain();
}

function petgo_smtp_cfg() {
    $c = get_option('petgo_smtp', array());
    $c = is_array($c) ? $c : array();
    return array_merge(array('host' => '', 'port' => 465, 'sec' => 'ssl', 'user' => '', 'pass' => '', 'from' => ''), $c);
}

/* отправитель по умолчанию: вместо wordpress@ — no-reply@ нашего домена и имя PetGo */
add_filter('wp_mail_from', function ($f) {
    return (strpos((string) $f, 'wordpress@') === 0 || petgo_smtp_cfg()['from'] !== '') ? petgo_mail_from() : $f;
}, 20);
add_filter('wp_mail_from_name', function ($n) {
    return ($n === 'WordPress' || $n === '') ? (function_exists('petgo_app_name') ? petgo_app_name() : 'PetGo') : $n;
}, 20);

add_action('phpmailer_init', 'petgo_phpmailer', 20);
function petgo_phpmailer($m) {
    /* адрес возврата = адрес отправителя: без этого письмо уходит от имени сервера хостинга и попадает в спам или теряется */
    if (empty($m->Sender) && !empty($m->From)) {
        $m->Sender = $m->From;
    }
    $s = petgo_smtp_cfg();
    if ($s['host'] === '') {
        return;
    }
    $m->isSMTP();
    $m->Host       = $s['host'];
    $m->Port       = (int) $s['port'];
    $m->SMTPSecure = in_array($s['sec'], array('ssl', 'tls'), true) ? $s['sec'] : '';
    $m->SMTPAutoTLS = $s['sec'] !== '';
    $m->SMTPAuth   = $s['user'] !== '';
    $m->Username   = $s['user'];
    $m->Password   = $s['pass'];
    $m->Timeout    = 15;
    if ($s['user'] !== '' && is_email($s['user'])) {
        /* многие SMTP разрешают отправлять только от своего ящика */
        $m->From   = $s['from'] !== '' ? $s['from'] : $s['user'];
        $m->Sender = $m->From;
    }
}

/* последняя ошибка отправки — показываем в настройках */
add_action('wp_mail_failed', function ($e) {
    $d = is_wp_error($e) ? $e->get_error_data() : array();
    update_option('petgo_mail_err', array('t' => time(), 'm' => is_wp_error($e) ? $e->get_error_message() : '', 'to' => isset($d['to']) ? implode(', ', (array) $d['to']) : ''), false);
});

/* ---------- письмо в нашем стиле ---------- */
function petgo_mail_html($to, $subj, $title, $html, $btn = '', $url = '') {
    $logo = function_exists('petgo_asset') ? petgo_asset('icon-192.png') : '';
    $b  = '<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"></head><body style="margin:0;padding:0;background:#F4F6F3;font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Inter,Roboto,Arial,sans-serif;color:#10302c">';
    $b .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F4F6F3;padding:28px 12px"><tr><td align="center">';
    $b .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background:#ffffff;border-radius:24px;overflow:hidden">';
    $b .= '<tr><td style="background:#024C46;padding:22px 28px">' . ($logo ? '<img src="' . esc_url($logo) . '" width="36" height="36" alt="" style="vertical-align:middle;border-radius:10px">' : '') . '<span style="vertical-align:middle;margin-left:10px;color:#FBF9E8;font-size:22px;font-weight:800;letter-spacing:-.3px">petgo</span></td></tr>';
    $b .= '<tr><td style="padding:30px 28px 8px"><h1 style="margin:0 0 14px;font-size:24px;line-height:1.2;color:#06352f">' . esc_html($title) . '</h1><div style="font-size:16px;line-height:1.55;color:#2c4a46">' . $html . '</div></td></tr>';
    if ($btn !== '' && $url !== '') {
        $b .= '<tr><td style="padding:18px 28px 6px"><a href="' . esc_url($url) . '" style="display:inline-block;background:#024C46;color:#FBF9E8;text-decoration:none;font-weight:700;font-size:16px;padding:14px 26px;border-radius:999px">' . esc_html($btn) . '</a></td></tr>';
    }
    $b .= '<tr><td style="padding:26px 28px 28px;font-size:13px;line-height:1.5;color:#7a8f8b">PetGo — выгул и уход за собаками в Алматы<br>' . esc_html(petgo_mail_domain()) . '</td></tr>';
    $b .= '</table></td></tr></table></body></html>';
    $from = petgo_mail_from();
    $name = function_exists('petgo_app_name') ? petgo_app_name() : 'PetGo';
    $hdr  = array('Content-Type: text/html; charset=UTF-8', 'From: ' . $name . ' <' . $from . '>', 'Reply-To: ' . $name . ' <' . $from . '>');
    /* текстовая версия письма — для старых почтовых программ и чтобы реже попадать в «Спам» */
    $plain = trim(html_entity_decode(wp_strip_all_tags(str_replace(array('</p>', '<br>', '</div>'), "\n", $title . "\n\n" . $html)), ENT_QUOTES, 'UTF-8')) . ($url !== '' ? "\n\n" . $btn . ': ' . $url : '') . "\n\n" . home_url('/');
    $alt   = function ($m) use ($plain) {
        $m->AltBody = $plain;
    };
    add_action('phpmailer_init', $alt);
    $ok = wp_mail($to, $subj, $b, $hdr);
    remove_action('phpmailer_init', $alt);
    return $ok;
}

/* приветствие сотруднику: логин, пароль (если его задал администратор) и вход в приложение */
function petgo_mail_welcome_staff($u, $pass = '') {
    if (!$u || !is_email($u->user_email)) {
        return false;
    }
    $html  = '<p>' . esc_html($u->display_name) . ', добро пожаловать в команду PetGo! Эта почта привязана к вашему кабинету сотрудника.</p>';
    $html .= petgo_mail_box('Логин', $u->user_login) . ($pass !== '' ? petgo_mail_box('Пароль', $pass) : '');
    $html .= '<p>Войти можно логином или почтой. Забыли пароль — на экране входа нажмите «Забыли пароль?», и мы пришлём код на эту почту.</p>';
    return petgo_mail_html($u->user_email, 'Добро пожаловать в PetGo', 'Добро пожаловать!', $html, 'Открыть приложение', petgo_page_url());
}

function petgo_mail_box($label, $value, $big = false) {
    return '<div style="margin:6px 0 12px;background:#EEF8F2;border-radius:16px;padding:14px 18px"><div style="font-size:13px;color:#3c6660">' . esc_html($label) . '</div><div style="font-size:' . ($big ? '34px;letter-spacing:6px' : '22px;letter-spacing:.5px') . ';font-weight:800;color:#024C46;font-family:ui-monospace,Menlo,Consolas,monospace">' . esc_html($value) . '</div></div>';
}

/* письмо с кодом: вход, восстановление пароля, подтверждение почты */
function petgo_mail_code($to, $code, $why = 'login') {
    $app = function_exists('petgo_app_name') ? petgo_app_name() : 'PetGo';
    $t = array(
        'register' => array('Код подтверждения ' . $app, 'Подтвердите почту', 'Введите этот код на странице регистрации и придумайте пароль. Код действует 30 минут.'),
        'login' => array('Код для входа в ' . $app, 'Ваш код для входа', 'Введите этот код на странице входа. Он действует 10 минут.'),
        'reset' => array('Восстановление пароля ' . $app, 'Код для нового пароля', 'Введите код на странице входа и задайте новый пароль. Код действует 10 минут.'),
        'email' => array('Подтвердите почту — ' . $app, 'Подтвердите почту', 'Введите этот код в профиле, чтобы привязать почту к вашему кабинету. Код действует 30 минут.'),
    );
    $t = isset($t[$why]) ? $t[$why] : $t['login'];
    $html = petgo_mail_box('Код', $code, true) . '<p>' . esc_html($t[2]) . '</p><p style="font-size:14px;color:#7a8f8b">Если это были не вы — просто удалите письмо. Никому не сообщайте код.</p>';
    return petgo_mail_html($to, $code . ' — ' . $t[0], $t[1], $html);
}

/* ============================================================
   ПОДТВЕРЖДЕНИЕ НОВОЙ ПОЧТЫ КОДОМ
   Старые почты не трогаем. Когда человек сам указывает новую почту, она привязывается только после кода из письма.
   Возвращает: ok — код верный, почту можно сохранять; sent — код отправлен; bad — неверный код; wait — слишком часто; fail — письмо не ушло.
   ============================================================ */
function petgo_email_verify_step($uid, $email, $code = '') {
    $uid  = (int) $uid;
    $code = preg_replace('/\D/', '', (string) $code);
    $p    = get_user_meta($uid, 'petgo_email_new', true);
    $same = is_array($p) && isset($p['e']) && $p['e'] === strtolower($email);
    if ($code !== '' && $same) {
        if ((int) $p['exp'] >= time() && (int) $p['n'] < 5 && wp_check_password($code, $p['h'])) {
            delete_user_meta($uid, 'petgo_email_new');
            update_user_meta($uid, 'petgo_email_ok', time());
            return 'ok';
        }
        $p['n'] = (int) $p['n'] + 1;
        update_user_meta($uid, 'petgo_email_new', $p);
        return 'bad';
    }
    if ($same && (int) $p['t'] > time() - 60) {
        return 'sent';
    }
    $ik = 'petgo_emv_' . $uid;
    if ((int) get_transient($ik) >= 6) {
        return 'wait';
    }
    set_transient($ik, (int) get_transient($ik) + 1, HOUR_IN_SECONDS);
    $c = (string) wp_rand(100000, 999999);
    update_user_meta($uid, 'petgo_email_new', array('e' => strtolower($email), 'h' => wp_hash_password($c), 'exp' => time() + 30 * MINUTE_IN_SECONDS, 'n' => 0, 't' => time()));
    return petgo_mail_code($email, $c, 'email') ? 'sent' : 'fail';
}

function petgo_email_pending($uid) {
    $p = get_user_meta((int) $uid, 'petgo_email_new', true);
    return is_array($p) && (int) $p['exp'] >= time() ? (string) $p['e'] : '';
}

function petgo_email_step_msg($st, $email) {
    $m = array(
        'sent' => 'Мы отправили код на ' . $email . '. Введите его в поле «Код из письма» и сохраните ещё раз — тогда почта привяжется.',
        'bad'  => 'Код не подходит. Проверьте письмо или сохраните ещё раз, чтобы получить новый код.',
        'wait' => 'Слишком много попыток. Попробуйте через час.',
        'fail' => 'Не удалось отправить письмо на эту почту. Проверьте адрес.',
    );
    return isset($m[$st]) ? $m[$st] : '';
}

/* ============================================================
   НАСТРОЙКИ В WORDPRESS: почта
   ============================================================ */
function petgo_mail_settings_save() {
    $in  = isset($_POST['smtp']) ? (array) wp_unslash($_POST['smtp']) : array();
    $old = petgo_smtp_cfg();
    $pass = isset($in['pass']) ? trim((string) $in['pass']) : '';
    update_option('petgo_smtp', array(
        'host' => sanitize_text_field(isset($in['host']) ? $in['host'] : ''),
        'port' => max(1, (int) (isset($in['port']) ? $in['port'] : 465)),
        'sec'  => in_array(isset($in['sec']) ? $in['sec'] : '', array('ssl', 'tls', ''), true) ? $in['sec'] : 'ssl',
        'user' => sanitize_text_field(isset($in['user']) ? $in['user'] : ''),
        'pass' => !empty($in['pass_clear']) ? '' : ($pass !== '' ? $pass : $old['pass']),
        'from' => sanitize_email(isset($in['from']) ? $in['from'] : ''),
    ), false);
}

function petgo_mail_settings_html() {
    $s   = petgo_smtp_cfg();
    $err = get_option('petgo_mail_err');
    $h  = '<tr><th>Почта: от кого письма</th><td><p>Сейчас письма уходят от <b>' . esc_html(petgo_mail_from()) . '</b>' . ($s['host'] !== '' ? ' через SMTP ' . esc_html($s['host']) : ' через почту хостинга') . '.</p>';
    if (is_array($err) && !empty($err['t'])) {
        $h .= '<p style="color:#b32d2e">Последняя ошибка отправки (' . esc_html(wp_date('d.m.Y H:i', (int) $err['t'])) . ($err['to'] !== '' ? ', кому: ' . esc_html($err['to']) : '') . '): ' . esc_html($err['m']) . '</p>';
    }
    $h .= '<p class="description">Если письма с кодами не приходят — создайте ящик на домене (например no-reply@' . esc_html(petgo_mail_domain()) . ') в панели хостинга и впишите его SMTP ниже. В DNS домена должны быть записи SPF и DKIM от хостинга, иначе письма попадают в «Спам».</p></td></tr>';
    $h .= '<tr><th>SMTP почты домена</th><td><p><input type="text" name="smtp[host]" value="' . esc_attr($s['host']) . '" placeholder="Сервер, например mail.' . esc_attr(petgo_mail_domain()) . '" class="regular-text"> <input type="number" name="smtp[port]" value="' . (int) $s['port'] . '" style="width:90px"> <select name="smtp[sec]"><option value="ssl"' . selected($s['sec'], 'ssl', false) . '>SSL (465)</option><option value="tls"' . selected($s['sec'], 'tls', false) . '>TLS (587)</option><option value=""' . selected($s['sec'], '', false) . '>без шифрования</option></select></p>';
    $h .= '<p><input type="text" name="smtp[user]" value="' . esc_attr($s['user']) . '" placeholder="Логин (адрес ящика)" class="regular-text" autocomplete="off"></p>';
    $h .= '<p><input type="password" name="smtp[pass]" value="" placeholder="' . ($s['pass'] !== '' ? 'Пароль сохранён — оставьте пустым' : 'Пароль ящика') . '" class="regular-text" autocomplete="new-password">' . ($s['pass'] !== '' ? ' <label><input type="checkbox" name="smtp[pass_clear]" value="1"> удалить пароль</label>' : '') . '</p>';
    $h .= '<p><input type="email" name="smtp[from]" value="' . esc_attr($s['from']) . '" placeholder="Адрес отправителя (пусто — no-reply@' . esc_attr(petgo_mail_domain()) . ')" class="regular-text"></p>';
    $h .= '<p class="description">Оставьте «Сервер» пустым, чтобы отправлять через почту хостинга.</p></td></tr>';
    return $h;
}

/* тестовое письмо */
add_action('admin_post_petgo_mail_test', function () {
    if (!current_user_can('manage_options')) {
        wp_die('403');
    }
    check_admin_referer('petgo_mail_test');
    $to = sanitize_email(wp_unslash(isset($_POST['to']) ? $_POST['to'] : ''));
    $ok = $to !== '' && petgo_mail_html($to, 'Проверка почты PetGo', 'Письма доходят', '<p>Это тестовое письмо с сайта ' . esc_html(petgo_mail_domain()) . '. Если вы его видите — коды для входа и письма кандидатам тоже дойдут.</p><p style="font-size:14px;color:#7a8f8b">Проверьте, что письмо пришло во «Входящие», а не в «Спам».</p>');
    wp_safe_redirect(add_query_arg('petgo_mt', $ok ? 'ok' : 'fail', admin_url('options-general.php?page=petgo-cabinet')));
    exit;
});

function petgo_mail_test_html() {
    $r = isset($_GET['petgo_mt']) ? sanitize_key(wp_unslash($_GET['petgo_mt'])) : '';
    $h = '<h2>Проверка почты</h2>';
    if ($r === 'ok') {
        $h .= '<div class="notice notice-success inline"><p>Письмо передано на отправку. Проверьте «Входящие» и «Спам». Если его нет через 5 минут — хостинг не доставляет почту: заполните SMTP выше.</p></div>';
    } elseif ($r === 'fail') {
        $e = get_option('petgo_mail_err');
        $h .= '<div class="notice notice-error inline"><p>Письмо не отправилось' . (is_array($e) && $e['m'] !== '' ? ': ' . esc_html($e['m']) : '') . '. Заполните SMTP почты домена выше.</p></div>';
    }
    $h .= '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="petgo_mail_test">' . wp_nonce_field('petgo_mail_test', '_wpnonce', true, false);
    $h .= '<input type="email" name="to" class="regular-text" required value="' . esc_attr(wp_get_current_user()->user_email) . '"> ' . get_submit_button('Отправить тестовое письмо', 'secondary', 'submit', false) . '</form>';
    return $h;
}

/* сотрудник без почты: просим привязать (на неё приходят приветствие и коды для восстановления пароля) */
add_action('petgo_app_top', function () {
    $u = wp_get_current_user();
    if (!$u->ID || petgo_role_of($u) === '' || is_email($u->user_email) || petgo_email_pending($u->ID) !== '') {
        return;
    }
    echo '<div class="pgc-card" style="display:flex;gap:12px;align-items:center;margin-bottom:14px"><div style="flex:1"><b>Привяжите почту</b><div class="mu" style="font-size:14px">Без неё не получится восстановить пароль. Придёт код для подтверждения.</div></div><button type="button" class="pgc-btn" data-open="pgc-m-prof">Привязать</button></div>';
});
