<?php
if (!defined('ABSPATH')) {
    exit;
}

/* ============================================================
   42.31 ВХОД: один экран для клиентов и сотрудников
   - логин (или телефон, или почта) и пароль — как раньше; сотрудник после входа попадает в приложение;
   - «Войти по коду из почты»: код на почту → вход без пароля;
   - «Войти через Google»: кнопка появляется, когда в «Настройках сайта» указан Client ID (он не секретный);
   - требования к паролю видны сразу и отмечаются зелёной галочкой.
   ============================================================ */

/* правила пароля — одни и те же на сервере и на экране */
function petgo_cl_pw_rules() {
    return array(
        'len' => '8 символов',
        'abc' => 'Буква',
        'num' => 'Цифра',
    );
}

function petgo_cl_pw_check($p) {
    $p = (string) $p;
    if (strlen($p) < 8) {
        return 'len';
    }
    if (!preg_match('/\p{L}/u', $p)) {
        return 'abc';
    }
    if (!preg_match('/\d/', $p)) {
        return 'num';
    }
    return '';
}

/* понятная ошибка: что не так с паролем и как исправить */
function petgo_cl_pw_msg($bad) {
    $L = 'petgo_site_l';
    $m = array(
        'len' => 'Пароль короткий: нужно не меньше 8 символов.',
        'abc' => 'Добавьте в пароль хотя бы одну букву.',
        'num' => 'Добавьте в пароль хотя бы одну цифру.',
    );
    return $L(isset($m[$bad]) ? $m[$bad] : 'Проверьте пароль.');
}

function petgo_cl_pw_rules_html() {
    $L = 'petgo_site_l';
    /* 42.33: линия из трёх частей; выполненное правило загорается зелёным, после «Создать кабинет» невыполненное — красным */
    $h = '<ul class="pgk-pwm" data-pwr aria-live="polite">';
    foreach (petgo_cl_pw_rules() as $k => $t) {
        $h .= '<li data-r="' . esc_attr($k) . '"><span>' . esc_html($L($t)) . '</span><i aria-hidden="true"></i></li>';
    }
    return $h . '</ul>';
}

function petgo_cl_g_client() {
    $c = function_exists('petgo_site_cfg') ? petgo_site_cfg() : array();
    return isset($c['g_client']) ? (string) $c['g_client'] : '';
}

/* ---------- вход по коду из почты ---------- */
add_action('wp_ajax_nopriv_petgo_cl_ecode', 'petgo_cl_ecode');
add_action('wp_ajax_petgo_cl_ecode', 'petgo_cl_ecode');
function petgo_cl_ecode() {
    nocache_headers();
    petgo_cl_lang_from_post();
    $L = 'petgo_site_l';
    if (!petgo_guard_same_origin() || !empty($_POST['pgr_web'])) {
        petgo_cl_json(false, array('msg' => $L('Страница устарела. Обновите её и попробуйте ещё раз.')));
    }
    $email = strtolower(sanitize_email((string) petgo_p('email')));
    if ($email === '' || !is_email($email)) {
        petgo_cl_json(false, array('msg' => $L('Почта указана с ошибкой. Пример: name@mail.kz'), 'field' => 'email'));
    }
    $u    = get_user_by('email', $email);
    $code = preg_replace('/\D/', '', (string) petgo_p('code'));
    if ($code === '') {
        if (!petgo_cl_ip_limit('ec', 6, HOUR_IN_SECONDS)) {
            petgo_cl_json(false, array('msg' => $L('Слишком много попыток. Подождите час или войдите по паролю.')));
        }
        if ($u && !get_transient('petgo_clec_' . $u->ID) && function_exists('petgo_mail_code')) {
            $c = (string) wp_rand(100000, 999999);
            update_user_meta($u->ID, 'petgo_lcode', array('h' => wp_hash_password($c), 'exp' => time() + 10 * MINUTE_IN_SECONDS, 'n' => 0));
            set_transient('petgo_clec_' . $u->ID, 1, MINUTE_IN_SECONDS);
            if (!petgo_mail_code($u->user_email, $c, 'login')) {
                delete_transient('petgo_clec_' . $u->ID);
                petgo_cl_json(false, array('msg' => $L('Сервер не смог отправить письмо. Войдите по паролю или напишите нам в WhatsApp.')));
            }
        }
        /* ответ одинаковый: нельзя узнать, есть ли такая почта */
        petgo_cl_json(false, array('msg' => $L('Если эта почта привязана к кабинету, мы отправили на неё код. Письма нет 2 минуты — проверьте «Спам».'), 'step2' => 1));
    }
    $m = $u ? get_user_meta($u->ID, 'petgo_lcode', true) : false;
    if (!$u || !is_array($m) || (int) $m['exp'] < time() || (int) $m['n'] >= 5 || strlen($code) !== 6 || !wp_check_password($code, $m['h'], $u->ID)) {
        if ($u && is_array($m)) {
            $m['n'] = (int) $m['n'] + 1;
            update_user_meta($u->ID, 'petgo_lcode', $m);
        }
        petgo_cl_json(false, array('msg' => $L('Код не подошёл или устарел (он действует 10 минут). Проверьте цифры или запросите новый код.'), 'field' => 'code', 'step2' => 1));
    }
    if (get_user_meta($u->ID, 'petgo_disabled', true)) {
        petgo_cl_json(false, array('msg' => $L('Доступ отключён. Напишите менеджеру.')));
    }
    delete_user_meta($u->ID, 'petgo_lcode');
    update_user_meta($u->ID, 'petgo_email_ok', time());
    wp_set_current_user($u->ID);
    wp_set_auth_cookie($u->ID, true, is_ssl());
    petgo_cl_json(true, array('go' => petgo_cl_is($u) ? petgo_site_url('account') : petgo_page_url()));
}

