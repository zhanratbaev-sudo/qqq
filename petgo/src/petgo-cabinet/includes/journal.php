<?php
if (!defined('ABSPATH')) {
    exit;
}

/* ============================================================
   ЖУРНАЛ ДЕЙСТВИЙ, ЭКСПОРТ И РЕЗЕРВНАЯ КОПИЯ (открываются из «Настроек»)
   ============================================================ */

/* ---------- журнал действий ---------- */
function petgo_audit($act, $info = '', $uid = null) {
    global $wpdb;
    $wpdb->insert(petgo_tb('log'), array(
        'ts' => time(), 'uid' => $uid === null ? get_current_user_id() : (int) $uid, 'act' => mb_substr((string) $act, 0, 40),
        'info' => mb_substr((string) $info, 0, 255), 'ip' => mb_substr(petgo_ip(), 0, 45),
    ), array('%d', '%d', '%s', '%s', '%s'));
    if (mt_rand(1, 60) === 1) {
        $wpdb->query($wpdb->prepare('DELETE FROM ' . petgo_tb('log') . ' WHERE ts<%d', time() - 200 * DAY_IN_SECONDS));
    }
}

/* все действия сотрудников из кабинета пишутся автоматически (без паролей и текстов) */
add_action('admin_init', 'petgo_audit_auto', 1);
function petgo_audit_auto() {
    global $pagenow;
    if ($pagenow !== 'admin-post.php' || !isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'POST' || !is_user_logged_in()) {
        return;
    }
    $a = isset($_POST['action']) ? sanitize_key(wp_unslash($_POST['action'])) : '';
    if (strpos($a, 'petgo_') !== 0 || in_array($a, array('petgo_req', 'petgo_img', 'petgo_lang_set', 'petgo_push_sub', 'petgo_manifest', 'petgo_sw'), true)) {
        return;
    }
    $parts = array();
    foreach (array('id', 'order', 'pet', 'user', 'status', 'st', 'nanny', 'role', 'type') as $k) {
        if (isset($_POST[$k]) && is_scalar($_POST[$k])) {
            $parts[] = $k . '=' . mb_substr(sanitize_text_field(wp_unslash((string) $_POST[$k])), 0, 30);
        }
    }
    petgo_audit(substr($a, 6), implode(' ', $parts));
}

/* 42.8: действия сотрудников «на лету» (без перезагрузки): фото и статус прогулки, чат, загрузка фото на сайт, зона, обновление.
   Служебные запросы (место каждые несколько секунд, проверка новых сообщений) не пишем. */
add_action('admin_init', 'petgo_audit_ajax', 1);
function petgo_audit_ajax() {
    if (!wp_doing_ajax() || !is_user_logged_in() || petgo_role_of() === '') {
        return;
    }
    $a  = isset($_POST['action']) ? sanitize_key(wp_unslash($_POST['action'])) : '';
    $op = isset($_POST['op']) ? sanitize_key(wp_unslash($_POST['op'])) : '';
    $map = array(
        'petgo_trk'           => array('st' => 'trk_st', 'photo' => 'trk_photo', 'act' => 'trk_act'),
        'petgo_chat'          => array('send' => 'chat_send', 'new' => 'chat_new', 'delmsg' => 'chat_delmsg', 'clear' => 'chat_clear', 'delchat' => 'chat_delchat'),
        'petgo_door'          => '*',
        'petgo_site_upload'   => '*',
        'petgo_zone'          => '*',
        'petgo_upd_now_ajax'  => '*',
        'petgo_pf_send'       => '*',
    );
    if (!isset($map[$a])) {
        return;
    }
    if (is_array($map[$a])) {
        if (!isset($map[$a][$op])) {
            return;
        }
        $act = $map[$a][$op];
    } else {
        $act = substr($a, 6);
    }
    $parts = array();
    foreach (array('order', 'id', 'pet', 'st', 'chat', 'cid') as $k) {
        if (isset($_POST[$k]) && is_scalar($_POST[$k]) && $_POST[$k] !== '') {
            $parts[] = $k . '=' . mb_substr(sanitize_text_field(wp_unslash((string) $_POST[$k])), 0, 30);
        }
    }
    petgo_audit($act, implode(' ', $parts));
}

