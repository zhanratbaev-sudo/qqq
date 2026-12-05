<?php
if (!defined('ABSPATH')) {
    exit;
}

/* ============================================================
   ОБНОВЛЕНИЯ WORDPRESS: плагины PetGo появляются в «Обновлениях», как обычные.
   Архив скачивается из GitHub и сверяется с sha256 из описи — подменённый архив не установится.
   ============================================================ */

/* установленные плагины из описи: file => installed version */
function petgo_upd_installed() {
    if (!function_exists('get_plugins')) {
        require_once ABSPATH . 'wp-admin/includes/plugin.php';
    }
    $all = get_plugins();
    $m   = petgo_upd_manifest();
    $o   = array();
    if (is_wp_error($m)) {
        return $o;
    }
    foreach ($m['plugins'] as $p) {
        if (isset($all[$p['file']])) {
            $o[$p['file']] = (string) $all[$p['file']]['Version'];
        }
    }
    return $o;
}

/* что можно обновить — в порядке описи */
function petgo_upd_pending() {
    $m = petgo_upd_manifest();
    if (is_wp_error($m)) {
        return array();
    }
    $inst = petgo_upd_installed();
    $o    = array();
    foreach ($m['plugins'] as $p) {
        if (isset($inst[$p['file']]) && version_compare($p['version'], $inst[$p['file']], '>')) {
            $o[] = $p + array('from' => $inst[$p['file']]);
        }
    }
    return $o;
}

function petgo_upd_pkg($p) {
    return 'petgo-gh://' . (int) $p['id'] . '/' . $p['sha256'] . '/' . rawurlencode($p['asset']);
}

add_filter('pre_set_site_transient_update_plugins', function ($tr) {
    if (!is_object($tr) || petgo_upd_repo() === '') {
        return $tr;
    }
    foreach (petgo_upd_pending() as $p) {
        $tr->response[$p['file']] = (object) array(
            'id' => 'petgo/' . $p['slug'], 'slug' => $p['slug'], 'plugin' => $p['file'], 'new_version' => $p['version'],
            'url' => 'https://github.com/' . petgo_upd_repo(), 'package' => petgo_upd_pkg($p), 'icons' => array(), 'banners' => array(),
        );
        if (isset($tr->no_update[$p['file']])) {
            unset($tr->no_update[$p['file']]);
        }
    }
    return $tr;
});

/* «Посмотреть детали версии» — что изменилось */
add_filter('plugins_api', function ($res, $action, $args) {
    if ($action !== 'plugin_information' || empty($args->slug)) {
        return $res;
    }
    $m = petgo_upd_manifest();
    if (is_wp_error($m)) {
        return $res;
    }
    foreach ($m['plugins'] as $p) {
        if ($p['slug'] === $args->slug) {
            return (object) array(
                'name' => $p['name'], 'slug' => $p['slug'], 'version' => $p['version'], 'author' => 'web.for made',
                'homepage' => 'https://petgo.kz', 'last_updated' => $m['date'],
                'sections' => array('changelog' => '<h4>' . esc_html($p['version']) . ' · ' . esc_html($m['release']) . '</h4><pre style="white-space:pre-wrap">' . esc_html($p['changes'] !== '' ? $p['changes'] : $m['notes']) . '</pre>'),
            );
        }
    }
    return $res;
}, 10, 3);

/* скачивание архива с проверкой контрольной суммы */
add_filter('upgrader_pre_download', function ($reply, $package) {
    if (!is_string($package) || strpos($package, 'petgo-gh://') !== 0) {
        return $reply;
    }
    if (!preg_match('~^petgo-gh://(\d+)/([a-f0-9]{64})/(.+)$~', $package, $m)) {
        return new WP_Error('pkg', 'Неверная ссылка на архив.');
    }
    $tmp = wp_tempnam(rawurldecode($m[3]));
    $res = petgo_upd_asset((int) $m[1], $tmp);
    if (is_wp_error($res)) {
        @unlink($tmp); // phpcs:ignore
        return $res;
    }
    if (!hash_equals($m[2], (string) hash_file('sha256', $tmp))) {
        @unlink($tmp); // phpcs:ignore
        petgo_upd_log('Архив ' . rawurldecode($m[3]) . ' не совпал с контрольной суммой — не установлен.', false);
        return new WP_Error('sha', 'Архив повреждён или подменён (контрольная сумма не совпала).');
    }
    return $tmp;
}, 10, 2);

