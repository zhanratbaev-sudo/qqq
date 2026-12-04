<?php
/**
 * Plugin Name:       ALASHLAW — Сайт
 * Plugin URI:        https://alashlaw.com/
 * Description:       Сайт ALASHLAW: главная, законы РК (у каждого закона своя страница, полный текст с adilet), блог, личный кабинет с настройками (профиль, аватар, язык, тема, пароль), своя клавиатура ҚАЗ/РУС/ENG на телефоне, PWA. ИИ‑помощник — отдельный плагин «ALASHLAW — AI», приложение администратора — «ALASHLAW — Админ».
 * Version:           4.4.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            ALASHLAW
 * License:           GPL-2.0-or-later
 * Text Domain:       alashlaw-site
 */

defined( 'ABSPATH' ) || exit;

define( 'ALS_VERSION', '4.4.0' );
define( 'ALS_FILE', __FILE__ );
define( 'ALS_DIR', plugin_dir_path( __FILE__ ) );
define( 'ALS_URL', plugin_dir_url( __FILE__ ) );
define( 'ALS_NS', 'alashlaw/v1' );

require_once ALS_DIR . 'includes/class-als-data.php';
require_once ALS_DIR . 'includes/class-als-front.php';
require_once ALS_DIR . 'includes/class-als-account.php';
require_once ALS_DIR . 'includes/class-als-rest.php';
require_once ALS_DIR . 'includes/class-als-blog.php';
require_once ALS_DIR . 'includes/class-als-egov.php';
require_once ALS_DIR . 'includes/class-als-auth.php';
require_once ALS_DIR . 'includes/class-als-reset.php';

register_activation_hook( __FILE__, function () {
	ALS_Data::install();
	ALS_Blog::seed();
	ALS_Front::rewrites();
	flush_rewrite_rules();
	ALS_Front::purge_caches();
	if ( ! wp_next_scheduled( 'alashlaw_check_links' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'weekly', 'alashlaw_check_links' );
	}
} );
register_deactivation_hook( __FILE__, function () {
	flush_rewrite_rules();
	wp_clear_scheduled_hook( 'alashlaw_check_links' );
} );

add_action( 'plugins_loaded', function () {
	ALS_Data::maybe_upgrade();
	ALS_Front::init();
	ALS_Account::init();
	ALS_Rest::init();
	ALS_Blog::init();
	ALS_Egov::init();
	ALS_Auth::init();
	add_action( 'init', array( 'ALS_Blog', 'seed' ), 20 );
	add_action( 'alashlaw_check_links', array( 'ALS_Data', 'check_links' ) );
}, 5 );

