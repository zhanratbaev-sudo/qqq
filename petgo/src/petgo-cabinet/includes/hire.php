<?php
if (!defined('ABSPATH')) {
    exit;
}

/* ============================================================
   42.35 НАЙМ СОТРУДНИКОВ
   Ссылка из раздела «Найм» → страница /rabota/?k=…:
   почта → письмо с логином и паролем (с адреса нашего домена) → пароль на странице подтверждает почту
   → анкета → статус «Собеседование» → в приложении «Принять» (станет няней, появится на сайте) или «Отказать».
   Решение уходит кандидату письмом.
   ============================================================ */

define('PETGO_HIRE_SLUG', 'rabota');

add_action('init', 'petgo_hire_role', 4);
function petgo_hire_role() {
    if (!get_role('petgo_candidate')) {
        add_role('petgo_candidate', 'Кандидат PetGo', array('read' => true));
    }
}

function petgo_hire_is($u = null) {
    $u = $u ? $u : wp_get_current_user();
    return $u && $u->ID && in_array('petgo_candidate', (array) $u->roles, true);
}

/* статусы: form — заполняет анкету, interview — собеседование, hired — принят, rejected — отказ */
function petgo_hire_st($uid) {
    $s = (string) get_user_meta((int) $uid, 'petgo_hire_st', true);
    return in_array($s, array('form', 'interview', 'hired', 'rejected'), true) ? $s : 'form';
}

function petgo_hire_st_name($s) {
    $n = array('form' => 'Заполняет анкету', 'interview' => 'Собеседование', 'hired' => 'Принят(а)', 'rejected' => 'Отказ');
    return isset($n[$s]) ? $n[$s] : $s;
}

/* одна общая страница для всех кандидатов: /rabota/ (кнопка «Стать няней» на сайте и на входе в приложение) */
function petgo_hire_url($unused = true) {
    return get_option('permalink_structure') ? home_url(user_trailingslashit(PETGO_HIRE_SLUG)) : add_query_arg('petgo_hire', '1', home_url('/'));
}

/* ---------- вопросы анкеты ---------- */
function petgo_hire_fields() {
    return array(
        'name'    => array('t' => 'text', 'l' => 'Фамилия и имя', 'req' => 1, 'max' => 80),
        'phone'   => array('t' => 'tel', 'l' => 'Телефон', 'req' => 1, 'max' => 30, 'ph' => '+7 7__ ___ __ __'),
        'wa'      => array('t' => 'tel', 'l' => 'WhatsApp, если номер другой', 'max' => 30),
        'birth'   => array('t' => 'date', 'l' => 'Дата рождения', 'req' => 1),
        'area'    => array('t' => 'text', 'l' => 'Район, где живёте', 'req' => 1, 'max' => 120, 'ph' => 'Например: Бостандыкский, мкр. Орбита'),
        'exp'     => array('t' => 'sel', 'l' => 'Опыт с собаками', 'req' => 1, 'o' => array('Нет опыта', 'Свои собаки', 'До 1 года работы с чужими', '1–3 года', 'Больше 3 лет')),
        'own'     => array('t' => 'text', 'l' => 'Какие собаки были или есть у вас', 'max' => 160),
        'kg'      => array('t' => 'sel', 'l' => 'С какими собаками готовы гулять', 'req' => 1, 'o' => array('Маленькие (до 10 кг)', 'Средние (до 25 кг)', 'Крупные (до 40 кг)', 'Любые')),
        'days'    => array('t' => 'days', 'l' => 'В какие дни можете работать', 'req' => 1),
        'hours'   => array('t' => 'text', 'l' => 'В какое время', 'req' => 1, 'max' => 60, 'ph' => 'Например: 8:00–13:00 и вечером после 18:00'),
        'job'     => array('t' => 'text', 'l' => 'Учёба или другая работа сейчас', 'max' => 120),
        'record'  => array('t' => 'sel', 'l' => 'Справка о несудимости', 'req' => 1, 'o' => array('Есть', 'Могу получить', 'Нет')),
        'allergy' => array('t' => 'sel', 'l' => 'Аллергия на животных', 'req' => 1, 'o' => array('Нет', 'Есть')),
        'why'     => array('t' => 'area', 'l' => 'Почему хотите работать няней для собак', 'req' => 1, 'max' => 600),
        'bio'     => array('t' => 'area', 'l' => 'Пару слов о себе — увидят клиенты на сайте, если вас примут', 'req' => 1, 'max' => 400),
        'src'     => array('t' => 'sel', 'l' => 'Откуда узнали о вакансии', 'o' => array('Instagram', 'От знакомых', 'Сайт petgo.kz', 'Объявление', 'Другое')),
    );
}

function petgo_hire_days() {
    return array('Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб', 'Вс');
}

function petgo_hire_data($uid) {
    $d = get_user_meta((int) $uid, 'petgo_hire', true);
    return is_array($d) ? $d : array();
}

/* ============================================================
   ПИСЬМА — в нашем стиле, с адреса нашего домена
   ============================================================ */
function petgo_hire_domain() {
    return petgo_mail_domain();
}

function petgo_hire_from() {
    return petgo_mail_from();
}

function petgo_hire_mail($to, $subj, $title, $html, $btn = '', $url = '') {
    return petgo_mail_html($to, $subj, $title, $html, $btn, $url);
}

function petgo_hire_code_box($label, $value) {
    return petgo_mail_box($label, $value);
}

/* ============================================================
   СТРАНИЦА КАНДИДАТА /rabota/
   ============================================================ */
