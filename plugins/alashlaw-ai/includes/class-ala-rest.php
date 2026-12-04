<?php
/**
 * REST ИИ (то же пространство имён, что у сайта: /wp-json/alashlaw/v1/):
 *   POST chat · POST feedback · GET|POST ai/history (история диалогов в кабинете)
 */
defined( 'ABSPATH' ) || exit;

class ALA_Rest {

	const HIST = 'alash_chats';

	public static function init() {
		add_action( 'rest_api_init', function () {
			register_rest_route( ALS_NS, '/chat', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'chat' ), 'permission_callback' => '__return_true' ) );
			register_rest_route( ALS_NS, '/feedback', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'feedback' ), 'permission_callback' => '__return_true' ) );
			register_rest_route( ALS_NS, '/ai/transcribe', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'transcribe' ), 'permission_callback' => '__return_true' ) );
			register_rest_route( ALS_NS, '/ai/history', array( 'methods' => array( 'GET', 'POST' ), 'callback' => array( __CLASS__, 'history' ), 'permission_callback' => 'is_user_logged_in' ) );
		} );
	}

	const MAX_BODY = 12582912; // 12 МБ на весь запрос (PDF до 8 МБ в base64 ≈ 11 МБ)

	public static function chat( WP_REST_Request $r ) {
		$s   = ALA_Settings::get();
		$who = ALA_Settings::who();
		/* Защита сервера: размер запроса и число файлов в день (гость — 3, вошедший — 20) */
		if ( strlen( (string) $r->get_body() ) > self::MAX_BODY ) {
			return new WP_Error( 'ala_big', 'file too large', array( 'status' => 413 ) );
		}
		$req = $r->get_json_params();
		if ( is_array( $req ) && ! empty( $req['file'] ) ) {
			$fk = 'ala_files_' . $who . gmdate( 'Ymd' );
			$fc = (int) get_transient( $fk );
			if ( $fc >= ( is_user_logged_in() ? 20 : 3 ) ) {
				return new WP_Error( 'ala_files', 'daily file limit', array( 'status' => 429 ) );
			}
			set_transient( $fk, $fc + 1, DAY_IN_SECONDS );
		}
		$k   = 'ala_rl_' . $who;
		$cnt = (int) get_transient( $k );
		if ( $cnt >= max( 1, (int) $s['per_ip'] ) ) {
			return new WP_Error( 'ala_rate', 'rate limit', array( 'status' => 429 ) );
		}
		set_transient( $k, $cnt + 1, 10 * MINUTE_IN_SECONDS );
		/* Гости: несколько вопросов в день, дальше — предложение войти */
		if ( ! is_user_logged_in() && (int) $s['guest_daily'] > 0 ) {
			$gk = 'ala_guest_' . $who . gmdate( 'Ymd' );
			$gc = (int) get_transient( $gk );
			if ( $gc >= (int) $s['guest_daily'] ) {
				return new WP_Error( 'ala_login', 'login required', array( 'status' => 401, 'limit' => (int) $s['guest_daily'] ) );
			}
			set_transient( $gk, $gc + 1, DAY_IN_SECONDS );
		}
		$dk  = 'ala_day_' . gmdate( 'Ymd' );
		$day = (int) get_transient( $dk );
		if ( (int) $s['daily'] > 0 && $day >= (int) $s['daily'] ) {
			return new WP_Error( 'ala_rate', 'daily limit', array( 'status' => 429 ) );
		}
		set_transient( $dk, $day + 1, DAY_IN_SECONDS );

		$res = ALA_AI::ask( is_array( $req ) ? $req : array() );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$id = wp_generate_uuid4();
		ALA_Settings::log( array(
			'id' => $id, 'ts' => current_time( 'mysql' ), 'mode' => $res['mode'], 'lang' => $res['lang'], 'q' => mb_substr( $res['q'], 0, 2000 ),
			'reply' => $res['reply'], 'sources' => wp_json_encode( $res['sources'] ), 'model' => $res['model'], 'who' => $who, 'user_id' => get_current_user_id(),
		) );
		$left = is_user_logged_in() || ! (int) $s['guest_daily'] ? -1 : max( 0, (int) $s['guest_daily'] - (int) get_transient( 'ala_guest_' . $who . gmdate( 'Ymd' ) ) );
		return array( 'reply' => $res['reply'], 'sources' => $res['sources'], 'id' => $id, 'guestLeft' => $left );
	}

	public static function transcribe( WP_REST_Request $r ) {
		$k   = 'ala_tr_' . ALA_Settings::who();
		$cnt = (int) get_transient( $k );
		if ( $cnt >= 30 ) {
			return new WP_Error( 'ala_rate', 'rate limit', array( 'status' => 429 ) );
		}
		set_transient( $k, $cnt + 1, 10 * MINUTE_IN_SECONDS );
		$mime = (string) $r->get_param( 'mime' );
		$data = preg_replace( '/[^A-Za-z0-9+\/=]/', '', (string) $r->get_param( 'data' ) );
		if ( ! preg_match( '#^audio/(webm|mp4|mpeg|ogg|wav|x-m4a|aac)#', $mime ) || strlen( $data ) < 100 || strlen( $data ) > 8000000 ) {
			return new WP_Error( 'ala_bad', 'bad audio', array( 'status' => 400 ) );
		}
		$t = ALA_AI::transcribe( preg_replace( '/;.*$/', '', $mime ), $data, 'ru' === $r->get_param( 'lang' ) ? 'ru' : 'kz' );
		return is_wp_error( $t ) ? $t : array( 'text' => $t );
	}

	public static function feedback( WP_REST_Request $r ) {
		global $wpdb;
		$id = sanitize_text_field( (string) $r->get_param( 'id' ) );
		if ( $id ) { // оценить может только автор вопроса (то же устройство)
			$wpdb->update( ALA_Settings::t_log(), array( 'rating' => max( -1, min( 1, (int) $r->get_param( 'rating' ) ) ) ), array( 'id' => $id, 'who' => ALA_Settings::who() ) ); // phpcs:ignore WordPress.DB
		}
		return array( 'ok' => true );
	}

	public static function history( WP_REST_Request $r ) {
		$uid  = get_current_user_id();
		$list = get_user_meta( $uid, self::HIST, true );
		$list = is_array( $list ) ? $list : array();
		if ( 'GET' === $r->get_method() ) {
			return array( 'chats' => $list );
		}
		$c = $r->get_param( 'chat' );
		if ( ! is_array( $c ) || empty( $c['id'] ) ) {
			return new WP_Error( 'ala_bad', 'bad', array( 'status' => 400 ) );
		}
		$msgs = array();
		foreach ( array_slice( (array) ( isset( $c['messages'] ) ? $c['messages'] : array() ), -40 ) as $m ) {
			$msgs[] = array(
				'role'    => isset( $m['role'] ) && 'user' === $m['role'] ? 'user' : 'ai',
				'text'    => mb_substr( sanitize_textarea_field( isset( $m['text'] ) ? (string) $m['text'] : '' ), 0, 8000 ),
				'file'    => isset( $m['file'] ) ? sanitize_file_name( (string) $m['file'] ) : null,
				'id'      => isset( $m['id'] ) ? sanitize_text_field( (string) $m['id'] ) : null,
				'rating'  => isset( $m['rating'] ) ? (int) $m['rating'] : 0,
				'sources' => array_slice( array_map( function ( $s ) { return array( 'title' => sanitize_text_field( isset( $s['title'] ) ? $s['title'] : '' ), 'url' => esc_url_raw( isset( $s['url'] ) ? $s['url'] : '' ) ); }, (array) ( isset( $m['sources'] ) ? $m['sources'] : array() ) ), 0, 6 ),
			);
		}
		$chat = array( 'id' => sanitize_key( $c['id'] ), 'mode' => isset( $c['mode'] ) && 'cyber' === $c['mode'] ? 'cyber' : 'law', 'title' => mb_substr( sanitize_text_field( isset( $c['title'] ) ? $c['title'] : '' ), 0, 80 ), 'ts' => (int) ( isset( $c['ts'] ) ? $c['ts'] : 0 ), 'messages' => $msgs );
		$list = array_values( array_filter( $list, function ( $x ) use ( $chat ) { return $x['id'] !== $chat['id']; } ) );
		array_unshift( $list, $chat );
		update_user_meta( $uid, self::HIST, array_slice( $list, 0, 60 ) );
		return array( 'ok' => true );
	}
}
