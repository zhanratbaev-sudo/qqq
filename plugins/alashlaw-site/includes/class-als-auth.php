<?php
/**
 * Вход и регистрация без пароля:
 *   • Email — 6‑значный код в письме (работает сразу, через wp_mail);
 *   • Телефон — код в SMS (SMSC.kz или Mobizon; логин/ключ — в Настройки → ALASHLAW — Сайт);
 *   • Google — OAuth 2.0 / OpenID Connect (Client ID и secret из Google Cloud Console);
 *   • eGov — класс ALS_Egov.
 * Номер телефона хранится только как HMAC‑хэш (для поиска аккаунта) и маска с 4 последними цифрами.
 */
defined( 'ABSPATH' ) || exit;

class ALS_Auth {

	const OPT = 'alashlaw_auth';

	public static function defaults() {
		return array( 'password' => 1, 'email' => 0, 'phone' => 0, 'sms_provider' => 'smsc', 'sms_login' => '', 'sms_password' => '', 'sms_key' => '', 'sms_sender' => '', 'google' => 0, 'g_client_id' => '', 'g_client_secret' => '', 'verify_register' => 1, 'verify_login' => 1, 'news_mail' => 1, 'tg_token' => '', 'tg_bot' => '' );
	}
	public static function get() {
		$o = (array) get_option( self::OPT, array() );
		if ( $o && ! isset( $o['password'] ) ) {
			$o['email'] = 0; // до v3.3 вход по коду из письма был включён по умолчанию, а почта на сайте не настроена
		}
		return wp_parse_args( $o, self::defaults() );
	}
	/** Вход по телефону доступен: SMS‑сервис или Telegram‑бот (бесплатно) */
	public static function phone_ready() {
		return self::sms_ready() || ( class_exists( 'ALS_Tg' ) && ALS_Tg::ready() );
	}
	public static function sms_ready() {
		$s = self::get();
		return ! empty( $s['phone'] ) && ( 'mobizon' === $s['sms_provider'] ? (bool) $s['sms_key'] : ( $s['sms_login'] && $s['sms_password'] ) );
	}
	public static function google_ready() {
		$s = self::get();
		return ! empty( $s['google'] ) && $s['g_client_id'] && $s['g_client_secret'];
	}
	/** Способы входа для сайта. */
	public static function methods() {
		$only = class_exists( 'ALS_Egov' ) && ALS_Egov::only();
		return array(
			'egov'   => class_exists( 'ALS_Egov' ) && ALS_Egov::ready() ? ALS_Egov::start_url() : null,
			'google' => ! $only && self::google_ready() ? add_query_arg( 'alashlaw_google', 'start', home_url( '/' ) ) : null,
			'phone'  => ! $only && self::phone_ready(),
			'email'  => ! $only && ! empty( self::get()['email'] ),
			'password' => ! $only && ! empty( self::get()['password'] ),
		);
	}

	public static function init() {
		add_action( 'init', array( __CLASS__, 'google_route' ), 98 );
		add_action( 'rest_api_init', function () {
			foreach ( array( array( 'email/start', 'email_start' ), array( 'email/verify', 'email_verify' ), array( 'phone/start', 'phone_start' ), array( 'phone/verify', 'phone_verify' ) ) as $r ) {
				register_rest_route( ALS_NS, '/auth/' . $r[0], array( 'methods' => 'POST', 'callback' => array( __CLASS__, $r[1] ), 'permission_callback' => '__return_true' ) );
			}
		} );
	}