/* отчёт зооняни после заказа — отдельной строкой журнала, с текстом отчёта */
add_action('petgo_order_event', function ($oid, $ev) {
    if ($ev !== 'done' && $ev !== 'finished') {
        return;
    }
    if (function_exists('petgo_rep_text')) {
        $t = petgo_rep_text($oid);
        petgo_audit('report', 'order=' . (int) $oid . ($t !== '' ? ' · ' . $t : ''));
    }
}, 20, 2);

add_action('wp_login', function ($login, $user) {
    if ($user && petgo_role_of($user) !== '') {
        petgo_audit('login', '', $user->ID);
    }
}, 10, 2);
add_action('wp_login_failed', function ($login) {
    petgo_audit('login_fail', mb_substr((string) $login, 0, 60), 0);
});

function petgo_audit_names() {
    return array(
        'order_new' => 'Создан заказ', 'order_assign' => 'Назначена зооняня', 'order_set' => 'Изменён статус заказа', 'arrive' => 'Зооняня прибыла', 'pick' => 'Зооняня забрала питомца',
        'finish' => 'Заказ завершён', 'pet_save' => 'Сохранён питомец', 'pet_del' => 'Удалён питомец', 'photo_del' => 'Удалено фото', 'staff_new' => 'Добавлен сотрудник',
        'staff_save' => 'Изменён сотрудник', 'nn_verify' => 'Подтверждение зооняни', 'staff_order' => 'Порядок зоонянь', 'staff_del' => 'Удалён сотрудник', 'profile_save' => 'Изменён профиль', 'form_save' => 'Изменена форма заявки',
        'form_reset' => 'Форма заявки сброшена', 'rv_set' => 'Модерация отзыва', 'rv_del' => 'Удалён отзыв', 'rv_opt' => 'Настройка отзывов', 'review_new' => 'Новый отзыв', 'site_save' => 'Изменены настройки сайта',
        'login' => 'Вход', 'login_fail' => 'Неудачный вход', 'export' => 'Экспорт данных', 'backup' => 'Резервная копия', 'wipe' => 'Очистка данных',
        'req_set' => 'Изменена заявка', 'req_del' => 'Удалена заявка', 'explain' => 'Объяснительная', 'photo_avatar' => 'Изменён аватар питомца',
        'trk_st' => 'Статус прогулки для хозяина', 'trk_photo' => 'Фото с прогулки', 'trk_act' => 'Трансляция прогулки', 'chat_send' => 'Сообщение в чате', 'chat_new' => 'Новый чат',
        'chat_delmsg' => 'Удалено сообщение', 'chat_clear' => 'Очищен чат', 'chat_delchat' => 'Удалён чат', 'door' => 'Передача питомца (QR)', 'site_upload' => 'Загружено фото на сайт',
        'zone' => 'Зона прогулки', 'upd_now_ajax' => 'Обновление плагинов', 'pf_send' => 'Отправлена анкета питомца', 'report' => 'Отчёт зооняни', 'nn_save' => 'Анкета зооняни', 'nn_sched' => 'График зооняни', 'nn_reply' => 'Ответ зооняни на заказ',
        'qr_assign' => 'QR-адресник', 'cl_save' => 'Изменён клиент', 'req_addpet' => 'Питомец из заявки',
    );
}

/* ---------- экспорт и резервная копия ---------- */
function petgo_csv_cell($v) {
    $v = (string) $v;
    if ($v !== '' && (preg_match('/^[=@\t\r]/', $v) || (preg_match('/^[+\-]/', $v) && !preg_match('/^[+\-]?[\d\s().\-]+$/', $v)))) {
        $v = "'" . $v;
    }
    return $v;
}

