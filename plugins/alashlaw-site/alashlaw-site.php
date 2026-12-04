<?php
/**
 * Plugin Name:       ALASHLAW — Сайт
 * Plugin URI:        https://alashlaw.com/
 * Description:       Сайт ALASHLAW: главная, законы РК (у каждого закона своя страница, полный текст с adilet), блог, личный кабинет с настройками (профиль, аватар, язык, тема, пароль), своя клавиатура ҚАЗ/РУС/ENG на телефоне, PWA. ИИ‑помощник — отдельный плагин «ALASHLAW — AI», приложение администратора — «ALASHLAW — Админ».
 * Version:           4.9.4
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            ALASHLAW
 * License:           GPL-2.0-or-later
 * Text Domain:       alashlaw-site
 */

defined( 'ABSPATH' ) || exit;

define( 'ALS_VERSION', '4.9.4' );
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
require_once ALS_DIR . 'includes/class-als-mail.php';
require_once ALS_DIR . 'includes/class-als-verify.php';
require_once ALS_DIR . 'includes/class-als-tg.php';
require_once ALS_DIR . 'includes/class-als-news.php';
require_once ALS_DIR . 'includes/class-als-ban.php';
require_once ALS_DIR . 'includes/class-als-import.php';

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
	ALS_Mail::init();
	ALS_Verify::init();
	ALS_Tg::init();
	ALS_News::init();
	ALS_Ban::init();
	ALS_Import::init();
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
			// Почта (SMTP ящика на хостинге)
			$ml = ALS_Mail::get();
			$ml['host']   = sanitize_text_field( isset( $e['ml_host'] ) ? $e['ml_host'] : '' );
			$ml['port']   = max( 1, min( 65535, (int) ( isset( $e['ml_port'] ) ? $e['ml_port'] : 465 ) ) );
			$ml['secure'] = isset( $e['ml_secure'] ) && in_array( $e['ml_secure'], array( 'ssl', 'tls', '' ), true ) ? $e['ml_secure'] : 'ssl';
			$ml['user']   = sanitize_text_field( isset( $e['ml_user'] ) ? $e['ml_user'] : '' );
			$ml['from']   = sanitize_email( isset( $e['ml_from'] ) ? $e['ml_from'] : '' );
			$ml['name']   = sanitize_text_field( isset( $e['ml_name'] ) && '' !== $e['ml_name'] ? $e['ml_name'] : 'ALASH LAW' );
			if ( ! empty( $e['ml_pass'] ) ) {
				$ml['pass'] = (string) $e['ml_pass']; // пароль ящика: как есть, без чистки символов
			}
			if ( ! empty( $e['ml_pass_clear'] ) ) {
				$ml['pass'] = '';
			}
			update_option( ALS_Mail::OPT, $ml, false );
			// SMS и Google (ключи для входа по телефону и через Google)
			$au = ALS_Auth::get();
			foreach ( array( 'sms_provider', 'sms_login', 'sms_sender', 'g_client_id' ) as $k ) {
				$au[ $k ] = sanitize_text_field( isset( $e[ $k ] ) ? $e[ $k ] : '' );
			}
			foreach ( array( 'sms_password', 'sms_key', 'g_client_secret' ) as $k ) {
				if ( ! empty( $e[ $k ] ) ) {
					$au[ $k ] = sanitize_text_field( $e[ $k ] );
				}
			}
			update_option( ALS_Auth::OPT, $au, false );
			// Telegram бот: новый токен → проверка, имя бота, webhook
			if ( ! empty( $e['tg_clear'] ) ) {
				ALS_Tg::disconnect();
				echo '<div class="notice notice-info"><p>Telegram бот отключён</p></div>';
			} elseif ( ! empty( $e['tg_token'] ) || ( ALS_Tg::token() && ! ALS_Tg::bot() ) ) {
				$tr = ALS_Tg::connect( ! empty( $e['tg_token'] ) ? trim( sanitize_text_field( $e['tg_token'] ) ) : ALS_Tg::token() );
				echo '<div class="notice ' . ( $tr[0] ? 'notice-success' : 'notice-error' ) . '"><p>' . esc_html( $tr[1] ) . '</p></div>';
			}
			ALS_Front::purge_caches();
			echo '<div class="notice notice-success"><p>Сохранено</p></div>';
		}
		$s  = ALS_Data::settings();
		$eg = ALS_Egov::get();
		$au = ALS_Auth::get();
		$ml = ALS_Mail::get();
		$sv = function ( $v ) {
			return $v ? '•••••• (сохранён)' : '';
		};
		if ( isset( $_POST['als_mailtest'] ) && check_admin_referer( 'als_save' ) ) {
			$t = ALS_Mail::test( wp_get_current_user()->user_email );
			echo $t['ok'] ? '<div class="notice notice-success"><p>Письмо отправлено на ' . esc_html( $t['to'] ) . ' от ' . esc_html( $t['from'] ) . '. Проверьте входящие и папку «Спам».</p></div>' : '<div class="notice notice-error"><p>Не отправилось: ' . esc_html( $t['error'] ? $t['error'] : 'сервер не принял письмо' ) . '</p></div>';
		}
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
			<h2>Почта сайта</h2>
			<p class="description">Письма с паролями и кодами уходят с адреса <code><?php echo esc_html( ALS_Mail::from() ); ?></code> в стиле ALASH LAW. Создайте этот ящик в панели хостинга (раздел «Почта») и впишите его данные ниже — так письма не попадают в спам. Без настроек используется почтовый сервер хостинга.<?php $me = get_option( 'alashlaw_mail_last_error' ); if ( $me ) { echo ' · последняя ошибка: <code>' . esc_html( $me ) . '</code>'; } ?></p>
			<table class="form-table">
				<tr><th>SMTP сервер</th><td><input name="ml_host" value="<?php echo esc_attr( $ml['host'] ); ?>" class="regular-text code" placeholder="mail.<?php echo esc_attr( ALS_Mail::domain() ); ?>"> Порт: <input name="ml_port" value="<?php echo esc_attr( $ml['port'] ); ?>" class="small-text code"> <select name="ml_secure"><?php foreach ( array( 'ssl' => 'SSL (465)', 'tls' => 'TLS (587)', '' => 'без шифрования' ) as $k => $v ) { echo '<option value="' . esc_attr( $k ) . '"' . selected( $ml['secure'], $k, false ) . '>' . esc_html( $v ) . '</option>'; } ?></select></td></tr>
				<tr><th>Ящик (логин)</th><td><input name="ml_user" value="<?php echo esc_attr( $ml['user'] ); ?>" class="regular-text code" placeholder="no-reply@<?php echo esc_attr( ALS_Mail::domain() ); ?>"></td></tr>
				<tr><th>Пароль ящика</th><td><input name="ml_pass" type="password" value="" placeholder="<?php echo esc_attr( $sv( $ml['pass'] ) ); ?>" class="regular-text code" autocomplete="new-password"><?php if ( $ml['pass'] ) : ?> <label><input type="checkbox" name="ml_pass_clear" value="1"> удалить</label><?php endif; ?></td></tr>
				<tr><th>Отправитель</th><td><input name="ml_from" value="<?php echo esc_attr( $ml['from'] ); ?>" class="regular-text code" placeholder="<?php echo esc_attr( ALS_Mail::from() ); ?>"> Имя: <input name="ml_name" value="<?php echo esc_attr( $ml['name'] ); ?>" class="regular-text"></td></tr>
			</table>
			<h2>SMS (вход по телефону)</h2>
			<table class="form-table">
				<tr><th>Провайдер</th><td><select name="sms_provider"><?php foreach ( array( 'smsc' => 'SMSC.kz', 'mobizon' => 'Mobizon' ) as $k => $v ) { echo '<option value="' . esc_attr( $k ) . '"' . selected( $au['sms_provider'], $k, false ) . '>' . esc_html( $v ) . '</option>'; } ?></select></td></tr>
				<tr><th>Логин (SMSC)</th><td><input name="sms_login" value="<?php echo esc_attr( $au['sms_login'] ); ?>" class="regular-text code"> Пароль: <input name="sms_password" type="password" value="" placeholder="<?php echo esc_attr( $sv( $au['sms_password'] ) ); ?>" class="regular-text code" autocomplete="new-password"></td></tr>
				<tr><th>API ключ (Mobizon)</th><td><input name="sms_key" type="password" value="" placeholder="<?php echo esc_attr( $sv( $au['sms_key'] ) ); ?>" class="regular-text code" autocomplete="new-password"></td></tr>
				<tr><th>Имя отправителя</th><td><input name="sms_sender" value="<?php echo esc_attr( $au['sms_sender'] ); ?>" class="regular-text code"></td></tr>
			</table>
			<h2>Telegram бот (коды входа — бесплатно)</h2>
			<p class="description">Создайте бота в Telegram у @BotFather (команда /newbot) и вставьте сюда токен, который он выдал (вида <code>123456789:AA…</code>). Человек вводит номер на сайте → открывает бота → нажимает «Нөмірді жіберу» → код приходит в Telegram. Дальше коды приходят сразу. Работает вместо SMS или вместе с ним.</p>
			<table class="form-table">
				<tr><th>Токен бота</th><td><input name="tg_token" type="password" value="" placeholder="<?php echo esc_attr( $sv( ALS_Tg::token() ) ); ?>" class="regular-text code" autocomplete="new-password"><?php if ( ALS_Tg::token() ) : ?> <label><input type="checkbox" name="tg_clear" value="1"> отключить</label><?php endif; ?>
				<p class="description"><?php if ( ALS_Tg::ready() ) { echo 'Подключён: <a href="https://t.me/' . esc_attr( ALS_Tg::bot() ) . '" target="_blank">@' . esc_html( ALS_Tg::bot() ) . '</a> · ' . esc_html( ALS_Tg::status() ); } else { echo 'Не подключён'; $te = get_option( 'alashlaw_tg_last_error' ); if ( $te ) { echo ' · последняя ошибка: <code>' . esc_html( $te ) . '</code>'; } } ?></p></td></tr>
			</table>
			<h2>Вход через Google</h2>
			<table class="form-table">
				<tr><th>Client ID</th><td><input name="g_client_id" value="<?php echo esc_attr( $au['g_client_id'] ); ?>" class="large-text code"></td></tr>
				<tr><th>Client secret</th><td><input name="g_client_secret" type="password" value="" placeholder="<?php echo esc_attr( $sv( $au['g_client_secret'] ) ); ?>" class="regular-text code" autocomplete="new-password"></td></tr>
			</table>
			<p><button class="button button-primary" name="als_save" value="1">Сохранить</button> <button class="button" name="als_mailtest" value="1">Отправить тестовое письмо себе</button></p>
		</form></div>
		<?php
	} );
} );
