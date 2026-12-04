<?php
/**
 * Настройки кабинета (опция occ_settings) и помощники: врачи из сайта, шаблоны SMS.
 */
defined( 'ABSPATH' ) || exit;

class OCC_Settings {

	public static function defaults() {
		return array(
			'enabled'        => true,
			'site_button'    => true,  // кнопка «Кабинет» в шапке сайта
			'doctor_app'     => true,  // врачи открывают отдельное приложение /doctor/, а не админку
			'ai'             => true,  // личный ИИ в кабинете (нужен Oscar Clinic AI)
			'demo_codes'     => true,  // пока SMS не подключены — код входа показывается на экране
			'consent_url'    => '',    // политика конфиденциальности
			'review_links'   => array( 'almaty' => '', 'shymkent' => '' ), // 2ГИС / Google для довольных пациентов
			'app'            => array(
				'ios_url'         => '', // ссылка на приложение в App Store
				'android_url'     => '', // ссылка на приложение в Google Play
				'android_package' => 'kz.oscarclinic.app',
				'android_sha256'  => '', // отпечатки ключа подписи (Play Console → Целостность приложения), через запятую
				'apple_team'      => '', // Team ID в Apple Developer
				'ios_bundle'      => 'kz.oscarclinic.app',
			),
			'amo'            => array(
				'domain'      => '',    // oscarclinic.amocrm.ru
				'token'       => '',    // долгосрочный токен интеграции
				'f_date'      => 0,     // поле сделки «Дата и время записи»
				'f_doctor'    => 0,     // поле сделки «Врач»
				'f_city'      => 0,     // поле сделки «Филиал»
				'f_service'   => 0,     // поле сделки «Услуга»
				'pipeline'    => 0,     // воронка для заявок из кабинета
				'status'      => 0,     // этап для заявок из кабинета
				'confirmed'   => array(), // этапы, которые значат «запись подтверждена»
				'done'        => array(), // этапы «приём состоялся» (кроме 142)
				'hook_secret' => '',
				'push_new'    => true,  // создавать сделку при записи из кабинета
				'note_login'  => true,  // примечание в контакт при регистрации
			),
			'sms'            => array(
				'provider' => 'log',   // log | mobizon | smsc
				'key'      => '',      // Mobizon: API‑ключ
				'login'    => '',      // SMSC: логин
				'password' => '',      // SMSC: пароль
				'sender'   => '',      // имя отправителя (если согласовано)
				'night'    => true,    // не слать 22:00–09:00 (кроме кода входа)
			),
			'remind'         => array(
				'day_before'   => true,
				'hours_before' => 2,     // 0 — выключено
				'review'       => true,  // просьба оценить приём
				'review_delay' => 3,     // часов после приёма
				'wellbeing'    => '1,7,30', // дни после операции
				'control'      => true,  // контрольный осмотр (дата из осмотра врача)
				'recall'       => 12,    // месяцев без визита → «пора проверить зрение» (0 — выкл.)
				'birthday'     => true,
				'doctor_reply' => true,  // SMS, когда врач ответил в чате
			),
			'tpl'            => array(
				'otp'          => 'OSCAR CLINIC: код входа {code}. Никому не сообщайте.',
				'day_before'   => '{name}, напоминаем: завтра {time} приём в OSCAR CLINIC ({doctor}). {address}. Кабинет: {link}',
				'hours_before' => '{name}, ждём вас сегодня в {time} в OSCAR CLINIC. Покажите QR на ресепшене: {link}',
				'review'       => '{name}, спасибо, что выбрали OSCAR CLINIC! Оцените приём, это 1 минута: {link}',
				'wellbeing'    => '{name}, как ваши глаза после операции? Ответьте на 3 вопроса, врач увидит: {link}',
				'control'      => '{name}, подходит срок контрольного осмотра ({date}). Записаться: {link}',
				'recall'       => '{name}, прошёл год с последней проверки зрения. Запишитесь на диагностику в OSCAR CLINIC: {link}',
				'birthday'     => '{name}, OSCAR CLINIC поздравляет вас с днём рождения! Здоровья и ясного взгляда. {link}',
				'doctor_reply' => 'OSCAR CLINIC: врач ответил вам в личном кабинете: {link}',
			),
		);
	}

