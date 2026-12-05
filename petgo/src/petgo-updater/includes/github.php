<?php
if (!defined('ABSPATH')) {
    exit;
}

/* ============================================================
   GITHUB: последний выпуск (release) и его опись manifest.json
   В каждом выпуске лежат архивы плагинов и manifest.json:
   { "release": "petgo-2026.12.05-1", "date": "…", "notes": "…",
     "plugins": [ { "slug": "petgo-cabinet", "file": "petgo-cabinet/petgo-cabinet.php", "name": "PetGo Кабинет",
                    "version": "41.0.0", "asset": "petgo-cabinet-41.0.0.zip", "sha256": "…", "changes": "…" }, … ] }
   Порядок в списке = порядок обновления (Кабинет первым — остальные от него зависят).
   ============================================================ */

function petgo_upd_opt($k, $d = '') {
    $o = get_option('petgo_upd', array());
    return is_array($o) && isset($o[$k]) ? $o[$k] : $d;
}

function petgo_upd_set($k, $v) {
    $o     = get_option('petgo_upd', array());
    $o     = is_array($o) ? $o : array();
    $o[$k] = $v;
    update_option('petgo_upd', $o, false);
}

/* журнал: последние 60 событий */
function petgo_upd_log($msg, $ok = true) {
    $l = get_option('petgo_upd_log', array());
    $l = is_array($l) ? $l : array();
    array_unshift($l, array('t' => time(), 'm' => mb_substr((string) $msg, 0, 500), 'ok' => $ok ? 1 : 0));
    update_option('petgo_upd_log', array_slice($l, 0, 60), false);
}

/* репозиторий с выпусками PetGo (закрытый: нужен токен «только чтение») */
define('PETGO_UPD_REPO', 'zhanratbaev-sudo/Petgo.kz');
define('PETGO_UPD_TAG', 'petgo-');

function petgo_upd_repo() {
    $r = trim((string) petgo_upd_opt('repo', PETGO_UPD_REPO));
    $r = $r !== '' ? $r : PETGO_UPD_REPO;
    return preg_match('~^[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+$~', $r) ? $r : '';
}

function petgo_upd_headers($accept = 'application/vnd.github+json') {
    $h = array('Accept' => $accept, 'User-Agent' => 'PetGo-Updater/' . PETGO_UPD_VER, 'X-GitHub-Api-Version' => '2022-11-28');
    $t = trim((string) petgo_upd_opt('token'));
    if ($t !== '') {
        $h['Authorization'] = 'Bearer ' . $t;
    }
    return $h;
}

function petgo_upd_api($path, $etag = '', &$new_etag = null) {
    $h = petgo_upd_headers();
    if ($etag !== '') {
        $h['If-None-Match'] = $etag;
    }
    $r = wp_remote_get('https://api.github.com' . $path, array('timeout' => 20, 'headers' => $h));
    if (is_wp_error($r)) {
        return new WP_Error('net', 'Нет связи с GitHub: ' . $r->get_error_message());
    }
    $code     = (int) wp_remote_retrieve_response_code($r);
    $new_etag = (string) wp_remote_retrieve_header($r, 'etag');
    if ($code === 304) {
        return 304;
    }
    if ($code === 401 || $code === 403) {
        return new WP_Error('auth', 'GitHub не пустил (' . $code . '): ' . ($code === 403 ? 'слишком частые запросы или нет доступа' : 'проверьте токен') . '.');
    }
    if ($code === 404) {
        return new WP_Error('404', trim((string) petgo_upd_opt('token')) === '' ? 'Нужен токен GitHub: вставьте его в «Настройки → PetGo Обновления».' : 'GitHub не нашёл репозиторий: проверьте, что токену дан доступ к ' . petgo_upd_repo() . '.');
    }
    if ($code !== 200) {
        return new WP_Error('http', 'GitHub ответил ' . $code . '.');
    }
    $j = json_decode((string) wp_remote_retrieve_body($r), true);
    return is_array($j) ? $j : new WP_Error('json', 'Ответ GitHub не распознан.');
}

/* скачать файл выпуска. Приватный репозиторий: сначала GitHub (с токеном), потом ссылка-перенаправление — уже без токена */
function petgo_upd_asset($asset_id, $to_file = '') {
    $repo = petgo_upd_repo();
    $r    = wp_remote_get('https://api.github.com/repos/' . $repo . '/releases/assets/' . (int) $asset_id, array('timeout' => 30, 'redirection' => 0, 'headers' => petgo_upd_headers('application/octet-stream')));
    if (is_wp_error($r)) {
        return new WP_Error('net', 'Нет связи с GitHub: ' . $r->get_error_message());
    }
    $code = (int) wp_remote_retrieve_response_code($r);
    $args = array('timeout' => 120);
    if ($to_file !== '') {
        $args['stream']   = true;
        $args['filename'] = $to_file;
    }
    if ($code >= 300 && $code < 400) {
        $loc = (string) wp_remote_retrieve_header($r, 'location');
        if ($loc === '' || strpos($loc, 'https://') !== 0) {
            return new WP_Error('redir', 'GitHub не дал ссылку на файл.');
        }
        $r = wp_remote_get($loc, $args);
        if (is_wp_error($r)) {
            return new WP_Error('net', 'Файл не скачался: ' . $r->get_error_message());
        }
        $code = (int) wp_remote_retrieve_response_code($r);
    } elseif ($code === 200 && $to_file !== '') {
        file_put_contents($to_file, (string) wp_remote_retrieve_body($r)); // phpcs:ignore
    }
    if ($code !== 200) {
        return new WP_Error('http', 'Файл не скачался (код ' . $code . ').');
    }
    return $to_file !== '' ? $to_file : (string) wp_remote_retrieve_body($r);
}

