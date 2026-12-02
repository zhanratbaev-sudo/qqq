<?php
/**
 * REST API: /wp-json/alashlaw/v1/…
 *   GET  health    — есть ли ИИ
 *   GET  laws      — каталог законов (+ импортированные официальные статьи, + новости)
 *   POST chat      — вопрос ИИ
 *   POST feedback  — оценка ответа 👍/👎
 *   POST admin/test, admin/review — для панели администратора
 * CORS: разрешены адреса из настроек (по умолчанию *.github.io и localhost:8080) — чтобы демо на GitHub Pages работало с ИИ сайта.
 */
defined( 'ABSPATH' ) || exit;

class AL_Rest {

	const NS = 'alashlaw/v1';

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_filter( 'rest_pre_serve_request', array( __CLASS__, 'cors' ), 20, 4 );
	}

	public static function routes() {
		$pub = '__return_true';
		register_rest_route( self::NS, '/health', array( 'methods' => 'GET', 'callback' => function () { return array( 'ok' => true, 'ai' => (bool) AL_Data::keys(), 'grounding' => ! empty( AL_Data::settings()['grounding'] ), 'version' => AL_VERSION ); }, 'permission_callback' => $pub ) );
		register_rest_route( self::NS, '/laws', array( 'methods' => 'GET', 'callback' => function () { return AL_Data::merged(); }, 'permission_callback' => $pub ) );
		register_rest_route( self::NS, '/chat', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'chat' ), 'permission_callback' => $pub ) );
		register_rest_route( self::NS, '/feedback', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'feedback' ), 'permission_callback' => $pub ) );
		$adm = function () { return current_user_can( 'manage_options' ); };
		register_rest_route( self::NS, '/admin/test', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'admin_test' ), 'permission_callback' => $adm ) );
		register_rest_route( self::NS, '/admin/review', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'admin_review' ), 'permission_callback' => $adm ) );
	}

	public static function ip_hash() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		return substr( hash_hmac( 'sha256', $ip, wp_salt( 'auth' ) ), 0, 32 ); // IP не хранится — только обезличенный код
	}

	public static function chat( WP_REST_Request $r ) {
		$s   = AL_Data::settings();
		$who = self::ip_hash();
		// лимит: N сообщений за 10 минут с одного устройства/IP
		$k   = 'alashlaw_rl_' . $who;
		$cnt = (int) get_transient( $k );
		if ( $cnt >= max( 1, (int) $s['per_ip'] ) ) {
			return new WP_Error( 'al_rate', 'rate limit', array( 'status' => 429 ) );
		}
		set_transient( $k, $cnt + 1, 10 * MINUTE_IN_SECONDS );
		// дневной лимит
		$dk  = 'alashlaw_day_' . gmdate( 'Ymd' );
		$day = (int) get_transient( $dk );
		if ( (int) $s['daily'] > 0 && $day >= (int) $s['daily'] ) {
			return new WP_Error( 'al_rate', 'daily limit', array( 'status' => 429 ) );
		}
		set_transient( $dk, $day + 1, DAY_IN_SECONDS );

		$req = $r->get_json_params();
		$res = AL_AI::ask( is_array( $req ) ? $req : array() );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$id = wp_generate_uuid4();
		AL_Data::log( array(
			'id' => $id, 'ts' => current_time( 'mysql' ), 'mode' => $res['mode'], 'lang' => $res['lang'],
			'q' => mb_substr( $res['q'], 0, 2000 ), 'reply' => $res['reply'], 'sources' => wp_json_encode( $res['sources'] ),
			'model' => $res['model'], 'who' => $who,
		) );
		return array( 'reply' => $res['reply'], 'sources' => $res['sources'], 'id' => $id );
	}

	public static function feedback( WP_REST_Request $r ) {
		global $wpdb;
		$id     = sanitize_text_field( (string) $r->get_param( 'id' ) );
		$rating = max( -1, min( 1, (int) $r->get_param( 'rating' ) ) );
		if ( $id ) {
			$wpdb->update( AL_Data::t_log(), array( 'rating' => $rating ), array( 'id' => $id, 'who' => self::ip_hash() ) ); // phpcs:ignore WordPress.DB — оценивать может только автор вопроса
		}
		return array( 'ok' => true );
	}

	/** Тестирование (раздел 8 ТЗ): один контрольный вопрос → ответ ИИ, сохраняется в журнал с пометкой test. */
	public static function admin_test( WP_REST_Request $r ) {
		$q    = sanitize_textarea_field( (string) $r->get_param( 'q' ) );
		$mode = 'cyber' === $r->get_param( 'mode' ) ? 'cyber' : 'law';
		$lang = 'ru' === $r->get_param( 'lang' ) ? 'ru' : 'kz';
		$res  = AL_AI::ask( array( 'mode' => $mode, 'lang' => $lang, 'messages' => array( array( 'role' => 'user', 'text' => $q ) ) ) );
		if ( is_wp_error( $res ) ) {
			return array( 'ok' => false, 'error' => (string) get_option( 'alashlaw_last_error', $res->get_error_message() ) );
		}
		$id = wp_generate_uuid4();
		AL_Data::log( array( 'id' => $id, 'ts' => current_time( 'mysql' ), 'mode' => $mode, 'lang' => $lang, 'q' => $q, 'reply' => $res['reply'], 'sources' => wp_json_encode( $res['sources'] ), 'model' => $res['model'], 'who' => 'test' ) );
		return array( 'ok' => true, 'id' => $id, 'reply' => $res['reply'], 'sources' => $res['sources'], 'model' => $res['model'] );
	}

	/** Регистрация ошибок: администратор отмечает ответ «верно / ошибка» и пишет исправление. */
	public static function admin_review( WP_REST_Request $r ) {
		global $wpdb;
		$review = in_array( $r->get_param( 'review' ), array( 'ok', 'error', '' ), true ) ? $r->get_param( 'review' ) : '';
		$wpdb->update( AL_Data::t_log(), array( 'review' => $review, 'note' => sanitize_textarea_field( (string) $r->get_param( 'note' ) ) ), array( 'id' => sanitize_text_field( (string) $r->get_param( 'id' ) ) ) ); // phpcs:ignore WordPress.DB
		return array( 'ok' => true );
	}

	public static function cors( $served, $result, $request, $server ) {
		if ( 0 !== strpos( $request->get_route(), '/' . self::NS ) || 0 === strpos( $request->get_route(), '/' . self::NS . '/admin' ) ) {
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
		foreach ( preg_split( '/\s+/', (string) AL_Data::settings()['cors'] ) as $pat ) {
			if ( '' === $pat ) {
				continue;
			}
			$re = '#^' . str_replace( '\*', '[a-z0-9-]+', preg_quote( rtrim( $pat, '/' ), '#' ) ) . '$#i';
			if ( preg_match( $re, rtrim( $origin, '/' ) ) ) {
				return true;
			}
		}
		return false;
	}
}
