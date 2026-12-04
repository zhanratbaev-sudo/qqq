<?php
/**
 * Приложение администратора: /alash-admin/ (+ манифест и service worker, чтобы установить на телефон).
 */
defined( 'ABSPATH' ) || exit;

class ALAD_App {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'rewrites' ) );
		add_filter( 'query_vars', function ( $v ) { $v[] = 'alash_admin'; return $v; } );
		add_action( 'init', array( __CLASS__, 'early' ), 99 );
		add_action( 'template_redirect', array( __CLASS__, 'serve' ), 0 );
	}

	public static function rewrites() {
		add_rewrite_rule( '^alash-admin/?$', 'index.php?alash_admin=app', 'top' );
		add_rewrite_rule( '^alash-admin/manifest\.webmanifest$', 'index.php?alash_admin=manifest', 'top' );
		add_rewrite_rule( '^alash-admin/sw\.js$', 'index.php?alash_admin=sw', 'top' );
	}

	/** Открывается по самому адресу запроса — не зависит от правил перезаписи и домена. */
	public static function early() {
		if ( is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ! class_exists( 'ALS_Front' ) ) {
			return;
		}
		$p   = ALS_Front::path();
		$map = array( 'alash-admin' => 'app', 'alash-admin/manifest.webmanifest' => 'manifest', 'alash-admin/sw.js' => 'sw' );
		if ( isset( $_GET['alash_admin'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$p = array_search( sanitize_key( wp_unslash( $_GET['alash_admin'] ) ), $map, true ); // phpcs:ignore WordPress.Security.NonceVerification
		}
		if ( $p && isset( $map[ $p ] ) ) {
			self::output( $map[ $p ] );
		}
	}

	public static function url( $p = '' ) {
		return get_option( 'permalink_structure' ) ? home_url( '/alash-admin/' . $p ) : add_query_arg( 'alash_admin', $p ? ( 'sw.js' === $p ? 'sw' : 'manifest' ) : 'app', home_url( '/' ) );
	}

	public static function serve() {
		$w = get_query_var( 'alash_admin' );
		if ( ! $w && isset( $_GET['alash_admin'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$w = sanitize_key( wp_unslash( $_GET['alash_admin'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		}
		if ( $w ) {
			self::output( $w );
		}
	}

	public static function output( $w ) {
		if ( 'manifest' === $w ) {
			header( 'Content-Type: application/manifest+json; charset=utf-8' );
			echo wp_json_encode( array(
				'name' => 'ALASHLAW Admin', 'short_name' => 'ALASH Admin', 'start_url' => self::url(), 'scope' => self::url(), 'display' => 'standalone',
				'background_color' => '#F5F6F8', 'theme_color' => '#F5F6F8',
				'icons' => array( array( 'src' => ALAD_URL . 'app/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png' ), array( 'src' => ALAD_URL . 'app/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any maskable' ) ),
			), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
			exit;
		}
		if ( 'sw' === $w ) {
			header( 'Content-Type: text/javascript; charset=utf-8' );
			header( 'Cache-Control: no-cache' );
			echo "self.addEventListener('install',function(){self.skipWaiting()});self.addEventListener('activate',function(e){e.waitUntil(self.clients.claim())});self.addEventListener('fetch',function(){});";
			exit;
		}
		global $wp_query;
		if ( $wp_query ) {
			$wp_query->is_404 = false;
		}
		status_header( 200 );
		nocache_headers();
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		$v    = ALAD_VERSION . '.' . filemtime( ALAD_DIR . 'app/admin.js' ) . filemtime( ALAD_DIR . 'app/admin.css' );
		$html = (string) file_get_contents( ALAD_DIR . 'app/index.html' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		$html = preg_replace_callback( '#(href|src)="\./([^"]+)"#', function ( $m ) use ( $v ) {
			if ( 'manifest.webmanifest' === $m[2] ) {
				return $m[1] . '="' . esc_url( self::url( 'manifest.webmanifest' ) ) . '"';
			}
			return $m[1] . '="' . esc_url( ALAD_URL . 'app/' . $m[2] . ( preg_match( '/\.(js|css)$/', $m[2] ) ? '?v=' . rawurlencode( $v ) : '' ) ) . '"';
		}, $html );
		$cfg  = array(
			'api'     => esc_url_raw( rest_url( ALAD_NS . '/' ) ),
			'siteApi' => esc_url_raw( rest_url( ALS_NS . '/' ) ),
			'siteAssets' => ALS_URL . 'web/assets/',
			'nonce'   => wp_create_nonce( 'wp_rest' ),
			'site'    => ALS_Front::site_url(),
			'sw'      => self::url( 'sw.js' ),
			'logged'  => is_user_logged_in(),
			'allowed' => current_user_can( 'alash_panel' ),
			'ajax'    => admin_url( 'admin-ajax.php' ),
		);
		$html = str_replace( '<!--ALAD:CONFIG-->', '<script src="' . esc_url( ALS_URL . 'web/assets/js/icons.js?v=' . ALS_VERSION ) . '"></script><script>window.ALAD=' . wp_json_encode( $cfg, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . ';</script>', $html );
		header( 'Content-Type: text/html; charset=utf-8' );
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput
		exit;
	}
}