/* последний выпуск PetGo (теги petgo-…) и его опись.
   Кэш 10 минут; запрос с ETag — если на GitHub ничего нового, ответ 304 и лимиты GitHub не тратятся. */
function petgo_upd_manifest($fresh = false) {
    if (!$fresh) {
        $c = get_site_transient('petgo_upd_manifest');
        if (is_array($c) && !empty($c['err'])) {
            return new WP_Error('cached', $c['err']);
        }
        if (is_array($c) && isset($c['release'])) {
            return $c;
        }
    }
    $repo  = petgo_upd_repo();
    $saved = get_option('petgo_upd_mf', array());
    $saved = is_array($saved) && isset($saved['m']['release']) && $saved['repo'] === $repo ? $saved : array();
    $etag  = '';
    $list  = petgo_upd_api('/repos/' . $repo . '/releases?per_page=30', $saved ? (string) $saved['etag'] : '', $etag);
    if ($list === 304 && $saved) {
        $out       = $saved['m'];
        $out['at'] = time();
        set_site_transient('petgo_upd_manifest', $out, 10 * MINUTE_IN_SECONDS);
        return $out;
    }
    if (is_wp_error($list) || !is_array($list)) {
        $e = is_wp_error($list) ? $list : new WP_Error('json', 'Ответ GitHub не распознан.');
        if ($saved) {
            /* GitHub недоступен — работаем с прошлой описью */
            set_site_transient('petgo_upd_manifest', $saved['m'], 10 * MINUTE_IN_SECONDS);
            return $saved['m'];
        }
        set_site_transient('petgo_upd_manifest', array('err' => $e->get_error_message()), 10 * MINUTE_IN_SECONDS);
        return $e;
    }
    $rel = null;
    foreach ($list as $x) {
        if (is_array($x) && empty($x['draft']) && empty($x['prerelease']) && strpos((string) $x['tag_name'], PETGO_UPD_TAG) === 0) {
            $rel = $x;
            break;
        }
    }
    if (!$rel) {
        $e = new WP_Error('404', 'В репозитории ' . $repo . ' пока нет выпусков PetGo.');
        set_site_transient('petgo_upd_manifest', array('err' => $e->get_error_message()), 10 * MINUTE_IN_SECONDS);
        return $e;
    }
    if ($saved && $saved['m']['release'] === (string) $rel['tag_name']) {
        $out = $saved['m'];
    } else {
        $out = petgo_upd_parse_release($rel);
        if (is_wp_error($out)) {
            set_site_transient('petgo_upd_manifest', array('err' => $out->get_error_message()), 10 * MINUTE_IN_SECONDS);
            return $out;
        }
    }
    $out['at'] = time();
    update_option('petgo_upd_mf', array('repo' => $repo, 'etag' => $etag, 'm' => $out), false);
    set_site_transient('petgo_upd_manifest', $out, 10 * MINUTE_IN_SECONDS);
    return $out;
}

function petgo_upd_parse_release($rel) {
    $assets = array();
    foreach ((array) $rel['assets'] as $a) {
        $assets[(string) $a['name']] = (int) $a['id'];
    }
    if (empty($assets['manifest.json'])) {
        return new WP_Error('mf', 'В выпуске ' . $rel['tag_name'] . ' нет manifest.json.');
    }
    $raw = petgo_upd_asset($assets['manifest.json']);
    if (is_wp_error($raw)) {
        return $raw;
    }
    $m = json_decode($raw, true);
    if (!is_array($m) || empty($m['plugins']) || !is_array($m['plugins'])) {
        return new WP_Error('mf', 'manifest.json не распознан.');
    }
    $out = array('release' => (string) $rel['tag_name'], 'date' => (string) $rel['published_at'], 'notes' => isset($m['notes']) ? (string) $m['notes'] : (string) $rel['body'], 'plugins' => array(), 'at' => time());
    foreach ($m['plugins'] as $p) {
        if (!is_array($p) || empty($p['slug']) || empty($p['file']) || empty($p['version']) || empty($p['asset']) || empty($assets[$p['asset']])) {
            continue;
        }
        if (!preg_match('~^[a-z0-9-]+/[a-z0-9-]+\.php$~', (string) $p['file']) || !preg_match('~^[a-f0-9]{64}$~', (string) $p['sha256'])) {
            continue;
        }
        $out['plugins'][] = array(
            'slug' => sanitize_key($p['slug']), 'file' => (string) $p['file'], 'name' => isset($p['name']) ? (string) $p['name'] : $p['slug'],
            'version' => (string) $p['version'], 'asset' => (string) $p['asset'], 'id' => $assets[$p['asset']], 'sha256' => (string) $p['sha256'],
            'changes' => isset($p['changes']) ? (string) $p['changes'] : '',
        );
    }
    return $out;
}