	public static function get() {
		$saved = get_option( 'occ_settings', array() );
		return self::merge( self::defaults(), is_array( $saved ) ? $saved : array() );
	}

	private static function merge( $d, $s ) {
		foreach ( $s as $k => $v ) {
			if ( is_array( $v ) && isset( $d[ $k ] ) && is_array( $d[ $k ] ) && ! wp_is_numeric_array( $d[ $k ] ) && $d[ $k ] ) {
				$d[ $k ] = self::merge( $d[ $k ], $v );
			} else {
				$d[ $k ] = $v;
			}
		}
		return $d;
	}

	public static function save( $s ) {
		update_option( 'occ_settings', $s, false );
	}

	/* ------------------------------------------------------------------ *
	 * Врачи — из сайта (OC_Data)
	 * ------------------------------------------------------------------ */

	public static function doctors( $lang = 'ru' ) {
		$out = array();
		foreach ( OC_Data::get( 'doctors' ) as $d ) {
			if ( empty( $d['id'] ) ) {
				continue;
			}
			$out[ $d['id'] ] = array(
				'id'      => $d['id'],
				'name'    => OC_Data::t( $d['name'], $lang ),
				'role'    => OC_Data::t( $d['role'], $lang ),
				'photo'   => isset( $d['photo'] ) ? OC_Data::img( $d['photo'] ) : '',
				'cities'  => isset( $d['cities'] ) ? (array) $d['cities'] : array(),
				'visible' => ! isset( $d['visible'] ) || $d['visible'],
			);
		}
		return $out;
	}

	public static function doctor( $id, $lang = 'ru' ) {
		if ( ! $id ) {
			return null;
		}
		$all = self::doctors( $lang );
		return isset( $all[ $id ] ) ? $all[ $id ] : null;
	}

	/** Найти врача по тексту из CRM («Асаубеков А.А.», «Асаубеков»…). */
	public static function doctor_by_text( $text ) {
		$text = mb_strtolower( trim( (string) $text ) );
		if ( '' === $text ) {
			return '';
		}
		foreach ( OC_Data::get( 'doctors' ) as $d ) {
			foreach ( array( 'ru', 'kz' ) as $l ) {
				$name    = mb_strtolower( OC_Data::t( $d['name'], $l ) );
				$surname = strtok( $name, ' ' );
				if ( $name && ( false !== mb_strpos( $text, $surname ) || false !== mb_strpos( $name, $text ) ) ) {
					return $d['id'];
				}
			}
		}
		return '';
	}

	public static function city_cfg( $city ) {
		$s = OC_Data::settings();
		return isset( $s['cities'][ $city ] ) ? $s['cities'][ $city ] : $s['cities'][ $s['default_city'] ];
	}

	/** Текст SMS из шаблона. */
	public static function tpl( $key, $vars ) {
		$s    = self::get();
		$text = isset( $s['tpl'][ $key ] ) ? $s['tpl'][ $key ] : '';
		foreach ( $vars as $k => $v ) {
			$text = str_replace( '{' . $k . '}', (string) $v, $text );
		}
		return trim( preg_replace( '/\{[a-z_]+\}/', '', $text ) );
	}

	/** «Асаубеков А.А.» — короче для SMS. */
	public static function short_name( $name ) {
		$parts = preg_split( '/\s+/u', trim( (string) $name ) );
		if ( count( $parts ) < 2 ) {
			return (string) $name;
		}
		$out = array_shift( $parts ) . ' ';
		foreach ( array_slice( $parts, 0, 2 ) as $x ) {
			$out .= mb_substr( $x, 0, 1 ) . '.';
		}
		return $out;
	}

	/** Имя для обращения: «Айгерим» из «Айгерим Сериккызы». */
	public static function first_name( $name ) {
		$name = trim( (string) $name );
		return $name ? strtok( $name, ' ' ) : '';
	}
}
