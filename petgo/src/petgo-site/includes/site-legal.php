<?php
if (!defined('ABSPATH')) {
    exit;
}

/* ============================================================
   42.36 ПРАВИЛА И СТРАНИЦЫ ОШИБОК
   - /vozvrat/, /privacy/, /usloviya/ — возврат и отмена, конфиденциальность, условия использования.
     Тексты совпадают с договором оферты (раздел 7 «Отмена, перенос и возврат», раздел 10 «Персональные данные»).
     Свой текст можно подставить фильтром petgo_site_legal (ключ страницы → массив блоков).
   - «Страница не найдена» (404) — в стиле сайта, с подсказкой, что делать.
   - Ошибки WordPress на страницах сайта (например, «ссылка устарела») — тоже в стиле сайта: что случилось и как исправить.
   ============================================================ */

function petgo_site_legal_text($k) {
    $T = array(
        'refund'  => array(
            array('p', 'Мы хотим, чтобы вам было спокойно. Здесь коротко — когда и как вернуть деньги. Полные условия — в договоре оферты, который вы подписываете в кабинете.'),
            array('h', 'Отмена и перенос'),
            array('li', array(
                'Отменить или перенести заказ можно бесплатно, если предупредить нас не позднее чем за 24 часа до начала. Деньги вернём полностью.',
                'При отмене позже этого срока оплата не возвращается.',
                'Если вы заказали неделю или месяц и хотите отказаться от оставшихся визитов — вернём стоимость дней, которые ещё не наступили, если предупредите за 24 часа до такого дня.',
            )),
            array('h', 'Если отменяем мы'),
            array('li', array(
                'Если няня не может прийти, мы заранее предупредим и пришлём замену — другую проверенную няню PetGo — или вернём деньги за несостоявшийся визит.',
                'Прогулку можно перенести из-за погоды, опасной для здоровья питомца. Мы предупредим заранее.',
            )),
            array('h', 'Как вернуть деньги'),
            array('li', array(
                'Напишите нам в WhatsApp или в кабинете: номер заказа и причина.',
                'Деньги вернём тем же способом, которым вы платили, обычно в течение 1–3 рабочих дней. Срок зачисления зависит от банка.',
            )),
        ),
        'privacy' => array(
            array('p', 'PetGo.kz бережно относится к вашим данным. Мы собираем только то, что нужно, чтобы няня пришла вовремя и позаботилась о питомце.'),
            array('h', 'Что мы собираем'),
            array('li', array(
                'Имя, телефон, адрес и способ попасть в квартиру — чтобы няня пришла к вам.',
                'Анкету питомца: кличку, породу, здоровье, привычки.',
                'Геоданные визита: место передачи питомца и маршрут прогулки — чтобы вы видели прогулку на карте.',
                'Фото и видео с прогулок и визитов — они видны в вашем кабинете.',
            )),
            array('h', 'Как мы их используем'),
            array('li', array(
                'Только чтобы оказать услугу: подобрать няню, связаться с вами, показать отчёт.',
                'Мы не продаём и не передаём ваши данные другим компаниям.',
                'Фото питомца публикуем в соцсетях и на сайте только с вашего согласия, без адреса и лиц людей.',
            )),
            array('h', 'Ваши права'),
            array('li', array(
                'Вы можете посмотреть и изменить свои данные в кабинете.',
                'Чтобы удалить аккаунт и данные, напишите нам — удалим в течение 10 дней, кроме того, что мы обязаны хранить по закону.',
            )),
            array('p', 'Данные обрабатываются в соответствии с Законом Республики Казахстан «О персональных данных и их защите».'),
        ),
        'terms'   => array(
            array('p', 'Пользуясь сайтом petgo.kz и кабинетом, вы соглашаетесь с этими условиями.'),
            array('h', 'Заказ'),
            array('li', array(
                'Заявка на сайте ни к чему не обязывает: мы свяжемся с вами, ответим на вопросы и подберём няню.',
                'Услуги оказываются по договору оферты. Его можно прочитать и подписать в кабинете.',
                'Цены на сайте указаны в тенге. Скидка на первый заказ действует один раз.',
            )),
            array('h', 'Кабинет'),
            array('li', array(
                'Храните пароль в тайне. Если кто-то узнал пароль — смените его или напишите нам.',
                'Указывайте верные сведения о питомце, особенно о здоровье и поведении: от этого зависит безопасность прогулки.',
            )),
            array('h', 'Связь'),
            array('li', array(
                'Вопросы и жалобы — в WhatsApp или по телефону, который указан на сайте. Отвечаем каждый день.',
            )),
        ),
    );
    $T = (array) apply_filters('petgo_site_legal', $T);
    return isset($T[$k]) ? (array) $T[$k] : array();
}

