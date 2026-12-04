<?php
/**
 * Коды подтверждения — как на всех платформах.
 *   Регистрация: аккаунт создаётся только после кода из письма (почта настоящая и принадлежит человеку).
 *   Вход по паролю: код на почту аккаунта.
 *   «Забыли пароль?»: почта → код → новый пароль → сразу вход.
 * Для аккаунтов с телефоном код приходит по SMS (если SMS‑сервис подключён).
 * Если почта сайта не работает (письмо не ушло) — вход и регистрация проходят без кода, чтобы люди не остались за дверью.
 *
 * REST: POST account/verify {token, code, password?} · POST account/resend {token}
 */
defined( 'ABSPATH' ) || exit;

class ALS_Verify {

	const TTL   = 600;   // код живёт 10 минут
	const TRIES = 5;     // попыток ввода

	public static function init() {
		add_action( 'rest_api_init', function () {
			foreach ( array( 'verify', 'resend' ) as $k ) {
				register_rest_route( ALS_NS, '/account/' . $k, array( 'methods' => 'POST', 'callback' => array( __CLASS__, $k ), 'permission_callback' => '__return_true' ) );
			}
		} );
	}

	/** Включено ли подтверждение кодом (настройки «Вход и регистрация») */
	public static function on( $what ) {
		$a = class_exists( 'ALS_Auth' ) ? ALS_Auth::get() : array();
		return ! isset( $a[ 'verify_' . $what ] ) || ! empty( $a[ 'verify_' . $what ] );
	}

	private static function key( $tok ) {
		return 'als_v_' . md5( $tok );
	}
	private static function code6() {
		return str_pad( (string) random_int( 0, 999999 ), 6, '0', STR_PAD_LEFT );
	}

	/**
	 * Начать подтверждение. $s: purpose (register|login|reset), uid, email, phone, data (для регистрации), lang, name.
	 * Возвращает ['verify' => token, 'to' => маска, 'via' => email|sms, 'purpose'] или false, если отправить не удалось.
	 */
	public static function start( $s ) {
		$code = self::code6();
		$tok  = wp_generate_password( 32, false );
		$s    = wp_parse_args( $s, array( 'uid' => 0, 'email' => '', 'phone' => '', 'data' => array(), 'lang' => 'kz', 'name' => '' ) );
		$sent = '';
		if ( $s['email'] && class_exists( 'ALS_Mail' ) && ALS_Mail::code( $s['email'], $code, $s['purpose'], $s['lang'], $s['name'] ) ) {
			$sent = 'email';
		} elseif ( $s['phone'] && class_exists( 'ALS_Auth' ) && ALS_Auth::send_sms( $s['phone'], 'ALASH LAW: ' . $code . ( 'ru' === $s['lang'] ? ' — ваш код' : ' — сіздің кодыңыз' ) ) ) {
			$sent = 'sms';
		}
		if ( ! $sent ) {
			return false;
		}
		set_transient( self::key( $tok ), array(
			'p' => $s['purpose'], 'uid' => (int) $s['uid'], 'email' => $s['email'], 'phone' => $s['phone'], 'data' => $s['data'], 'lang' => $s['lang'], 'name' => $s['name'],
			'h' => wp_hash_password( $code ), 'n' => 0, 't' => time(), 'via' => $sent,
		), self::TTL + 60 );
		return array(
			'verify' => $tok, 'purpose' => $s['purpose'], 'via' => $sent,
			'to' => 'email' === $sent ? ALS_Reset::mask_email( $s['email'] ) : ALS_Reset::mask_phone( $s['phone'] ),
		);
	}

