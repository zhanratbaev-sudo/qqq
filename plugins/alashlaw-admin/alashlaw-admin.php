<?php
/**
 * Plugin Name:       ALASHLAW — Админ
 * Plugin URI:        https://alashlaw.com/
 * Description:       Приложение администратора ALASHLAW (PWA, /alash-admin/): обзор и статистика, блог, диалоги ИИ с проверкой «верно/ошибка», база законов (загрузка официальных текстов с adilet, проверка ссылок), новости законодательства, пользователи и роли (Администратор, Модератор, Контент‑менеджер, Аналитик), настройки и тестирование ИИ, журнал действий. Работает вместе с «ALASHLAW — Сайт».
 * Version:           4.0.1
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            ALASHLAW
 * License:           GPL-2.0-or-later
 * Text Domain:       alashlaw-admin
 */

defined( 'ABSPATH' ) || exit;

define( 'ALAD_VERSION', '4.0.1' );
define( 'ALAD_DIR', plugin_dir_path( __FILE__ ) );
define( 'ALAD_URL', plugin_dir_url( __FILE__ ) );
define( 'ALAD_NS', 'alashlaw-admin/v1' );

require_once ALAD_DIR . 'includes/class-alad-roles.php';
require_once ALAD_DIR . 'includes/class-alad-app.php';
require_once ALAD_DIR . 'includes/class-alad-rest.php';

register_activation_hook( __FILE__, function () {
	ALAD_Roles::install();
	ALAD_App::rewrites();
	flush_rewrite_rules();
} );
register_deactivation_hook( __FILE__, function () {
	flush_rewrite_rules();
} );

add_action( 'plugins_loaded', function () {
	if ( ! class_exists( 'ALS_Data' ) ) {
		add_action( 'admin_notices', function () {
			echo '<div class="notice notice-error"><p><b>ALASHLAW — Админ</b> работает вместе с плагином <b>ALASHLAW — Сайт</b>. Включите его.</p></div>';
		} );
		return;
	}
	ALAD_Roles::maybe_upgrade();
	ALAD_App::init();
	ALAD_Rest::init();
	/* Сотрудники (администратор приложения, менеджер) работают только в приложении — консоль WordPress им закрыта. */
	add_action( 'admin_init', function () {
		if ( wp_doing_ajax() || current_user_can( 'manage_options' ) || current_user_can( 'edit_posts' ) || ! current_user_can( 'alash_panel' ) ) {
			return;
		}
		wp_safe_redirect( ALAD_App::url() );
		exit;
	} );
	add_filter( 'show_admin_bar', function ( $show ) { return current_user_can( 'alash_panel' ) && ! current_user_can( 'manage_options' ) ? false : $show; } );
	add_action( 'alashlaw_audit', array( 'ALAD_Roles', 'audit' ), 10, 2 );
}, 20 );

add_action( 'admin_menu', function () {
	add_menu_page( 'ALASHLAW', 'ALASHLAW', 'alash_panel', 'alashlaw-admin', function () {
		echo '<div class="wrap"><h1>ALASHLAW</h1><p>Управление сайтом — в приложении администратора (удобно на телефоне, можно установить на экран «Домой»):</p><p><a class="button button-primary button-hero" href="' . esc_url( ALAD_App::url() ) . '" target="_blank">Открыть приложение</a></p></div>';
	}, 'dashicons-book-alt', 3 );
} );
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), function ( $l ) {
	array_unshift( $l, '<a href="' . esc_url( ALAD_App::url() ) . '" target="_blank">Открыть приложение</a>' );
	return $l;
} );