add_action('parse_request', 'petgo_hire_route', 0);
function petgo_hire_route($wp) {
    if (is_admin()) {
        return;
    }
    $req = trim((string) (isset($wp->request) ? $wp->request : ''), '/');
    if ($req !== PETGO_HIRE_SLUG && empty($_GET['petgo_hire'])) {
        return;
    }
    if (!defined('DONOTCACHEPAGE')) {
        define('DONOTCACHEPAGE', true);
    }
    nocache_headers();
    if (function_exists('petgo_guard_headers')) {
        petgo_guard_headers();
    }
    status_header(200);
    echo petgo_hire_page(); // phpcs:ignore
    exit;
}

/* кандидата не пускаем в консоль WordPress — только на свою страницу */
add_action('admin_init', 'petgo_hire_block_admin');
function petgo_hire_block_admin() {
    global $pagenow;
    if (petgo_hire_is() && !wp_doing_ajax() && $pagenow !== 'admin-post.php') {
        wp_safe_redirect(petgo_hire_url());
        exit;
    }
}

function petgo_hire_page() {
    $u   = wp_get_current_user();
    $in  = '';
    if ($u && $u->ID && petgo_role_of($u) !== '') {
        /* уже сотрудник (в том числе только что принятый) */
        $in = petgo_hire_card('Вы уже в команде PetGo', '<p>Ваш кабинет сотрудника — в приложении PetGo.</p>', '<a class="b" href="' . esc_url(petgo_page_url()) . '">Открыть приложение</a>');
    } elseif (petgo_hire_is($u)) {
        $st = petgo_hire_st($u->ID);
        $in = $st === 'form' ? petgo_hire_form($u) : petgo_hire_status($u, $st);
    } else {
        $in = petgo_hire_signup();
    }
    $title = 'Работа в PetGo — анкета няни';
    $h  = '<!DOCTYPE html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><meta name="robots" content="noindex,nofollow"><meta name="theme-color" content="#024C46">';
    $h .= '<title>' . esc_html($title) . '</title><style>' . petgo_hire_css() . '</style></head><body>';
    $h .= '<header class="top"><div class="w"><a class="lg" href="' . esc_url(home_url('/')) . '"><span class="ic"><svg viewBox="0 0 64 64" width="22" height="22" fill="#024C46"><path d="M32 36c-8 0-14 6-14 11 0 5 4 7 8 6 3-1 4-2 6-2s3 1 6 2c4 1 8-1 8-6 0-5-6-11-14-11z"/><ellipse cx="19" cy="30" rx="4.5" ry="6"/><ellipse cx="27" cy="22" rx="4.5" ry="6.5"/><ellipse cx="37" cy="22" rx="4.5" ry="6.5"/><ellipse cx="45" cy="30" rx="4.5" ry="6"/></svg></span>petgo</a><span class="tg">Работа в PetGo</span></div></header>';
    $h .= '<main class="w">' . $in . '</main>';
    $h .= '<script>window.PGH=' . wp_json_encode(array('aj' => admin_url('admin-ajax.php'), 'n' => wp_create_nonce('petgo_hire'))) . ';</script><script>' . petgo_hire_js() . '</script></body></html>';
    return $h;
}

function petgo_hire_card($title, $body, $foot) {
    return '<section class="card"><h1>' . esc_html($title) . '</h1>' . $body . ($foot !== '' ? '<div class="ft">' . $foot . '</div>' : '') . '</section>';
}

/* шаг 1–2: почта → код из письма и свой пароль (почта подтверждена) */
function petgo_hire_signup() {
    $b  = '<p>Мы ищем нянь для собак в Алматы: гибкий график, прогулки рядом с домом, оплата за каждый заказ.</p>';
    $b .= '<ol class="steps"><li>Укажите почту — пришлём код</li><li>Введите код и придумайте пароль</li><li>Заполните анкету — мы пригласим на собеседование</li></ol>';
    $b .= '<div class="stp" data-s="mail"><label class="f"><span>Ваша почта</span><input type="email" id="h-mail" autocomplete="email" inputmode="email" placeholder="name@mail.com"></label><button class="b wide" type="button" data-h="send">Получить код</button></div>';
    $b .= '<div class="stp" data-s="pass" hidden><p class="ok-t">Код отправлен на <b id="h-to"></b>. Проверьте «Входящие» и «Спам».</p><label class="f"><span>Код из письма</span><input type="text" id="h-code" autocomplete="one-time-code" inputmode="numeric" maxlength="6" placeholder="••••••" class="otp"></label><label class="f"><span>Придумайте пароль</span><input type="password" id="h-pass" autocomplete="new-password" minlength="8" placeholder="не короче 8 символов"></label><button class="b wide" type="button" data-h="check">Продолжить</button><button class="lnk" type="button" data-h="again">Отправить код ещё раз</button></div>';
    $b .= '<p class="err" role="alert" hidden></p>';
    return petgo_hire_card('Станьте няней PetGo', $b, '') . petgo_hire_login_box();
}

function petgo_hire_login_box() {
    return '<details class="card sm"><summary>Уже заполняли анкету? Войти</summary><label class="f"><span>Почта</span><input type="email" id="l-mail" autocomplete="email"></label><label class="f"><span>Пароль</span><input type="password" id="l-pass" autocomplete="current-password"></label><button class="b wide" type="button" data-h="login">Войти</button><p class="mu" style="font-size:14px;margin:10px 0 0">Забыли пароль? Укажите почту выше — придёт код, и можно будет задать новый.</p><p class="err" role="alert" hidden></p></details>';
}

