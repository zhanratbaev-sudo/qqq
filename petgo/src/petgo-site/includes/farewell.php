<?php
/**
 * 42.23: «Goodbye for now, Cha» — отдельная страница-книга petgo.kz/?petgo=for-cha (и /for-cha/ при ЧПУ).
 * Статичная страница из папки farewell/ отдаётся как есть, без темы и меню сайта.
 */
if (!defined('ABSPATH')) {
    exit;
}

add_action('parse_request', function ($wp) {
    /* на сайте «простые» ссылки (?petgo=…), поэтому главный адрес — /?petgo=for-cha; /for-cha/ — если включат ЧПУ */
    $req = isset($wp->request) ? trim((string) $wp->request, '/') : '';
    $q   = isset($_GET['petgo']) ? sanitize_key(wp_unslash($_GET['petgo'])) : '';
    if ($req !== 'for-cha' && $q !== 'for-cha' && !isset($_GET['for-cha'])) {
        return;
    }
    $file = dirname(__DIR__) . '/farewell/index.html';
    if (!is_readable($file)) {
        return;
    }
    $html = (string) file_get_contents($file);
    $base = plugins_url('farewell/', PETGO_SITE_FILE);
    $ver  = rawurlencode(PETGO_SITE_VER);
    $html = str_replace('?v=2.0.0', '?v=' . $ver, $html);
    $html = preg_replace('/<head>/', '<head>' . "\n" . '<base href="' . esc_url($base) . '">', $html, 1);
    status_header(200);
    header('Content-Type: text/html; charset=utf-8');
    header('X-Robots-Tag: noindex, nofollow');
    header('Cache-Control: public, max-age=600');
    echo $html;
    exit;
}, 0);
