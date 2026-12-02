<?php
/**
 * Вывод сайта: главная (или /alash/), PWA‑манифест и service worker с корня сайта.
 * Другие плагины добавляют свои файлы через фильтры alashlaw_head / alashlaw_foot и сообщают о себе через alashlaw_ai_active.
 */
defined( 'ABSPATH' ) || exit;

class ALS_Front {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'rewrites' ) );
		add_filter( 'query_vars', function ( $v ) { $v[] = 'alashlaw'; return $v; } );
		add_action( 'template_redirect', array( __CLASS__, 'serve' ), 0 );
		add_filter( 'redirect_canonical', function ( $r ) { return get_query_var( 'alashlaw' ) ? false : $r; } );
	}

	public static function rewrites() {
		add_rewrite_rule( '^alash/?$', 'index.php?alashlaw=app', 'top' );
		add_rewrite_rule( '^alashlaw\.webmanifest$', 'index.php?alashlaw=manifest', 'top' );
		add_rewrite_rule( '^alashlaw-sw\.js$', 'index.php?alashlaw=sw', 'top' );
	}

	public static function site_url() {
		return ! empty( ALS_Data::settings()['front'] ) ? home_url( '/' ) : home_url( '/alash/' );
	}

	public static function serve() {
		$what = get_query_var( 'alashlaw' );
		if ( ! $what && isset( $_GET['alashlaw'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$what = sanitize_key( wp_unslash( $_GET['alashlaw'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		}
		global $wp;
		$root = isset( $wp->request ) && '' === trim( (string) $wp->request, '/' ) && ! get_query_var( 'alash_admin' );
		if ( ! $what && $root && ! empty( ALS_Data::settings()['front'] ) && ( is_front_page() || is_home() ) && ! is_admin() && ! isset( $_GET['s'] ) && ! isset( $_GET['p'] ) && ! isset( $_GET['page_id'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$what = 'app';
		}
		if ( 'manifest' === $what ) {
			self::manifest();
		} elseif ( 'sw' === $what ) {
			self::sw();
		} elseif ( 'app' === $what ) {
			self::app();
		}
	}

	private static function route_url( $path, $q ) {
		return get_option( 'permalink_structure' ) ? home_url( '/' . $path ) : add_query_arg( 'alashlaw', $q, home_url( '/' ) );
	}

	/** Адреса файлов в index.html → адреса плагина, плюс настройки для скриптов. */
	public static function app() {
		global $wp_query;
		$wp_query->is_404 = false;
		status_header( 200 );
		nocache_headers();
		$web  = ALS_URL . 'web/';
		$v    = ALS_VERSION . '.' . filemtime( ALS_DIR . 'web/assets/js/site.js' ) . filemtime( ALS_DIR . 'web/assets/css/site.css' );
		$html = (string) file_get_contents( ALS_DIR . 'web/index.html' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		$html = preg_replace_callback( '#(href|src)="\./([^"]+)"#', function ( $m ) use ( $web, $v ) {
			if ( 'manifest.webmanifest' === $m[2] ) {
				return $m[1] . '="' . esc_url( self::route_url( 'alashlaw.webmanifest', 'manifest' ) ) . '"';
			}
			return $m[1] . '="' . esc_url( $web . $m[2] . ( preg_match( '/\.(js|css)$/', $m[2] ) ? '?v=' . rawurlencode( $v ) : '' ) ) . '"';
		}, $html );
		$user = wp_get_current_user();
		$cfg  = array(
			'api'     => esc_url_raw( rest_url( ALS_NS . '/' ) ),
			'aiApi'   => esc_url_raw( rest_url( ALS_NS . '/' ) ),
			'base'    => $web,
			'lawsUrl' => esc_url_raw( rest_url( ALS_NS . '/laws' ) ),
			'nonce'   => wp_create_nonce( 'wp_rest' ),
			'sw'      => self::route_url( 'alashlaw-sw.js', 'sw' ),
			'ai'      => (bool) apply_filters( 'alashlaw_ai_active', false ),
			'site'    => untrailingslashit( home_url() ),
			'reg'     => ! empty( ALS_Data::settings()['registration'] ),
		);
		if ( get_option( 'permalink_structure' ) ) {
			$cfg['swScope'] = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		}
		$head = '<script>window.ALASH_CONFIG=' . wp_json_encode( $cfg, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . ';</script>' . "\n" . apply_filters( 'alashlaw_head', '' );
		$html = str_replace( array( '<!--ALASH:HEAD-->', '<!--ALASH:FOOT-->' ), array( $head, apply_filters( 'alashlaw_foot', '' ) ), $html );
		header( 'Content-Type: text/html; charset=utf-8' );
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput — собственный шаблон плагина
		exit;
	}

	private static function manifest() {
		header( 'Content-Type: application/manifest+json; charset=utf-8' );
		$m    = json_decode( (string) file_get_contents( ALS_DIR . 'web/manifest.webmanifest' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		$home = self::site_url();
		foreach ( $m['icons'] as &$i ) {
			$i['src'] = ALS_URL . 'web/' . $i['src'];
		}
		unset( $i );
		foreach ( $m['shortcuts'] as &$s ) {
			$s['url'] = $home . ltrim( $s['url'], './' );
		}
		unset( $s );
		$m['start_url'] = $home . '#/';
		$m['scope']     = home_url( '/' );
		$m['id']        = home_url( '/' );
		echo wp_json_encode( $m, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ); // phpcs:ignore WordPress.Security.EscapeOutput
		exit;
	}

	private static function sw() {
		header( 'Content-Type: text/javascript; charset=utf-8' );
		header( 'Service-Worker-Allowed: /' );
		header( 'Cache-Control: no-cache' );
		readfile( ALS_DIR . 'web/sw.js' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}
}
