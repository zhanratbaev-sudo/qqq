<?php
/**
 * Plugin Name:       ALASHLAW — AI
 * Plugin URI:        https://alashlaw.com/
 * Description:       ИИ‑помощники ALASH LAW AI (право РК) и ALASH CYBER AI (цифровая безопасность) на Google Gemini: полноэкранный чат, кнопка ИИ в нижнем меню, RAG по базе законов, источники, анализ PDF/DOCX, история в кабинете, журнал и оценки. Работает вместе с плагином «ALASHLAW — Сайт».
 * Version:           2.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Requires Plugins:  alashlaw-site
 * Author:            ALASHLAW
 * License:           GPL-2.0-or-later
 * Text Domain:       alashlaw-ai
 */

defined( 'ABSPATH' ) || exit;

define( 'ALA_VERSION', '2.0.0' );
define( 'ALA_FILE', __FILE__ );
define( 'ALA_DIR', plugin_dir_path( __FILE__ ) );
define( 'ALA_URL', plugin_dir_url( __FILE__ ) );

require_once ALA_DIR . 'includes/class-ala-settings.php';

register_activation_hook( __FILE__, array( 'ALA_Settings', 'install' ) );

add_action( 'plugins_loaded', function () {
	if ( ! class_exists( 'ALS_Data' ) ) {
		add_action( 'admin_notices', function () {
			echo '<div class="notice notice-error"><p><b>ALASHLAW — AI</b> работает вместе с плагином <b>ALASHLAW — Сайт</b>. Включите его.</p></div>';
		} );
		return;
	}
	require_once ALA_DIR . 'includes/class-ala-ai.php';
	require_once ALA_DIR . 'includes/class-ala-rest.php';
	ALA_Settings::maybe_upgrade();
	ALA_Rest::init();

	// Сайт показывает кнопку ИИ (центр нижнего меню / справа внизу) только когда этот плагин включён.
	add_filter( 'alashlaw_ai_active', '__return_true' );
	add_filter( 'alashlaw_ai_ready', function () { return (bool) ALA_Settings::keys(); } );
	add_filter( 'alashlaw_head', function ( $h ) {
		return $h . '<link rel="stylesheet" href="' . esc_url( ALA_URL . 'assets/chat.css?v=' . ALA_VERSION . '.' . filemtime( ALA_DIR . 'assets/chat.css' ) ) . '">' . "\n";
	} );
	add_filter( 'alashlaw_foot', function ( $h ) {
		$v = ALA_VERSION . '.' . filemtime( ALA_DIR . 'assets/chat.js' );
		return $h . '<script src="' . esc_url( ALA_URL . 'assets/docs.js?v=' . $v ) . '"></script>' . "\n" . '<script src="' . esc_url( ALA_URL . 'assets/chat.js?v=' . $v ) . '"></script>' . "\n";
	} );
}, 10 );

/** Ключ можно вставить прямо в консоли WordPress (Настройки → ALASHLAW — AI) или в приложении администратора. */
add_action( 'admin_menu', function () {
	add_options_page( 'ALASHLAW — AI', 'ALASHLAW — AI', 'manage_options', 'alashlaw-ai', function () {
		if ( isset( $_POST['ala_save'] ) && check_admin_referer( 'ala_save' ) ) {
			$p = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			ALA_Settings::save( array( 'keys' => sanitize_textarea_field( $p['keys'] ), 'model' => sanitize_text_field( $p['model'] ), 'grounding' => empty( $p['grounding'] ) ? 0 : 1 ) );
			echo '<div class="notice notice-success"><p>Сохранено</p></div>';
		}
		$s   = ALA_Settings::get();
		$err = get_option( 'alashlaw_ai_last_error' );
		?>
		<div class="wrap"><h1>ALASHLAW — AI</h1>
		<?php if ( $err ) : ?><div class="notice notice-warning inline"><p><b>Последняя ошибка:</b> <?php echo esc_html( $err ); ?></p></div><?php endif; ?>
		<form method="post"><?php wp_nonce_field( 'ala_save' ); ?>
			<table class="form-table">
				<tr><th>Ключи Google Gemini</th><td><textarea name="keys" rows="3" class="large-text code" placeholder="AIza… (по одному в строке)"><?php echo esc_textarea( $s['keys'] ); ?></textarea><p class="description">Google AI Studio → API key. Хранится только на сервере. Или <code>define('ALASHLAW_GEMINI_KEY','…')</code> в wp-config.php.</p></td></tr>
				<tr><th>Модель</th><td><input name="model" value="<?php echo esc_attr( $s['model'] ); ?>" class="regular-text code"> <span class="description">последняя рабочая: <code><?php echo esc_html( get_option( 'alashlaw_ai_model_ok', '—' ) ); ?></code></span></td></tr>
				<tr><th>Поиск Google</th><td><label><input type="checkbox" name="grounding" value="1" <?php checked( $s['grounding'] ); ?>> Проверять ответ поиском и показывать источники</label></td></tr>
			</table>
			<p><button class="button button-primary" name="ala_save" value="1">Сохранить</button></p>
		</form>
		<p>Журнал диалогов, тестирование, лимиты — в приложении администратора (плагин «ALASHLAW — Админ»).</p></div>
		<?php
	} );
} );