function petgo_csv_out($name, $head, $rows) {
    while (ob_get_level()) {
        ob_end_clean();
    }
    nocache_headers();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $name . '-' . wp_date('Y-m-d') . '.csv"');
    header('X-Content-Type-Options: nosniff');
    $o = fopen('php://output', 'w');
    fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, $head, ';');
    foreach ($rows as $r) {
        fputcsv($o, array_map('petgo_csv_cell', $r), ';');
    }
    fclose($o);
    exit;
}

add_action('admin_post_petgo_export', 'petgo_h_export');
function petgo_h_export() {
    check_admin_referer('petgo_exp');
    if (!is_user_logged_in() || !petgo_can('admin')) {
        wp_die('403', '', array('response' => 403));
    }
    global $wpdb;
    $type = isset($_GET['type']) ? sanitize_key(wp_unslash($_GET['type'])) : '';
    $from = isset($_GET['from']) ? (int) $_GET['from'] : 0;
    $to   = isset($_GET['to']) ? (int) $_GET['to'] : 0;
    petgo_audit('export', $type);
    $st = array('new' => 'Новый', 'assigned' => 'Назначен', 'arrived' => 'Зооняня на месте', 'picked' => 'Питомец у зооняни', 'done' => 'Ждёт подтверждения', 'confirmed' => 'Подтверждён', 'cancelled' => 'Отменён');
    if ($type === 'orders') {
        $args = array('numberposts' => 5000);
        if ($to > $from && $from > 0) {
            $args['meta_query'] = array(array('key' => '_ts', 'value' => array($from, $to - 1), 'compare' => 'BETWEEN', 'type' => 'NUMERIC'));
        }
        $list = petgo_orders($args);
        $rows = array();
        foreach ($list as $o) {
            $id = (int) $o->ID;
            $sv = petgo_o($id, 'service');
            $s  = petgo_o($id, 'status');
            $rows[] = array($id, wp_date('Y-m-d H:i', (int) petgo_o($id, 'ts'), petgo_tz()), petgo_pet_name($id), (string) get_post_meta((int) petgo_o($id, 'pet'), '_pf_owner', true), petgo_nanny_label($id), isset(petgo_services()[$sv]) ? petgo_t(petgo_services()[$sv]) : $sv, (int) petgo_o($id, 'dur'), isset($st[$s]) ? $st[$s] : $s);
        }
        petgo_csv_out('petgo-orders', array('№', 'Дата', 'Питомец', 'Хозяин', 'Зооняня', 'Услуга', 'Минут', 'Статус'), $rows);
    }
    if ($type === 'requests') {
        $rows = array();
        foreach ((array) $wpdb->get_results('SELECT * FROM ' . petgo_tb('reqs') . ' ORDER BY id DESC LIMIT 20000') as $r) {
            $x = ($r->extra !== null && $r->extra !== '') ? json_decode($r->extra, true) : array();
            $e = '';
            if (is_array($x)) {
                foreach ($x as $p) {
                    if (is_array($p) && count($p) === 2) {
                        $e .= $p[0] . ': ' . $p[1] . '; ';
                    }
                }
            }
            $rows[] = array($r->id, wp_date('Y-m-d H:i', (int) $r->ts, petgo_tz()), $r->name, $r->phone, $r->species, $r->sp_other, $r->weight, $r->breed, $r->note, $e, $r->status);
        }
        petgo_csv_out('petgo-requests', array('№', 'Дата', 'Имя', 'Телефон', 'Вид', 'Другое', 'Вес', 'Порода', 'Комментарий', 'Доп. поля', 'Статус'), $rows);
    }
    if ($type === 'pets') {
        $rows = array();
        foreach (petgo_pets() as $p) {
            $rows[] = array($p->ID, $p->post_title, get_post_meta($p->ID, '_pf_owner', true), get_post_meta($p->ID, '_pf_phone', true), get_post_meta($p->ID, '_pf_address', true));
        }
        petgo_csv_out('petgo-pets', array('№', 'Кличка', 'Хозяин', 'Телефон', 'Адрес'), $rows);
    }
    if ($type === 'reviews') {
        $rows = array();
        foreach ((array) $wpdb->get_results('SELECT * FROM ' . petgo_tb('reviews') . ' ORDER BY id DESC LIMIT 20000') as $r) {
            $rows[] = array($r->id, wp_date('Y-m-d H:i', (int) $r->ts, petgo_tz()), $r->name, $r->rating, $r->body, $r->status, $r->order_id);
        }
        petgo_csv_out('petgo-reviews', array('№', 'Дата', 'Имя', 'Оценка', 'Текст', 'Статус', 'Заказ'), $rows);
    }
    if ($type === 'log') {
        $rows = array();
        $nm   = petgo_audit_names();
        foreach ((array) $wpdb->get_results('SELECT * FROM ' . petgo_tb('log') . ' ORDER BY id DESC LIMIT 20000') as $r) {
            $u      = $r->uid ? get_userdata((int) $r->uid) : false;
            $rows[] = array(wp_date('Y-m-d H:i:s', (int) $r->ts, petgo_tz()), $u ? $u->display_name : '—', isset($nm[$r->act]) ? $nm[$r->act] : $r->act, $r->info, $r->ip);
        }
        petgo_csv_out('petgo-log', array('Время', 'Кто', 'Действие', 'Подробности', 'IP'), $rows);
    }
    wp_die('?', '', array('response' => 400));
}

