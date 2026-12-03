<?php
/**
 * Plugin Name:       Oscar Clinic — Личный кабинет
 * Plugin URI:        https://oscarclinic.kz/
 * Description:       Личный кабинет пациента (/kabinet/): вход по SMS, ближайшие записи из amoCRM, медкарта, QR для регистратуры, чат с врачом, личный ИИ «Оскар», отзывы и самочувствие после операции. Отдельное приложение врача и регистратуры (/doctor/): пациенты, осмотры и назначения, сканер QR, сообщения. SMS‑напоминания и возврат пациентов. Работает вместе с «Oscar Clinic — Liquid Glass» (и «Oscar Clinic AI» для ИИ).
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            WebFor
 * Author URI:        https://web.for.petgo.kz
 * License:           GPL-2.0-or-later
 * Text Domain:       oscar-clinic-cabinet
 */

defined( 'ABSPATH' ) || exit;

define( 'OCC_VERSION', '1.2.0' );
define( 'OCC_FILE', __FILE__ );
define( 'OCC_DIR', plugin_dir_path( __FILE__ ) );
define( 'OCC_URL', plugin_dir_url( __FILE__ ) );

require_once OCC_DIR . 'includes/class-occ-db.php';
require_once OCC_DIR . 'includes/class-occ-settings.php';
require_once OCC_DIR . 'includes/class-occ-sms.php';
require_once OCC_DIR . 'includes/class-occ-amo.php';
require_once OCC_DIR . 'includes/class-occ-auth.php';
require_once OCC_DIR . 'includes/class-occ-ai.php';
require_once OCC_DIR . 'includes/class-occ-rest.php';
require_once OCC_DIR . 'includes/class-occ-staff-rest.php';
require_once OCC_DIR . 'includes/class-occ-cron.php';
require_once OCC_DIR . 'includes/class-occ-pages.php';
require_once OCC_DIR . 'includes/class-occ-admin.php';

register_activation_hook( __FILE__, function () {
	OCC_DB::install();
	OCC_Auth::install_role();
	OCC_Pages::add_rewrites();
	flush_rewrite_rules();
	OCC_Cron::schedule();
} );

register_deactivation_hook( __FILE__, function () {
	OCC_Cron::unschedule();
	flush_rewrite_rules();
} );

add_action( 'plugins_loaded', function () {
	if ( ! class_exists( 'OC_Data' ) ) {
		add_action( 'admin_notices', function () {
			echo '<div class="notice notice-error"><p><b>Oscar Clinic — Личный кабинет</b> работает вместе с плагином <b>Oscar Clinic — Liquid Glass</b>. Включите его.</p></div>';
		} );
		return;
	}
	OCC_DB::maybe_upgrade();
	OCC_Auth::init();
	OCC_Pages::init();
	OCC_Cron::init();
	OCC_Admin::init();
	add_action( 'rest_api_init', array( 'OCC_Rest', 'routes' ) );
	add_action( 'rest_api_init', array( 'OCC_Staff_Rest', 'routes' ) );
}, 30 );

/** Ссылки в списке плагинов. */
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), function ( $links ) {
	if ( class_exists( 'OCC_Pages' ) ) {
		array_unshift(
			$links,
			'<a href="' . esc_url( admin_url( 'admin.php?page=oscar-clinic-cabinet' ) ) . '">Настройки</a>',
			'<a href="' . esc_url( OCC_Pages::url( 'kabinet' ) ) . '" target="_blank" rel="noopener">Кабинет</a>',
			'<a href="' . esc_url( OCC_Pages::url( 'doctor' ) ) . '" target="_blank" rel="noopener">Врачи</a>'
		);
	}
	return $links;
} );