/* шаг 3: анкета */
function petgo_hire_form($u) {
    $d = petgo_hire_data($u->ID);
    $b = '<p class="mu">Почта <b>' . esc_html($u->user_email) . '</b> подтверждена. Ответы увидит только команда PetGo.</p>';
    $b .= '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" enctype="multipart/form-data" class="hf"><input type="hidden" name="action" value="petgo_hire_save">' . wp_nonce_field('petgo_hire_save', '_wpnonce', true, false);
    foreach (petgo_hire_fields() as $k => $f) {
        $v   = isset($d[$k]) ? $d[$k] : '';
        $lab = '<span>' . esc_html($f['l']) . (empty($f['req']) ? ' <i>(необязательно)</i>' : '') . '</span>';
        $req = empty($f['req']) ? '' : ' required';
        if ($f['t'] === 'sel') {
            $o = '<option value="">Выберите</option>';
            foreach ($f['o'] as $x) {
                $o .= '<option' . selected($v, $x, false) . '>' . esc_html($x) . '</option>';
            }
            $b .= '<label class="f">' . $lab . '<select name="h_' . $k . '"' . $req . '>' . $o . '</select></label>';
        } elseif ($f['t'] === 'area') {
            $b .= '<label class="f">' . $lab . '<textarea name="h_' . $k . '" rows="3" maxlength="' . (int) $f['max'] . '"' . $req . '>' . esc_textarea((string) $v) . '</textarea></label>';
        } elseif ($f['t'] === 'days') {
            $b .= '<div class="f">' . $lab . '<div class="days">';
            $sel = is_array($v) ? $v : array();
            foreach (petgo_hire_days() as $dn) {
                $b .= '<label><input type="checkbox" name="h_days[]" value="' . esc_attr($dn) . '"' . checked(in_array($dn, $sel, true), true, false) . '><span>' . esc_html($dn) . '</span></label>';
            }
            $b .= '</div></div>';
        } else {
            $b .= '<label class="f">' . $lab . '<input type="' . esc_attr($f['t']) . '" name="h_' . $k . '" value="' . esc_attr((string) $v) . '"' . (isset($f['max']) ? ' maxlength="' . (int) $f['max'] . '"' : '') . (isset($f['ph']) ? ' placeholder="' . esc_attr($f['ph']) . '"' : '') . $req . '></label>';
        }
    }
    $b .= '<label class="f"><span>Ваше фото <i>(лицо хорошо видно — его увидят клиенты)</i></span><input type="file" name="h_photo" accept="image/*"></label>';
    $b .= '<label class="chk"><input type="checkbox" name="h_ok" value="1" required><span>Согласен(на) на обработку персональных данных для рассмотрения анкеты</span></label>';
    $b .= '<button class="b wide" type="submit">Отправить анкету</button></form>';
    $msg = isset($_GET['e']) ? '<p class="err">Заполните все обязательные поля и отметьте согласие.</p>' : '';
    return petgo_hire_card('Анкета няни', $msg . $b, '');
}

/* шаг 4: статус */
function petgo_hire_status($u, $st) {
    $d = petgo_hire_data($u->ID);
    $n = isset($d['name']) ? $d['name'] : $u->display_name;
    if ($st === 'interview') {
        $b = '<div class="st st-i"><b>Собеседование</b><span>Анкета получена ' . esc_html(wp_date('d.m.Y', (int) get_user_meta($u->ID, 'petgo_hire_at', true), function_exists('petgo_tz') ? petgo_tz() : null)) . '</span></div><p>' . esc_html($n) . ', спасибо! Мы свяжемся с вами по телефону или в WhatsApp и договоримся о собеседовании. Решение придёт на почту <b>' . esc_html($u->user_email) . '</b>.</p>';
    } elseif ($st === 'hired') {
        $b = '<div class="st st-h"><b>Вы приняты</b></div><p>Добро пожаловать в команду PetGo!</p>';
        return petgo_hire_card('Статус анкеты', $b, '<a class="b" href="' . esc_url(petgo_page_url()) . '">Открыть приложение</a>');
    } else {
        $b = '<div class="st st-r"><b>Сейчас не можем предложить работу</b></div><p>Спасибо за интерес к PetGo. Мы сохранили анкету и напишем, если появится подходящее место.</p>';
    }
    return petgo_hire_card('Статус анкеты', $b, '<a class="lnk" href="' . esc_url(wp_logout_url(petgo_hire_url())) . '">Выйти</a>');
}

/* ---------- AJAX: письмо с паролем, проверка пароля, вход ---------- */
add_action('wp_ajax_nopriv_petgo_hire_mail', 'petgo_hire_ajax_mail');
add_action('wp_ajax_petgo_hire_mail', 'petgo_hire_ajax_mail');
function petgo_hire_ajax_mail() {
    check_ajax_referer('petgo_hire', 'n');
    $email = strtolower(sanitize_email(wp_unslash(isset($_POST['email']) ? $_POST['email'] : '')));
    if ($email === '' || !is_email($email)) {
        wp_send_json(array('ok' => false, 'm' => 'Проверьте почту — в адресе ошибка.'));
    }
    $ik = 'petgo_hmi_' . md5(function_exists('petgo_ip') ? petgo_ip() : '');
    $ek = 'petgo_hme_' . md5($email);
    if ((int) get_transient($ik) >= 8 || get_transient($ek)) {
        wp_send_json(array('ok' => false, 'm' => 'Код уже отправлен. Подождите минуту и попробуйте снова.'));
    }
    $o = get_user_by('email', $email);
    if ($o && !petgo_hire_is($o)) {
        wp_send_json(array('ok' => false, 'm' => 'Эта почта уже есть в PetGo. Если вы сотрудник — войдите в приложение.'));
    }
    set_transient($ik, (int) get_transient($ik) + 1, HOUR_IN_SECONDS);
    set_transient($ek, 1, MINUTE_IN_SECONDS);
    $code = (string) wp_rand(100000, 999999);
    set_transient('petgo_hp_' . md5($email), array('h' => wp_hash_password($code), 'n' => 0), 30 * MINUTE_IN_SECONDS);
    if (!petgo_mail_code($email, $code, 'register')) {
        delete_transient($ek);
        wp_send_json(array('ok' => false, 'm' => 'Не удалось отправить письмо. Попробуйте позже или напишите нам в WhatsApp.'));
    }
    wp_send_json(array('ok' => true));
}

