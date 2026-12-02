<?php
/**
 * Личный кабинет: регистрация, вход, выход, данные пользователя (сохранённые законы, результаты тестов).
 * Аккаунты — обычные пользователи WordPress (роль «Подписчик»), пароли хранит и хэширует WordPress.
 * Собираются только имя и email (с согласия), см. ТЗ п. 6.1.
 */
defined( 'ABSPATH' ) || exit;

class ALS_Account {

	const META = 'alash_data';

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		// После входа cookie ещё нет в $_COOKIE текущего запроса — подставляем, чтобы новый nonce был действителен.
		add_action( 'set_logged_in_cookie', function ( $cookie ) { $_COOKIE[ LOGGED_IN_COOKIE ] = $cookie; } );
	}

	public static function routes() {
		$pub = '__return_true';
		register_rest_route( ALS_NS, '/account/me', array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'me' ), 'permission_callback' => $pub ) );
		register_rest_route( ALS_NS, '/account/register', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'register' ), 'permission_callback' => $pub ) );
		register_rest_route( ALS_NS, '/account/login', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'login' ), 'permission_callback' => $pub ) );
		register_rest_route( ALS_NS, '/account/logout', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'logout' ), 'permission_callback' => $pub ) );
		register_rest_route( ALS_NS, '/account/data', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'data' ), 'permission_callback' => 'is_user_logged_in' ) );
	}

	public static function payload( $user = null ) {
		$user = $user ? $user : wp_get_current_user();
		$out  = array( 'user' => null, 'nonce' => wp_create_nonce( 'wp_rest' ), 'data' => array( 'saved' => array(), 'results' => array() ) );
		if ( $user && $user->ID ) {
			$d           = get_user_meta( $user->ID, self::META, true );
			$out['user'] = array( 'id' => $user->ID, 'name' => $user->display_name, 'email' => $user->user_email, 'staff' => user_can( $user, 'alash_panel' ) );
			$out['data'] = wp_parse_args( is_array( $d ) ? $d : array(), $out['data'] );
		}
		return $out;
	}

	public static function me() {
		if ( ! is_user_logged_in() ) {
			return new WP_Error( 'als_guest', 'not logged in', array( 'status' => 401 ) );
		}
		return self::payload();
	}

	private static function throttle( $key, $max ) {
		$k = 'als_t_' . md5( $key . '|' . ( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '' ) );
		$n = (int) get_transient( $k );
		if ( $n >= $max ) {
			return true;
		}
		set_transient( $k, $n + 1, 10 * MINUTE_IN_SECONDS );
		return false;
	}

	private static function err( $kz, $ru, $code = 400 ) {
		return new WP_Error( 'als_acc', $kz . ' / ' . $ru, array( 'status' => $code ) );
	}

	public static function register( WP_REST_Request $r ) {
		if ( empty( ALS_Data::settings()['registration'] ) ) {
			return self::err( 'Тіркелу уақытша жабық', 'Регистрация временно закрыта', 403 );
		}
		if ( self::throttle( 'reg', 5 ) ) {
			return self::err( 'Тым көп әрекет. Кейінірек қайталаңыз', 'Слишком много попыток. Попробуйте позже', 429 );
		}
		$email = sanitize_email( (string) $r->get_param( 'email' ) );
		$name  = sanitize_text_field( mb_substr( (string) $r->get_param( 'name' ), 0, 60 ) );
		$pass  = (string) $r->get_param( 'password' );
		if ( ! is_email( $email ) ) {
			return self::err( 'Email дұрыс емес', 'Неверный email' );
		}
		if ( mb_strlen( $name ) < 2 ) {
			return self::err( 'Атыңызды жазыңыз', 'Укажите имя' );
		}
		if ( strlen( $pass ) < 8 ) {
			return self::err( 'Құпиясөз кемінде 8 таңба', 'Пароль не менее 8 символов' );
		}
		if ( ! $r->get_param( 'consent' ) ) {
			return self::err( 'Дербес деректерді өңдеуге келісім қажет', 'Нужно согласие на обработку персональных данных' );
		}
		if ( email_exists( $email ) ) {
			return self::err( 'Бұл email тіркелген — кіріңіз', 'Этот email уже зарегистрирован — войдите', 409 );
		}
		$login = sanitize_user( strstr( $email, '@', true ), true );
		$login = $login ? $login : 'user';
		$base  = $login;
		for ( $i = 2; username_exists( $login ); $i++ ) {
			$login = $base . $i;
		}
		$id = wp_insert_user( array( 'user_login' => $login, 'user_email' => $email, 'user_pass' => $pass, 'display_name' => $name, 'first_name' => $name, 'role' => 'subscriber' ) );
		if ( is_wp_error( $id ) ) {
			return self::err( 'Тіркелу мүмкін болмады', 'Не удалось зарегистрироваться', 500 );
		}
		update_user_meta( $id, 'alash_consent', current_time( 'mysql' ) );
		update_user_meta( $id, 'show_admin_bar_front', 'false' );
		do_action( 'alashlaw_audit', 'user.register', array( 'user' => $id ) );
		return self::signin( $id );
	}

	public static function login( WP_REST_Request $r ) {
		if ( self::throttle( 'login', 10 ) ) {
			return self::err( 'Тым көп әрекет. 10 минуттан кейін қайталаңыз', 'Слишком много попыток. Повторите через 10 минут', 429 );
		}
		$email = sanitize_text_field( (string) $r->get_param( 'email' ) );
		$user  = is_email( $email ) ? get_user_by( 'email', $email ) : get_user_by( 'login', $email );
		if ( ! $user || ! wp_check_password( (string) $r->get_param( 'password' ), $user->user_pass, $user->ID ) ) {
			return self::err( 'Email немесе құпиясөз қате', 'Неверный email или пароль', 401 );
		}
		return self::signin( $user->ID );
	}

	private static function signin( $id ) {
		wp_set_current_user( $id );
		wp_set_auth_cookie( $id, true, is_ssl() );
		return self::payload( get_user_by( 'id', $id ) );
	}

	public static function logout() {
		wp_logout();
		wp_set_current_user( 0 );
		$_COOKIE[ LOGGED_IN_COOKIE ] = '';
		return self::payload( null );
	}

	public static function data( WP_REST_Request $r ) {
		$id = get_current_user_id();
		$d  = get_user_meta( $id, self::META, true );
		$d  = is_array( $d ) ? $d : array( 'saved' => array(), 'results' => array() );
		$saved = $r->get_param( 'saved' );
		if ( is_array( $saved ) ) {
			$d['saved'] = array_slice( array_values( array_filter( array_map( 'sanitize_key', $saved ) ) ), 0, 200 );
		}
		$res = $r->get_param( 'results' );
		if ( is_array( $res ) ) {
			$d['results'] = array();
			foreach ( array_slice( $res, 0, 50 ) as $x ) {
				$d['results'][] = array( 'set' => isset( $x['set'] ) && 'cyber' === $x['set'] ? 'cyber' : 'law', 'ok' => (int) ( isset( $x['ok'] ) ? $x['ok'] : 0 ), 'n' => (int) ( isset( $x['n'] ) ? $x['n'] : 0 ), 'pct' => (int) ( isset( $x['pct'] ) ? $x['pct'] : 0 ), 'date' => substr( sanitize_text_field( isset( $x['date'] ) ? $x['date'] : '' ), 0, 10 ) );
			}
		}
		update_user_meta( $id, self::META, $d );
		return array( 'ok' => true );
	}
}
