<?php
if (!defined('ABSPATH')) {
    exit;
}

/* ============================================================
   42.34 БЫСТРЫЕ ФОТО
   Большие картинки из «Медиафайлов» (PNG по 2–3 МБ) на сайте показываются уменьшенной копией WebP
   (или JPEG, если сервер не умеет WebP) — в 10–20 раз легче, грузятся сразу даже при слабом интернете.
   Копии лежат в uploads/petgo-fast/ и делаются один раз; оригинал не меняется.
   Фото зоонянь — обычные файлы в uploads/petgo-pub/ (без запуска WordPress на каждое фото).
   ============================================================ */

function petgo_site_fast_dir($sub) {
    $ud = wp_upload_dir();
    return array(wp_normalize_path($ud['basedir'] . '/' . $sub), $ud['baseurl'] . '/' . $sub);
}

/* сколько копий можно сделать за один показ страницы (остальные — при следующих) */
function petgo_site_fast_budget() {
    static $n = 10;
    return $n-- > 0;
}

function petgo_site_fast_editor_mime() {
    static $m = null;
    if ($m === null) {
        $m = wp_image_editor_supports(array('mime_type' => 'image/webp')) ? 'image/webp' : 'image/jpeg';
    }
    return $m;
}

/* адрес картинки из uploads → адрес уменьшенной копии шириной до $w (если не получилось — исходный адрес) */
function petgo_site_fast($u, $w = 1200) {
    $u = (string) $u;
    if ($u === '' || strpos($u, 'art:') === 0 || !preg_match('~\.(png|jpe?g|webp)(\?.*)?$~i', $u)) {
        return $u;
    }
    $ud   = wp_upload_dir();
    $path = (string) wp_parse_url($u, PHP_URL_PATH);
    $bp   = rtrim((string) wp_parse_url($ud['baseurl'], PHP_URL_PATH), '/');
    if ($bp === '' || strpos($path, $bp . '/') !== 0) {
        return $u;
    }
    $rel = rawurldecode(substr($path, strlen($bp) + 1));
    if (strpos($rel, '..') !== false || strpos($rel, 'petgo/') === 0 || strpos($rel, 'petgo-fast/') === 0) {
        return $u;
    }
    $src = wp_normalize_path($ud['basedir'] . '/' . $rel);
    if (!is_file($src)) {
        return $u;
    }
    $mt   = filemtime($src);
    $mime = petgo_site_fast_editor_mime();
    $ext  = $mime === 'image/webp' ? 'webp' : 'jpg';
    $name = substr(md5($rel . '|' . $mt . '|' . (int) $w), 0, 12) . '-' . (int) $w . '.' . $ext;
    list($dir, $url) = petgo_site_fast_dir('petgo-fast');
    $dst = $dir . '/' . $name;
    if (is_file($dst)) {
        return $url . '/' . $name;
    }
    /* картинка и так лёгкая — оставить как есть */
    if (filesize($src) < 180 * 1024) {
        return $u;
    }
    if (!petgo_site_fast_budget()) {
        return $u;
    }
    if (!is_dir($dir)) {
        wp_mkdir_p($dir);
    }
    $ed = wp_get_image_editor($src);
    if (is_wp_error($ed)) {
        return $u;
    }
    $sz = $ed->get_size();
    if (!empty($sz['width']) && $sz['width'] > $w) {
        $ed->resize($w, null, false);
    }
    $ed->set_quality(78);
    $r = $ed->save($dst, $mime);
    if (is_wp_error($r) || !is_file($dst)) {
        return $u;
    }
    /* копия вышла не меньше оригинала — не нужна */
    if (filesize($dst) >= filesize($src)) {
        @unlink($dst); // phpcs:ignore
        return $u;
    }
    return $url . '/' . $name;
}