add_action('wp_ajax_nopriv_petgo_hire_check', 'petgo_hire_ajax_check');
add_action('wp_ajax_petgo_hire_check', 'petgo_hire_ajax_check');
function petgo_hire_ajax_check() {
    check_ajax_referer('petgo_hire', 'n');
    $email = strtolower(sanitize_email(wp_unslash(isset($_POST['email']) ? $_POST['email'] : '')));
    $code  = preg_replace('/\D/', '', (string) wp_unslash(isset($_POST['code']) ? $_POST['code'] : ''));
    $pass  = (string) wp_unslash(isset($_POST['pass']) ? $_POST['pass'] : '');
    if (mb_strlen($pass) < 8) {
        wp_send_json(array('ok' => false, 'm' => 'Пароль — не короче 8 символов.'));
    }
    $tk    = 'petgo_hp_' . md5($email);
    $t     = get_transient($tk);
    if (!is_array($t) || (int) $t['n'] >= 6 || strlen($code) !== 6 || !wp_check_password($code, $t['h'])) {
        if (is_array($t)) {
            $t['n'] = (int) $t['n'] + 1;
            set_transient($tk, $t, 2 * HOUR_IN_SECONDS);
        }
        wp_send_json(array('ok' => false, 'm' => is_array($t) ? 'Код не подходит. Проверьте письмо.' : 'Код устарел. Отправьте код ещё раз.'));
    }
    delete_transient($tk);
    $u = get_user_by('email', $email);
    if ($u && !petgo_hire_is($u)) {
        wp_send_json(array('ok' => false, 'm' => 'Эта почта уже используется в PetGo.'));
    }
    if ($u) {
        wp_set_password($pass, $u->ID);
        $uid = $u->ID;
    } else {
        $base  = sanitize_user(strstr($email, '@', true), true);
        $base  = $base !== '' ? 'k_' . $base : 'k_' . wp_rand(1000, 9999);
        $login = $base;
        $i     = 1;
        while (username_exists($login)) {
            $login = $base . (++$i);
        }
        $uid = wp_insert_user(array('user_login' => $login, 'user_pass' => $pass, 'user_email' => $email, 'display_name' => $email, 'role' => 'petgo_candidate'));
        if (is_wp_error($uid)) {
            wp_send_json(array('ok' => false, 'm' => 'Не получилось создать анкету. Попробуйте ещё раз.'));
        }
        update_user_meta($uid, 'petgo_hire_st', 'form');
        update_user_meta($uid, 'petgo_hire_new', time());
        /* приветствие: почта подтверждена и привязана к анкете */
        petgo_mail_html($email, 'Добро пожаловать в PetGo', 'Добро пожаловать!', '<p>Почта подтверждена — теперь она привязана к вашей анкете в PetGo.</p>' . petgo_mail_box('Логин', $email) . '<p>Пароль — тот, что вы придумали. Заполните анкету, и мы пригласим вас на собеседование. Решение придёт на эту почту.</p>', 'Заполнить анкету', petgo_hire_url());
    }
    update_user_meta($uid, 'petgo_hire_mail_ok', time());
    update_user_meta($uid, 'petgo_email_ok', time());
    wp_clear_auth_cookie();
    wp_set_current_user($uid);
    wp_set_auth_cookie($uid, true, is_ssl());
    wp_send_json(array('ok' => true));
}

add_action('wp_ajax_nopriv_petgo_hire_login', 'petgo_hire_ajax_login');
function petgo_hire_ajax_login() {
    check_ajax_referer('petgo_hire', 'n');
    $ik = 'petgo_hli_' . md5(function_exists('petgo_ip') ? petgo_ip() : '');
    if ((int) get_transient($ik) >= 8) {
        wp_send_json(array('ok' => false, 'm' => 'Слишком много попыток. Подождите 15 минут.'));
    }
    $email = strtolower(sanitize_email(wp_unslash(isset($_POST['email']) ? $_POST['email'] : '')));
    $u     = $email !== '' ? get_user_by('email', $email) : false;
    $pass  = (string) wp_unslash(isset($_POST['pass']) ? $_POST['pass'] : '');
    if (!$u || !(petgo_hire_is($u) || petgo_role_of($u) !== '') || !wp_check_password($pass, $u->user_pass, $u->ID)) {
        set_transient($ik, (int) get_transient($ik) + 1, 15 * MINUTE_IN_SECONDS);
        wp_send_json(array('ok' => false, 'm' => 'Почта или пароль не подходят.'));
    }
    wp_clear_auth_cookie();
    wp_set_current_user($u->ID);
    wp_set_auth_cookie($u->ID, true, is_ssl());
    wp_send_json(array('ok' => true));
}

