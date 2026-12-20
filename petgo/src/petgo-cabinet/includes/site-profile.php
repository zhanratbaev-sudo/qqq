<?php
if (!defined('ABSPATH')) {
    exit;
}

/* ============================================================
   42.9 ПРОФИЛЬ ДЛЯ САЙТА
   Фото, «О себе» и «Показывать меня на сайте» — у каждого сотрудника в своём профиле.
   Зооняни на сайте видны всегда (пока не сняли галочку). Владелец — тоже, по умолчанию (можно выключить в профиле).
   Админ и менеджер — если сами включили или уже выполняли заказы.
   ============================================================ */

/* виден ли сотрудник на сайте ($done — сколько заказов выполнил) */
function petgo_staff_on_site($u, $done = 0) {
    if (!$u || !$u->ID || get_user_meta($u->ID, 'petgo_disabled', true) || get_user_meta($u->ID, 'petgo_site_hide', true)) {
        return false;
    }
    $r = petgo_role_of($u);
    if ($r === 'nanny') {
        return true;
    }
    if ($r === 'owner') {
        /* владелец: по умолчанию виден; служебная учётная запись без заказов, фото и «О себе» — нет */
        return $done > 0 || get_user_meta($u->ID, 'petgo_site_show', true) || is_array(get_user_meta($u->ID, 'petgo_avatar', true)) || trim((string) get_user_meta($u->ID, 'petgo_bio', true)) !== '';
    }
    if ($r === 'admin' || $r === 'manager') {
        return $done > 0 || (bool) get_user_meta($u->ID, 'petgo_site_show', true);
    }
    return false;
}

/* галочка в профиле: включена ли сейчас */
function petgo_staff_site_checked($u) {
    if (get_user_meta($u->ID, 'petgo_site_hide', true)) {
        return false;
    }
    $r = petgo_role_of($u);
    return $r === 'nanny' || $r === 'owner' || (bool) get_user_meta($u->ID, 'petgo_site_show', true);
}

/* пример фото: фото владельца (если есть и смотрит не он сам) */
function petgo_sp_example_url() {
    $me = get_current_user_id();
    foreach (get_users(array('role' => 'administrator', 'fields' => array('ID'), 'number' => 5)) as $a) {
        if ((int) $a->ID !== $me && is_array(get_user_meta($a->ID, 'petgo_avatar', true))) {
            return petgo_user_avatar_url($a->ID);
        }
    }
    return '';
}

/* требования к фото — коротко и с примером */
function petgo_sp_rules() {
    $ex  = petgo_sp_example_url();
    $img = $ex !== ''
        ? '<img src="' . esc_url($ex) . '" alt="Пример фото" loading="lazy" decoding="async">'
        : '<svg viewBox="0 0 80 100" aria-hidden="true"><rect width="80" height="100" rx="12" fill="#fff"/><circle cx="40" cy="38" r="17" fill="#E9C9A8"/><path d="M23 34c0-12 8-19 17-19s17 7 17 19c-4-6-10-9-17-9s-13 3-17 9z" fill="#5B4636"/><path d="M12 100c2-22 13-32 28-32s26 10 28 32z" fill="#DDEFE8"/><path d="M33 70l7 8 7-8" fill="none" stroke="#9CC9B8" stroke-width="2"/></svg>';
    $li  = array(
        'Портрет: лицо и плечи, вы по центру, смотрите в камеру',
        'Фон однотонный и светлый — лучше белый',
        'Светлая однотонная одежда',
        'Днём у окна, без фильтров и очков',
    );
    $h = '<div class="pgc-sprules"><span class="pgc-spx">' . $img . '<small>' . esc_html($ex !== '' ? 'Пример' : 'Так') . '</small></span><div><b>Фото для сайта</b><ul>';
    foreach ($li as $x) {
        $h .= '<li>' . esc_html($x) . '</li>';
    }
    return $h . '</ul></div></div>';
}