/* ---------- вход через Google (Google Identity Services: кнопка отдаёт подписанный Google токен) ---------- */
add_action('wp_ajax_nopriv_petgo_cl_google', 'petgo_cl_google');
add_action('wp_ajax_petgo_cl_google', 'petgo_cl_google');
function petgo_cl_google() {
    nocache_headers();
    petgo_cl_lang_from_post();
    $L   = 'petgo_site_l';
    $cid = petgo_cl_g_client();
    if ($cid === '') {
        petgo_cl_json(false, array('msg' => $L('Вход через Google пока не настроен. Войдите по логину и паролю.')));
    }
    if (!petgo_guard_same_origin()) {
        petgo_cl_json(false, array('msg' => $L('Страница устарела. Обновите её и попробуйте ещё раз.')));
    }
    if (!petgo_cl_ip_limit('g', 20, HOUR_IN_SECONDS)) {
        petgo_cl_json(false, array('msg' => $L('Слишком много попыток. Попробуйте позже.')));
    }
    $tok = preg_replace('/[^A-Za-z0-9._-]/', '', (string) petgo_p('credential'));
    if ($tok === '' || strlen($tok) > 4096) {
        petgo_cl_json(false, array('msg' => $L('Google не прислал данные входа. Попробуйте ещё раз.')));
    }
    /* Google сам проверяет подпись токена и возвращает его содержимое */
    $r = wp_remote_get('https://oauth2.googleapis.com/tokeninfo?id_token=' . rawurlencode($tok), array('timeout' => 10));
    $j = is_wp_error($r) ? null : json_decode((string) wp_remote_retrieve_body($r), true);
    if (!is_array($j) || (int) wp_remote_retrieve_response_code($r) !== 200) {
        petgo_cl_json(false, array('msg' => $L('Не удалось проверить вход через Google. Проверьте интернет и попробуйте ещё раз.')));
    }
    $iss_ok = in_array(isset($j['iss']) ? $j['iss'] : '', array('accounts.google.com', 'https://accounts.google.com'), true);
    if (!$iss_ok || (isset($j['aud']) ? $j['aud'] : '') !== $cid || (int) (isset($j['exp']) ? $j['exp'] : 0) < time() || (string) (isset($j['email_verified']) ? $j['email_verified'] : '') !== 'true' || empty($j['email'])) {
        petgo_cl_json(false, array('msg' => $L('Google не подтвердил почту. Войдите по логину и паролю.')));
    }
    $email = strtolower(sanitize_email((string) $j['email']));
    $u     = get_user_by('email', $email);
    if ($u) {
        /* администратор сайта входит только по паролю */
        if (user_can($u, 'manage_options')) {
            petgo_cl_json(false, array('msg' => $L('Для администратора вход только по логину и паролю.')));
        }
        if (get_user_meta($u->ID, 'petgo_disabled', true)) {
            petgo_cl_json(false, array('msg' => $L('Доступ отключён. Напишите менеджеру.')));
        }
    } else {
        /* новый клиент: кабинет создаётся сам, телефон спросим при первом заказе */
        $name  = mb_substr(sanitize_text_field(isset($j['name']) ? (string) $j['name'] : ''), 0, 60);
        $base  = preg_replace('/[^a-z0-9]/', '', strtolower(strstr($email, '@', true)));
        $base  = $base !== '' ? substr($base, 0, 20) : 'client';
        $login = $base;
        for ($i = 0; username_exists($login) && $i < 20; $i++) {
            $login = $base . wp_rand(10, 9999);
        }
        $uid = wp_insert_user(array('user_login' => $login, 'user_pass' => wp_generate_password(24, true, true), 'user_email' => $email, 'display_name' => $name !== '' ? $name : $login, 'first_name' => $name, 'role' => 'petgo_client'));
        if (is_wp_error($uid)) {
            petgo_cl_json(false, array('msg' => $L('Не получилось создать кабинет. Напишите нам в WhatsApp — поможем.')));
        }
        update_user_meta($uid, 'petgo_cl_since', time());
        update_user_meta($uid, 'petgo_email_ok', time());
        update_user_meta($uid, 'petgo_via', 'google');
        if (function_exists('petgo_site_lang')) {
            update_user_meta($uid, 'petgo_cl_lang', petgo_site_lang());
        }
        if (function_exists('petgo_cl_chat')) {
            petgo_cl_chat($uid);
        }
        petgo_audit('client_reg', $login . ' google', $uid);
        if (function_exists('petgo_event')) {
            petgo_event('sign_up', array('user' => (int) $uid));
        }
        $u = get_userdata($uid);
    }
    wp_set_current_user($u->ID);
    wp_set_auth_cookie($u->ID, true, is_ssl());
    petgo_cl_json(true, array('go' => petgo_cl_is($u) ? petgo_site_url('account') : petgo_page_url()));
}