/* ---------- анкета отправлена ---------- */
add_action('admin_post_petgo_hire_save', 'petgo_hire_save');
function petgo_hire_save() {
    check_admin_referer('petgo_hire_save');
    $u = wp_get_current_user();
    if (!petgo_hire_is($u) || petgo_hire_st($u->ID) !== 'form') {
        wp_safe_redirect(petgo_hire_url());
        exit;
    }
    $d   = array();
    $bad = empty($_POST['h_ok']);
    foreach (petgo_hire_fields() as $k => $f) {
        if ($f['t'] === 'days') {
            $raw = isset($_POST['h_days']) ? (array) wp_unslash($_POST['h_days']) : array();
            $v   = array_values(array_intersect(petgo_hire_days(), array_map('sanitize_text_field', $raw)));
        } else {
            $raw = (string) petgo_p('h_' . $k);
            $v   = $f['t'] === 'area' ? sanitize_textarea_field($raw) : sanitize_text_field($raw);
            if (isset($f['max'])) {
                $v = mb_substr($v, 0, (int) $f['max']);
            }
            if ($f['t'] === 'sel' && $v !== '' && !in_array($v, $f['o'], true)) {
                $v = '';
            }
            if ($f['t'] === 'date' && $v !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) {
                $v = '';
            }
        }
        if (!empty($f['req']) && (is_array($v) ? !$v : trim($v) === '')) {
            $bad = true;
        }
        $d[$k] = $v;
    }
    update_user_meta($u->ID, 'petgo_hire', $d);
    if ($bad) {
        wp_safe_redirect(add_query_arg('e', 1, petgo_hire_url()));
        exit;
    }
    if (isset($_FILES['h_photo']) && function_exists('petgo_save_image')) {
        $r = petgo_save_image($_FILES['h_photo'], 900, 82);
        if (is_array($r)) {
            update_user_meta($u->ID, 'petgo_hire_photo', $r);
        }
    }
    wp_update_user(array('ID' => $u->ID, 'display_name' => $d['name'], 'first_name' => $d['name']));
    update_user_meta($u->ID, 'petgo_hire_st', 'interview');
    update_user_meta($u->ID, 'petgo_hire_at', time());
    $html = '<p>' . esc_html($d['name']) . ', спасибо! Мы получили вашу анкету.</p><div style="margin:6px 0 12px;background:#FFF6E0;border-radius:16px;padding:14px 18px"><div style="font-size:13px;color:#7a6320">Статус</div><div style="font-size:20px;font-weight:800;color:#6b5210">Собеседование</div></div><p>Мы свяжемся с вами по телефону или в WhatsApp и договоримся о встрече. Решение придёт на эту почту.</p>';
    petgo_hire_mail($u->user_email, 'Анкета получена — PetGo', 'Анкета на рассмотрении', $html, 'Статус анкеты', petgo_hire_url());
    if (function_exists('petgo_event')) {
        petgo_event('hire_form', array('uid' => $u->ID, 'name' => $d['name']));
    }
    wp_safe_redirect(petgo_hire_url());
    exit;
}

/* ============================================================
   В ПРИЛОЖЕНИИ: раздел «Найм» (владелец и админы)
   ============================================================ */
function petgo_hire_count($st = 'interview') {
    $q = get_users(array('role' => 'petgo_candidate', 'meta_key' => 'petgo_hire_st', 'meta_value' => $st, 'fields' => 'ID', 'number' => 500));
    return count((array) $q);
}

add_filter('petgo_nav_items', function ($items, $adm) {
    if ($adm && petgo_can('admin')) {
        $items['hire'] = array('Найм', petgo_page_url(array('pg' => 'hire')), 'idcard', 'd');
    }
    return $items;
}, 10, 2);

add_filter('petgo_nav_badge', function ($n, $k) {
    return $k === 'hire' && petgo_can('admin') ? petgo_hire_count('interview') : $n;
}, 10, 2);

add_filter('petgo_app_title', function ($t, $pg) {
    return $pg === 'hire' ? 'Найм' : $t;
}, 10, 2);

add_filter('petgo_app_page', function ($done, $pg) {
    if ($pg !== 'hire' || !petgo_can('admin')) {
        return $done;
    }
    petgo_hire_admin();
    return true;
}, 10, 2);

