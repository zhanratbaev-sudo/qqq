<?php
if (!defined('ABSPATH')) {
    exit;
}

/* ============================================================
   НАСТРОЙКИ: «Настройки» → «PetGo Обновления»
   Репозиторий, токен (только чтение), адрес и секрет сигнала, автообновление,
   таблица «установлено / в GitHub», кнопки «Проверить» и «Обновить всё», журнал.
   ============================================================ */
add_action('admin_menu', function () {
    add_options_page('PetGo Обновления', 'PetGo Обновления', 'update_plugins', 'petgo-updater', 'petgo_upd_page');
});

add_filter('plugin_action_links_' . plugin_basename(PETGO_UPD_FILE), function ($l) {
    array_unshift($l, '<a href="' . esc_url(admin_url('options-general.php?page=petgo-updater')) . '">Настройки</a>');
    return $l;
});

function petgo_upd_page() {
    if (!current_user_can('update_plugins')) {
        return;
    }
    $repo = petgo_upd_repo();
    $tok  = (string) petgo_upd_opt('token');
    $m    = $repo !== '' ? petgo_upd_manifest() : null;
    $inst = $repo !== '' ? petgo_upd_installed() : array();
    $msg  = isset($_GET['m']) ? sanitize_text_field(wp_unslash($_GET['m'])) : '';
    echo '<div class="wrap"><h1>PetGo Обновления</h1>';
    if ($msg !== '') {
        echo '<div class="notice notice-info"><p>' . esc_html($msg) . '</p></div>';
    }

    /* состояние */
    echo '<h2>Версии</h2>';
    if ($m === null) {
        echo '<p>Укажите репозиторий ниже.</p>';
    } elseif (is_wp_error($m)) {
        echo '<div class="notice notice-error inline"><p>' . esc_html($m->get_error_message()) . '</p></div>';
    } else {
        echo '<p>Последний выпуск в GitHub: <b>' . esc_html($m['release']) . '</b> · ' . esc_html($m['date'] ? wp_date('d.m.Y H:i', strtotime($m['date'])) : '') . ' · проверено ' . esc_html(human_time_diff((int) $m['at'])) . ' назад</p>';
        echo '<table class="widefat striped" style="max-width:900px"><thead><tr><th>Плагин</th><th>На сайте</th><th>В GitHub</th><th>Состояние</th></tr></thead><tbody>';
        foreach ($m['plugins'] as $p) {
            $have = isset($inst[$p['file']]) ? $inst[$p['file']] : '';
            $st   = $have === '' ? 'не установлен' : (version_compare($p['version'], $have, '>') ? '<b style="color:#b45309">есть обновление</b>' : '<span style="color:#15803d">✓ актуален</span>');
            echo '<tr><td>' . esc_html($p['name']) . '</td><td>' . esc_html($have !== '' ? $have : '—') . '</td><td>' . esc_html($p['version']) . '</td><td>' . wp_kses_post($st) . '</td></tr>';
        }
        echo '</tbody></table>';
        if ($m['notes'] !== '') {
            echo '<details style="margin-top:10px;max-width:900px"><summary>Что нового в ' . esc_html($m['release']) . '</summary><pre style="white-space:pre-wrap;background:#fff;padding:12px;border:1px solid #ddd">' . esc_html($m['notes']) . '</pre></details>';
        }
    }
    echo '<p><form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="display:inline">' . wp_nonce_field('petgo_upd', '_wpnonce', true, false) . '<input type="hidden" name="action" value="petgo_upd_check"><button class="button">Проверить сейчас</button></form> ';
    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="display:inline">' . wp_nonce_field('petgo_upd', '_wpnonce', true, false) . '<input type="hidden" name="action" value="petgo_upd_now"><button class="button button-primary">Обновить всё сейчас</button></form></p>';

    /* настройки */
    echo '<h2>Подключение к GitHub</h2><form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">' . wp_nonce_field('petgo_upd', '_wpnonce', true, false) . '<input type="hidden" name="action" value="petgo_upd_save"><table class="form-table">';
    echo '<tr><th>Репозиторий</th><td><input class="regular-text" name="repo" value="' . esc_attr($repo) . '" placeholder="имя-аккаунта/petgo-plugins"><p class="description">Где лежат плагины PetGo.</p></td></tr>';
    echo '<tr><th>Токен GitHub</th><td><input class="regular-text" type="password" name="token" value="" autocomplete="new-password" placeholder="' . esc_attr($tok !== '' ? 'сохранён: ••••' . substr($tok, -4) . ' — пусто, чтобы не менять' : 'github_pat_…') . '"><p class="description">Нужен для приватного репозитория: Fine-grained token, доступ только к этому репозиторию, право «Contents: Read-only».</p></td></tr>';
    echo '<tr><th>Автообновление</th><td><label><input type="checkbox" name="auto" value="1"' . checked((bool) petgo_upd_opt('auto', 1), true, false) . '> Ставить новые версии сразу по сигналу GitHub (и при автообновлении WordPress)</label></td></tr>';
    echo '</table><p><button class="button button-primary">Сохранить</button></p></form>';

    echo '<h2>Сигнал от GitHub (webhook)</h2><table class="form-table">';
    echo '<tr><th>Payload URL</th><td><code>' . esc_html(petgo_upd_hook_url()) . '</code></td></tr>';
    echo '<tr><th>Content type</th><td><code>application/json</code></td></tr>';
    echo '<tr><th>Secret</th><td><code style="user-select:all">' . esc_html(petgo_upd_secret()) . '</code> <form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="display:inline">' . wp_nonce_field('petgo_upd', '_wpnonce', true, false) . '<input type="hidden" name="action" value="petgo_upd_secret"><button class="button-link" onclick="return confirm(\'Создать новый секрет? Его нужно будет заменить и в GitHub.\')">создать новый</button></form></td></tr>';
    echo '<tr><th>События</th><td>«Let me select individual events» → только <b>Releases</b>.</td></tr></table>';

    /* журнал */
    echo '<h2>Журнал</h2><table class="widefat striped" style="max-width:900px"><tbody>';
    $log = get_option('petgo_upd_log', array());
    if (!$log) {
        echo '<tr><td>Пока пусто.</td></tr>';
    }
    foreach ((array) $log as $l) {
        echo '<tr><td style="width:140px;white-space:nowrap">' . esc_html(wp_date('d.m.Y H:i', (int) $l['t'])) . '</td><td' . ($l['ok'] ? '' : ' style="color:#b91c1c"') . '>' . esc_html($l['m']) . '</td></tr>';
    }
    echo '</tbody></table></div>';
}

