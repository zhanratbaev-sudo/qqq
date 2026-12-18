<?php
/**
 * 42.25: обучение нянь — презентация «как пользоваться приложением» + безопасность + тест.
 * Отдельная страница petgo.kz/?petgo=obuchenie (также ?petgo=training и /obuchenie/ при ЧПУ).
 * Статичная страница из папки training/ отдаётся как есть, без темы и меню сайта.
 */
if (!defined('ABSPATH')) {
    exit;
}

add_action('parse_request', function ($wp) {
    $req = isset($wp->request) ? trim((string) $wp->request, '/') : '';
    $q   = isset($_GET['petgo']) ? sanitize_key(wp_unslash($_GET['petgo'])) : '';
    $ok  = array('obuchenie', 'training');
    if (!in_array($req, $ok, true) && !in_array($q, $ok, true)) {
        return;
    }
    $file = dirname(__DIR__) . '/training/index.html';
    if (!is_readable($file)) {
        return;
    }
    $html = (string) file_get_contents($file);
    $base = plugins_url('training/', PETGO_SITE_FILE);
    $ver  = rawurlencode(PETGO_SITE_VER);
    $html = preg_replace('/((?:src|poster)="(?:img|vid)\/[^"?]+)"/', '$1?v=' . $ver . '"', $html);
    $html = preg_replace('/<head>/', '<head>' . "\n" . '<base href="' . esc_url($base) . '">', $html, 1);
    status_header(200);
    header('Content-Type: text/html; charset=utf-8');
    header('X-Robots-Tag: noindex, nofollow');
    header('Cache-Control: public, max-age=600');
    echo $html;
    exit;
}, 0);