function petgo_hire_admin() {
    $f = isset($_GET['hs']) ? sanitize_key(wp_unslash($_GET['hs'])) : 'interview';
    if (!in_array($f, array('interview', 'form', 'hired', 'rejected'), true)) {
        $f = 'interview';
    }
    petgo_flash_show();
    echo '<style>'
        . '.pgh-note{margin:0 0 14px;color:var(--mu);font-size:14px;line-height:1.45}'
        . '.pgh-qa{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:8px;margin:4px 0 14px}'
        . '.pgh-qa div{background:var(--so);border-radius:14px;padding:10px 12px}.pgh-qa small{display:block;font-size:12px;color:var(--mu);margin-bottom:2px}.pgh-qa b{font-weight:600;font-size:15px;white-space:pre-wrap;overflow-wrap:anywhere}.pgh-qa .w{grid-column:1/-1}'
        . '.pgh-ct{display:flex;gap:8px;flex-wrap:wrap;margin:0 0 14px}.pgh-ct a{display:inline-flex;align-items:center;gap:6px;height:38px;padding:0 14px;border-radius:19px;background:var(--so);color:var(--tx);font-weight:600;font-size:14px;text-decoration:none}'
        . '.pgh-ph{width:96px;height:96px;border-radius:20px;object-fit:cover;display:block;margin:0 0 12px}'
        . '.pgh-acts{display:grid;grid-template-columns:1fr 1fr;gap:10px}.pgh-acts form{margin:0;display:block}.pgh-acts .pgc-btn{width:100%;height:48px;justify-content:center;font-size:16px}'
        . '.pgh-acts .no{background:var(--so);color:var(--tx)}.pgh-acts.one{grid-template-columns:1fr}'
        . '.pgh-del{margin:12px 0 0;text-align:center}.pgh-del form{display:inline}.pgh-del button{background:none;border:0;color:#d33;font:inherit;font-size:14px;cursor:pointer;padding:6px}'
        . '</style>';
    echo '<p class="pgh-note">Кандидаты регистрируются сами: на сайте «Профиль» → «Стать няней». Почта подтверждается кодом, анкета сразу появляется здесь.</p>';
    echo '<div class="pgc-chips" style="margin-bottom:14px">';
    foreach (array('interview' => 'Собеседование', 'form' => 'Заполняют', 'hired' => 'Приняты', 'rejected' => 'Отказ') as $k => $l) {
        echo '<a class="pgc-chip' . ($f === $k ? ' on' : '') . '" href="' . esc_url(petgo_page_url(array('pg' => 'hire', 'hs' => $k))) . '">' . esc_html($l) . ' <i>' . (int) petgo_hire_count($k) . '</i></a>';
    }
    echo '</div>';
    $list = get_users(array('role__in' => array('petgo_candidate', 'petgo_nanny'), 'meta_key' => 'petgo_hire_st', 'meta_value' => $f, 'number' => 200, 'orderby' => 'registered', 'order' => 'DESC'));
    if (!$list) {
        echo '<p class="mu">Пока никого.</p>';
        return;
    }
    $fields = petgo_hire_fields();
    foreach ($list as $u) {
        $d  = petgo_hire_data($u->ID);
        $ph = get_user_meta($u->ID, 'petgo_hire_photo', true);
        $av = is_array($ph) && !empty($ph['url']) ? $ph['url'] : '';
        $nm = isset($d['name']) && $d['name'] !== '' ? $d['name'] : $u->user_email;
        $at = (int) get_user_meta($u->ID, 'petgo_hire_at', true);
        $sub = array();
        if (!empty($d['birth']) && ($ts = strtotime($d['birth']))) {
            $sub[] = (int) floor((time() - $ts) / (365.25 * DAY_IN_SECONDS)) . ' лет';
        }
        if (!empty($d['area'])) {
            $sub[] = $d['area'];
        }
        if ($at) {
            $sub[] = wp_date('d.m', $at, petgo_tz());
        }
        echo '<details class="pgc-ord pgc-scr"><summary>' . petgo_av($av, $nm, 'md') . '<div class="pgc-sm"><div class="pgc-l1"><b>' . esc_html($nm) . '</b></div><div class="pgc-l2">' . esc_html(implode(' · ', $sub)) . '</div></div></summary><div class="pgc-body">';
        if ($av !== '') {
            echo '<a href="' . esc_url($av) . '" target="_blank" rel="noopener" data-ext><img class="pgh-ph" src="' . esc_url($av) . '" alt=""></a>';
        }
        $ct = '';
        if (!empty($d['phone'])) {
            $dg  = preg_replace('/\D/', '', $d['phone']);
            $ct .= '<a href="tel:+' . esc_attr($dg) . '">' . petgo_icon('phone') . esc_html($d['phone']) . '</a>';
            $wa  = !empty($d['wa']) ? preg_replace('/\D/', '', $d['wa']) : $dg;
            $ct .= '<a data-ext target="_blank" rel="noopener" href="https://wa.me/' . esc_attr($wa) . '">' . petgo_icon('chat') . 'WhatsApp</a>';
        }
        $ct .= '<a href="mailto:' . esc_attr($u->user_email) . '">' . esc_html($u->user_email) . '</a>';
        echo '<div class="pgh-ct">' . $ct . '</div><div class="pgh-qa">'; // phpcs:ignore
        foreach ($fields as $k => $fl) {
            if (in_array($k, array('name', 'phone', 'wa'), true) || !isset($d[$k]) || $d[$k] === '' || $d[$k] === array()) {
                continue;
            }
            $v = is_array($d[$k]) ? implode(', ', $d[$k]) : (string) $d[$k];
            if ($k === 'birth' && ($ts = strtotime($v))) {
                $v = wp_date('d.m.Y', $ts);
            }
            echo '<div' . ($fl['t'] === 'area' ? ' class="w"' : '') . '><small>' . esc_html($fl['l']) . '</small><b>' . esc_html($v) . '</b></div>';
        }
        echo '</div>';
        $st = petgo_hire_st($u->ID);
        if (petgo_hire_is($u) && in_array($st, array('interview', 'rejected'), true)) {
            $hid = '<input type="hidden" name="uid" value="' . (int) $u->ID . '">';
            echo '<div class="pgh-acts' . ($st === 'rejected' ? ' one' : '') . '">';
            echo petgo_form_open('hire_decide') . $hid . '<input type="hidden" name="dec" value="hire"><button class="pgc-btn" type="submit" onclick="return confirm(\'Принять на работу? Человек станет няней и появится на сайте, на почту уйдёт письмо.\')">Принять</button></form>';
            if ($st === 'interview') {
                echo petgo_form_open('hire_decide') . $hid . '<input type="hidden" name="dec" value="reject"><button class="pgc-btn no" type="submit" onclick="return confirm(\'Отказать? Кандидату уйдёт вежливое письмо.\')">Отказать</button></form>';
            }
            echo '</div>';
        }
        if (petgo_hire_is($u)) {
            echo '<div class="pgh-del">' . petgo_form_open('hire_del') . '<input type="hidden" name="uid" value="' . (int) $u->ID . '"><button type="submit" onclick="return confirm(\'Удалить анкету насовсем?\')">Удалить анкету</button></form></div>';
        }
        echo '</div></details>';
    }
}

