<?php
/**
 * Plugin Name:       ALASHLAW — Презентация
 * Plugin URI:        https://alashlaw.com/
 * Description:       Веб‑презентация проекта ALASH LAW (14 слайдов: рука с iPhone на фото, сайт на экране листается сам, пошаговые экраны). Открывается из админки и по публичной ссылке /presentation/ на любом устройстве без входа в админку. В админке — ссылка, предпросмотр и скачивание PDF.
 * Version:           1.2.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            ALASHLAW
 * License:           GPL-2.0-or-later
 * Text Domain:       alashlaw-presentation
 */

defined( 'ABSPATH' ) || exit;

define( 'ALPRES_VERSION', '1.2.0' );
define( 'ALPRES_DIR', plugin_dir_path( __FILE__ ) );
define( 'ALPRES_URL', plugin_dir_url( __FILE__ ) );

final class ALPRES {
	const OPT = 'alashlaw_presentation';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'early' ), 98 );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_alpres_save', array( __CLASS__, 'save' ) );
	}

	public static function settings() {
		return wp_parse_args( (array) get_option( self::OPT, array() ), array( 'public' => 1, 'slug' => 'presentation' ) );
	}

	/** Публичный адрес презентации. */
	public static function link() {
		$s = self::settings();
		return get_option( 'permalink_structure' ) ? home_url( '/' . $s['slug'] . '/' ) : add_query_arg( 'alash_pres', '1', home_url( '/' ) );
	}

	private static function path() {
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ) : '';
		$base = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		if ( $base && 0 === strpos( $uri, $base ) ) {
			$uri = substr( $uri, strlen( $base ) );
		}
		return trim( preg_replace( '#^index\.php/?#', '', ltrim( $uri, '/' ) ), '/' );
	}

	/** Ранний вывод по адресу /presentation/ (не зависит от ЧПУ и темы). */
	public static function early() {
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || 'cli' === PHP_SAPI || empty( $_SERVER['REQUEST_URI'] ) ) {
			return;
		}
		$s = self::settings();
		if ( self::path() !== $s['slug'] && empty( $_GET['alash_pres'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		if ( empty( $s['public'] ) && ! current_user_can( 'edit_posts' ) ) {
			auth_redirect();
		}
		self::output();
	}

	private static function output() {
		$file = ALPRES_DIR . 'deck/index.html';
		$html = file_exists( $file ) ? (string) file_get_contents( $file ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions
		$base = '<base href="' . esc_url( ALPRES_URL . 'deck/' ) . '">';
		$html = preg_replace( '#<head>#i', '<head>' . $base, $html, 1 );
		$html = str_replace( 'src="deck.html"', 'src="deck.html?v=' . ALPRES_VERSION . '"', $html );
		status_header( 200 );
		nocache_headers();
		header( 'Content-Type: text/html; charset=utf-8' );
		header( 'X-Robots-Tag: noindex' );
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput
		exit;
	}

	public static function menu() {
		add_menu_page( 'Презентация ALASH LAW', 'Презентация', 'edit_posts', 'alashlaw-presentation', array( __CLASS__, 'page' ), 'dashicons-slides', 3 );
	}

	public static function save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Нет доступа' );
		}
		check_admin_referer( 'alpres_save' );
		update_option( self::OPT, array( 'public' => empty( $_POST['public'] ) ? 0 : 1, 'slug' => 'presentation' ) );
		wp_safe_redirect( admin_url( 'admin.php?page=alashlaw-presentation&saved=1' ) );
		exit;
	}

	public static function page() {
		$s    = self::settings();
		$link = self::link();
		$pdf  = file_exists( ALPRES_DIR . 'files/alash-law-presentation.pdf' ) ? ALPRES_URL . 'files/alash-law-presentation.pdf' : '';
		?>
		<div class="wrap alpres">
			<style>
			.alpres{max-width:1100px}
			.alpres .card2{background:#fff;border:1px solid #e4e1da;border-radius:16px;padding:20px 22px;margin:16px 0;box-shadow:0 1px 2px rgba(20,33,58,.05)}
			.alpres h1{font-weight:700;color:#14213A}
			.alpres .row{display:flex;gap:10px;flex-wrap:wrap;align-items:center}
			.alpres input.lnk{flex:1;min-width:260px;font-size:15px;padding:8px 12px;border-radius:10px;border:1px solid #c9c4b8}
			.alpres .btn{display:inline-flex;align-items:center;gap:6px;border-radius:999px;padding:8px 16px;font-weight:600;text-decoration:none;border:1px solid #14213A;color:#14213A;background:#fff;cursor:pointer;font-size:14px}
			.alpres .btn.pri{background:#14213A;color:#F6F2EA}
			.alpres .btn.gold{background:#C9973F;border-color:#C9973F;color:#14213A}
			.alpres .prev{position:relative;width:100%;aspect-ratio:16/9;border-radius:14px;overflow:hidden;background:#14213A}
			.alpres .prev iframe{position:absolute;inset:0;width:100%;height:100%;border:0}
			.alpres .muted{color:#5D6577}
			</style>
			<h1>Презентация ALASH LAW</h1>
			<?php if ( isset( $_GET['saved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
				<div class="notice notice-success"><p>Сохранено.</p></div>
			<?php endif; ?>
			<div class="card2">
				<p><b>Ссылка для показа</b> — открывается на любом устройстве (телефон, ноутбук, проектор), вход в админку не нужен.</p>
				<div class="row">
					<input class="lnk" id="alpres-link" type="text" readonly value="<?php echo esc_attr( $link ); ?>" onclick="this.select()">
					<button type="button" class="btn" id="alpres-copy">Копировать</button>
					<a class="btn pri" href="<?php echo esc_url( $link ); ?>" target="_blank" rel="noopener">Открыть</a>
					<?php if ( $pdf ) : ?><a class="btn gold" href="<?php echo esc_url( $pdf ); ?>" download>Скачать PDF</a><?php endif; ?>
				</div>
				<p class="muted">Управление: стрелки ← →, пробел, свайп; Esc — обзор всех слайдов; кнопка «Толық экран» — полный экран. На телефоне лучше повернуть экран горизонтально.</p>
			</div>
			<div class="card2">
				<div class="prev"><iframe src="<?php echo esc_url( $link ); ?>" title="Предпросмотр" allow="autoplay; fullscreen" loading="lazy"></iframe></div>
			</div>
			<?php if ( current_user_can( 'manage_options' ) ) : ?>
			<form class="card2" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="alpres_save">
				<?php wp_nonce_field( 'alpres_save' ); ?>
				<label><input type="checkbox" name="public" value="1" <?php checked( ! empty( $s['public'] ) ); ?>> Ссылка доступна всем (без входа)</label>
				<p class="muted">Если выключить — презентацию увидят только вошедшие редакторы и администраторы.</p>
				<button class="btn pri">Сохранить</button>
			</form>
			<?php endif; ?>
			<script>
			document.getElementById('alpres-copy').addEventListener('click', function () {
				var i = document.getElementById('alpres-link'), b = this;
				(navigator.clipboard ? navigator.clipboard.writeText(i.value) : Promise.reject()).catch(function () { i.select(); document.execCommand('copy'); });
				b.textContent = 'Скопировано'; setTimeout(function () { b.textContent = 'Копировать'; }, 1600);
			});
			</script>
		</div>
		<?php
	}
}

ALPRES::init();

add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), function ( $l ) {
	array_unshift( $l, '<a href="' . esc_url( admin_url( 'admin.php?page=alashlaw-presentation' ) ) . '">Открыть</a>' );
	return $l;
} );