/* поля профиля: «О себе» и «Показывать меня на сайте» */
function petgo_sp_fields($u) {
    $r = petgo_role_of($u);
    if ($r === '') {
        return '';
    }
    $bio = (string) get_user_meta($u->ID, 'petgo_bio', true);
    $h   = '<div class="pgc-spbox"><label class="pgc-f"><span>О себе — видно клиентам на сайте</span><textarea name="bio" rows="3" maxlength="400" placeholder="Например: люблю собак, 3 года опыта, у меня свой лабрадор">' . esc_textarea($bio) . '</textarea></label>';
    $h  .= '<input type="hidden" name="site_f" value="1"><label class="pgc-ck"><input type="checkbox" name="site_show" value="1"' . checked(petgo_staff_site_checked($u), true, false) . '> <span>Показывать меня на сайте как зооняню' . ($r !== 'nanny' ? ' — мои заказы и отзывы тоже видны' : '') . '</span></label></div>';
    return $h;
}

function petgo_sp_save($uid) {
    if (!isset($_POST['site_f'])) {
        return;
    }
    update_user_meta($uid, 'petgo_bio', mb_substr(sanitize_textarea_field(wp_unslash(isset($_POST['bio']) ? $_POST['bio'] : '')), 0, 400));
    if (!empty($_POST['site_show'])) {
        delete_user_meta($uid, 'petgo_site_hide');
        update_user_meta($uid, 'petgo_site_show', 1);
    } else {
        update_user_meta($uid, 'petgo_site_hide', 1);
        delete_user_meta($uid, 'petgo_site_show');
    }
    if (function_exists('petgo_site_flush_cache')) {
        petgo_site_flush_cache();
    }
}

/* при входе в кабинет: «Добавьте фото и напишите о себе» — пока не заполнено (можно отложить) */
add_action('petgo_app_top', function () {
    $u = wp_get_current_user();
    if (!$u || !$u->ID || !petgo_staff_site_checked($u)) {
        return;
    }
    $pg = isset($_GET['pg']) ? sanitize_key(wp_unslash($_GET['pg'])) : '';
    if ($pg !== '' && $pg !== 'home' && $pg !== 'orders') {
        return;
    }
    $av  = is_array(get_user_meta($u->ID, 'petgo_avatar', true));
    $bio = trim((string) get_user_meta($u->ID, 'petgo_bio', true)) !== '';
    if ($av && $bio) {
        return;
    }
    $need = !$av && !$bio ? 'Добавьте фото и напишите о себе' : (!$av ? 'Добавьте своё фото' : 'Напишите пару слов о себе');
    echo '<div class="pgc-card pgc-spcall" data-pgc-later="sp' . (int) $u->ID . '" hidden><div class="pgc-spcall-h"><b>' . esc_html($need) . '</b><small>Клиенты видят вас на сайте PetGo: фото, имя и «О себе». Можно сделать позже.</small></div>' . petgo_sp_rules() . '<div class="pgc-btns"><button type="button" class="pgc-btn" data-open="pgc-m-prof">' . petgo_ic('edit') . 'Заполнить профиль</button><button type="button" class="pgc-btn sec" data-later>Позже</button></div><!--/spcall--></div>';
});

/* ============================================================
   42.10 ПОДТВЕРЖДЁННАЯ ЗООНЯНЯ
   Синяя галочка на сайте — только у тех, кого подтвердил владелец или админ (владелец подтверждён сразу).
   После первого выполненного заказа зооняни на главной админки появляется вопрос: «Подтвердить» или «Не подходит».
   «Не подходит» — зооняня отключается и пропадает с сайта (вернуть можно в карточке сотрудника).
   ============================================================ */
function petgo_staff_verified($u) {
    if (!$u || !$u->ID) {
        return false;
    }
    return petgo_role_of($u) === 'owner' || (bool) get_user_meta($u->ID, 'petgo_verified', true);
}

/* выполненные заказы каждого сотрудника — одним запросом */
function petgo_done_counts() {
    static $d = null;
    if ($d !== null) {
        return $d;
    }
    global $wpdb;
    $d = array();
    foreach ((array) $wpdb->get_results("SELECT n.meta_value uid, COUNT(*) c FROM {$wpdb->postmeta} n JOIN {$wpdb->postmeta} s ON s.post_id=n.post_id AND s.meta_key='_status' AND s.meta_value IN ('done','confirmed') JOIN {$wpdb->posts} p ON p.ID=n.post_id AND p.post_type='petgo_order' AND p.post_status='publish' WHERE n.meta_key='_nanny' GROUP BY n.meta_value") as $r) { // phpcs:ignore
        $d[(int) $r->uid] = (int) $r->c;
    }
    return $d;
}