/* архив называется petgo-cabinet-41.0.0.zip, внутри — папка petgo-cabinet/: WordPress кладёт её на место старой */
add_filter('upgrader_source_selection', function ($src, $remote, $up, $extra) {
    if (empty($extra['plugin']) || !is_string($src)) {
        return $src;
    }
    $want = dirname((string) $extra['plugin']);
    $m    = petgo_upd_manifest();
    if (is_wp_error($m) || !in_array($extra['plugin'], wp_list_pluck($m['plugins'], 'file'), true)) {
        return $src;
    }
    if (basename(untrailingslashit($src)) !== $want) {
        global $wp_filesystem;
        $new = trailingslashit(dirname(untrailingslashit($src))) . $want . '/';
        if ($wp_filesystem && $wp_filesystem->move($src, $new, true)) {
            return $new;
        }
    }
    return $src;
}, 10, 4);

/* автообновление WordPress (дважды в день) тоже ставит версии PetGo, если включено */
add_filter('auto_update_plugin', function ($upd, $item) {
    if (!petgo_upd_opt('auto', 1) || empty($item->plugin)) {
        return $upd;
    }
    $m = petgo_upd_manifest();
    return !is_wp_error($m) && in_array($item->plugin, wp_list_pluck($m['plugins'], 'file'), true) ? true : $upd;
}, 10, 2);

/* ============================================================
   УСТАНОВКА СРАЗУ: по сигналу GitHub или кнопке «Обновить всё».
   По одному плагину в порядке описи; один запуск за раз.
   ============================================================ */
function petgo_upd_run($why = '') {
    if (get_transient('petgo_upd_lock')) {
        petgo_upd_log('Обновление уже идёт — пропуск (' . $why . ').');
        return array();
    }
    set_transient('petgo_upd_lock', 1, 10 * MINUTE_IN_SECONDS);
    $m = petgo_upd_manifest(true);
    if (is_wp_error($m)) {
        delete_transient('petgo_upd_lock');
        petgo_upd_log($m->get_error_message(), false);
        return array();
    }
    $todo = petgo_upd_pending();
    if (!$todo) {
        delete_transient('petgo_upd_lock');
        petgo_upd_log('Выпуск ' . $m['release'] . ': всё уже обновлено' . ($why !== '' ? ' (' . $why . ')' : '') . '.');
        return array();
    }
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/misc.php';
    require_once ABSPATH . 'wp-admin/includes/plugin.php';
    require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
    if (!WP_Filesystem()) {
        delete_transient('petgo_upd_lock');
        petgo_upd_log('Сервер не даёт записывать файлы плагинов напрямую — обновите в «Обновлениях» WordPress.', false);
        return array();
    }
    /* WordPress должен знать о новых версиях до установки */
    delete_site_transient('update_plugins');
    wp_update_plugins();
    $done = array();
    foreach ($todo as $p) {
        $was = is_plugin_active($p['file']);
        $up  = new Plugin_Upgrader(new Automatic_Upgrader_Skin());
        $r   = $up->upgrade($p['file']);
        if ($r === true) {
            if ($was && !is_plugin_active($p['file'])) {
                activate_plugin($p['file'], '', false, true);
            }
            $done[] = $p['name'] . ' ' . $p['from'] . ' → ' . $p['version'];
            petgo_upd_log('Обновлён: ' . $p['name'] . ' ' . $p['from'] . ' → ' . $p['version'] . ' (' . $m['release'] . ')');
        } else {
            $err = is_wp_error($r) ? $r->get_error_message() : implode(' ', array_map('wp_strip_all_tags', (array) $up->skin->get_upgrade_messages()));
            petgo_upd_log('Не обновился: ' . $p['name'] . ' → ' . $p['version'] . '. ' . $err, false);
            /* дальше не идём: следующие плагины могут зависеть от этого */
            break;
        }
    }
    delete_transient('petgo_upd_lock');
    wp_clean_plugins_cache();
    do_action('petgo_upd_done', $done, $m);
    return $done;
}

add_action('petgo_upd_cron', function ($why = '') {
    petgo_upd_run((string) $why);
});

/* ============================================================
   САМОПРОВЕРКА: каждые 10 минут сайт смотрит, нет ли нового выпуска.
   Если на GitHub ничего не изменилось — GitHub отвечает «без изменений» (304), это почти бесплатно.
   ============================================================ */
add_filter('cron_schedules', function ($s) {
    $s['petgo_10min'] = array('interval' => 10 * MINUTE_IN_SECONDS, 'display' => 'Каждые 10 минут (PetGo)');
    return $s;
});

add_action('init', function () {
    if (!wp_next_scheduled('petgo_upd_poll')) {
        wp_schedule_event(time() + 60, 'petgo_10min', 'petgo_upd_poll');
    }
});

add_action('petgo_upd_poll', function () {
    $m = petgo_upd_manifest(true);
    if (is_wp_error($m) || !petgo_upd_opt('auto', 1) || !petgo_upd_pending()) {
        return;
    }
    petgo_upd_run('новый выпуск ' . $m['release']);
});
