<?php
/**
 * Plugin Name:       ALASHLAW — Заңдар және AI
 * Plugin URI:        https://alashlaw.com/
 * Description:       Сайт‑приложение ALASHLAW (PWA): поиск законов РК по статьям и два ИИ‑помощника — ALASH LAW AI (право) и ALASH CYBER AI (цифровая безопасность). Своя клавиатура ҚАЗ/РУС/ENG на телефоне, стиль Liquid Glass. Ключ Gemini хранится на сервере.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            ALASHLAW
 * License:           GPL-2.0-or-later
 * Text Domain:       alashlaw
 */

defined( 'ABSPATH' ) || exit;

define( 'AL_VERSION', '1.0.0' );
define( 'AL_FILE', __FILE__ );
define( 'AL_DIR', plugin_dir_path( __FILE__ ) );
define( 'AL_URL', plugin_dir_url( __FILE__ ) );

require_once AL_DIR . 'includes/class-al-data.php';
require_once AL_DIR . 'includes/class-al-ai.php';
require_once AL_DIR . 'includes/class-al-rest.php';
require_once AL_DIR . 'includes/class-al-front.php';
require_once AL_DIR . 'includes/class-al-admin.php';

register_activation_hook( __FILE__, function () {
	AL_Data::install();
	AL_Front::rewrites();
	flush_rewrite_rules();
	if ( ! wp_next_scheduled( 'alashlaw_check_links' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'weekly', 'alashlaw_check_links' );
	}
} );
register_deactivation_hook( __FILE__, function () {
	flush_rewrite_rules();
	wp_clear_scheduled_hook( 'alashlaw_check_links' );
} );

add_action( 'plugins_loaded', function () {
	AL_Data::maybe_upgrade();
	AL_Front::init();
	AL_Rest::init();
	AL_Admin::init();
	add_action( 'alashlaw_check_links', array( 'AL_Data', 'check_links' ) );
} );

add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), function ( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=alashlaw' ) ) . '">Настройки</a>' );
	return $links;
} );
