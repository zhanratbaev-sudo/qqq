<?php
/**
 * Вход через eGov (OpenID Connect / OAuth 2.0, authorization code).
 * ФИО и ИИН берутся из ответа eGov IDP. Полный ИИН НЕ хранится: только HMAC‑хэш (для поиска аккаунта)
 * и маска с последними 4 цифрами (для показа). Адреса IDP и client_id/secret выдаёт оператор eGov по заявке —
 * их вписывают в Настройки → ALASHLAW — Сайт → «Вход через eGov».
 */
defined( 'ABSPATH' ) || exit;

class ALS_Egov {

	const OPT = 'alashlaw_egov';

	public static function defaults() {
		return array( 'enabled' => 0, 'only' => 0, 'client_id' => '', 'client_secret' => '', 'authorize_url' => '', 'token_url' => '', 'userinfo_url' => '', 'scope' => 'openid profile', 'iin_claim' => 'iin', 'name_claim' => 'name' );
	}
	public static function get() {
		return wp_parse_args( (array) get_option( self::OPT, array() ), self::defaults() );
	}
	public static function ready() {
		$s = self::get();
		return ! empty( $s['enabled'] ) && $s['client_id'] && $s['authorize_url'] && $s['token_url'] && $s['userinfo_url'];
	}
	public static function only() {
		return self::ready() && ! empty( self::get()['only'] );
	}
	public static function start_url() {
		return add_query_arg( 'alashlaw_egov', 'start', home_url( '/' ) );
	}
	private static function redirect_uri() {
		return add_query_arg( 'alashlaw_egov', 'callback', home_url( '/' ) );
	}

	public static function init() {
		add_action( 'init', array( __CLASS__, 'route' ), 98 );
	}

