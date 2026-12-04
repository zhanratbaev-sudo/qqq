<?php
/**
 * Восстановление пароля только через команду сайта.
 *   Человек на сайте: «Забыли пароль?» → указывает email, логин или телефон → запрос уходит администраторам и менеджерам.
 *   Если человек указал почту своего аккаунта — новый пароль сразу приходит на неё письмом (без команды).
 *   Администратор или менеджер в админке: «Создать новый пароль» → пароль сразу показывается (копируется)
 *   и отправляется на email аккаунта или SMS на указанный номер (если номер совпадает с аккаунтом).
 * Номер телефона хранится в запросе только до его обработки (не дольше 7 дней).
 */
defined( 'ABSPATH' ) || exit;

class ALS_Reset {

	const OPT = 'alashlaw_pwreq';

	private static function all() {
		$list = get_option( self::OPT, array() );
		$list = is_array( $list ) ? $list : array();
		$min  = time() - 7 * DAY_IN_SECONDS;
		return array_values( array_filter( $list, function ( $x ) use ( $min ) {
			return ! empty( $x['id'] ) && (int) $x['ts'] >= $min && get_user_by( 'id', (int) $x['user'] );
		} ) );
	}
	private static function save( $list ) {
		update_option( self::OPT, array_slice( array_values( $list ), -200 ), false );
	}
	public static function real_email( $u ) {
		return $u && is_email( $u->user_email ) && ! preg_match( '/\.invalid$/', $u->user_email ) ? $u->user_email : '';
	}
	public static function mask_email( $e ) {
		if ( ! $e ) {
			return '';
		}
		list( $a, $d ) = explode( '@', $e, 2 );
		return mb_substr( $a, 0, 2 ) . str_repeat( '•', max( 2, min( 6, mb_strlen( $a ) - 2 ) ) ) . '@' . $d;
	}
	public static function mask_phone( $p ) {
		return $p ? '+7 ' . substr( $p, 1, 3 ) . ' ••• •• ' . substr( $p, -2 ) : '';
	}