function petgo_upd_admin_guard() {
    if (!current_user_can('update_plugins')) {
        wp_die('403', '', array('response' => 403));
    }
    check_admin_referer('petgo_upd');
}

function petgo_upd_back($msg) {
    wp_safe_redirect(add_query_arg(array('page' => 'petgo-updater', 'm' => rawurlencode($msg)), admin_url('options-general.php')));
    exit;
}

add_action('admin_post_petgo_upd_save', function () {
    petgo_upd_admin_guard();
    petgo_upd_set('repo', trim(sanitize_text_field(wp_unslash($_POST['repo'] ?? ''))));
    $t = trim(sanitize_text_field(wp_unslash($_POST['token'] ?? '')));
    if ($t !== '') {
        petgo_upd_set('token', $t);
    }
    petgo_upd_set('auto', !empty($_POST['auto']) ? 1 : 0);
    delete_site_transient('petgo_upd_manifest');
    $m = petgo_upd_manifest(true);
    petgo_upd_back(is_wp_error($m) ? 'Сохранено, но: ' . $m->get_error_message() : 'Сохранено. Связь с GitHub есть, выпуск ' . $m['release'] . '.');
});

add_action('admin_post_petgo_upd_check', function () {
    petgo_upd_admin_guard();
    $m = petgo_upd_manifest(true);
    delete_site_transient('update_plugins');
    wp_update_plugins();
    petgo_upd_back(is_wp_error($m) ? $m->get_error_message() : 'Проверено: выпуск ' . $m['release'] . ', обновлений: ' . count(petgo_upd_pending()) . '.');
});

add_action('admin_post_petgo_upd_now', function () {
    petgo_upd_admin_guard();
    $done = petgo_upd_run('вручную');
    petgo_upd_back($done ? 'Обновлено: ' . implode(', ', $done) . '.' : 'Обновлять нечего или была ошибка — см. журнал.');
});

add_action('admin_post_petgo_upd_secret', function () {
    petgo_upd_admin_guard();
    petgo_upd_set('secret', wp_generate_password(40, false));
    petgo_upd_back('Новый секрет создан — вставьте его в настройках webhook в GitHub.');
});