	/* ---------- одноразовые коды ---------- */
	private static function code_key( $kind, $id ) {
		return 'als_code_' . md5( $kind . '|' . strtolower( $id ) . '|' . wp_salt( 'nonce' ) );
	}
	private static function new_code( $kind, $id ) {
		if ( get_transient( self::code_key( $kind, $id ) . '_t' ) ) {
			return new WP_Error( 'als_auth', 'Кодты қайта жіберу 60 секундтан кейін мүмкін / Повторная отправка через 60 секунд', array( 'status' => 429 ) );
		}
		$code = (string) wp_rand( 100000, 999999 );
		set_transient( self::code_key( $kind, $id ), array( 'h' => wp_hash_password( $code ), 'n' => 0 ), 10 * MINUTE_IN_SECONDS );
		set_transient( self::code_key( $kind, $id ) . '_t', 1, MINUTE_IN_SECONDS );
		return $code;
	}
	/** Новый код для номера без паузы «повторно через 60 с» (его запросил сам человек в Telegram‑боте) */
	public static function phone_code( $phone ) {
		$code = (string) wp_rand( 100000, 999999 );
		set_transient( self::code_key( 'phone', $phone ), array( 'h' => wp_hash_password( $code ), 'n' => 0 ), 10 * MINUTE_IN_SECONDS );
		return $code;
	}
	private static function check_code( $kind, $id, $code ) {
		$k = self::code_key( $kind, $id );
		$c = get_transient( $k );
		if ( ! is_array( $c ) ) {
			return ALS_Account::err( 'Код ескірді. Жаңасын сұраңыз', 'Код устарел. Запросите новый', 400 );
		}
		if ( $c['n'] >= 5 ) {
			delete_transient( $k );
			return ALS_Account::err( 'Тым көп әрекет. Жаңа код сұраңыз', 'Слишком много попыток. Запросите новый код', 429 );
		}
		if ( ! preg_match( '/^\d{6}$/', (string) $code ) || ! wp_check_password( (string) $code, $c['h'] ) ) {
			$c['n']++;
			set_transient( $k, $c, 10 * MINUTE_IN_SECONDS );
			return ALS_Account::err( 'Код қате', 'Неверный код', 400 );
		}
		delete_transient( $k );
		return true;
	}
	private static function may_register() {
		return ! empty( ALS_Data::settings()['registration'] );
	}
	/** Новый пользователь без пароля (входит кодом / eGov / Google). */
	public static function create_user( $login_base, $email, $name ) {
		if ( ! self::may_register() ) {
			return ALS_Account::err( 'Тіркелу уақытша жабық', 'Регистрация временно закрыта', 403 );
		}
		$ban = ALS_Ban::check_register();
		if ( $ban ) {
			return $ban;
		}
		$base  = sanitize_user( $login_base, true );
		$base  = $base ? substr( $base, 0, 40 ) : 'user';
		$login = $base;
		$i     = 1;
		while ( username_exists( $login ) ) {
			$login = $base . ( ++$i );
		}
		$id = wp_insert_user( array( 'user_login' => $login, 'user_email' => $email, 'user_pass' => wp_generate_password( 32, true, true ), 'display_name' => $name ? $name : $login, 'role' => get_option( 'default_role', 'subscriber' ) ) );
		return $id;
	}

	/* ---------- email ---------- */
	public static function email_start( WP_REST_Request $r ) {
		if ( ! self::methods()['email'] ) {
			return ALS_Account::err( 'Бұл тәсіл өшірілген', 'Этот способ отключён', 403 );
		}
		if ( ALS_Account::throttle( 'code', 8 ) ) {
			return ALS_Account::err( 'Тым көп әрекет. 10 минуттан кейін қайталаңыз', 'Слишком много попыток. Повторите через 10 минут', 429 );
		}
		$email = sanitize_email( (string) $r->get_param( 'email' ) );
		if ( ! is_email( $email ) ) {
			return ALS_Account::err( 'Email дұрыс емес', 'Неверный email', 400 );
		}
		if ( ! get_user_by( 'email', $email ) && ! ALS_Account::mail_exists( $email ) ) {
			return ALS_Account::err( 'Мұндай пошта жоқ — адресті тексеріңіз', 'Такой почты не существует — проверьте адрес', 400 );
		}
		$code = self::new_code( 'email', $email );
		if ( is_wp_error( $code ) ) {
			return $code;
		}
		$site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$sent = class_exists( 'ALS_Mail' )
			? ALS_Mail::send( $email, 'ALASH LAW: ' . $code, 'Кіру коды · Код для входа', "Сайтқа кіру үшін осы кодты енгізіңіз.\nВведите этот код на сайте, чтобы войти.", array( array( 'Код', $code ) ), "Код 10 минут жарамды / Код действует 10 минут.\nЕгер сіз сұрамасаңыз, хатқа мән бермеңіз / Если вы не запрашивали код, просто проигнорируйте письмо." )
			: wp_mail( $email, 'ALASH LAW: ' . $code, "Сіздің кіру кодыңыз / Ваш код для входа: $code\n\n$site" );
		if ( ! $sent ) {
			return ALS_Account::err( 'Хат жіберілмеді. Кейінірек қайталаңыз', 'Не удалось отправить письмо. Попробуйте позже', 500 );
		}
		return array( 'sent' => true, 'exists' => (bool) get_user_by( 'email', $email ) );
	}
	public static function email_verify( WP_REST_Request $r ) {
		$email = sanitize_email( (string) $r->get_param( 'email' ) );
		$ok    = self::check_code( 'email', $email, $r->get_param( 'code' ) );
		if ( is_wp_error( $ok ) ) {
			return $ok;
		}
		$user = get_user_by( 'email', $email );
		if ( ! $user ) {
			$id = self::create_user( strstr( $email, '@', true ), $email, sanitize_text_field( mb_substr( (string) $r->get_param( 'name' ), 0, 60 ) ) );
			if ( is_wp_error( $id ) ) {
				return $id;
			}
			$user = get_user_by( 'id', $id );
		}
		update_user_meta( $user->ID, 'alash_email_ok', 1 );
		return ALS_Account::signin( $user->ID );
	}