	/** Запрос с сайта. Ответ всегда одинаковый — чтобы по нему нельзя было проверить, есть ли аккаунт. */
	public static function request( WP_REST_Request $r ) {
		if ( ALS_Account::throttle( 'forgot', 5 ) ) {
			return ALS_Account::err( 'Тым көп әрекет. Кейінірек қайталаңыз', 'Слишком много попыток. Попробуйте позже', 429 );
		}
		$who  = trim( (string) $r->get_param( 'who' ) );
		$who  = '' === $who ? trim( (string) $r->get_param( 'email' ) ) : $who;
		$note = sanitize_textarea_field( mb_substr( (string) $r->get_param( 'note' ), 0, 300 ) );
		if ( mb_strlen( $who ) < 3 ) {
			return ALS_Account::err( 'Email, логин немесе телефонды жазыңыз', 'Укажите email, логин или телефон' );
		}
		$user  = null;
		$phone = '';
		if ( is_email( $who ) ) {
			$user = get_user_by( 'email', sanitize_email( $who ) );
		} elseif ( class_exists( 'ALS_Auth' ) && ALS_Auth::norm_phone( $who ) ) {
			$phone = ALS_Auth::norm_phone( $who );
			$ids   = get_users( array( 'meta_key' => 'alash_phone_hash', 'meta_value' => ALS_Auth::phone_hash( $phone ), 'fields' => 'ID', 'number' => 1 ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
			$user  = $ids ? get_user_by( 'id', (int) $ids[0] ) : null;
		} else {
			$user = get_user_by( 'login', sanitize_user( $who, true ) );
		}
		if ( $user && ! in_array( 'administrator', (array) $user->roles, true ) && is_email( $who ) && self::real_email( $user ) && self::auto( $user ) ) {
			return array( 'ok' => true );
		}
		if ( $user && ! in_array( 'administrator', (array) $user->roles, true ) ) {
			$list = array_values( array_filter( self::all(), function ( $x ) use ( $user ) {
				return (int) $x['user'] !== (int) $user->ID;
			} ) );
			$list[] = array( 'id' => wp_generate_password( 12, false ), 'user' => (int) $user->ID, 'phone' => $phone, 'note' => $note, 'ts' => time() );
			self::save( $list );
			do_action( 'alashlaw_audit', 'pw.request', array( 'user' => (int) $user->ID ) );
		}
		return array( 'ok' => true );
	}

	const PENDING = 'alash_pw_pending';

	/**
	 * Человек указал почту своего аккаунта — новый пароль сразу уходит на эту почту.
	 * Старый пароль продолжает работать, пока новым не войдут (чужой не сможет «выбить» человека из аккаунта).
	 * Новый пароль действует 24 часа. Не чаще раза в 10 минут на аккаунт.
	 */
	private static function auto( $u ) {
		$p = get_user_meta( $u->ID, self::PENDING, true );
		if ( is_array( $p ) && ! empty( $p['t'] ) && time() - (int) $p['t'] < 10 * MINUTE_IN_SECONDS ) {
			return true; // уже отправили только что — не засыпаем почту
		}
		$pass = self::make_pass();
		update_user_meta( $u->ID, self::PENDING, array( 'h' => wp_hash_password( $pass ), 't' => time() ) );
		if ( ! self::mail_pass( $u, $pass, false ) ) {
			delete_user_meta( $u->ID, self::PENDING );
			return false; // почта не ушла — запрос попадёт к команде
		}
		do_action( 'alashlaw_audit', 'pw.auto', array( 'user' => (int) $u->ID ) );
		return true;
	}

	/** Вход новым паролем из письма: он становится основным, все прежние входы завершаются */
	public static function try_pending( $u, $pass ) {
		$p = get_user_meta( $u->ID, self::PENDING, true );
		if ( ! is_array( $p ) || empty( $p['h'] ) || time() - (int) $p['t'] > DAY_IN_SECONDS || '' === (string) $pass ) {
			return false;
		}
		if ( ! wp_check_password( (string) $pass, $p['h'] ) ) {
			return false;
		}
		wp_set_password( (string) $pass, $u->ID );
		delete_user_meta( $u->ID, self::PENDING );
		delete_user_meta( $u->ID, ALS_Account::DEV );
		self::save( array_filter( self::all(), function ( $x ) use ( $u ) {
			return (int) $x['user'] !== (int) $u->ID;
		} ) );
		return true;
	}

	/** Письмо с логином и паролем в стиле сайта */
	private static function mail_pass( $u, $pass, $by_team ) {
		$email = self::real_email( $u );
		if ( ! $email ) {
			return false;
		}
		$ru    = 0 === strpos( (string) get_user_meta( $u->ID, 'alash_lang', true ), 'ru' );
		$title = $ru ? 'Новый пароль для входа' : 'Кіруге арналған жаңа құпиясөз';
		$text  = $ru
			? 'Здравствуйте, ' . $u->display_name . '! ' . ( $by_team ? 'Команда Alash Team создала для вас новый пароль.' : 'Вы запросили восстановление доступа к аккаунту ALASH LAW.' )
			: 'Сәлеметсіз бе, ' . $u->display_name . '! ' . ( $by_team ? 'Alash Team командасы сізге жаңа құпиясөз жасады.' : 'Сіз ALASH LAW аккаунтына кіруді қалпына келтіруді сұрадыңыз.' );
		$note  = $by_team
			? ( $ru ? 'Все прежние входы завершены. После входа смените пароль в разделе «Аккаунт».' : 'Бұрынғы кірулердің бәрі аяқталды. Кіргеннен кейін «Аккаунт» бөлімінде құпиясөзді өзгертіңіз.' )
			: ( $ru ? "Пароль действует 24 часа. Пока вы им не вошли, старый пароль тоже работает.\nЕсли вы ничего не запрашивали — просто проигнорируйте письмо." : "Құпиясөз 24 сағат жарамды. Онымен кірмейінше ескі құпиясөз де жұмыс істейді.\nЕгер сіз ештеңе сұрамасаңыз — хатты елемеңіз." );
		$rows  = array( array( $ru ? 'Логин' : 'Логин', $u->user_login ), array( $ru ? 'Пароль' : 'Құпиясөз', $pass ) );
		if ( class_exists( 'ALS_Mail' ) ) {
			return ALS_Mail::send( $email, 'ALASH LAW: ' . ( $ru ? 'новый пароль' : 'жаңа құпиясөз' ), $title, $text, $rows, $note );
		}
		return wp_mail( $email, 'ALASH LAW', $title . "\n" . $u->user_login . ' / ' . $pass );
	}

	/** Для админки: открытые запросы */
	public static function pending() {
		$out = array();
		foreach ( array_reverse( self::all() ) as $x ) {
			$u     = get_user_by( 'id', (int) $x['user'] );
			$out[] = array(
				'id' => $x['id'], 'user' => (int) $u->ID, 'name' => $u->display_name, 'login' => $u->user_login,
				'email' => self::mask_email( self::real_email( $u ) ), 'phone' => self::mask_phone( $x['phone'] ),
				'note' => (string) $x['note'], 'ts' => gmdate( 'Y-m-d\TH:i:s\Z', (int) $x['ts'] ),
			);
		}
		return $out;
	}
	public static function count() {
		return count( self::all() );
	}

	/** Новый пароль: легко продиктовать — без похожих символов (0/O, 1/l/I) */
	private static function make_pass() {
		$abc = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
		$p   = '';
		for ( $i = 0; $i < 10; $i++ ) {
			$p .= $abc[ random_int( 0, strlen( $abc ) - 1 ) ];
		}
		return $p;
	}

	/**
	 * Задать новый пароль и отправить его. $phone — номер из запроса (уже проверен по хэшу аккаунта).
	 * Возвращает пароль (его видит только тот, кто нажал кнопку) и куда он отправлен.
	 */
	public static function reset_user( $uid, $phone = '' ) {
		$u = get_user_by( 'id', (int) $uid );
		if ( ! $u || in_array( 'administrator', (array) $u->roles, true ) ) {
			return new WP_Error( 'als', 'Пароль владельца меняется в WordPress', array( 'status' => 400 ) );
		}
		$pass = self::make_pass();
		wp_set_password( $pass, $u->ID ); // завершает все входы этого человека
		delete_user_meta( $u->ID, ALS_Account::DEV ); // и «вечные» входы с устройств
		delete_user_meta( $u->ID, self::PENDING );
		$sent = '';
		$to   = '';
		if ( $phone && class_exists( 'ALS_Auth' ) && ALS_Auth::send_sms( $phone, "ALASH LAW: {$u->user_login} / $pass" ) ) {
			$sent = 'sms';
			$to   = self::mask_phone( $phone );
		}
		$email = self::real_email( $u );
		if ( ! $sent && $email && self::mail_pass( $u, $pass, true ) ) {
			$sent = 'email';
			$to   = self::mask_email( $email );
		}
		self::save( array_filter( self::all(), function ( $x ) use ( $u ) {
			return (int) $x['user'] !== (int) $u->ID;
		} ) );
		do_action( 'alashlaw_audit', 'pw.reset', array( 'user' => (int) $u->ID, 'sent' => $sent ) );
		// wa — номер для кнопки «Отправить в WhatsApp» (только если человек указал телефон своего аккаунта)
		return array( 'password' => $pass, 'login' => $u->user_login, 'sent' => $sent, 'to' => $to, 'wa' => ( 'sms' === $sent ? '' : (string) $phone ), 'name' => $u->display_name, 'has_email' => (bool) $email );
	}

	/** Обработать запрос: reset — новый пароль, reject — отклонить */
	public static function handle( $id, $action ) {
		foreach ( self::all() as $x ) {
			if ( $x['id'] !== $id ) {
				continue;
			}
			if ( 'reset' === $action ) {
				return self::reset_user( (int) $x['user'], (string) $x['phone'] );
			}
			self::save( array_filter( self::all(), function ( $y ) use ( $id ) {
				return $y['id'] !== $id;
			} ) );
			do_action( 'alashlaw_audit', 'pw.reject', array( 'user' => (int) $x['user'] ) );
			return array( 'ok' => true );
		}
		return new WP_Error( 'als', 'Запрос уже обработан', array( 'status' => 404 ) );
	}
}
