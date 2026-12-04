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
		add_action( 'init', array( __CLASS__, 'early' ), 99 );
		add_action( 'template_redirect', array( __CLASS__, 'serve' ), 0 );
		add_filter( 'redirect_canonical', function ( $r ) { return get_query_var( 'alashlaw' ) ? false : $r; } );
		/* Круглый логотип ALASH LAW — значок сайта во вкладке и в поиске Google / Яндекс (если в WordPress не задан свой) */
		add_filter( 'get_site_icon_url', array( __CLASS__, 'site_icon' ), 10, 2 );
		add_action( 'wp_head', array( __CLASS__, 'icon_tags' ), 2 );
		add_action( 'do_faviconico', function () { wp_safe_redirect( ALS_URL . 'web/assets/icons/favicon.ico', 301 ); exit; }, 5 );
	}

	public static function site_icon( $url, $size = 512 ) {
		if ( $url ) {
			return $url;
		}
		$n = $size <= 48 ? 48 : ( $size <= 96 ? 96 : ( $size <= 192 ? 192 : 512 ) );
		return ALS_URL . 'web/assets/icons/favicon-' . $n . '.png';
	}

	public static function icon_tags() {
		if ( has_site_icon() ) {
			return;
		}
		echo self::icon_html(); // phpcs:ignore WordPress.Security.EscapeOutput
	}

	public static function icon_html() {
		$i = ALS_URL . 'web/assets/icons/';
		return '<link rel="icon" href="' . esc_url( $i . 'favicon.ico' ) . '" sizes="any">' . "\n" .
			'<link rel="icon" type="image/png" sizes="48x48" href="' . esc_url( $i . 'favicon-48.png' ) . '">' . "\n" .
			'<link rel="icon" type="image/png" sizes="96x96" href="' . esc_url( $i . 'favicon-96.png' ) . '">' . "\n" .
			'<link rel="icon" type="image/png" sizes="192x192" href="' . esc_url( $i . 'favicon-192.png' ) . '">' . "\n" .
			'<link rel="apple-touch-icon" href="' . esc_url( $i . 'apple-touch-icon.png' ) . '">' . "\n";
	}

	public static function rewrites() {
		add_rewrite_rule( '^alash/?$', 'index.php?alashlaw=app', 'top' );
		add_rewrite_rule( '^alashlaw\.webmanifest$', 'index.php?alashlaw=manifest', 'top' );
		add_rewrite_rule( '^alashlaw-sw\.js$', 'index.php?alashlaw=sw', 'top' );
	}

	/** Страница не должна попадать в кэш (LiteSpeed, WP Rocket, W3TC, SG, Cloudflare APO): в ней свежий nonce. */
	public static function no_cache() {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		do_action( 'litespeed_control_set_nocache', 'alashlaw' );
		if ( ! headers_sent() ) {
			header( 'Cache-Control: no-cache, no-store, must-revalidate, max-age=0' );
			header( 'X-LiteSpeed-Cache-Control: no-cache' );
		}
	}

	/** Сброс кэша популярных плагинов (после установки/обновления/настроек). */
	public static function purge_caches() {
		if ( function_exists( 'rocket_clean_domain' ) ) { rocket_clean_domain(); }
		if ( function_exists( 'w3tc_flush_all' ) ) { w3tc_flush_all(); }
		if ( function_exists( 'wp_cache_clear_cache' ) ) { wp_cache_clear_cache(); }
		if ( function_exists( 'sg_cachepress_purge_cache' ) ) { sg_cachepress_purge_cache(); }
		do_action( 'litespeed_purge_all' );
		wp_cache_flush();
	}

	/** Путь запроса относительно адреса сайта (работает на любом домене и в подпапке, без правил перезаписи). */
	public static function path() {
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ) : '';
		$base = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		if ( $base && 0 === strpos( $uri, $base ) ) {
			$uri = substr( $uri, strlen( $base ) );
		}
		return trim( preg_replace( '#^index\.php/?#', '', ltrim( $uri, '/' ) ), '/' );
	}

	/** Ранний вывод по адресу — не зависит от ЧПУ и flush_rewrite_rules. */
	public static function early() {
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || 'cli' === PHP_SAPI || empty( $_SERVER['REQUEST_URI'] ) ) {
			return;
		}
		$map = array( 'alash' => 'app', 'alashlaw.webmanifest' => 'manifest', 'alashlaw-sw.js' => 'sw' );
		$p   = self::path();
		/* Главная: отдаём сайт сразу, до темы, мобильных/AMP‑плагинов и редиректов (на телефоне открывалась другая страница). */
		if ( '' === $p && ! empty( ALS_Data::settings()['front'] ) ) {
			$skip = array_diff( array_keys( $_GET ), array( 'utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'fbclid', 'gclid', 'yclid', 'egov_error', 'auth_error', 'amp' ) ); // phpcs:ignore WordPress.Security.NonceVerification
			if ( ! $skip && 'GET' === ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : 'GET' ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
				self::app();
			}
		}
		if ( isset( $_GET['alashlaw'] ) && in_array( $_GET['alashlaw'], array( 'app', 'manifest', 'sw' ), true ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$p = array_search( sanitize_key( wp_unslash( $_GET['alashlaw'] ) ), $map, true ); // phpcs:ignore WordPress.Security.NonceVerification
		}
		if ( isset( $map[ $p ] ) ) {
			'app' === $map[ $p ] ? self::app() : ( 'manifest' === $map[ $p ] ? self::manifest() : self::sw() );
		}
	}

	public static function site_url() {
		return ! empty( ALS_Data::settings()['front'] ) ? home_url( '/' ) : ( get_option( 'permalink_structure' ) ? home_url( '/alash/' ) : add_query_arg( 'alashlaw', 'app', home_url( '/' ) ) );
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
		if ( $wp_query ) {
			$wp_query->is_404 = false;
		}
		status_header( 200 );
		self::no_cache();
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
			'ajax'    => admin_url( 'admin-ajax.php' ),
			'blogUrl' => esc_url_raw( rest_url( ALS_NS . '/blog' ) ),
			'egov'    => class_exists( 'ALS_Egov' ) ? array( 'enabled' => ALS_Egov::ready(), 'only' => ALS_Egov::only(), 'url' => ALS_Egov::start_url() ) : null,
			'auth'    => class_exists( 'ALS_Auth' ) ? ALS_Auth::methods() : null,
			'ui'      => ALS_Data::ui(),
			'admin'   => class_exists( 'ALAD_App' ) ? esc_url_raw( ALAD_App::url() ) : '',
		);
		if ( get_option( 'permalink_structure' ) ) {
			$cfg['swScope'] = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		}
		$head = '<script>window.ALASH_CONFIG=' . wp_json_encode( $cfg, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . ';</script>' . "\n" . apply_filters( 'alashlaw_head', '' );
		$html = str_replace( array( '<!--ALASH:HEAD-->', '<!--ALASH:FOOT-->' ), array( $head, apply_filters( 'alashlaw_foot', '' ) ), $html );
		/* SEO‑плагин меняет заголовок и описание страницы */
		$html = (string) apply_filters( 'alashlaw_html', $html );
		header( 'Content-Type: text/html; charset=utf-8' );
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput — собственный шаблон плагина
		exit;
	}

	public static function manifest() {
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

	public static function sw() {
		header( 'Content-Type: text/javascript; charset=utf-8' );
		header( 'Service-Worker-Allowed: /' );
		header( 'Cache-Control: no-cache' );
		readfile( ALS_DIR . 'web/sw.js' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}
}
