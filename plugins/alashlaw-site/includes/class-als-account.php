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
		// «Запомнить меня» = 1 год (WordPress по умолчанию — 14 дней). Сессия продлевается сама при каждом заходе.
		add_filter( 'auth_cookie_expiration', function ( $len, $uid, $remember ) { return $remember ? YEAR_IN_SECONDS : $len; }, 10, 3 );
	}

	const DEV = 'alash_devices';

	/** Ключ устройства: если браузер или приложение потеряли cookie, вход восстанавливается без пароля. Хранится только хэш. */
	public static function device_issue( $id ) {
		$list = get_user_meta( $id, self::DEV, true );
		$list = is_array( $list ) ? $list : array();
		$key  = wp_generate_password( 40, false );
		$sel  = wp_generate_password( 10, false );
		$list[ $sel ] = array( 'h' => wp_hash( $key, 'secure_auth' ), 't' => time() );
		uasort( $list, function ( $a, $b ) { return $b['t'] - $a['t']; } );
		update_user_meta( $id, self::DEV, array_slice( $list, 0, 10, true ) );
		return $id . '.' . $sel . '.' . $key;
	}

	private static function device_check( $tok, $drop = false ) {
		if ( ! preg_match( '/^(\d+)\.([A-Za-z0-9]{10})\.([A-Za-z0-9]{40})$/', (string) $tok, $m ) ) {
			return 0;
		}
		$list = get_user_meta( (int) $m[1], self::DEV, true );
		if ( ! is_array( $list ) || empty( $list[ $m[2] ] ) || ! hash_equals( $list[ $m[2] ]['h'], wp_hash( $m[3], 'secure_auth' ) ) || $list[ $m[2] ]['t'] < time() - 2 * YEAR_IN_SECONDS ) {
			return 0;
		}
		if ( $drop ) {
			unset( $list[ $m[2] ] );
		} else {
			$list[ $m[2] ]['t'] = time();
		}
		update_user_meta( (int) $m[1], self::DEV, $list );
		return (int) $m[1];
	}

	/** Восстановить вход по ключу устройства. */
	public static function resume( WP_REST_Request $r ) {
		nocache_headers();
		if ( is_user_logged_in() ) {
			return self::payload();
		}
		if ( self::throttle( 'resume', 30 ) ) {
			return self::err( 'Тым көп әрекет', 'Слишком много попыток', 429 );
		}
		$id = self::device_check( $r->get_param( 'device' ) );
		if ( ! $id || ! get_user_by( 'id', $id ) ) {
			return new WP_Error( 'als_device', 'device key invalid', array( 'status' => 401 ) );
		}
		wp_set_current_user( $id );
		wp_set_auth_cookie( $id, true, is_ssl() );
		return self::payload( get_user_by( 'id', $id ) );
	}

	/** Выдать ключ устройства уже вошедшему (после входа через eGov / Google). */
	public static function device() {
		return array( 'device' => self::device_issue( get_current_user_id() ) );
	}

	/** Продлить сессию, если до конца осталось меньше 300 дней — человек, который пользуется сайтом, не выходит никогда. */
	private static function extend() {
		$tok = wp_get_session_token();
		$s   = $tok ? WP_Session_Tokens::get_instance( get_current_user_id() )->get( $tok ) : null;
		if ( ! $s || ( isset( $s['expiration'] ) && $s['expiration'] < time() + 300 * DAY_IN_SECONDS ) ) {
			wp_set_auth_cookie( get_current_user_id(), true, is_ssl() );
			return true;
		}
		return false;
	}

	public static function routes() {
		$pub = '__return_true';
		$in  = 'is_user_logged_in';
		foreach ( array(
			array( 'me', 'GET', 'me', $pub ), array( 'register', 'POST', 'register', $pub ), array( 'login', 'POST', 'login', $pub ), array( 'logout', 'POST', 'logout', $pub ),
			array( 'forgot', 'POST', 'forgot', $pub ), array( 'data', 'POST', 'data', $in ), array( 'profile', 'POST', 'profile', $in ), array( 'avatar', 'POST', 'avatar', $in ), array( 'password', 'POST', 'password', $in ),
			array( 'resume', 'POST', 'resume', $pub ), array( 'device', 'POST', 'device', $in ),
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
				'since' => substr( $user->user_registered, 0, 10 ), 'staff' => user_can( $user, 'alash_panel' ), 'owner' => user_can( $user, 'manage_options' ),
				'egov' => (bool) get_user_meta( $user->ID, 'alash_egov', true ), // ИИН наружу не отдаётся вообще
				'phone' => (string) get_user_meta( $user->ID, 'alash_phone_mask', true ), 'google' => (bool) get_user_meta( $user->ID, 'alash_google_sub', true ),
				'news' => 'off' !== get_user_meta( $user->ID, 'alash_news', true ),
			);
			$out['data'] = wp_parse_args( is_array( $d ) ? $d : array(), $out['data'] );
		}
		return $out;
	}

	public static function me() {
		nocache_headers();
		if ( ! is_user_logged_in() ) {
			return new WP_Error( 'als_guest', 'not logged in', array( 'status' => 401 ) );
		}
		self::extend();
		return self::payload();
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
		if ( self::throttle( 'reg', 8 ) ) {
			return self::err( 'Тым көп әрекет. Кейінірек қайталаңыз', 'Слишком много попыток. Попробуйте позже', 429 );
		}
		/* Регистрация: логин, пароль, ФИО и email — обязательно; телефон — по желанию */
		$login = trim( (string) $r->get_param( 'login' ) );
		$email = sanitize_email( (string) $r->get_param( 'email' ) );
		$phone = class_exists( 'ALS_Auth' ) ? ALS_Auth::norm_phone( $r->get_param( 'phone' ) ) : '';
		$name  = sanitize_text_field( mb_substr( (string) $r->get_param( 'name' ), 0, 60 ) );
		$pass  = (string) $r->get_param( 'password' );
		if ( '' === $login && is_email( $email ) ) {
			$login = strstr( $email, '@', true );
		}
		if ( ! preg_match( '/^[A-Za-z0-9._\-]{3,30}$/', $login ) ) {
			return self::err( 'Логин: 3–30 латын әрпі, сан, нүкте немесе сызықша', 'Логин: 3–30 латинских букв, цифр, точек или дефисов' );
		}
		if ( username_exists( $login ) ) {
			return self::err( 'Бұл логин бос емес — басқасын таңдаңыз', 'Этот логин занят — выберите другой', 409 );
		}
		if ( strlen( $pass ) < 8 ) {
			return self::err( 'Құпиясөз кемінде 8 таңба', 'Пароль не менее 8 символов' );
		}
		if ( mb_strlen( trim( $name ) ) < 3 ) {
			return self::err( 'Аты-жөніңізді (ТАӘ) жазыңыз', 'Укажите ФИО' );
		}
		if ( ! is_email( $email ) ) {
			return self::err( 'Email дұрыс емес', 'Неверный email' );
		}
		if ( '' !== trim( (string) $r->get_param( 'phone' ) ) && ! $phone ) {
			return self::err( 'Телефон нөмірі дұрыс емес: +7 7XX XXX XX XX', 'Неверный номер: +7 7XX XXX XX XX' );
		}
		if ( ! $r->get_param( 'consent' ) ) {
			return self::err( 'Дербес деректерді өңдеуге келісім қажет', 'Нужно согласие на обработку персональных данных' );
		}
		if ( ! self::mail_exists( $email ) ) {
			return self::err( 'Мұндай пошта жоқ — адресті тексеріңіз', 'Такой почты не существует — проверьте адрес' );
		}
		if ( $email && email_exists( $email ) ) {
			return self::err( 'Бұл email тіркелген — кіріңіз', 'Этот email уже зарегистрирован — войдите', 409 );
		}
		$data = array( 'login' => $login, 'email' => $email, 'pass' => wp_hash_password( $pass ), 'name' => $name ? $name : $login, 'phone' => $phone, 'lang' => self::lang( $r ) );
		/* как на всех платформах: аккаунт появляется только после кода из письма */
		if ( class_exists( 'ALS_Verify' ) && ALS_Verify::on( 'register' ) ) {
			$v = ALS_Verify::start( array( 'purpose' => 'register', 'email' => $email, 'data' => $data, 'lang' => $data['lang'], 'name' => $data['name'] ) );
			if ( $v ) {
				return $v;
			}
			// письмо не ушло (почта сайта не настроена) — регистрируем без кода, чтобы человек не остался за дверью
		}
		$id = self::create( $data );
		return is_wp_error( $id ) ? $id : self::signin( $id );
	}

	/** Язык письма: из запроса сайта */
	public static function lang( WP_REST_Request $r ) {
		return 'ru' === (string) $r->get_param( 'lang' ) ? 'ru' : 'kz';
	}

	/** Создать аккаунт из проверенных данных регистрации (пароль уже в виде хэша) */
	public static function create( $d ) {
		$ban = ALS_Ban::check_register();
		if ( $ban ) {
			return $ban;
		}
		if ( username_exists( $d['login'] ) ) {
			return self::err( 'Бұл логин бос емес — басқасын таңдаңыз', 'Этот логин занят — выберите другой', 409 );
		}
		if ( email_exists( $d['email'] ) ) {
			return self::err( 'Бұл email тіркелген — кіріңіз', 'Этот email уже зарегистрирован — войдите', 409 );
		}
		$id = wp_insert_user( array( 'user_login' => $d['login'], 'user_email' => $d['email'], 'user_pass' => wp_generate_password( 32 ), 'display_name' => $d['name'], 'first_name' => $d['name'], 'nickname' => $d['login'], 'role' => 'subscriber' ) );
		if ( is_wp_error( $id ) ) {
			return self::err( 'Тіркелу мүмкін болмады', 'Не удалось зарегистрироваться', 500 );
		}
		global $wpdb;
		$wpdb->update( $wpdb->users, array( 'user_pass' => $d['pass'] ), array( 'ID' => $id ) ); // пароль человека (хэш), без повторного хэширования
		clean_user_cache( $id );
		if ( ! empty( $d['phone'] ) ) {
			update_user_meta( $id, 'alash_phone_hash', ALS_Auth::phone_hash( $d['phone'] ) );
			update_user_meta( $id, 'alash_phone_mask', '+7 ••• ••• ' . substr( $d['phone'], -4, 2 ) . ' ' . substr( $d['phone'], -2 ) );
		}
		update_user_meta( $id, 'alash_lang', ! empty( $d['lang'] ) ? $d['lang'] : 'kz' );
		update_user_meta( $id, 'alash_consent', current_time( 'mysql' ) );
		update_user_meta( $id, 'show_admin_bar_front', 'false' );
		do_action( 'alashlaw_audit', 'user.register', array( 'user' => $id ) );
		return $id;
	}

	public static function login( WP_REST_Request $r ) {
		if ( self::throttle( 'login', 10 ) ) {
			return self::err( 'Тым көп әрекет. 10 минуттан кейін қайталаңыз', 'Слишком много попыток. Повторите через 10 минут', 429 );
		}
		$email = sanitize_text_field( (string) $r->get_param( 'email' ) );
		$email = trim( (string) $r->get_param( 'login' ) ) !== '' ? trim( (string) $r->get_param( 'login' ) ) : $email;
		$user  = is_email( $email ) ? get_user_by( 'email', $email ) : get_user_by( 'login', $email );
		$pw   = (string) $r->get_param( 'password' );
		if ( ! $user || ( ! wp_check_password( $pw, $user->user_pass, $user->ID ) && ! ALS_Reset::try_pending( $user, $pw ) ) ) {
			return self::err( 'Логин немесе құпиясөз қате', 'Неверный логин или пароль', 401 );
		}
		/* код на почту аккаунта при входе по паролю */
		$mail = ALS_Reset::real_email( $user );
		if ( $mail && class_exists( 'ALS_Verify' ) && ALS_Verify::on( 'login' ) ) {
			$v = ALS_Verify::start( array( 'purpose' => 'login', 'uid' => $user->ID, 'email' => $mail, 'lang' => self::ulang( $user, $r ), 'name' => $user->display_name ) );
			if ( $v ) {
				return $v;
			}
		}
		return self::signin( $user->ID );
	}

	public static function signin( $id ) {
		wp_set_current_user( $id );
		wp_set_auth_cookie( $id, true, is_ssl() );
		$out           = self::payload( get_user_by( 'id', $id ) );
		$out['device'] = self::device_issue( $id );
		return $out;
	}

	public static function logout( WP_REST_Request $r = null ) {
		if ( $r && $r->get_param( 'device' ) ) {
			self::device_check( $r->get_param( 'device' ), true );
		}
		wp_logout();
		wp_set_current_user( 0 );
		$_COOKIE[ LOGGED_IN_COOKIE ] = '';
		return self::payload( null );
	}

	/** «Забыли пароль»: письмо со ссылкой (стандартный механизм WordPress). Ответ всегда одинаковый — не раскрываем, есть ли email. */
	/** «Забыли пароль?» — запрос команде сайта (см. ALS_Reset) */
	public static function forgot( WP_REST_Request $r ) {
		if ( self::throttle( 'forgot', 8 ) ) {
			return self::err( 'Тым көп әрекет. Кейінірек қайталаңыз', 'Слишком много попыток. Попробуйте позже', 429 );
		}
		$who   = trim( (string) $r->get_param( 'who' ) );
		$who   = '' === $who ? trim( (string) $r->get_param( 'email' ) ) : $who;
		$user  = null;
		$phone = '';
		if ( is_email( $who ) ) {
			$user = get_user_by( 'email', sanitize_email( $who ) );
		} elseif ( class_exists( 'ALS_Auth' ) && ALS_Auth::norm_phone( $who ) ) {
			$phone = ALS_Auth::norm_phone( $who );
			$ids   = get_users( array( 'meta_key' => 'alash_phone_hash', 'meta_value' => ALS_Auth::phone_hash( $phone ), 'fields' => 'ID', 'number' => 1 ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
			$user  = $ids ? get_user_by( 'id', (int) $ids[0] ) : null;
		} elseif ( mb_strlen( $who ) >= 3 ) {
			$user = get_user_by( 'login', sanitize_user( $who, true ) );
		}
		if ( ! $user ) {
			return self::err( 'Мұндай аккаунт табылмады — поштаны тексеріңіз немесе жаңадан тіркеліңіз', 'Аккаунт не найден — проверьте почту или зарегистрируйтесь заново', 404 );
		}
		$mail = ALS_Reset::real_email( $user );
		$v    = false;
		if ( $mail && ! $phone ) {
			$v = ALS_Verify::start( array( 'purpose' => 'reset', 'uid' => $user->ID, 'email' => $mail, 'lang' => self::ulang( $user, $r ), 'name' => $user->display_name ) );
		} elseif ( $phone && ALS_Auth::phone_ready() ) {
			$v = ALS_Verify::start( array( 'purpose' => 'reset', 'uid' => $user->ID, 'phone' => $phone, 'lang' => self::ulang( $user, $r ) ) );
		}
		if ( $v ) {
			return $v;
		}
		/* нет почты и SMS — запрос уходит команде Alash Team (WhatsApp или звонок) */
		ALS_Reset::request( $r );
		return array( 'queued' => true );
	}
	private static function ulang( $user, $r ) {
		$l = (string) get_user_meta( $user->ID, 'alash_lang', true );
		return $l ? ( 0 === strpos( $l, 'ru' ) ? 'ru' : 'kz' ) : self::lang( $r );
	}

	/**
	 * Существует ли почтовый домен: у него должны быть MX‑записи (или хотя бы A‑запись).
	 * Опечатки вроде gmial.com, mail.kzz и выдуманные домены не проходят.
	 */
	public static function mail_exists( $email ) {
		$d = strtolower( (string) substr( strrchr( (string) $email, '@' ), 1 ) );
		if ( ! $d || ! preg_match( '/^[a-z0-9.-]+\.[a-z]{2,}$/', $d ) || preg_match( '/(^|\.)(invalid|test|example|localhost)$/', $d ) ) {
			return false;
		}
		$known = array( 'gmail.com', 'mail.ru', 'mail.kz', 'yandex.ru', 'yandex.kz', 'ya.ru', 'inbox.ru', 'list.ru', 'bk.ru', 'icloud.com', 'outlook.com', 'hotmail.com', 'yahoo.com', 'rambler.ru', 'proton.me', 'protonmail.com' );
		if ( in_array( $d, $known, true ) ) {
			return true;
		}
		$c = get_transient( 'als_mx_' . md5( $d ) );
		if ( false !== $c ) {
			return '1' === $c;
		}
		if ( ! function_exists( 'checkdnsrr' ) ) {
			return true; // проверить нечем — не мешаем регистрации
		}
		$ok = checkdnsrr( $d, 'MX' ) || checkdnsrr( $d, 'A' );
		set_transient( 'als_mx_' . md5( $d ), $ok ? '1' : '0', DAY_IN_SECONDS );
		return $ok;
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
		if ( null !== $r->get_param( 'news' ) ) {
			update_user_meta( $id, 'alash_news', $r->get_param( 'news' ) ? 'on' : 'off' );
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
		delete_user_meta( $u->ID, self::DEV ); // смена пароля — выход на всех других устройствах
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