add_action('admin_post_petgo_backup', 'petgo_h_backup');
function petgo_h_backup() {
    check_admin_referer('petgo_exp');
    if (!is_user_logged_in() || !petgo_can('admin')) {
        wp_die('403', '', array('response' => 403));
    }
    global $wpdb;
    petgo_audit('backup');
    $out = array('plugin' => 'petgo-cabinet', 'version' => PETGO_VER, 'made' => gmdate('c'), 'note' => 'Без паролей, чатов и файлов фотографий. Фото лежат в папках uploads/petgo и uploads/petgo-reviews.');
    foreach (array('pet' => 'petgo_pet', 'order' => 'petgo_order') as $k => $pt) {
        $out[$k . 's'] = array();
        $ids = get_posts(array('post_type' => $pt, 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'no_found_rows' => true));
        foreach ($ids as $id) {
            $meta = array();
            foreach ((array) get_post_meta($id) as $mk => $mv) {
                if (strpos($mk, '_edit') === 0) {
                    continue;
                }
                $meta[$mk] = maybe_unserialize($mv[0]);
            }
            $out[$k . 's'][] = array('id' => $id, 'title' => get_the_title($id), 'date' => get_post_field('post_date_gmt', $id), 'meta' => $meta);
        }
    }
    $out['requests'] = $wpdb->get_results('SELECT * FROM ' . petgo_tb('reqs'), ARRAY_A);
    $out['reviews']  = $wpdb->get_results('SELECT * FROM ' . petgo_tb('reviews'), ARRAY_A);
    $out['log']      = $wpdb->get_results('SELECT * FROM ' . petgo_tb('log') . ' ORDER BY id DESC LIMIT 5000', ARRAY_A);
    $out['staff']    = array();
    foreach (petgo_staff_users() as $u) {
        $out['staff'][] = array('id' => $u->ID, 'login' => $u->user_login, 'name' => $u->display_name, 'role' => petgo_role_of($u));
    }
    $out['options'] = array('form' => get_option('petgo_form', array()));
    while (ob_get_level()) {
        ob_end_clean();
    }
    nocache_headers();
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="petgo-backup-' . wp_date('Y-m-d') . '.json"');
    echo wp_json_encode($out, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

/* ---------- страница «Журнал действий» (из настроек) ---------- */
function petgo_page_log() {
    global $wpdb;
    $n    = isset($_GET['n']) ? max(50, min(1000, (int) $_GET['n'])) : 100;
    $tab  = isset($_GET['lt']) ? sanitize_key(wp_unslash($_GET['lt'])) : 'staff';
    $tab  = in_array($tab, array('staff', 'rep', 'all'), true) ? $tab : 'staff';
    $who  = isset($_GET['who']) ? (int) $_GET['who'] : 0;
    $nm   = petgo_audit_names();
    /* 42.8: журнал по вкладкам — «Сотрудники» (что делал каждый), «Отчёты зоонянь» (после каждого заказа), «Всё» */
    $staff = array();
    foreach (array_merge(function_exists('petgo_staff_users') ? petgo_staff_users() : array(), get_users(array('role' => 'administrator'))) as $u) {
        $staff[(int) $u->ID] = $u;
    }
    $staff = array_values($staff);
    $sids  = array();
    foreach ($staff as $u) {
        $sids[] = (int) $u->ID;
    }
    $chips = array('staff' => 'Сотрудники', 'rep' => 'Отчёты зоонянь', 'all' => 'Всё');
    echo '<div class="pgc-chips pgc-full">';
    foreach ($chips as $k => $t) {
        echo '<a class="pgc-chip' . ($tab === $k ? ' on' : '') . '" href="' . esc_url(petgo_page_url(array('pg' => 'log', 'lt' => $k))) . '">' . esc_html($t) . '</a>';
    }
    echo '</div>';
    if ($tab === 'rep') {
        petgo_page_log_reports($who, $staff);
        return;
    }
    if ($tab === 'staff') {
        echo '<form class="pgc-logf pgc-full" method="get" action="' . esc_url(petgo_page_url()) . '"><input type="hidden" name="pg" value="log"><input type="hidden" name="lt" value="staff"><select name="who" onchange="this.form.requestSubmit?this.form.requestSubmit():this.form.submit()"><option value="0">Все сотрудники</option>';
        foreach ($staff as $u) {
            echo '<option value="' . (int) $u->ID . '"' . selected($who, (int) $u->ID, false) . '>' . esc_html($u->display_name) . '</option>';
        }
        echo '</select></form>';
        $in   = $who ? array($who) : ($sids ? $sids : array(-1));
        $rows = $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . petgo_tb('log') . ' WHERE uid IN (' . implode(',', array_map('intval', $in)) . ') ORDER BY id DESC LIMIT %d', $n)); // phpcs:ignore
    } else {
        $rows = $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . petgo_tb('log') . ' ORDER BY id DESC LIMIT %d', $n));
    }
    $ids  = array();
    foreach ((array) $rows as $r) {
        if ($r->uid) {
            $ids[(int) $r->uid] = (int) $r->uid;
        }
    }
    if ($ids) {
        cache_users(array_values($ids));
    }
    echo '<p class="mu pgc-full">' . esc_html($tab === 'staff' ? 'Всё, что сотрудники делали в приложении: заказы, прогулки, фото, чаты, изменения. Хранится 200 дней.' : petgo_t('log_s')) . '</p>';
    if (!$rows) {
        echo petgo_empty('log', petgo_t('log_none'));
        return;
    }
    echo '<div class="pgc-tbl pgc-full"><table><thead><tr><th>' . esc_html(petgo_t('time')) . '</th><th>' . esc_html(petgo_t('log_who')) . '</th><th>' . esc_html(petgo_t('log_act')) . '</th><th>' . esc_html(petgo_t('log_info')) . '</th><th>IP</th></tr></thead><tbody>';
    foreach ((array) $rows as $r) {
        $u = $r->uid ? get_userdata((int) $r->uid) : false;
        echo '<tr><td class="nw">' . esc_html(petgo_fmt((int) $r->ts)) . '</td><td>' . esc_html($u ? $u->display_name : '—') . '</td><td>' . esc_html(isset($nm[$r->act]) ? $nm[$r->act] : $r->act) . '</td><td class="mu">' . esc_html($r->info) . '</td><td class="mu nw">' . esc_html($r->ip) . '</td></tr>';
    }
    echo '</tbody></table></div>';
    if (count((array) $rows) >= $n && $n < 1000) {
        echo '<p class="pgc-full"><a class="pgc-btn sec wide" href="' . esc_url(petgo_page_url(array('pg' => 'log', 'lt' => $tab, 'who' => $who, 'n' => $n + 200))) . '">' . esc_html(petgo_t('more')) . '</a></p>';
    }
}

