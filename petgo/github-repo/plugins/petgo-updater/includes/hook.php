<?php
if (!defined('ABSPATH')) {
    exit;
}

/* ============================================================
   СИГНАЛ ОТ GITHUB (webhook): «вышел новый выпуск»
   Адрес: /wp-json/petgo-updater/v1/hook
   GitHub подписывает каждый сигнал секретом (X-Hub-Signature-256) — без верной подписи сайт ничего не делает.
   Сайт отвечает сразу, а обновляет в фоне (GitHub ждёт ответ не дольше 10 секунд).
   ============================================================ */

function petgo_upd_secret() {
    $s = (string) petgo_upd_opt('secret');
    if ($s === '') {
        $s = wp_generate_password(40, false);
        petgo_upd_set('secret', $s);
    }
    return $s;
}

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
    $body = (string) $req->get_body();
    $sig  = (string) $req->get_header('x_hub_signature_256');
    $want = 'sha256=' . hash_hmac('sha256', $body, petgo_upd_secret());
    if ($sig === '' || !hash_equals($want, $sig)) {
        petgo_upd_log('Сигнал с неверной подписью — отклонён.', false);
        return new WP_REST_Response(array('ok' => false, 'msg' => 'bad signature'), 401);
    }
    $ev = (string) $req->get_header('x_github_event');
    $j  = json_decode($body, true);
    if ($ev === 'ping') {
        petgo_upd_log('GitHub подключён: проверочный сигнал получен.');
        return new WP_REST_Response(array('ok' => true, 'msg' => 'pong'), 200);
    }
    if ($ev === 'release' && is_array($j) && isset($j['action']) && !in_array($j['action'], array('published', 'released'), true)) {
        return new WP_REST_Response(array('ok' => true, 'msg' => 'skip ' . $j['action']), 200);
    }
    $tag = is_array($j) && isset($j['release']['tag_name']) ? (string) $j['release']['tag_name'] : '';
    petgo_upd_log('Сигнал от GitHub: новый выпуск ' . $tag . '.');
    delete_site_transient('petgo_upd_manifest');
    if (!petgo_upd_opt('auto', 1)) {
        petgo_upd_manifest(true);
        return new WP_REST_Response(array('ok' => true, 'msg' => 'saved, auto-install off'), 200);
    }
    wp_schedule_single_event(time(), 'petgo_upd_cron', array('сигнал ' . $tag));
    spawn_cron();
    return new WP_REST_Response(array('ok' => true, 'msg' => 'update scheduled'), 202);
}
