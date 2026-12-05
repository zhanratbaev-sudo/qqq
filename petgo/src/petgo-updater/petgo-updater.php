<?php
/**
 * Plugin Name: PetGo Обновления
 * Description: Обновляет плагины PetGo из GitHub: новая версия опубликована — сайт получает сигнал, сам скачивает архивы, сверяет контрольные суммы и обновляет плагины по порядку. Работает и без сигнала — через обычные «Обновления» WordPress.
 * Version: 1.0.0
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * Author: web.for made
 */
if (!defined('ABSPATH')) {
    exit;
}

define('PETGO_UPD_FILE', __FILE__);
define('PETGO_UPD_VER', '1.0.0');

require_once __DIR__ . '/includes/github.php';
require_once __DIR__ . '/includes/updates.php';
require_once __DIR__ . '/includes/hook.php';
require_once __DIR__ . '/includes/admin.php';