function petgo_site_b_legal($k) {
    $L   = 'petgo_site_l';
    $pgs = petgo_site_pages();
    $h   = petgo_site_b_title(isset($pgs[$k]['title']) ? $pgs[$k]['title'] : '', '');
    $h  .= '<section class="pg-sec pg-sec-tight"><div class="pg-wrap"><article class="pg-legal">';
    foreach (petgo_site_legal_text($k) as $b) {
        if ($b[0] === 'h') {
            $h .= '<h2 class="pg-h3">' . esc_html($L($b[1])) . '</h2>';
        } elseif ($b[0] === 'li') {
            $h .= '<ul class="pg-list">';
            foreach ((array) $b[1] as $li) {
                $h .= '<li>' . petgo_site_icon('check') . '<span>' . esc_html($L($li)) . '</span></li>';
            }
            $h .= '</ul>';
        } else {
            $h .= '<p class="pg-p">' . esc_html($L($b[1])) . '</p>';
        }
    }
    /* другие правила — внизу */
    $h .= '<nav class="pg-legal-more">';
    foreach ($pgs as $pk => $p) {
        if (!empty($p['legal']) && $pk !== $k) {
            $h .= '<a class="pg-btn pg-btn-second" href="' . esc_url(petgo_site_url($pk)) . '">' . esc_html($p['title']) . petgo_site_icon('right') . '</a>';
        }
    }
    return $h . '</nav></article></div></section>' . petgo_site_b_cta($L('Остались вопросы?'), $L('Напишите нам — ответим и поможем.'));
}

/* «Страница не найдена»: что случилось и что делать */
function petgo_site_b_404() {
    $L = 'petgo_site_l';
    $h  = '<section class="pg-sec pg-err"><div class="pg-wrap"><div class="pg-err-card">';
    $h .= '<span class="pg-err-code" aria-hidden="true">404</span><h1 class="pg-h">' . esc_html($L('Такой страницы нет')) . '</h1>';
    $h .= '<p class="pg-sub">' . esc_html($L('Возможно, ссылка устарела или в адресе опечатка.')) . '</p>';
    $h .= '<ul class="pg-list pg-err-how"><li>' . petgo_site_icon('check') . '<span>' . esc_html($L('Проверьте адрес в строке браузера.')) . '</span></li><li>' . petgo_site_icon('check') . '<span>' . esc_html($L('Откройте нужный раздел с главной страницы.')) . '</span></li><li>' . petgo_site_icon('check') . '<span>' . esc_html($L('Не нашли — напишите нам, подскажем.')) . '</span></li></ul>';
    $h .= '<div class="pg-row"><a class="pg-btn pg-btn-primary" href="' . esc_url(petgo_site_url('home')) . '">' . esc_html($L('На главную')) . '</a><a class="pg-btn pg-btn-second" href="' . esc_url(petgo_site_url('services')) . '">' . esc_html($L('Услуги и цены')) . '</a><a class="pg-btn pg-btn-second" href="https://wa.me/' . esc_attr(petgo_site_wa()) . '" target="_blank" rel="noopener">' . petgo_site_icon('chat') . 'WhatsApp</a></div>';
    return $h . '</div></div></section>';
}

/* «не найдено» на сайте PetGo — своя страница (код ответа остаётся 404) */
function petgo_site_is_404_page() {
    if (petgo_site_route() !== '' || !is_404() || is_admin() || (function_exists('petgo_is_cabinet_page') && petgo_is_cabinet_page())) {
        return false;
    }
    $c = petgo_site_cfg();
    return $c['front'] === '1';
}

