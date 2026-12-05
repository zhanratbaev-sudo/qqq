<?php
if (!defined('ABSPATH')) {
    exit;
}

/* ============================================================
   42.9 ПРОФИЛЬ ДЛЯ САЙТА
   Фото, «О себе» и «Показывать меня на сайте» — у каждого сотрудника в своём профиле.
   Няни на сайте видны всегда (пока не сняли галочку). Владелец — тоже, по умолчанию (можно выключить в профиле).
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
    $h  .= '<input type="hidden" name="site_f" value="1"><label class="pgc-ck"><input type="checkbox" name="site_show" value="1"' . checked(petgo_staff_site_checked($u), true, false) . '> <span>Показывать меня на сайте как няню' . ($r !== 'nanny' ? ' — мои заказы и отзывы тоже видны' : '') . '</span></label></div>';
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
    echo '<div class="pgc-card pgc-spcall" data-pgc-later="sp' . (int) $u->ID . '" hidden><div class="pgc-spcall-h"><b>' . esc_html($need) . '</b><small>Клиенты видят вас на сайте PetGo: фото, имя и «О себе». Можно сделать позже.</small></div>' . petgo_sp_rules() . '<div class="pgc-btns"><button type="button" class="pgc-btn" data-open="pgc-m-prof">' . petgo_ic('edit') . 'Заполнить профиль</button><button type="button" class="pgc-btn sec" data-later>Позже</button></div></div>';
});
