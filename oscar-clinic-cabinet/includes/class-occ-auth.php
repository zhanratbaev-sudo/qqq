<?php
/**
 * Вход пациентов по номеру телефона и SMS‑коду. Пациент = пользователь WordPress с ролью oc_patient
 * (без доступа к консоли и админке‑приложению). Врачи по умолчанию открывают своё приложение /doctor/.
 */
defined( 'ABSPATH' ) || exit;

class OCC_Auth {

	const ROLE = 'oc_patient';

	public static function install_role() {
		if ( ! get_role( self::ROLE ) ) {
			add_role( self::ROLE, 'Пациент', array( 'read' => true ) );
		}
	}

	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'block_wp_admin' ), 1 );
		add_filter( 'show_admin_bar', function ( $show ) { return self::is_patient_user() ? false : $show; } );
		add_filter( 'auth_cookie_expiration', array( __CLASS__, 'cookie_ttl' ), 10, 3 );
		// Врач → своё приложение (кроме случаев, когда у него есть и другие должности).
		add_action( 'template_redirect', array( __CLASS__, 'doctor_redirect' ), -5 );
		add_filter( 'login_redirect', function ( $to, $req, $user ) {
			if ( $user instanceof WP_User ) {
				if ( in_array( self::ROLE, (array) $user->roles, true ) ) {
					return OCC_Pages::url( 'kabinet' );
				}
				if ( self::doctor_only( $user ) && OCC_Settings::get()['doctor_app'] ) {
					return OCC_Pages::url( 'doctor' );
				}
			}
			return $to;
		}, 20, 3 );
	}

	public static function is_patient_user( $user = null ) {
		$user = $user ? $user : wp_get_current_user();
		return $user && $user->exists() && in_array( self::ROLE, (array) $user->roles, true );
	}

	/** Текущий пациент (строка таблицы) или null. */
	/** Пациенты остаются в кабинете полгода — в приложении не нужно входить каждые две недели. */
	public static function cookie_ttl( $ttl, $uid, $remember ) {
		$u = get_userdata( $uid );
		return ( $remember && $u && in_array( 'oc_patient', (array) $u->roles, true ) ) ? 180 * DAY_IN_SECONDS : $ttl;
	}

	public static function patient() {
		static $cache = null;
		if ( null === $cache ) {
			$cache = is_user_logged_in() ? OCC_DB::patient_by_user( get_current_user_id() ) : false;
		}
		return $cache ? $cache : null;
	}

	public static function doctor_only( $user ) {
		return $user && ! user_can( $user, 'manage_options' ) && ! user_can( $user, 'edit_pages' )
			&& in_array( 'oc_doctor', (array) $user->roles, true )
			&& ! array_intersect( array( 'oc_senior', 'oc_manager' ), (array) $user->roles );
	}

	public static function block_wp_admin() {
		if ( self::is_patient_user() && ! wp_doing_ajax() ) {
			wp_safe_redirect( OCC_Pages::url( 'kabinet' ) );
			exit;
		}
	}

	public static function doctor_redirect() {
		$what = get_query_var( 'oc_admin' );
		if ( ! $what && isset( $_GET['oc_admin'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$what = sanitize_key( wp_unslash( $_GET['oc_admin'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		}
		if ( 'app' !== $what || ! is_user_logged_in() ) {
			return;
		}
		$u = wp_get_current_user();
		if ( self::is_patient_user( $u ) ) {
			wp_safe_redirect( OCC_Pages::url( 'kabinet' ) );
			exit;
		}
		// ?classic=1 — врач всё равно может открыть старое приложение
		if ( self::doctor_only( $u ) && OCC_Settings::get()['doctor_app'] && empty( $_GET['classic'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			wp_safe_redirect( OCC_Pages::url( 'doctor' ) );
			exit;
		}
	}

	/* ------------------------------------------------------------------ *
	 * SMS‑код
	 * ------------------------------------------------------------------ */

	private static function ip() {
		return isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	}

	private static function hit( $key, $max, $ttl ) {
		$n = (int) get_transient( $key );
		if ( $n >= $max ) {
			return false;
		}
		set_transient( $key, $n + 1, $ttl );
		return true;
	}

	public static function request_code( WP_REST_Request $r ) {
		$lang  = 'kz' === $r['lang'] ? 'kz' : 'ru';
		$phone = OCC_DB::phone( $r['phone'] );
		if ( ! $phone ) {
			return new WP_Error( 'occ_phone', 'kz' === $lang ? 'Телефон нөмірін тексеріңіз' : 'Проверьте номер телефона', array( 'status' => 400 ) );
		}
		if ( get_transient( 'occ_otp_wait_' . $phone ) ) {
			return new WP_Error( 'occ_wait', 'kz' === $lang ? 'Кодты 1 минуттан кейін қайта сұраңыз' : 'Повторно код можно запросить через минуту', array( 'status' => 429 ) );
		}
		if ( ! self::hit( 'occ_otp_ip_' . md5( self::ip() ), 15, HOUR_IN_SECONDS ) || ! self::hit( 'occ_otp_ph_' . $phone, 5, HOUR_IN_SECONDS ) ) {
			return new WP_Error( 'occ_limit', 'kz' === $lang ? 'Тым көп әрекет. Кейінірек көріңіз' : 'Слишком много попыток. Попробуйте позже', array( 'status' => 429 ) );
		}
		$code = (string) wp_rand( 1000, 9999 );
		set_transient( 'occ_otp_' . $phone, array( 'h' => wp_hash_password( $code ), 'n' => 0 ), 5 * MINUTE_IN_SECONDS );
		set_transient( 'occ_otp_wait_' . $phone, 1, 55 );
		OCC_SMS::send( $phone, OCC_Settings::tpl( 'otp', array( 'code' => $code ) ), 'otp', 0, true );

		$s   = OCC_Settings::get();
		$out = array( 'sent' => true, 'phone' => OCC_DB::phone_fmt( $phone ) );
		if ( 'log' === $s['sms']['provider'] && ! empty( $s['demo_codes'] ) ) {
			$out['demo_code'] = $code; // SMS не подключены: показываем код (демонстрация)
		}
		return $out;
	}

	public static function verify_code( WP_REST_Request $r ) {
		$lang  = 'kz' === $r['lang'] ? 'kz' : 'ru';
		$phone = OCC_DB::phone( $r['phone'] );
		$otp   = $phone ? get_transient( 'occ_otp_' . $phone ) : false;
		$bad   = new WP_Error( 'occ_code', 'kz' === $lang ? 'Код қате немесе ескірген' : 'Неверный или устаревший код', array( 'status' => 400 ) );
		if ( ! $otp ) {
			return $bad;
		}
		require_once ABSPATH . WPINC . '/class-phpass.php';
		if ( ! wp_check_password( preg_replace( '/\D/', '', (string) $r['code'] ), $otp['h'] ) ) {
			$otp['n']++;
			if ( $otp['n'] >= 5 ) {
				delete_transient( 'occ_otp_' . $phone );
			} else {
				set_transient( 'occ_otp_' . $phone, $otp, 5 * MINUTE_IN_SECONDS );
			}
			return $bad;
		}
		delete_transient( 'occ_otp_' . $phone );

		$p = OCC_DB::patient_by_phone( $phone );
		if ( $p && $p['user_id'] && get_userdata( (int) $p['user_id'] ) ) {
			self::login( (int) $p['user_id'] );
			OCC_DB::update_patient( $p['id'], array( 'last_seen' => OCC_DB::now() ) );
			return array( 'ok' => true );
		}
		// Новый пациент: билет на 15 минут для заполнения профиля
		$ticket = wp_generate_password( 32, false, false );
		set_transient( 'occ_ticket_' . $ticket, $phone, 15 * MINUTE_IN_SECONDS );
		return array( 'ok' => true, 'register' => true, 'ticket' => $ticket );
	}

	public static function register( WP_REST_Request $r ) {
		$lang   = 'kz' === $r['lang'] ? 'kz' : 'ru';
		$ticket = preg_replace( '/[^a-z0-9]/i', '', (string) $r['ticket'] );
		$phone  = $ticket ? get_transient( 'occ_ticket_' . $ticket ) : '';
		if ( ! $phone ) {
			return new WP_Error( 'occ_ticket', 'kz' === $lang ? 'Уақыт бітті, қайта кіріңіз' : 'Время истекло, войдите заново', array( 'status' => 400 ) );
		}
		$name = trim( sanitize_text_field( (string) $r['name'] ) );
		if ( mb_strlen( $name ) < 2 || ! $r['consent'] ) {
			return new WP_Error( 'occ_bad', 'kz' === $lang ? 'Атыңызды жазып, келісім беріңіз' : 'Укажите имя и дайте согласие на обработку данных', array( 'status' => 400 ) );
		}
		$birth = preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $r['birth'] ) ? (string) $r['birth'] : null;
		$city  = in_array( $r['city'], OC_Data::CITIES, true ) ? $r['city'] : OC_Data::settings()['default_city'];

		$login = 'p' . $phone;
		$uid   = username_exists( $login );
		if ( ! $uid ) {
			$host = preg_replace( '#^www\.#', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
			$uid  = wp_insert_user( array(
				'user_login'   => $login,
				'user_pass'    => wp_generate_password( 24 ),
				'user_email'   => $login . '@patients.' . $host,
				'display_name' => $name,
				'role'         => self::ROLE,
			) );
			if ( is_wp_error( $uid ) ) {
				return new WP_Error( 'occ_user', $uid->get_error_message(), array( 'status' => 400 ) );
			}
		}
		$p = OCC_DB::patient_by_phone( $phone );
		if ( $p ) {
			OCC_DB::update_patient( $p['id'], array( 'user_id' => $uid, 'name' => $name ) );
			$pid = (int) $p['id'];
		} else {
			$ref = strtoupper( preg_replace( '/[^A-Z0-9]/i', '', (string) $r['ref'] ) );
			$by  = 0;
			if ( $ref ) {
				global $wpdb;
				$by = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . OCC_DB::t( 'patients' ) . ' WHERE ref_code = %s', $ref ) ); // phpcs:ignore
			}
			$pid = OCC_DB::create_patient( array(
				'user_id'     => $uid,
				'phone'       => $phone,
				'name'        => $name,
				'birth'       => $birth,
				'gender'      => in_array( $r['gender'], array( 'm', 'f' ), true ) ? $r['gender'] : '',
				'city'        => $city,
				'lang'        => $lang,
				'referred_by' => $by,
			) );
		}
		delete_transient( 'occ_ticket_' . $ticket );
		self::login( (int) $uid );
		OCC_DB::update_patient( $pid, array( 'last_seen' => OCC_DB::now() ) );

		$p = OCC_DB::patient( $pid );
		if ( OCC_Amo::ready() ) {
			OCC_Amo::sync_patient( $p, true );
			if ( OCC_Settings::get()['amo']['note_login'] ) {
				OCC_Amo::contact_note( OCC_DB::patient( $pid ), 'Пациент зарегистрировался в личном кабинете на сайте (' . OCC_DB::phone_fmt( $phone ) . ').' );
			}
		}
		return array( 'ok' => true );
	}

	private static function login( $uid ) {
		wp_clear_auth_cookie();
		wp_set_current_user( $uid );
		wp_set_auth_cookie( $uid, true, is_ssl() );
	}
}