/* кнопки в карточке сотрудника */
function petgo_verify_box($u) {
    if (!petgo_can('admin') || !$u || petgo_role_of($u) === 'owner') {
        return '';
    }
    if (petgo_staff_verified($u)) {
        return '<div class="pgc-vfy ok"><span class="pgc-vfy-ic">' . petgo_vfy_svg() . '</span><span><b>Подтверждённая зооняня</b><small>На сайте рядом с именем синяя галочка</small></span>' . petgo_btn_form('nn_verify', array('uid' => $u->ID, 'do' => 'off'), 'Снять', 'pgc-btn sec sm', 'Снять подтверждение? Галочка на сайте пропадёт.') . '</div>';
    }
    $dc = petgo_done_counts();
    $n  = isset($dc[$u->ID]) ? $dc[$u->ID] : 0;
    return '<div class="pgc-vfy"><span><b>Зооняня не подтверждена</b><small>' . esc_html($n ? 'Выполнено заказов: ' . $n . '. Если всё хорошо — подтвердите, на сайте появится синяя галочка.' : 'Подтвердите после первого хорошего заказа — на сайте появится синяя галочка.') . '</small></span><div class="pgc-vfy-b">' . petgo_btn_form('nn_verify', array('uid' => $u->ID, 'do' => 'ok'), 'Подтвердить', 'pgc-btn sm') . petgo_btn_form('nn_verify', array('uid' => $u->ID, 'do' => 'no'), 'Не подходит', 'pgc-btn red sm', 'Зооняня не подходит? Она будет отключена и пропадёт с сайта.') . '</div></div>';
}

function petgo_vfy_svg() {
    return '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="11" fill="#1d9bf0"/><path d="M7 12.5l3.2 3.2L17 9" fill="none" stroke="#fff" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>';
}

add_action('admin_post_petgo_nn_verify', function () {
    petgo_guard('admin');
    $uid = (int) petgo_p('uid');
    $u   = get_userdata($uid);
    $do  = (string) petgo_p('do');
    if (!$u || petgo_role_of($u) === 'owner' || !petgo_can_manage($u)) {
        petgo_fail('err_na');
    }
    if ($do === 'ok') {
        update_user_meta($uid, 'petgo_verified', time());
        delete_user_meta($uid, 'petgo_vfy_no');
        petgo_audit('nn_verify', 'Подтвердил зооняню «' . $u->display_name . '»');
    } elseif ($do === 'no') {
        delete_user_meta($uid, 'petgo_verified');
        update_user_meta($uid, 'petgo_vfy_no', time());
        update_user_meta($uid, 'petgo_disabled', 1);
        update_user_meta($uid, 'petgo_site_hide', 1);
        petgo_audit('nn_verify', 'Зооняня «' . $u->display_name . '» не подходит — отключена и убрана с сайта');
    } else {
        delete_user_meta($uid, 'petgo_verified');
        petgo_audit('nn_verify', 'Снял подтверждение с зооняни «' . $u->display_name . '»');
    }
    if (function_exists('petgo_site_flush_cache')) {
        petgo_site_flush_cache();
    }
    petgo_flash(petgo_t('ok_saved'));
    $ref = wp_get_referer();
    wp_safe_redirect($ref ? $ref : petgo_page_url(array('pg' => 'staff')));
    exit;
});