add_action('admin_post_petgo_hire_del', function () {
    petgo_guard('admin');
    $u = get_user_by('id', (int) petgo_p('uid'));
    if ($u && petgo_hire_is($u)) {
        require_once ABSPATH . 'wp-admin/includes/user.php';
        $ph = get_user_meta($u->ID, 'petgo_hire_photo', true);
        if (is_array($ph) && !empty($ph['file']) && function_exists('petgo_rm')) {
            petgo_rm($ph['file']);
        }
        wp_delete_user($u->ID);
        petgo_flash('Анкета удалена.');
    }
    petgo_back('hire');
});

add_action('admin_post_petgo_hire_decide', 'petgo_hire_decide');
function petgo_hire_decide() {
    petgo_guard('admin');
    $u   = get_user_by('id', (int) petgo_p('uid'));
    $dec = (string) petgo_p('dec');
    if (!$u || !petgo_hire_is($u)) {
        petgo_back('hire');
    }
    $d  = petgo_hire_data($u->ID);
    $nm = isset($d['name']) && $d['name'] !== '' ? $d['name'] : $u->display_name;
    if ($dec === 'hire') {
        /* кандидат → няня: данные анкеты переходят в профиль сотрудника, на сайте он появится сам */
        $u->set_role('petgo_nanny');
        wp_update_user(array('ID' => $u->ID, 'display_name' => $nm, 'first_name' => $nm));
        if (!empty($d['phone'])) {
            update_user_meta($u->ID, 'petgo_phone', $d['phone']);
        }
        if (!empty($d['bio'])) {
            update_user_meta($u->ID, 'petgo_bio', mb_substr($d['bio'], 0, 400));
        }
        if (!empty($d['area'])) {
            update_user_meta($u->ID, 'petgo_nn_addr', mb_substr($d['area'], 0, 160));
        }
        $kg = array('Маленькие (до 10 кг)' => 10, 'Средние (до 25 кг)' => 25, 'Крупные (до 40 кг)' => 40, 'Любые' => 0);
        if (isset($d['kg']) && isset($kg[$d['kg']])) {
            update_user_meta($u->ID, 'petgo_nn_kg', $kg[$d['kg']]);
        }
        $ph = get_user_meta($u->ID, 'petgo_hire_photo', true);
        if (is_array($ph) && !empty($ph['url']) && !is_array(get_user_meta($u->ID, 'petgo_avatar', true))) {
            update_user_meta($u->ID, 'petgo_avatar', $ph);
        }
        update_user_meta($u->ID, 'petgo_hire_st', 'hired');
        update_user_meta($u->ID, 'petgo_hire_dec', array('t' => time(), 'by' => get_current_user_id()));
        $html  = '<p>' . esc_html($nm) . ', поздравляем! Вы приняты в команду PetGo.</p>';
        $html .= '<div style="margin:6px 0 12px;background:#EEF8F2;border-radius:16px;padding:14px 18px"><div style="font-size:13px;color:#3c6660">Статус</div><div style="font-size:20px;font-weight:800;color:#024C46">Принят(а) на работу</div></div>';
        $html .= petgo_hire_code_box('Логин для входа', $u->user_email);
        $html .= '<p>Пароль — тот же, что пришёл в первом письме. Если забыли, в приложении выберите «Войти по коду на почту».</p><p>В приложении заполните график и район — после этого вам начнут приходить заказы рядом с домом.</p>';
        petgo_hire_mail($u->user_email, 'Вы приняты в PetGo', 'Добро пожаловать в PetGo!', $html, 'Открыть приложение', petgo_page_url());
        petgo_flash($nm . ' — принят(а). Письмо отправлено, анкета на сайте появится автоматически.');
        petgo_back('staff');
    }
    if ($dec === 'reject') {
        update_user_meta($u->ID, 'petgo_hire_st', 'rejected');
        update_user_meta($u->ID, 'petgo_hire_dec', array('t' => time(), 'by' => get_current_user_id()));
        $html  = '<p>' . esc_html($nm) . ', спасибо за интерес к PetGo и за время на собеседование.</p>';
        $html .= '<p>Сейчас мы не можем предложить вам работу. Мы сохранили анкету и обязательно напишем, если появится подходящее место.</p><p>Желаем удачи!</p>';
        petgo_hire_mail($u->user_email, 'Ответ по вашей анкете — PetGo', 'Ответ по анкете', $html);
        petgo_flash('Отказ отправлен на почту.');
    }
    petgo_back('hire', array('hs' => 'interview'));
}

/* ============================================================
   СТИЛИ И СКРИПТ СТРАНИЦЫ КАНДИДАТА
   ============================================================ */
