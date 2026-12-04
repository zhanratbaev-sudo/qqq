<?php
/**
 * REST сайта: /wp-json/alashlaw/v1/health и /laws (каталог + официальные статьи + новости). CORS для демо на GitHub Pages.
 */
defined( 'ABSPATH' ) || exit;

class ALS_Rest {

	public static function init() {
		add_action( 'rest_api_init', function () {
			register_rest_route( ALS_NS, '/health', array( 'methods' => 'GET', 'permission_callback' => '__return_true', 'callback' => function () {
				return array( 'ok' => true, 'ai' => (bool) apply_filters( 'alashlaw_ai_ready', false ), 'version' => ALS_VERSION );
			} ) );
			register_rest_route( ALS_NS, '/laws/(?P<id>[a-z0-9\-_]+)/text', array( 'methods' => 'GET', 'permission_callback' => '__return_true', 'callback' => function ( $r ) {
				$t = ALS_Data::full_text( (string) $r['id'], 'ru' === $r->get_param( 'lang' ) ? 'ru' : 'kz' );
				return $t ? $t : new WP_Error( 'als_404', 'not found', array( 'status' => 404 ) );
			} ) );
			register_rest_route( ALS_NS, '/laws', array( 'methods' => 'GET', 'permission_callback' => '__return_true', 'callback' => function () {
				return ALS_Data::merged();
			} ) );
		} );
		add_filter( 'rest_pre_serve_request', array( __CLASS__, 'cors' ), 20, 4 );
	}

	public static function cors( $served, $result, $request, $server ) {
		if ( 0 !== strpos( $request->get_route(), '/' . ALS_NS ) ) {
			return $served;
		}
		$origin = get_http_origin();
		if ( $origin && self::allowed( $origin ) ) {
			header( 'Access-Control-Allow-Origin: ' . esc_url_raw( $origin ) );
			header( 'Access-Control-Allow-Methods: GET, POST, OPTIONS' );
			header( 'Access-Control-Allow-Headers: Content-Type' );
			header( 'Vary: Origin' );
		}
		return $served;
	}

	public static function allowed( $origin ) {
		foreach ( preg_split( '/\s+/', (string) ALS_Data::settings()['cors'] ) as $pat ) {
			if ( '' !== $pat && preg_match( '#^' . str_replace( '\*', '[a-z0-9-]+', preg_quote( rtrim( $pat, '/' ), '#' ) ) . '$#i', rtrim( $origin, '/' ) ) ) {
				return true;
			}
		}
		return false;
	}
}
