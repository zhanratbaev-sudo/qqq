<?php
/**
 * Личный кабинет: регистрация, вход, выход, «забыли пароль», профиль (имя, ник, аватар),
 * настройки (язык, тема), смена пароля, сохранённые законы.
 * Аккаунты — пользователи WordPress (роль «Подписчик»). Собираются только имя и email (с согласия).
 */
defined( 'ABSPATH' ) || exit;

class ALS_Account {

	const META = 'alash_data';

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		// После входа cookie ещё нет в $_COOKIE текущего запроса — подставляем, чтобы новый nonce был действителен.
		add_action( 'set_logged_in_cookie', function ( $cookie ) { $_COOKIE[ LOGGED_IN_COOKIE ] = $cookie; } );
		// Свежий REST‑nonce (если страница была закэширована и nonce устарел).
		$nonce = function () { nocache_headers(); wp_send_json( array( 'nonce' => wp_create_nonce( 'wp_rest' ), 'logged' => is_user_logged_in() ) ); };
		add_action( 'wp_ajax_alashlaw_nonce', $nonce );
		add_action( 'wp_ajax_nopriv_alashlaw_nonce', $nonce );
	}

	public static function routes() {
		$pub = '__return_true';
		$in  = 'is_user_logged_in';
		foreach ( array(
			array( 'me', 'GET', 'me', $pub ), array( 'register', 'POST', 'register', $pub ), array( 'login', 'POST', 'login', $pub ), array( 'logout', 'POST', 'logout', $pub ),
			array( 'forgot', 'POST', 'forgot', $pub ), array( 'data', 'POST', 'data', $in ), array( 'profile', 'POST', 'profile', $in ), array( 'avatar', 'POST', 'avatar', $in ), array( 'password', 'POST', 'password', $in ),
		) as $r ) {
			register_rest_route( ALS_NS, '/account/' . $r[0], array( 'methods' => $r[1], 'callback' => array( __CLASS__, $r[2] ), 'permission_callback' => $r[3] ) );
		}
	}

	public static function payload( $user = null ) {
		$user = $user ? $user : wp_get_current_user();
		$out  = array( 'user' => null, 'nonce' => wp_create_nonce( 'wp_rest' ), 'data' => array( 'saved' => array() ) );
		if ( $user && $user->ID ) {
			$d           = get_user_meta( $user->ID, self::META, true );
			$out['user'] = array(
				'id' => $user->ID, 'name' => $user->display_name, 'nick' => (string) get_user_meta( $user->ID, 'nickname', true ), 'email' => preg_match( '/\.invalid$/', $user->user_email ) ? '' : $user->user_email,
				'avatar' => (string) get_user_meta( $user->ID, 'alash_avatar', true ), 'lang' => (string) get_user_meta( $user->ID, 'alash_lang', true ), 'theme' => (string) get_user_meta( $user->ID, 'alash_theme', true ),
				'since' => substr( $user->user_registered, 0, 10 ), 'staff' => user_can( $user, 'alash_panel' ),
				'egov' => (bool) get_user_meta( $user->ID, 'alash_egov', true ), 'iin' => (string) get_user_meta( $user->ID, 'alash_iin_mask', true ),
				'phone' => (string) get_user_meta( $user->ID, 'alash_phone_mask', true ), 'google' => (bool) get_user_meta( $user->ID, 'alash_google_sub', true ),
			);
			$out['data'] = wp_parse_args( is_array( $d ) ? $d : array(), $out['data'] );
		}
		return $out;
	}

	public static function me() {
		return is_user_logged_in() ? self::payload() : new WP_Error( 'als_guest', 'not logged in', array( 'status' => 401 ) );
	}

	public static function throttle( $key, $max ) {
		$k = 'als_t_' . md5( $key . '|' . ( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '' ) );
		$n = (int) get_transient( $k );
		if ( $n >= $max ) {
			return true;
		}
		set_transient( $k, $n + 1, 10 * MINUTE_IN_SECONDS );
		return false;
	}
	public static function err( $kz, $ru, $code = 400 ) {
		return new WP_Error( 'als_acc', $kz . ' / ' . $ru, array( 'status' => $code ) );
	}

	public static function register( WP_REST_Request $r ) {
		if ( empty( ALS_Data::settings()['registration'] ) || ( class_exists( 'ALS_Egov' ) && ALS_Egov::only() ) ) {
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
		$id = wp_insert_user( array( 'user_login' => $login, 'user_email' => $email, 'user_pass' => $pass, 'display_name' => $name, 'first_name' => $name, 'nickname' => $login, 'role' => 'subscriber' ) );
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

	public static function signin( $id ) {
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

	/** «Забыли пароль»: письмо со ссылкой (стандартный механизм WordPress). Ответ всегда одинаковый — не раскрываем, есть ли email. */
	public static function forgot( WP_REST_Request $r ) {
		if ( self::throttle( 'forgot', 5 ) ) {
			return self::err( 'Тым көп әрекет', 'Слишком много попыток', 429 );
		}
		$email = sanitize_email( (string) $r->get_param( 'email' ) );
		$user  = $email ? get_user_by( 'email', $email ) : null;
		if ( $user ) {
			retrieve_password( $user->user_login );
		}
		return array( 'ok' => true );
	}

	public static function profile( WP_REST_Request $r ) {
		$id = get_current_user_id();
		$u  = array( 'ID' => $id );
		if ( null !== $r->get_param( 'name' ) ) {
			$name = sanitize_text_field( mb_substr( (string) $r->get_param( 'name' ), 0, 60 ) );
			if ( mb_strlen( $name ) < 2 ) {
				return self::err( 'Атыңызды жазыңыз', 'Укажите имя' );
			}
			$u['display_name'] = $name;
			$u['first_name']   = $name;
		}
		if ( null !== $r->get_param( 'nick' ) ) {
			$u['nickname'] = sanitize_text_field( mb_substr( (string) $r->get_param( 'nick' ), 0, 40 ) );
		}
		if ( count( $u ) > 1 ) {
			wp_update_user( $u );
		}
		if ( in_array( $r->get_param( 'lang' ), array( 'kz', 'ru' ), true ) ) {
			update_user_meta( $id, 'alash_lang', $r->get_param( 'lang' ) );
		}
		if ( in_array( $r->get_param( 'theme' ), array( 'light', 'dark', 'auto' ), true ) ) {
			update_user_meta( $id, 'alash_theme', $r->get_param( 'theme' ) );
		}
		if ( $r->get_param( 'removeAvatar' ) ) {
			delete_user_meta( $id, 'alash_avatar' );
		}
		return self::payload();
	}

	/** Аватар: картинка уже уменьшена в браузере (до 256 px), приходит как data:image/(jpeg|png|webp);base64. */
	public static function avatar( WP_REST_Request $r ) {
		$d = (string) $r->get_param( 'image' );
		if ( ! preg_match( '#^data:image/(jpeg|png|webp);base64,([A-Za-z0-9+/=]+)$#', $d, $m ) || strlen( $m[2] ) > 700000 ) {
			return self::err( 'Сурет қате', 'Неверное изображение' );
		}
		$bin = base64_decode( $m[2] ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
		$img = $bin ? @getimagesizefromstring( $bin ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors
		if ( ! $img || $img[0] > 1024 || $img[1] > 1024 ) {
			return self::err( 'Сурет қате', 'Неверное изображение' );
		}
		$id  = get_current_user_id();
		$ext = 'jpeg' === $m[1] ? 'jpg' : $m[1];
		$up  = wp_upload_bits( 'alash-avatar-' . $id . '-' . wp_generate_password( 6, false ) . '.' . $ext, null, $bin );
		if ( ! empty( $up['error'] ) ) {
			return self::err( 'Жүктеу мүмкін болмады', 'Не удалось загрузить', 500 );
		}
		$old = (string) get_user_meta( $id, 'alash_avatar_file', true );
		if ( $old && file_exists( $old ) ) {
			wp_delete_file( $old );
		}
		update_user_meta( $id, 'alash_avatar', esc_url_raw( $up['url'] ) );
		update_user_meta( $id, 'alash_avatar_file', $up['file'] );
		return self::payload();
	}

	public static function password( WP_REST_Request $r ) {
		$u = wp_get_current_user();
		if ( self::throttle( 'pw', 8 ) ) {
			return self::err( 'Тым көп әрекет', 'Слишком много попыток', 429 );
		}
		if ( ! wp_check_password( (string) $r->get_param( 'current' ), $u->user_pass, $u->ID ) ) {
			return self::err( 'Қазіргі құпиясөз қате', 'Текущий пароль неверный', 401 );
		}
		$new = (string) $r->get_param( 'new' );
		if ( strlen( $new ) < 8 ) {
			return self::err( 'Жаңа құпиясөз кемінде 8 таңба', 'Новый пароль не менее 8 символов' );
		}
		wp_set_password( $new, $u->ID );
		return self::signin( $u->ID ); // wp_set_password завершает сессии — входим заново
	}

	public static function data( WP_REST_Request $r ) {
		$id    = get_current_user_id();
		$d     = get_user_meta( $id, self::META, true );
		$d     = is_array( $d ) ? $d : array( 'saved' => array() );
		$saved = $r->get_param( 'saved' );
		if ( is_array( $saved ) ) {
			$d['saved'] = array_slice( array_values( array_filter( array_map( 'sanitize_key', $saved ) ) ), 0, 200 );
		}
		update_user_meta( $id, self::META, $d );
		return array( 'ok' => true );
	}
}