	/* ---------- телефон ---------- */
	public static function norm_phone( $p ) {
		$d = preg_replace( '/\D/', '', (string) $p );
		if ( 11 === strlen( $d ) && '8' === $d[0] ) {
			$d = '7' . substr( $d, 1 );
		}
		if ( 10 === strlen( $d ) ) {
			$d = '7' . $d;
		}
		return preg_match( '/^7[67]\d{9}$/', $d ) ? $d : '';
	}
	/** Код/пароль на номер: сначала Telegram (если номер привязан к боту), затем SMS */
	public static function send_sms( $phone, $text ) {
		if ( class_exists( 'ALS_Tg' ) && ALS_Tg::send( $phone, $text ) ) {
			return true;
		}
		if ( ! self::sms_ready() ) {
			return false;
		}
		$s = self::get();
		if ( 'mobizon' === $s['sms_provider'] ) {
			$r = wp_remote_post( 'https://api.mobizon.kz/service/message/sendsmsmessage?output=json&api=v1&apiKey=' . rawurlencode( $s['sms_key'] ), array( 'timeout' => 15, 'body' => array( 'recipient' => $phone, 'text' => $text, 'from' => $s['sms_sender'] ) ) );
			$j = is_wp_error( $r ) ? null : json_decode( wp_remote_retrieve_body( $r ), true );
			return $j && isset( $j['code'] ) && 0 === (int) $j['code'];
		}
		$r = wp_remote_post( 'https://smsc.kz/sys/send.php', array( 'timeout' => 15, 'body' => array( 'login' => $s['sms_login'], 'psw' => $s['sms_password'], 'phones' => $phone, 'mes' => $text, 'charset' => 'utf-8', 'fmt' => 3, 'sender' => $s['sms_sender'] ) ) );
		$j = is_wp_error( $r ) ? null : json_decode( wp_remote_retrieve_body( $r ), true );
		if ( $j && ! empty( $j['error'] ) ) {
			update_option( 'alashlaw_sms_last_error', current_time( 'mysql' ) . ' — ' . $j['error'], false );
		}
		return $j && ! empty( $j['id'] ) && empty( $j['error'] );
	}
	public static function phone_hash( $phone ) {
		return hash_hmac( 'sha256', $phone, wp_salt( 'auth' ) );
	}
	public static function phone_start( WP_REST_Request $r ) {
		if ( ! self::methods()['phone'] ) {
			return ALS_Account::err( 'Телефон арқылы кіру қосылмаған', 'Вход по телефону не подключён', 403 );
		}
		if ( ALS_Account::throttle( 'sms', 5 ) ) {
			return ALS_Account::err( 'Тым көп әрекет. 10 минуттан кейін қайталаңыз', 'Слишком много попыток. Повторите через 10 минут', 429 );
		}
		$phone = self::norm_phone( $r->get_param( 'phone' ) );
		if ( ! $phone ) {
			return ALS_Account::err( 'Нөмір дұрыс емес: +7 7XX XXX XX XX', 'Неверный номер: +7 7XX XXX XX XX', 400 );
		}
		$tg = class_exists( 'ALS_Tg' ) && ALS_Tg::ready();
		if ( $tg && ! ALS_Tg::chat( $phone ) ) {
			// номер ещё не привязан к боту: человек откроет бота, подтвердит номер — код придёт туда
			return array( 'sent' => true, 'via' => 'tg', 'tg' => ALS_Tg::link( $phone ) );
		}
		$code = self::new_code( 'phone', $phone );
		if ( is_wp_error( $code ) ) {
			return $code;
		}
		if ( $tg && ALS_Tg::send( $phone, 'ALASH LAW — кіру коды / код входа: ' . $code ) ) {
			return array( 'sent' => true, 'via' => 'tg' );
		}
		if ( ! self::sms_ready() || ! self::send_sms( $phone, 'ALASH LAW: ' . $code ) ) {
			if ( $tg ) {
				return array( 'sent' => true, 'via' => 'tg', 'tg' => ALS_Tg::link( $phone ) );
			}
			return ALS_Account::err( 'SMS жіберілмеді. Кейінірек қайталаңыз', 'Не удалось отправить SMS. Попробуйте позже', 502 );
		}
		return array( 'sent' => true, 'via' => 'sms' );
	}
	public static function phone_verify( WP_REST_Request $r ) {
		$phone = self::norm_phone( $r->get_param( 'phone' ) );
		$ok    = self::check_code( 'phone', $phone, $r->get_param( 'code' ) );
		if ( is_wp_error( $ok ) ) {
			return $ok;
		}
		$h = self::phone_hash( $phone );
		$u = get_users( array( 'meta_key' => 'alash_phone_hash', 'meta_value' => $h, 'number' => 1, 'fields' => 'ID' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		$id = $u ? (int) $u[0] : 0;
		if ( ! $id ) {
			$id = self::create_user( 'ph_' . substr( $h, 0, 10 ), 'ph-' . substr( $h, 0, 16 ) . '@phone.invalid', sanitize_text_field( mb_substr( (string) $r->get_param( 'name' ), 0, 60 ) ) );
			if ( is_wp_error( $id ) ) {
				return $id;
			}
			update_user_meta( $id, 'alash_phone_hash', $h );
		}
		update_user_meta( $id, 'alash_phone_mask', '+7 ••• ••• ' . substr( $phone, -4, 2 ) . ' ' . substr( $phone, -2 ) );
		return ALS_Account::signin( $id );
	}

	/* ---------- Google ---------- */
	private static function g_redirect() {
		return add_query_arg( 'alashlaw_google', 'callback', home_url( '/' ) );
	}
	private static function g_fail( $why ) {
		update_option( 'alashlaw_google_last_error', current_time( 'mysql' ) . ' — ' . $why, false );
		wp_safe_redirect( add_query_arg( 'auth_error', 'google', ALS_Front::site_url() ) . '#/kabinet' );
		exit;
	}
	public static function google_route() {
		if ( empty( $_GET['alashlaw_google'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		nocache_headers();
		if ( ! self::google_ready() ) {
			self::g_fail( 'not_configured' );
		}
		$s    = self::get();
		$step = sanitize_key( wp_unslash( $_GET['alashlaw_google'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( 'start' === $step ) {
			$state = wp_generate_password( 32, false );
			set_transient( 'als_g_' . $state, 1, 10 * MINUTE_IN_SECONDS );
			wp_redirect( 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query( array( 'client_id' => $s['g_client_id'], 'redirect_uri' => self::g_redirect(), 'response_type' => 'code', 'scope' => 'openid email profile', 'state' => $state, 'prompt' => 'select_account' ) ) ); // phpcs:ignore WordPress.Security.SafeRedirect
			exit;
		}
		$state = isset( $_GET['state'] ) ? sanitize_text_field( wp_unslash( $_GET['state'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$code  = isset( $_GET['code'] ) ? sanitize_text_field( wp_unslash( $_GET['code'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! $state || ! get_transient( 'als_g_' . $state ) || ! $code ) {
			self::g_fail( 'state' );
		}
		delete_transient( 'als_g_' . $state );
		$tok = wp_remote_post( 'https://oauth2.googleapis.com/token', array( 'timeout' => 20, 'body' => array( 'code' => $code, 'client_id' => $s['g_client_id'], 'client_secret' => $s['g_client_secret'], 'redirect_uri' => self::g_redirect(), 'grant_type' => 'authorization_code' ) ) );
		$tj  = is_wp_error( $tok ) ? null : json_decode( wp_remote_retrieve_body( $tok ), true );
		if ( empty( $tj['access_token'] ) ) {
			self::g_fail( 'token: ' . ( is_wp_error( $tok ) ? $tok->get_error_message() : wp_remote_retrieve_body( $tok ) ) );
		}
		$ui = wp_remote_get( 'https://openidconnect.googleapis.com/v1/userinfo', array( 'timeout' => 20, 'headers' => array( 'Authorization' => 'Bearer ' . $tj['access_token'] ) ) );
		$c  = is_wp_error( $ui ) ? null : json_decode( wp_remote_retrieve_body( $ui ), true );
		if ( empty( $c['sub'] ) || empty( $c['email'] ) || empty( $c['email_verified'] ) ) {
			self::g_fail( 'userinfo' );
		}
		$email = sanitize_email( $c['email'] );
		$u     = get_users( array( 'meta_key' => 'alash_google_sub', 'meta_value' => (string) $c['sub'], 'number' => 1, 'fields' => 'ID' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		$id    = $u ? (int) $u[0] : 0;
		if ( ! $id ) {
			$byemail = get_user_by( 'email', $email );
			$id      = $byemail ? $byemail->ID : self::create_user( strstr( $email, '@', true ), $email, sanitize_text_field( isset( $c['name'] ) ? $c['name'] : '' ) );
			if ( is_wp_error( $id ) && 'als_banned' === $id->get_error_code() ) {
				wp_safe_redirect( add_query_arg( 'auth_error', 'banned', ALS_Front::site_url() ) . '#/kabinet' );
				exit;
			}
			if ( is_wp_error( $id ) ) {
				self::g_fail( 'register' );
			}
			update_user_meta( $id, 'alash_google_sub', (string) $c['sub'] );
		}
		update_user_meta( $id, 'alash_email_ok', 1 );
		wp_set_auth_cookie( $id, true, is_ssl() );
		wp_safe_redirect( ALS_Front::site_url() . '#/kabinet' );
		exit;
	}
}