/* ошибки WordPress на страницах сайта (не в админке и не в запросах приложения) — понятной страницей в стиле сайта */
add_filter('wp_die_handler', 'petgo_site_die_handler_pick', 20);
function petgo_site_die_handler_pick($h) {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron() || (defined('REST_REQUEST') && REST_REQUEST) || (defined('WP_CLI') && WP_CLI) || (defined('XMLRPC_REQUEST') && XMLRPC_REQUEST)) {
        return $h;
    }
    $uri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '';
    if (strpos($uri, '/wp-admin') !== false || strpos($uri, 'wp-login.php') !== false) {
        return $h;
    }
    return 'petgo_site_die';
}

function petgo_site_die($message, $title = '', $args = array()) {
    $args = is_array($args) ? $args : array();
    $code = isset($args['response']) ? (int) $args['response'] : 500;
    if (is_wp_error($message)) {
        $message = $message->get_error_message();
    }
    $msg = trim(wp_strip_all_tags((string) $message));
    if ($msg === '' || stripos($msg, 'link you followed has expired') !== false || stripos($msg, 'ссылка, по которой вы перешли, устарела') !== false) {
        $what = 'Ссылка устарела';
        $fix  = 'Страница была открыта слишком долго. Вернитесь назад, обновите страницу и повторите действие.';
    } elseif ($code === 403 || stripos($msg, 'not allowed') !== false || stripos($msg, 'недостаточно прав') !== false) {
        $what = 'Нет доступа';
        $fix  = 'Эта страница доступна только после входа. Войдите в кабинет и откройте её снова.';
    } else {
        $what = 'Что-то пошло не так';
        $fix  = 'Обновите страницу через минуту. Если ошибка повторяется — напишите нам в WhatsApp, мы поможем.';
    }
    $wa = function_exists('petgo_site_wa') ? petgo_site_wa() : '';
    if (!headers_sent()) {
        status_header($code >= 400 ? $code : 500);
        nocache_headers();
        header('Content-Type: text/html; charset=utf-8');
    }
    $css = 'body{margin:0;min-height:100vh;display:grid;place-items:center;background:#F7F6F0;font:16px/1.5 Inter,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;color:#024C46;padding:24px;box-sizing:border-box}'
        . '.c{max-width:460px;width:100%;background:#fff;border-radius:26px;padding:32px 28px;box-shadow:0 20px 60px -30px rgba(2,76,70,.35)}'
        . 'b.k{display:block;font-size:13px;letter-spacing:.08em;text-transform:uppercase;color:#5f8480;margin-bottom:8px}h1{margin:0 0 10px;font-size:28px;line-height:1.15}'
        . 'p{margin:0 0 14px;color:#33625d}.d{font-size:13px;color:#5f8480;background:#F7F6F0;border-radius:12px;padding:10px 12px}'
        . '.r{display:flex;gap:10px;flex-wrap:wrap;margin-top:20px}a{flex:1 1 auto;text-align:center;text-decoration:none;font-weight:600;border-radius:14px;padding:13px 18px;background:#E8EEEA;color:#024C46}a.p{background:#024C46;color:#fff}';
    echo '<!DOCTYPE html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>' . esc_html($what) . ' — PetGo</title><style>' . $css . '</style></head><body><main class="c">';
    echo '<b class="k">' . esc_html('Ошибка ' . ($code >= 400 ? $code : 500)) . '</b><h1>' . esc_html($what) . '</h1><p>' . esc_html($fix) . '</p>';
    if ($msg !== '' && mb_strlen($msg) < 300) {
        echo '<p class="d">' . esc_html($msg) . '</p>';
    }
    echo '<div class="r"><a class="p" href="' . esc_url(home_url('/')) . '">На главную</a><a href="javascript:history.back()">Назад</a>' . ($wa !== '' ? '<a href="https://wa.me/' . esc_attr($wa) . '" target="_blank" rel="noopener">WhatsApp</a>' : '') . '</div>';
    echo '</main></body></html>';
    if (empty($args['exit']) || $args['exit']) {
        exit;
    }
}
