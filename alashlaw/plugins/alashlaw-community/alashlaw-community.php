<?php
/**
 * Plugin Name:       ALASHLAW — Қауым (лента)
 * Plugin URI:        https://alashlaw.com/
 * Description:       Лента в стиле Threads на странице «Блог»: люди пишут о своих правовых проблемах и решениях в рамках закона, отвечают друг другу, ставят лайки, смотрят профили. Модерация: фильтр мата (қазақша, русский, English), жалобы, премодерация, блокировка. Работает вместе с плагином «ALASHLAW — Сайт»; модерация — в приложении администратора («Сообщество»).
 * Version:           1.1.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            ALASHLAW
 * License:           GPL-2.0-or-later
 * Text Domain:       alashlaw-community
 */

defined( 'ABSPATH' ) || exit;

define( 'ALC_VERSION', '1.1.0' );
define( 'ALC_DIR', plugin_dir_path( __FILE__ ) );
define( 'ALC_URL', plugin_dir_url( __FILE__ ) );

require_once ALC_DIR . 'includes/class-alc-db.php';
require_once ALC_DIR . 'includes/class-alc-filter.php';
require_once ALC_DIR . 'includes/class-alc-rest.php';

register_activation_hook( __FILE__, array( 'ALC_DB', 'install' ) );

add_action( 'plugins_loaded', function () {
	if ( ! class_exists( 'ALS_Data' ) ) {
		add_action( 'admin_notices', function () {
			echo '<div class="notice notice-error"><p><b>ALASHLAW — Қауым</b> работает вместе с плагином <b>ALASHLAW — Сайт</b>. Включите его.</p></div>';
		} );
		return;
	}
	ALC_DB::maybe_upgrade();
	ALC_Rest::init();
	add_filter( 'alashlaw_community_active', '__return_true' );
	add_filter( 'alashlaw_head', function ( $h ) {
		return $h . '<link rel="stylesheet" href="' . esc_url( ALC_URL . 'assets/community.css?v=' . ALC_VERSION . '.' . filemtime( ALC_DIR . 'assets/community.css' ) ) . '">' . "\n" .
			'<script>window.ALASH_COMMUNITY=' . wp_json_encode( array( 'api' => esc_url_raw( rest_url( ALC_Rest::NS . '/' ) ) ), JSON_UNESCAPED_SLASHES ) . ';</script>' . "\n";
	} );
	add_filter( 'alashlaw_foot', function ( $h ) {
		return $h . '<script src="' . esc_url( ALC_URL . 'assets/community.js?v=' . ALC_VERSION . '.' . filemtime( ALC_DIR . 'assets/community.js' ) ) . '"></script>' . "\n";
	} );
}, 10 );

/** Настройки модерации в консоли WordPress (то же самое — в приложении администратора → «Сообщество»). */
add_action( 'admin_menu', function () {
	add_options_page( 'ALASHLAW — Қауым', 'ALASHLAW — Қауым', 'manage_options', 'alashlaw-community', function () {
		if ( isset( $_POST['alc_save'] ) && check_admin_referer( 'alc_save' ) ) {
			$p = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			update_option( 'alashlaw_community', array( 'premod' => empty( $p['premod'] ) ? 0 : 1, 'words' => sanitize_textarea_field( isset( $p['words'] ) ? $p['words'] : '' ), 'reports_hide' => max( 1, (int) $p['reports_hide'] ), 'on' => 1 ), false );
			echo '<div class="notice notice-success"><p>Сохранено</p></div>';
		}
		$s = ALC_DB::settings();
		?>
		<div class="wrap"><h1>ALASHLAW — Қауым (лента)</h1>
		<form method="post"><?php wp_nonce_field( 'alc_save' ); ?>
			<table class="form-table">
				<tr><th>Премодерация</th><td><label><input type="checkbox" name="premod" value="1" <?php checked( $s['premod'] ); ?>> Новые записи появляются только после проверки модератором</label></td></tr>
				<tr><th>Жалобы</th><td>Скрывать запись до проверки после <input type="number" name="reports_hide" min="1" value="<?php echo esc_attr( $s['reports_hide'] ); ?>" class="small-text"> жалоб</td></tr>
				<tr><th>Свои запрещённые слова</th><td><textarea name="words" rows="4" class="large-text code" placeholder="через пробел или с новой строки"><?php echo esc_textarea( $s['words'] ); ?></textarea><p class="description">Мат на казахском, русском и английском уже блокируется встроенным фильтром. Здесь можно добавить свои слова или корни.</p></td></tr>
			</table>
			<p><button class="button button-primary" name="alc_save" value="1">Сохранить</button></p>
		</form>
		<p>Проверка записей, жалобы и блокировка — в приложении администратора → «Сообщество».</p></div>
		<?php
	} );
} );
