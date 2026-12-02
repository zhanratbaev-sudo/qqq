<?php
/**
 * Публичная часть: приложение открывается на главной (или по адресу /alash/),
 * PWA‑манифест и service worker отдаются с корня сайта, чтобы приложение
 * можно было «Добавить на экран Домой» (iPhone) / «Установить» (Android).
 */
defined( 'ABSPATH' ) || exit;

class AL_Front {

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

	public static function serve() {
		$what = get_query_var( 'alashlaw' );
		if ( ! $what && isset( $_GET['alashlaw'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification — без ЧПУ
			$what = sanitize_key( wp_unslash( $_GET['alashlaw'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		}
		if ( ! $what && ! empty( AL_Data::settings()['front'] ) && ( is_front_page() || is_home() ) && ! is_admin() && ! isset( $_GET['s'] ) && ! isset( $_GET['p'] ) && ! isset( $_GET['page_id'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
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

	private static function url( $path ) {
		return get_option( 'permalink_structure' ) ? home_url( '/' . $path ) : add_query_arg( 'alashlaw', 'alashlaw.webmanifest' === $path ? 'manifest' : 'sw', home_url( '/' ) );
	}

	/** HTML приложения: тот же index.html, что в GitHub, с адресами плагина. */
	private static function app() {
		global $wp_query;
		$wp_query->is_404 = false;
		status_header( 200 );
		nocache_headers();
		$app  = AL_URL . 'app/';
		$html = (string) file_get_contents( AL_DIR . 'app/index.html' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		$v    = AL_VERSION . '.' . filemtime( AL_DIR . 'app/assets/js/app.js' );
		$html = preg_replace_callback( '#(href|src)="\./([^"]+)"#', function ( $m ) use ( $app, $v ) {
			if ( 'manifest.webmanifest' === $m[2] ) {
				return $m[1] . '="' . esc_url( self::url( 'alashlaw.webmanifest' ) ) . '"';
			}
			$q = preg_match( '/\.(js|css)$/', $m[2] ) ? '?v=' . rawurlencode( $v ) : '';
			return $m[1] . '="' . esc_url( $app . $m[2] . $q ) . '"';
		}, $html );
		$cfg  = array(
			'api'     => esc_url_raw( rest_url( AL_Rest::NS . '/' ) ),
			'base'    => $app,
			'lawsUrl' => esc_url_raw( rest_url( AL_Rest::NS . '/laws' ) ),
			'sw'      => self::url( 'alashlaw-sw.js' ),
			'swScope' => get_option( 'permalink_structure' ) ? wp_parse_url( home_url( '/' ), PHP_URL_PATH ) : null,
			'site'    => home_url( '/' ),
		);
		if ( ! $cfg['swScope'] ) {
			unset( $cfg['swScope'] );
		}
		$inject = '<script>window.ALASH_CONFIG=' . wp_json_encode( $cfg, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . ';</script>' . "\n";
		$html   = str_replace( '<script src="' . esc_url( $app . 'assets/js/config.js?v=' . rawurlencode( $v ) ) . '"></script>', $inject . '<script src="' . esc_url( $app . 'assets/js/config.js?v=' . rawurlencode( $v ) ) . '"></script>', $html );
		// Счётчики/аналитика других плагинов: выводим wp_head/wp_footer только если включено (по умолчанию — чистая страница)
		header( 'Content-Type: text/html; charset=utf-8' );
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput — собственный шаблон плагина
		exit;
	}

	private static function manifest() {
		header( 'Content-Type: application/manifest+json; charset=utf-8' );
		$m  = json_decode( (string) file_get_contents( AL_DIR . 'app/manifest.webmanifest' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		$app = AL_URL . 'app/';
		foreach ( $m['icons'] as &$i ) {
			$i['src'] = $app . $i['src'];
		}
		unset( $i );
		$home           = home_url( '/' );
		$m['start_url'] = $home . '#/';
		$m['scope']     = $home;
		$m['id']        = $home;
		foreach ( $m['shortcuts'] as &$s ) {
			$s['url'] = $home . ltrim( $s['url'], './' );
		}
		unset( $s );
		echo wp_json_encode( $m, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ); // phpcs:ignore WordPress.Security.EscapeOutput
		exit;
	}

	private static function sw() {
		header( 'Content-Type: text/javascript; charset=utf-8' );
		header( 'Service-Worker-Allowed: /' );
		header( 'Cache-Control: no-cache' );
		readfile( AL_DIR . 'app/sw.js' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}
}