	public static function route() {
		if ( empty( $_GET['alashlaw_egov'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$step = sanitize_key( wp_unslash( $_GET['alashlaw_egov'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		nocache_headers();
		if ( ! self::ready() ) {
			self::fail( 'not_configured' );
		}
		$s = self::get();
		if ( 'start' === $step ) {
			$state = wp_generate_password( 32, false );
			set_transient( 'als_egov_' . $state, 1, 10 * MINUTE_IN_SECONDS );
			wp_redirect( add_query_arg( array( // phpcs:ignore WordPress.Security.SafeRedirect — адрес IDP задаёт администратор
				'response_type' => 'code', 'client_id' => rawurlencode( $s['client_id'] ), 'redirect_uri' => rawurlencode( self::redirect_uri() ),
				'scope' => rawurlencode( $s['scope'] ), 'state' => $state, 'nonce' => wp_generate_password( 16, false ),
			), $s['authorize_url'] ) );
			exit;
		}
		if ( 'callback' !== $step ) {
			return;
		}
		$state = isset( $_GET['state'] ) ? sanitize_text_field( wp_unslash( $_GET['state'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$code  = isset( $_GET['code'] ) ? sanitize_text_field( wp_unslash( $_GET['code'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! $state || ! get_transient( 'als_egov_' . $state ) || ! $code ) {
			self::fail( 'state' );
		}
		delete_transient( 'als_egov_' . $state );
		$tok = wp_remote_post( $s['token_url'], array( 'timeout' => 20, 'headers' => array( 'Accept' => 'application/json' ), 'body' => array(
			'grant_type' => 'authorization_code', 'code' => $code, 'redirect_uri' => self::redirect_uri(), 'client_id' => $s['client_id'], 'client_secret' => $s['client_secret'],
		) ) );
		$tj  = is_wp_error( $tok ) ? null : json_decode( wp_remote_retrieve_body( $tok ), true );
		if ( empty( $tj['access_token'] ) ) {
			self::fail( 'token' );
		}
		$ui = wp_remote_get( $s['userinfo_url'], array( 'timeout' => 20, 'headers' => array( 'Authorization' => 'Bearer ' . $tj['access_token'], 'Accept' => 'application/json' ) ) );
		$c  = is_wp_error( $ui ) ? null : json_decode( wp_remote_retrieve_body( $ui ), true );
		if ( ! is_array( $c ) ) {
			self::fail( 'userinfo' );
		}
		$iin = '';
		foreach ( array( $s['iin_claim'], 'iin', 'IIN', 'sub' ) as $k ) {
			if ( ! empty( $c[ $k ] ) && preg_match( '/^\d{12}$/', (string) $c[ $k ] ) ) {
				$iin = (string) $c[ $k ];
				break;
			}
		}
		if ( ! $iin ) {
			self::fail( 'iin' );
		}
		$name = ! empty( $c[ $s['name_claim'] ] ) ? $c[ $s['name_claim'] ] : trim( ( isset( $c['given_name'] ) ? $c['given_name'] : '' ) . ' ' . ( isset( $c['family_name'] ) ? $c['family_name'] : '' ) );
		$name = sanitize_text_field( mb_substr( $name ? $name : 'eGov', 0, 60 ) );
		$hash = hash_hmac( 'sha256', $iin, wp_salt( 'auth' ) );
		$u    = get_users( array( 'meta_key' => 'alash_iin_hash', 'meta_value' => $hash, 'number' => 1 ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		if ( $u ) {
			$id = $u[0]->ID;
			wp_update_user( array( 'ID' => $id, 'display_name' => $name ) );
		} else {
			if ( ALS_Ban::check_register() ) {
				self::fail( 'banned' );
			}
			$email = ! empty( $c['email'] ) && is_email( $c['email'] ) && ! email_exists( $c['email'] ) ? $c['email'] : 'egov-' . substr( $hash, 0, 12 ) . '@egov.invalid';
			$id    = wp_insert_user( array( 'user_login' => 'egov_' . substr( $hash, 0, 12 ), 'user_email' => $email, 'user_pass' => wp_generate_password( 32 ), 'display_name' => $name, 'first_name' => $name, 'nickname' => 'egov_' . substr( $hash, 0, 6 ), 'role' => 'subscriber' ) );
			if ( is_wp_error( $id ) ) {
				self::fail( 'create' );
			}
			update_user_meta( $id, 'alash_iin_hash', $hash );
			update_user_meta( $id, 'alash_consent', current_time( 'mysql' ) . ' (eGov)' );
			update_user_meta( $id, 'show_admin_bar_front', 'false' );
			do_action( 'alashlaw_audit', 'user.register', array( 'user' => $id, 'via' => 'egov' ) );
		}
		delete_user_meta( $id, 'alash_iin_mask' ); // ИИН не храним и не показываем (только хэш для поиска аккаунта)
		/* остальные данные из eGov: имя, фамилия, email, телефон (если IDP их отдаёт) */
		foreach ( array( 'given_name' => 'first_name', 'family_name' => 'last_name' ) as $ck => $wk ) {
			if ( ! empty( $c[ $ck ] ) ) {
				update_user_meta( $id, $wk, sanitize_text_field( mb_substr( (string) $c[ $ck ], 0, 60 ) ) );
			}
		}
		if ( ! empty( $c['email'] ) && is_email( $c['email'] ) && ! email_exists( $c['email'] ) && preg_match( '/\.invalid$/', (string) get_userdata( $id )->user_email ) ) {
			wp_update_user( array( 'ID' => $id, 'user_email' => sanitize_email( $c['email'] ) ) );
		}
		$ph = ! empty( $c['phone_number'] ) ? $c['phone_number'] : ( ! empty( $c['phone'] ) ? $c['phone'] : '' );
		if ( $ph && class_exists( 'ALS_Auth' ) && ( $ph = ALS_Auth::norm_phone( $ph ) ) ) {
			update_user_meta( $id, 'alash_phone_hash', ALS_Auth::phone_hash( $ph ) );
			update_user_meta( $id, 'alash_phone_mask', '+7 ••• ••• ' . substr( $ph, -4, 2 ) . ' ' . substr( $ph, -2 ) );
		}
		update_user_meta( $id, 'alash_egov', 1 );
		wp_set_current_user( $id );
		wp_set_auth_cookie( $id, true, is_ssl() );
		wp_safe_redirect( add_query_arg( 'egov', 'ok', ALS_Front::site_url() ) . '#/kabinet' );
		exit;
	}

	private static function fail( $why ) {
		update_option( 'alashlaw_egov_last_error', current_time( 'mysql' ) . ' — ' . $why, false );
		wp_safe_redirect( add_query_arg( 'egov_error', $why, ALS_Front::site_url() ) . '#/kabinet' );
		exit;
	}
}
