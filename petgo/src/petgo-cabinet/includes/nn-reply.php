<?php
if (!defined('ABSPATH')) {
    exit;
}

/* ============================================================
   42.15 ЗООНЯНЯ ПРИНИМАЕТ ИЛИ ОТКАЗЫВАЕТСЯ
   Заказ назначен зооняне (клиент выбрал её сам или назначил администратор) — в её приложении
   «Принять» / «Отказаться». Отказаться можно не позже чем за 12 часов до начала: позже —
   только администратор меняет зооняню. Отказалась — клиенту сразу сообщение, администраторам —
   уведомление, заказ снова ждёт, кого назначить. Заказ, который зооняня взяла сама, уже принят.
   ============================================================ */

function petgo_nn_reply_hours() {
    return (int) apply_filters('petgo_nn_reply_hours', 12);
}

/* зооняня ещё не ответила на назначенный заказ */
function petgo_nn_reply_need($oid) {
    return petgo_o($oid, 'status') === 'assigned' && get_post_meta($oid, '_nn_ask', true) && !get_post_meta($oid, '_nn_ok', true);
}

function petgo_nn_can_decline($oid) {
    return (int) petgo_o($oid, 'ts') - time() >= petgo_nn_reply_hours() * HOUR_IN_SECONDS;
}

/* заказ назначен зооняне — ждём её ответа (кроме заказов, которые она взяла сама) */
add_action('petgo_order_event', function ($oid, $ev) {
    if ($ev !== 'assigned') {
        return;
    }
    $nid = (int) petgo_o($oid, 'nanny');
    $u   = $nid ? get_userdata($nid) : null;
    if (!$u || petgo_role_of($u) !== 'nanny' || get_post_meta($oid, '_taken_by_self', true)) {
        update_post_meta($oid, '_nn_ok', time());
        delete_post_meta($oid, '_nn_ask');
        return;
    }
    update_post_meta($oid, '_nn_ask', time());
    delete_post_meta($oid, '_nn_ok');
}, 4, 2);

/* блок в окне заказа у зооняни */
function petgo_nn_reply_box($oid) {
    if (!petgo_nn_reply_need($oid) || !petgo_order_of_nanny($oid, get_current_user_id())) {
        return '';
    }
    $h  = '<div class="pgc-card pgc-nnr"><b>Новый заказ для вас</b>';
    $ok = petgo_btn_form('nn_reply', array('order' => $oid, 'do' => 'ok'), 'Принять заказ', 'pgc-btn');
    if (petgo_nn_can_decline($oid)) {
        $h .= '<p class="mu">Примите заказ или откажитесь. Отказаться можно не позже чем за ' . petgo_nn_reply_hours() . ' часов до начала — потом заказ поменять сможет только администратор.</p>';
        $h .= '<div class="pgc-nnr-b">' . $ok . petgo_btn_form('nn_reply', array('order' => $oid, 'do' => 'no'), 'Отказаться', 'pgc-btn sec', 'Отказаться от заказа? Клиент сразу получит сообщение, заказ передадут другой зооняне.') . '</div>';
    } else {
        $h .= '<p class="mu">До начала меньше ' . petgo_nn_reply_hours() . ' часов — отказаться уже нельзя. Если что-то случилось, напишите администратору.</p><div class="pgc-nnr-b">' . $ok . '</div>';
    }
    return $h . '</div>';
}

add_action('admin_post_petgo_nn_reply', function () {
    petgo_guard('worker');
    $uid = get_current_user_id();
    $oid = (int) petgo_p('order');
    $do  = (string) petgo_p('do');
    if (!petgo_order_of_nanny($oid, $uid) || petgo_o($oid, 'status') !== 'assigned') {
        petgo_flash('Этот заказ уже недоступен', false);
        petgo_back('orders');
    }
    $u    = wp_get_current_user();
    $pn   = petgo_pet_name($oid);
    $when = petgo_fmt((int) petgo_o($oid, 'ts'));
    if ($do === 'ok') {
        /* 42.18: без подписанного договора принять заказ нельзя */
        if (function_exists('petgo_nct_block') && petgo_nct_block($uid)) {
            petgo_flash('Сначала подпишите договор с PetGo (через eGov)', false);
            petgo_back('ncontract');
        }
        update_post_meta($oid, '_nn_ok', time());
        delete_post_meta($oid, '_nn_ask');
        petgo_audit('nn_reply', 'Зооняня «' . $u->display_name . '» приняла заказ №' . $oid . ' (' . $pn . ', ' . $when . ')');
        petgo_bump();
        petgo_flash('Заказ принят');
        petgo_back('orders', array('o' => $oid));
    }
    if ($do !== 'no') {
        petgo_back('orders');
    }
    if (!petgo_nn_can_decline($oid)) {
        petgo_flash('До начала меньше ' . petgo_nn_reply_hours() . ' часов — отказаться нельзя. Напишите администратору.', false);
        petgo_back('orders', array('o' => $oid));
    }
    delete_post_meta($oid, '_nanny');
    delete_post_meta($oid, '_nanny_name');
    delete_post_meta($oid, '_nn_ask');
    delete_post_meta($oid, '_nn_ok');
    update_post_meta($oid, '_status', 'new');
    add_post_meta($oid, '_nn_declined', $uid);
    petgo_audit('nn_reply', 'Зооняня «' . $u->display_name . '» отказалась от заказа №' . $oid . ' (' . $pn . ', ' . $when . ')');
    /* клиенту — сразу */
    $cid = (int) get_post_meta((int) petgo_o($oid, 'pet'), '_client', true);
    if ($cid && function_exists('petgo_cl_sys')) {
        petgo_cl_sys($cid, sprintf('Зооняня %s не сможет прийти %s (%s). Мы уже подбираем другую зооняню и сразу сообщим, кто придёт.', $u->display_name, $when, $pn));
    }
    /* администраторам — назначить другую */
    petgo_push_notify(petgo_push_users(array('owner', 'admin', 'manager')), 'Зооняня отказалась от заказа', $u->display_name . ' · ' . $pn . ' · ' . $when . ' — назначьте другую зооняню', petgo_page_url(array('pg' => 'orders', 'o' => $oid)));
    do_action('petgo_order_event', $oid, 'declined');
    petgo_bump();
    petgo_flash('Вы отказались от заказа. Клиент и администратор уже знают.');
    petgo_back('orders');
});