/* фото зооняни — обычный файл с подписью в имени; без подписи адрес не угадать */
function petgo_site_nanny_pub($uid, $file, $sig) {
    if (!function_exists('petgo_media_dir') || !function_exists('petgo_media_name_ok') || !petgo_media_name_ok($file)) {
        return '';
    }
    $src = wp_normalize_path(petgo_media_dir() . '/' . $file);
    if (!is_file($src)) {
        return '';
    }
    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    if (!in_array($ext, array('webp', 'jpg', 'jpeg', 'png'), true)) {
        return '';
    }
    list($dir, $url) = petgo_site_fast_dir('petgo-pub');
    $name = 'n' . (int) $uid . '-' . $sig . '.' . $ext;
    $dst  = $dir . '/' . $name;
    if (!is_file($dst)) {
        if (!is_dir($dir)) {
            wp_mkdir_p($dir);
            @file_put_contents($dir . '/index.php', "<?php\n// Silence is golden.\n"); // phpcs:ignore
        }
        /* старые фото этой зооняни — убрать */
        foreach ((array) glob($dir . '/n' . (int) $uid . '-*') as $old) {
            @unlink($old); // phpcs:ignore
        }
        if (!@copy($src, $dst)) { // phpcs:ignore
            return '';
        }
    }
    return $url . '/' . $name;
}

/* фото тех, кого больше нет на сайте, — удалить (раз в час) */
function petgo_site_nanny_pub_prune($ids) {
    if (get_transient('petgo_pub_prune')) {
        return;
    }
    set_transient('petgo_pub_prune', 1, HOUR_IN_SECONDS);
    list($dir) = petgo_site_fast_dir('petgo-pub');
    if (!is_dir($dir)) {
        return;
    }
    $keep = array_flip(array_map('intval', (array) $ids));
    foreach ((array) glob($dir . '/n*-*') as $f) {
        if (preg_match('~/n(\d+)-~', wp_normalize_path($f), $m) && !isset($keep[(int) $m[1]])) {
            @unlink($f); // phpcs:ignore
        }
    }
}

/* 42.34: смена языка — новая страница сразу закрыта зелёной «шторкой» (без мигания), form.js её плавно открывает */
function petgo_site_lang_cover() {
    /* 42.36: волны больше нет — новая страница открывается скелетоном, как любая другая */
    return '';
}

/* ============================================================
   42.36 РАЗМЫТОЕ ПРЕВЬЮ: крошечная копия фото (32 px) прямо в странице.
   Если интернет слабый и фото ещё грузится — видно размытое фото, потом оно становится чётким.
   ============================================================ */
function petgo_site_lqip($u) {
    static $map = array();
    $u = (string) $u;
    if ($u === '' || isset($map[$u]) || !preg_match('~\.(png|jpe?g|webp)(\?.*)?$~i', $u)) {
        return $map;
    }
    $ud   = wp_upload_dir();
    $path = (string) wp_parse_url($u, PHP_URL_PATH);
    $bp   = rtrim((string) wp_parse_url($ud['baseurl'], PHP_URL_PATH), '/');
    if ($bp === '' || strpos($path, $bp . '/') !== 0) {
        return $map;
    }
    $rel = rawurldecode(substr($path, strlen($bp) + 1));
    if (strpos($rel, '..') !== false || strpos($rel, 'petgo/') === 0) {
        return $map;
    }
    $src = wp_normalize_path($ud['basedir'] . '/' . $rel);
    if (!is_file($src)) {
        return $map;
    }
    list($dir) = petgo_site_fast_dir('petgo-fast');
    $lq = $dir . '/' . substr(md5($rel . '|' . filemtime($src)), 0, 12) . '.lq';
    if (is_file($lq)) {
        $d = (string) @file_get_contents($lq); // phpcs:ignore
        if (strpos($d, 'data:image/') === 0) {
            $map[$u] = $d;
        }
        return $map;
    }
    if (!petgo_site_fast_budget()) {
        return $map;
    }
    if (!is_dir($dir)) {
        wp_mkdir_p($dir);
    }
    $ed = wp_get_image_editor($src);
    if (is_wp_error($ed)) {
        return $map;
    }
    $ed->resize(32, null, false);
    $ed->set_quality(40);
    $mime = petgo_site_fast_editor_mime();
    $tmp  = $lq . '.' . ($mime === 'image/webp' ? 'webp' : 'jpg');
    $r    = $ed->save($tmp, $mime);
    if (is_wp_error($r) || !is_file($tmp)) {
        return $map;
    }
    $d = 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($tmp)); // phpcs:ignore
    @unlink($tmp); // phpcs:ignore
    if (strlen($d) < 3000) {
        @file_put_contents($lq, $d); // phpcs:ignore
        $map[$u] = $d;
    }
    return $map;
}

/* все превью страницы — одним скриптом после содержимого */
function petgo_site_lqip_js() {
    $m = petgo_site_lqip('');
    if (!$m) {
        return '';
    }
    return '<script>window.PG_LQ=' . wp_json_encode($m, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES) . ';</script>';
}