/* главная админки: зооняни, которые выполнили первый заказ и ждут подтверждения */
add_action('petgo_app_top', function () {
    if (!petgo_can('admin')) {
        return;
    }
    $pg = isset($_GET['pg']) ? sanitize_key(wp_unslash($_GET['pg'])) : '';
    if ($pg !== '' && $pg !== 'home') {
        return;
    }
    $dc = petgo_done_counts();
    foreach (petgo_nannies() as $u) {
        if (empty($dc[$u->ID]) || petgo_staff_verified($u) || get_user_meta($u->ID, 'petgo_disabled', true) || get_user_meta($u->ID, 'petgo_vfy_no', true)) {
            continue;
        }
        echo '<div class="pgc-card pgc-vfycall">' . petgo_av(petgo_user_avatar_url($u->ID), $u->display_name, 'md') . '<span class="pgc-vfycall-t"><b>' . esc_html('Первый заказ выполнен: ' . $u->display_name) . '</b><small>Всё хорошо? Подтвердите зооняню — на сайте появится синяя галочка. Не подходит — уберём её.</small></span><div class="pgc-vfy-b">' . petgo_btn_form('nn_verify', array('uid' => $u->ID, 'do' => 'ok'), 'Подтвердить', 'pgc-btn sm') . petgo_btn_form('nn_verify', array('uid' => $u->ID, 'do' => 'no'), 'Не подходит', 'pgc-btn red sm', 'Зооняня не подходит? Она будет отключена и пропадёт с сайта.') . '</div></div>';
    }
});

/* ============================================================
   42.12 ПОРЯДОК ЗООНЯНЬ
   Владелец или админ перетаскивает сотрудников в «Сотрудниках» (на телефоне — зажать и тянуть,
   на компьютере — потянуть за ⋮⋮). В том же порядке зооняни стоят на сайте, по нему же места №1, №2…
   Пока порядок не задан — как раньше: сначала с фото, потом по заказам и отзывам.
   ============================================================ */
function petgo_staff_rank_saved() {
    $r = get_option('petgo_staff_rank', array());
    return is_array($r) ? array_values(array_unique(array_map('intval', $r))) : array();
}

/* пользователи по порядку: сохранённый порядок → порядок на сайте → остальные по выполненным заказам */
function petgo_staff_ranked($users) {
    $by = array();
    foreach ($users as $u) {
        $by[(int) $u->ID] = $u;
    }
    $out = array();
    /* 42.29: порядок считается автоматически по очкам рейтинга, ручной порядок больше не используется */
    if (function_exists('petgo_site_nannies')) {
        foreach (petgo_site_nannies() as $n) {
            if (isset($by[$n['id']]) && !isset($out[$n['id']])) {
                $out[$n['id']] = $by[$n['id']];
            }
        }
    }
    $rest = array_diff_key($by, $out);
    $dc   = petgo_done_counts();
    uasort($rest, function ($a, $b) use ($dc) {
        return (isset($dc[$b->ID]) ? $dc[$b->ID] : 0) - (isset($dc[$a->ID]) ? $dc[$a->ID] : 0);
    });
    return array_values($out + $rest);
}

add_action('wp_ajax_petgo_staff_order', function () {
    check_ajax_referer('petgo_act');
    if (!petgo_can('admin')) {
        wp_send_json_error(null, 403);
    }
    $vis = array_values(array_filter(array_map('intval', (array) (isset($_POST['ids']) ? wp_unslash($_POST['ids']) : array()))));
    $all = array();
    foreach (petgo_staff_ranked(array_merge((array) petgo_staff_users(), (array) get_users(array('role' => 'administrator', 'number' => 20)))) as $u) {
        $all[] = (int) $u->ID;
    }
    /* показанные (например, только «Зооняни») встают на свои места, остальные не двигаются */
    $pos = array();
    foreach ($vis as $id) {
        $p = array_search($id, $all, true);
        if ($p !== false) {
            $pos[] = $p;
        }
    }
    sort($pos);
    $vis = array_values(array_filter($vis, function ($id) use ($all) {
        return in_array($id, $all, true);
    }));
    foreach ($pos as $i => $p) {
        if (isset($vis[$i])) {
            $all[$p] = $vis[$i];
        }
    }
    update_option('petgo_staff_rank', array_values(array_unique($all)), false);
    if (function_exists('petgo_audit')) {
        petgo_audit('staff_order', 'Изменил порядок зоонянь');
    }
    if (function_exists('petgo_site_flush_cache')) {
        petgo_site_flush_cache();
    }
    wp_send_json_success();
});