function petgo_hire_css() {
    return '*{box-sizing:border-box}body{margin:0;background:#F4F6F3;color:#10302c;font:16px/1.5 Inter,-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Arial,sans-serif;-webkit-font-smoothing:antialiased}'
        . '.w{max-width:560px;margin:0 auto;padding:0 18px}.top{background:#024C46;color:#FBF9E8;padding:14px 0 16px}.top .w{display:flex;align-items:center;justify-content:space-between}'
        . '.lg{display:flex;align-items:center;gap:10px;color:#FBF9E8;text-decoration:none;font-weight:800;font-size:24px;letter-spacing:-.4px}.lg .ic{width:36px;height:36px;border-radius:50%;background:#FBF9E8;display:flex;align-items:center;justify-content:center}.tg{font-size:14px;opacity:.85}'
        . 'main{padding:22px 18px 60px}.card{background:#fff;border-radius:28px;padding:26px 22px;margin:0 0 16px;box-shadow:0 18px 40px rgba(2,76,70,.07)}.card.sm{padding:18px 22px}.card.sm summary{cursor:pointer;font-weight:700;color:#024C46}'
        . 'h1{font-size:28px;line-height:1.15;letter-spacing:-.6px;margin:0 0 12px;color:#06352f}p{margin:0 0 12px}.mu{color:#5b7470}'
        . '.steps{margin:0 0 18px;padding:0;list-style:none;counter-reset:s}.steps li{counter-increment:s;position:relative;padding:8px 0 8px 42px;color:#2c4a46}.steps li:before{content:counter(s);position:absolute;left:0;top:6px;width:30px;height:30px;border-radius:50%;background:#EEF8F2;color:#024C46;font-weight:800;display:flex;align-items:center;justify-content:center}'
        . '.f{display:block;margin:0 0 14px}.f>span{display:block;font-size:14px;font-weight:600;color:#3c6660;margin:0 0 6px}.f i{font-style:normal;font-weight:400;color:#8aa09c}'
        . 'input[type=text],input[type=email],input[type=tel],input[type=date],input[type=password],select,textarea{width:100%;font:inherit;color:inherit;background:#F4F6F3;border:1.5px solid transparent;border-radius:16px;padding:13px 15px;outline:none;-webkit-appearance:none;appearance:none}'
        . 'input:focus,select:focus,textarea:focus{border-color:#3DCB8F;background:#fff}select{background-image:linear-gradient(45deg,transparent 50%,#024C46 50%),linear-gradient(135deg,#024C46 50%,transparent 50%);background-position:calc(100% - 20px) 50%,calc(100% - 15px) 50%;background-size:5px 5px;background-repeat:no-repeat}'
        . 'input[type=file]{width:100%;font-size:14px}.days{display:flex;flex-wrap:wrap;gap:8px}.days label{position:relative}.days input{position:absolute;opacity:0}.days span{display:block;padding:9px 14px;border-radius:999px;background:#F4F6F3;font-weight:600;cursor:pointer}.days input:checked+span{background:#024C46;color:#FBF9E8}'
        . '.chk{display:flex;gap:10px;align-items:flex-start;margin:6px 0 16px;font-size:14px;color:#3c6660}.chk input{margin-top:3px;width:18px;height:18px;accent-color:#024C46}'
        . '.b{display:inline-flex;align-items:center;justify-content:center;border:0;background:#024C46;color:#FBF9E8;font-family:inherit;font-weight:700;font-size:16px;line-height:1;padding:16px 24px;border-radius:999px;text-decoration:none;cursor:pointer}.b.wide{width:100%}.b[disabled]{opacity:.6}'
        . '.lnk{display:block;margin:12px auto 0;background:none;border:0;color:#024C46;font-family:inherit;font-weight:600;font-size:15px;text-decoration:underline;cursor:pointer}.ft{margin-top:16px}'
        . '.otp{font-size:24px!important;letter-spacing:8px;font-weight:800;text-align:center}.err{color:#b3261e;background:#fdecea;border-radius:14px;padding:10px 14px;font-size:14px}.ok-t{background:#EEF8F2;border-radius:14px;padding:12px 14px;font-size:15px}'
        . '.st{border-radius:20px;padding:16px 18px;margin:0 0 14px}.st b{display:block;font-size:20px}.st span{font-size:14px;opacity:.8}.st-i{background:#FFF6E0;color:#6b5210}.st-h{background:#EEF8F2;color:#024C46}.st-r{background:#F1F1EF;color:#4a4a48}';
}

function petgo_hire_js() {
    return '(function(){var P=window.PGH,q=function(s){return document.querySelector(s)};'
        . 'function err(box,m){var e=box.querySelector(".err")||document.querySelector(".err");if(!e)return;e.textContent=m||"";e.hidden=!m;}'
        . 'function post(a,d){var f=new FormData();f.append("action",a);f.append("n",P.n);for(var k in d)f.append(k,d[k]);return fetch(P.aj,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).catch(function(){return{ok:false,m:"Нет связи. Попробуйте ещё раз."}})}'
        . 'document.addEventListener("click",function(e){var b=e.target.closest("[data-h]");if(!b)return;var h=b.getAttribute("data-h"),card=b.closest(".card");'
        . 'if(h==="send"||h==="again"){var m=(q("#h-mail").value||"").trim();if(!/^\S+@\S+\.\S+$/.test(m)){err(card,"Укажите почту, например name@mail.com");return}b.disabled=true;post("petgo_hire_mail",{email:m}).then(function(r){b.disabled=false;if(!r.ok){err(card,r.m);return}err(card,"");q("#h-to").textContent=m;card.querySelector("[data-s=mail]").hidden=true;card.querySelector("[data-s=pass]").hidden=false;q("#h-code").focus();});}'
        . 'if(h==="check"){var c=(q("#h-code").value||"").replace(/\D/g,""),p=q("#h-pass").value||"";if(c.length!==6){err(card,"Введите 6 цифр из письма");return}if(p.length<8){err(card,"Пароль — не короче 8 символов");return}b.disabled=true;post("petgo_hire_check",{email:q("#h-mail").value.trim(),code:c,pass:p}).then(function(r){b.disabled=false;if(!r.ok){err(card,r.m);return}location.href=location.pathname;});}'
        . 'if(h==="login"){b.disabled=true;post("petgo_hire_login",{email:q("#l-mail").value.trim(),pass:q("#l-pass").value}).then(function(r){b.disabled=false;if(!r.ok){err(card,r.m);return}location.href=location.pathname;});}'
        . '});})();';
}