/* 42.32: короткие подписи экрана входа — переводы */
add_filter('petgo_site_dict_more', function ($d) {
    return array_merge((array) $d, array(
        'Для клиентов и сотрудников'          => array('Клиенттер мен қызметкерлерге', 'For clients and staff'),
        'Войти по коду из почты'              => array('Поштадағы кодпен кіру', 'Sign in with an email code'),
        'Вход по коду из почты'               => array('Поштадағы кодпен кіру', 'Sign in with an email code'),
        'Получить код'                        => array('Код алу', 'Get code'),
        'Код из письма'                       => array('Хаттағы код', 'Code from the email'),
        'Почта не привязана?'                 => array('Пошта байланбаған ба?', 'No email linked?'),
        'Нет аккаунта?'                       => array('Аккаунт жоқ па?', 'No account?'),
        'Уже есть аккаунт?'                   => array('Аккаунтыңыз бар ма?', 'Already have an account?'),
        'Стать зооняней PetGo'                   => array('PetGo күтушісі болу', 'Become a PetGo sitter'),
        'логин, почта или телефон'            => array('логин, пошта не телефон', 'login, email or phone'),
        'ваш пароль'                          => array('құпиясөзіңіз', 'your password'),
        'как к вам обращаться'                => array('сізге қалай жүгінейік', 'what should we call you'),
        'придумайте пароль'                   => array('құпиясөз ойлаңыз', 'create a password'),
        'Забыли пароль?'                      => array('Құпиясөзді ұмыттыңыз ба?', 'Forgot password?'),
        'Прогулки, фото и отчёты о питомце'   => array('Серуендер, фото және есептер', 'Walks, photos and pet reports'),
        'например, aigerim'                   => array('мысалы, aigerim', 'e.g. aigerim'),
        'Даю согласие на %s'                  => array('%s келісім беремін', 'I consent to %s'),
        'обработку данных'                    => array('деректерді өңдеуге', 'data processing'),
        'Питомцы из нашей базы появятся сами' => array('Біздің базадағы жануарлар өздігінен шығады', 'Pets we already know appear on their own'),
        'Анкета питомца без аккаунта'         => array('Аккаунтсыз жануар сауалнамасы', 'Pet form without an account'),
        'Анкета питомца без входа'            => array('Аккаунтсыз сауалнама', 'Pet form, no sign-in'),
        'Пришлём код из 6 цифр на почту.'     => array('Поштаға 6 таңбалы код жібереміз.', 'We will email you a 6-digit code.'),
        'Пришлём код на почту из кабинета.'   => array('Кабинеттегі поштаға код жібереміз.', 'We will send a code to your account email.'),
        'Оставьте номер — менеджер поможет.'  => array('Нөміріңізді қалдырыңыз — менеджер көмектеседі.', 'Leave your number and a manager will help.'),
        'Минимум 8 символов'                  => array('Кемінде 8 таңба', 'At least 8 characters'),
        '8 символов'                          => array('8 таңба', '8 characters'),
        'Буква'                               => array('Әріп', 'Letter'),
        'Цифра'                               => array('Сан', 'Digit'),
    ));
});
