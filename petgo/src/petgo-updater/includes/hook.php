<?php
if (!defined('ABSPATH')) {
    exit;
}

/* ============================================================
   СИГНАЛ «ПРОВЕРЬ ОБНОВЛЕНИЯ» (необязательный): /wp-json/petgo-updater/v1/hook
   Без него сайт всё равно проверяет GitHub каждые 10 минут.
   Сигнал ничего не передаёт сайту: он только просит заглянуть в GitHub.
   Сайт верит лишь тому, что сам скачал из репозитория и сверил по sha256, поэтому подделывать сигнал бессмысленно.
   Не чаще раза в минуту.
   ============================================================ */

function petgo_upd_hook_url() {
    return rest_url('petgo-updater/v1/hook');
}

add_action('rest_api_init', function () {
    register_rest_route('petgo-updater/v1', '/hook', array(
        'methods'             => 'POST',
        'permission_callback' => '__return_true',
        'callback'            => 'petgo_upd_hook',
    ));
});

function petgo_upd_hook(WP_REST_Request $req) {
    if ((string) $req->get_header('x_github_event') === 'ping') {
        petgo_upd_log('GitHub подключён: проверочный сигнал получен.');
        return new WP_REST_Response(array('ok' => true, 'msg' => 'pong'), 200);
    }
    if (get_transient('petgo_upd_hook_wait')) {
        return new WP_REST_Response(array('ok' => true, 'msg' => 'checked recently'), 200);
    }
    set_transient('petgo_upd_hook_wait', 1, MINUTE_IN_SECONDS);
    /* 1.3: обновляемся сразу, не дожидаясь расписания WordPress. Ответ GitHub отдаём сразу, установка идёт следом. */
    ignore_user_abort(true);
    add_action('shutdown', function () {
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        }
        if (function_exists('set_time_limit')) {
            @set_time_limit(300);
        }
        do_action('petgo_upd_poll');
    }, 1);
    return new WP_REST_Response(array('ok' => true, 'msg' => 'update started'), 202);
}