/* отчёты зоонянь: каждый завершённый заказ с отчётом — кто, кого, когда, что сделано, фото */
function petgo_page_log_reports($who, $staff) {
    $mq = array(array('key' => '_status', 'value' => array('done', 'confirmed'), 'compare' => 'IN'));
    if ($who) {
        $mq[] = array('key' => '_nanny', 'value' => (int) $who);
    }
    $os = get_posts(array('post_type' => 'petgo_order', 'post_status' => 'publish', 'numberposts' => 200, 'meta_query' => $mq, 'orderby' => 'ID', 'order' => 'DESC', 'no_found_rows' => true));
    echo '<form class="pgc-logf pgc-full" method="get" action="' . esc_url(petgo_page_url()) . '"><input type="hidden" name="pg" value="log"><input type="hidden" name="lt" value="rep"><select name="who" onchange="this.form.requestSubmit?this.form.requestSubmit():this.form.submit()"><option value="0">Все зооняни</option>';
    foreach ($staff as $u) {
        echo '<option value="' . (int) $u->ID . '"' . selected($who, (int) $u->ID, false) . '>' . esc_html($u->display_name) . '</option>';
    }
    echo '</select></form>';
    if (!$os) {
        echo petgo_empty('log', 'Отчётов пока нет. Зооняня заполняет отчёт, когда завершает заказ.');
        return;
    }
    echo '<div class="pgc-reps pgc-full">';
    foreach ($os as $o) {
        $oid = (int) $o->ID;
        $nu  = get_userdata((int) petgo_o($oid, 'nanny'));
        $pid = (int) petgo_o($oid, 'pet');
        $t   = function_exists('petgo_rep_text') ? petgo_rep_text($oid) : '';
        $ph  = get_post_meta($oid, '_rphoto', true);
        $at  = (int) petgo_o($oid, 'done_at');
        echo '<div class="pgc-card pgc-rep" data-ov="' . $oid . '" data-name="' . esc_attr($pid ? get_the_title($pid) : '') . '" role="button" tabindex="0">';
        echo (is_array($ph) && !empty($ph['url'])) ? '<img class="pgc-rep-ph" src="' . esc_url(petgo_media($ph['url'])) . '" alt="" loading="lazy">' : '<span class="pgc-rep-ph"></span>';
        echo '<div class="pgc-rep-t"><b>' . esc_html(($pid ? get_the_title($pid) : 'Заказ') . ' · №' . $oid) . '</b><small>' . esc_html(($nu ? $nu->display_name : '—') . ' · ' . ($at ? petgo_fmt($at) : petgo_fmt((int) petgo_o($oid, 'ts')))) . '</small>';
        echo $t !== '' ? '<p>' . esc_html(mb_strtoupper(mb_substr($t, 0, 1)) . mb_substr($t, 1)) . '</p>' : '<p class="mu">Без отчёта</p>';
        echo '</div></div>';
    }
    echo '</div>';
}

/* ---------- маршрут дополнительных страниц ---------- */
function petgo_ext_page($pg) {
    if ($pg === 'cal' && petgo_can('office')) {
        petgo_page_cal();
    } elseif ($pg === 'reviews' && petgo_can('office')) {
        petgo_admin_reviews();
    } elseif ($pg === 'log' && petgo_can('admin')) {
        petgo_page_log();
    } elseif ($pg === 'site' && petgo_can('admin') && function_exists('petgo_page_site')) {
        petgo_page_site();
    } else {
        /* страницы от других плагинов: выводят себя и возвращают true */
        return (bool) apply_filters('petgo_app_page', false, $pg);
    }
    return true;
}