	public static function resend( WP_REST_Request $r ) {
		$tok = (string) $r->get_param( 'token' );
		$v   = get_transient( self::key( $tok ) );
		if ( ! is_array( $v ) ) {
			return ALS_Account::err( 'Код ескірді — басынан бастаңыз', 'Код устарел — начните заново', 410 );
		}
		if ( time() - (int) $v['t'] < 55 ) {
			return ALS_Account::err( 'Бір минуттан кейін қайта жіберуге болады', 'Повторно можно через минуту', 429 );
		}
		if ( ALS_Account::throttle( 'resend', 6 ) ) {
			return ALS_Account::err( 'Тым көп әрекет. Кейінірек қайталаңыз', 'Слишком много попыток. Попробуйте позже', 429 );
		}
		$code = self::code6();
		$ok   = 'sms' === $v['via']
			? ALS_Auth::send_sms( $v['phone'], 'ALASH LAW: ' . $code )
			: ALS_Mail::code( $v['email'], $code, $v['p'], $v['lang'], $v['name'] );
		if ( ! $ok ) {
			return ALS_Account::err( 'Жіберілмеді. Кейінірек қайталаңыз', 'Не удалось отправить. Попробуйте позже', 500 );
		}
		$v['h'] = wp_hash_password( $code );
		$v['n'] = 0;
		$v['t'] = time();
		set_transient( self::key( $tok ), $v, self::TTL + 60 );
		return array( 'ok' => true );
	}

	public static function verify( WP_REST_Request $r ) {
		$tok = (string) $r->get_param( 'token' );
		$v   = get_transient( self::key( $tok ) );
		if ( ! is_array( $v ) || time() - (int) $v['t'] > self::TTL ) {
			delete_transient( self::key( $tok ) );
			return ALS_Account::err( 'Код ескірді — кодты қайта жіберіңіз', 'Код устарел — отправьте код ещё раз', 410 );
		}
		$code = preg_replace( '/\D/', '', (string) $r->get_param( 'code' ) );
		if ( 6 !== strlen( $code ) || ! wp_check_password( $code, $v['h'] ) ) {
			$v['n']++;
			if ( $v['n'] >= self::TRIES ) {
				delete_transient( self::key( $tok ) );
				return ALS_Account::err( 'Код тым көп рет қате енгізілді — басынан бастаңыз', 'Слишком много неверных попыток — начните заново', 429 );
			}
			set_transient( self::key( $tok ), $v, self::TTL + 60 );
			return ALS_Account::err( 'Код қате', 'Неверный код', 400 );
		}

		if ( 'reset' === $v['p'] ) {
			$pass = (string) $r->get_param( 'password' );
			if ( strlen( $pass ) < 8 ) {
				return ALS_Account::err( 'Жаңа құпиясөз кемінде 8 таңба', 'Новый пароль — не менее 8 символов' ); // код не сгорает: человек исправит пароль
			}
			$u = get_user_by( 'id', (int) $v['uid'] );
			if ( ! $u ) {
				return ALS_Account::err( 'Аккаунт табылмады', 'Аккаунт не найден', 404 );
			}
			delete_transient( self::key( $tok ) );
			wp_set_password( $pass, $u->ID );            // завершает все прежние входы
			delete_user_meta( $u->ID, ALS_Account::DEV ); // и «вечные» входы с устройств
			delete_user_meta( $u->ID, ALS_Reset::PENDING );
			if ( 'email' === $v['via'] ) {
				update_user_meta( $u->ID, 'alash_email_ok', 1 );
			}
			do_action( 'alashlaw_audit', 'pw.self', array( 'user' => (int) $u->ID ) );
			return ALS_Account::signin( $u->ID );
		}

		delete_transient( self::key( $tok ) );
		if ( 'register' === $v['p'] ) {
			$id = ALS_Account::create( $v['data'] );
			if ( is_wp_error( $id ) ) {
				return $id;
			}
			update_user_meta( $id, 'alash_email_ok', 1 );
			$out = ALS_Account::signin( $id );
			if ( class_exists( 'ALS_Mail' ) ) {
				ALS_Mail::welcome( get_user_by( 'id', $id ) );
			}
			return $out;
		}
		// login
		$u = get_user_by( 'id', (int) $v['uid'] );
		if ( ! $u ) {
			return ALS_Account::err( 'Аккаунт табылмады', 'Аккаунт не найден', 404 );
		}
		update_user_meta( $u->ID, 'alash_email_ok', 1 );
		return ALS_Account::signin( $u->ID );
	}
}
