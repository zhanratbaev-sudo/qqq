<?php
/**
 * Plugin Name:       ALASHLAW — AI
 * Plugin URI:        https://alashlaw.com/
 * Description:       ИИ‑помощник «Алаш»: режимы «Право» (законы РК) и «Кибер» (цифровая безопасность) на Google Gemini: полноэкранный чат с голосовым вводом, сияющая кнопка ИИ в плавающем меню, несколько API‑ключей, RAG по базе законов, источники, анализ PDF/DOCX, история в кабинете, журнал и оценки. Работает вместе с плагином «ALASHLAW — Сайт».
 * Version:           4.9.4
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            ALASHLAW
 * License:           GPL-2.0-or-later
 * Text Domain:       alashlaw-ai
 */

defined( 'ABSPATH' ) || exit;

define( 'ALA_VERSION', '4.9.4' );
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
	require_once ALA_DIR . 'includes/class-ala-news.php';
	ALA_Settings::maybe_upgrade();
	ALA_Rest::init();
	if ( class_exists( 'ALS_Blog' ) ) {
		ALA_News::init();
	}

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
			$p    = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			$keys = array_filter( array_map( 'sanitize_text_field', array_map( 'trim', (array) ( isset( $p['keys'] ) ? $p['keys'] : array() ) ) ) );
			ALA_Settings::save( array( 'keys' => implode( "\n", array_unique( $keys ) ), 'model' => sanitize_text_field( $p['model'] ), 'model_check' => sanitize_text_field( isset( $p['model_check'] ) ? $p['model_check'] : '' ), 'model_answer' => sanitize_text_field( isset( $p['model_answer'] ) ? $p['model_answer'] : '' ), 'model_write' => sanitize_text_field( isset( $p['model_write'] ) ? $p['model_write'] : '' ), 'grounding' => empty( $p['grounding'] ) ? 0 : 1, 'guest_daily' => (int) $p['guest_daily'] ) );
				foreach ( $keys as $k ) { delete_transient( 'alashlaw_models_' . md5( $k ) ); }
				delete_transient( 'alashlaw_ai_nosearch' );
			echo '<div class="notice notice-success"><p>Сохранено</p></div>';
		}
		$probe = null;
		if ( isset( $_POST['ala_probe'] ) && check_admin_referer( 'ala_save' ) && class_exists( 'ALA_AI' ) ) {
			$probe = ALA_AI::probe();
		}
		$s    = ALA_Settings::get();
		$err  = get_option( 'alashlaw_ai_last_error' );
		$keys = array_values( array_filter( preg_split( '/[\s,]+/', (string) $s['keys'] ) ) );
		?>
		<div class="wrap"><h1>ALASHLAW — AI «Алаш»</h1>
		<?php if ( $err ) : ?><div class="notice notice-warning inline"><p><b>Последняя ошибка:</b> <?php echo esc_html( $err ); ?></p></div><?php endif; ?>
		<form method="post"><?php wp_nonce_field( 'ala_save' ); ?>
			<table class="form-table">
				<tr><th>API‑ключи Google Gemini</th><td>
					<div id="ala-keys">
					<?php foreach ( ( $keys ? $keys : array( '' ) ) as $k ) : ?>
						<p class="ala-key"><input type="password" name="keys[]" value="<?php echo esc_attr( $k ); ?>" class="regular-text code" autocomplete="off" placeholder="AIza…"> <button type="button" class="button ala-show">Показать</button> <button type="button" class="button-link-delete ala-del">Удалить</button></p>
					<?php endforeach; ?>
					</div>
					<p><button type="button" class="button" id="ala-add">+ Добавить ключ</button></p>
					<p class="description">Ключей можно добавить сколько угодно (Google AI Studio → Get API key). Запросы делятся между ключами по кругу; если ключ упёрся в лимит — берётся следующий. <b>Важно:</b> лимиты Google считаются на проект — ключи из одного проекта делят одну квоту, поэтому создавайте ключи в разных проектах. Хранятся только на сервере. Также можно <code>define('ALASHLAW_GEMINI_KEY','…')</code> в wp-config.php.</p>
				</td></tr>
				<tr><th>Модель</th><td><input name="model" value="<?php echo esc_attr( $s['model'] ); ?>" class="regular-text code" placeholder="авто (рекомендуется)"> <span class="description">Оставьте пустым — плагин сам выберет модель, доступную вашему ключу (сейчас для новых ключей это gemini-3.5-flash-lite). Последняя рабочая: <code><?php echo esc_html( get_option( 'alashlaw_ai_model_ok', '—' ) ); ?></code></span></td></tr>
				<?php $okr = ALA_AI::role_models(); foreach ( array( 'check' => array( 'Модель: проверка', 'записи сообщества, выбор новостей, фото, голос — по умолчанию flash‑lite' ), 'answer' => array( 'Модель: ответы', 'чат Alash.ai и ответы в комментариях — по умолчанию flash' ), 'write' => array( 'Модель: статьи', 'ИИ‑новости — по умолчанию flash' ) ) as $rk => $rl ) : ?>
				<tr><th><?php echo esc_html( $rl[0] ); ?></th><td><input name="model_<?php echo esc_attr( $rk ); ?>" value="<?php echo esc_attr( $s[ 'model_' . $rk ] ); ?>" class="regular-text code" placeholder="авто"> <span class="description"><?php echo esc_html( $rl[1] ); ?>. Сейчас работает: <code><?php echo esc_html( $okr[ $rk ] ? $okr[ $rk ] : '—' ); ?></code></span></td></tr>
				<?php endforeach; ?>
				<tr><th>Гости</th><td><input name="guest_daily" type="number" min="0" value="<?php echo esc_attr( $s['guest_daily'] ); ?>" class="small-text"> вопросов в день без входа (0 — без ограничения). Дальше Алаш предложит войти.</td></tr>
				<tr><th>Поиск Google</th><td><label><input type="checkbox" name="grounding" value="1" <?php checked( $s['grounding'] ); ?>> Проверять ответ поиском и показывать источники</label></td></tr>
			</table>
			<p><button class="button button-primary" name="ala_save" value="1">Сохранить</button> <button class="button" name="ala_probe" value="1">Проверить ИИ</button></p>
		</form>
		<?php if ( $probe ) : ?>
			<h2>Проверка ИИ</h2>
			<table class="widefat striped" style="max-width:900px"><tbody>
			<?php foreach ( $probe as $r ) : ?><tr><td style="width:30px"><?php echo $r['ok'] ? '✅' : '⚠️'; ?></td><td style="width:120px"><code><?php echo esc_html( $r['key'] ); ?></code></td><td><?php echo esc_html( $r['text'] ); ?></td></tr><?php endforeach; ?>
			</tbody></table>
		<?php endif; ?>
		<script>
		(function(){var box=document.getElementById('ala-keys');
		document.getElementById('ala-add').onclick=function(){var p=box.querySelector('.ala-key').cloneNode(true);p.querySelector('input').value='';box.appendChild(p);p.querySelector('input').focus();};
		box.addEventListener('click',function(e){var p=e.target.closest('.ala-key');if(!p)return;if(e.target.classList.contains('ala-del')){if(box.querySelectorAll('.ala-key').length>1)p.remove();else p.querySelector('input').value='';}if(e.target.classList.contains('ala-show')){var i=p.querySelector('input');i.type=i.type==='password'?'text':'password';}});})();
		</script>
		<p>Журнал диалогов, тестирование, лимиты — в приложении администратора (плагин «ALASHLAW — Админ»).</p></div>
		<?php
	} );
} );