/** Настройки сайта в консоли WordPress (основное управление — в приложении администратора). */
add_action( 'admin_menu', function () {
	add_options_page( 'ALASHLAW — Сайт', 'ALASHLAW — Сайт', 'manage_options', 'alashlaw-site', function () {
		if ( isset( $_POST['als_save'] ) && check_admin_referer( 'als_save' ) ) {
			ALS_Data::save_settings( array(
				'front'        => empty( $_POST['front'] ) ? 0 : 1,
				'registration' => empty( $_POST['registration'] ) ? 0 : 1,
				'cors'         => sanitize_textarea_field( wp_unslash( isset( $_POST['cors'] ) ? $_POST['cors'] : '' ) ),
			) );
			$e = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			$eg = ALS_Egov::get();
			foreach ( array( 'client_id', 'authorize_url', 'token_url', 'userinfo_url', 'scope', 'iin_claim', 'name_claim' ) as $k ) {
				$eg[ $k ] = sanitize_text_field( isset( $e[ 'eg_' . $k ] ) ? $e[ 'eg_' . $k ] : '' );
			}
			if ( ! empty( $e['eg_client_secret'] ) ) {
				$eg['client_secret'] = sanitize_text_field( $e['eg_client_secret'] );
			}
			$eg['enabled'] = empty( $e['eg_enabled'] ) ? 0 : 1;
			$eg['only']    = empty( $e['eg_only'] ) ? 0 : 1;
			update_option( ALS_Egov::OPT, $eg, false );
			ALS_Front::purge_caches();
			echo '<div class="notice notice-success"><p>Сохранено</p></div>';
		}
		$s  = ALS_Data::settings();
		$eg = ALS_Egov::get();
		$au = ALS_Auth::get();
		?>
		<div class="wrap"><h1>ALASHLAW — Сайт</h1>
		<p>Сайт: <a href="<?php echo esc_url( ALS_Front::site_url() ); ?>" target="_blank"><?php echo esc_html( ALS_Front::site_url() ); ?></a><?php if ( class_exists( 'ALAD_App' ) ) : ?> · Приложение администратора: <a href="<?php echo esc_url( home_url( '/alash-admin/' ) ); ?>" target="_blank"><?php echo esc_html( home_url( '/alash-admin/' ) ); ?></a><?php endif; ?></p>
		<form method="post"><?php wp_nonce_field( 'als_save' ); ?>
			<table class="form-table">
				<tr><th>Главная страница</th><td><label><input type="checkbox" name="front" value="1" <?php checked( $s['front'] ); ?>> Показывать сайт ALASHLAW на главной (иначе — по адресу /alash/)</label></td></tr>
				<tr><th>Регистрация</th><td><label><input type="checkbox" name="registration" value="1" <?php checked( $s['registration'] ); ?>> Посетители могут создавать аккаунт (личный кабинет)</label></td></tr>
				<tr><th>Разрешённые сайты (CORS)</th><td><textarea name="cors" rows="3" class="large-text code"><?php echo esc_textarea( $s['cors'] ); ?></textarea></td></tr>
			</table>
			<h2>Вход через eGov (OpenID Connect)</h2>
			<p class="description">Адреса и client_id/secret выдаёт оператор eGov по заявке на подключение к eGov IDP. Адрес возврата (redirect URI) для заявки: <code><?php echo esc_html( add_query_arg( 'alashlaw_egov', 'callback', home_url( '/' ) ) ); ?></code><?php $le = get_option( 'alashlaw_egov_last_error' ); if ( $le ) { echo ' · последняя ошибка: <code>' . esc_html( $le ) . '</code>'; } ?></p>
			<table class="form-table">
				<tr><th>Включить</th><td><label><input type="checkbox" name="eg_enabled" value="1" <?php checked( $eg['enabled'] ); ?>> Кнопка «Войти через eGov»</label><br><label><input type="checkbox" name="eg_only" value="1" <?php checked( $eg['only'] ); ?>> Только через eGov (остальные способы входа скрываются; сотрудники входят в /alash-admin/ как прежде)</label></td></tr>
				<tr><th>Client ID</th><td><input name="eg_client_id" value="<?php echo esc_attr( $eg['client_id'] ); ?>" class="regular-text code"></td></tr>
				<tr><th>Client secret</th><td><input name="eg_client_secret" type="password" value="" placeholder="<?php echo $eg['client_secret'] ? '•••••• (сохранён)' : ''; ?>" class="regular-text code" autocomplete="off"></td></tr>
				<tr><th>Authorization URL</th><td><input name="eg_authorize_url" value="<?php echo esc_attr( $eg['authorize_url'] ); ?>" class="large-text code" placeholder="https://…/authorize"></td></tr>
				<tr><th>Token URL</th><td><input name="eg_token_url" value="<?php echo esc_attr( $eg['token_url'] ); ?>" class="large-text code" placeholder="https://…/token"></td></tr>
				<tr><th>UserInfo URL</th><td><input name="eg_userinfo_url" value="<?php echo esc_attr( $eg['userinfo_url'] ); ?>" class="large-text code" placeholder="https://…/userinfo"></td></tr>
				<tr><th>Scope / поля</th><td><input name="eg_scope" value="<?php echo esc_attr( $eg['scope'] ); ?>" class="regular-text code"> ИИН: <input name="eg_iin_claim" value="<?php echo esc_attr( $eg['iin_claim'] ); ?>" class="small-text code"> ФИО: <input name="eg_name_claim" value="<?php echo esc_attr( $eg['name_claim'] ); ?>" class="small-text code"></td></tr>
			</table>
			<p><button class="button button-primary" name="als_save" value="1">Сохранить</button></p>
		</form></div>
		<?php
	} );
} );
