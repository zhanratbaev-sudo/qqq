<?php
/**
 * Plugin Name: PetGo Обновления
 * Description: Сам обновляет плагины PetGo из GitHub: каждые 10 минут проверяет новый выпуск, скачивает архивы, сверяет контрольные суммы и обновляет плагины по порядку. Нужен только токен GitHub «только чтение».
 * Version: 1.3.0
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * Author: web.for made
 */
if (!defined('ABSPATH')) {
    exit;
}

define('PETGO_UPD_FILE', __FILE__);
define('PETGO_UPD_VER', '1.3.0');

require_once __DIR__ . '/includes/github.php';
require_once __DIR__ . '/includes/updates.php';
require_once __DIR__ . '/includes/hook.php';
require_once __DIR__ . '/includes/admin.php';

register_deactivation_hook(__FILE__, function () {
    wp_clear_scheduled_hook('petgo_upd_poll');
});
