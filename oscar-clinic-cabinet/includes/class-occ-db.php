<?php
/**
 * Таблицы кабинета: пациенты, медкарта, записи (визиты), осмотры врача, сообщения,
 * отзывы/самочувствие, журнал SMS. Контент сайта (врачи, услуги) берётся из OC_Data.
 */
defined( 'ABSPATH' ) || exit;

class OCC_DB {

	const VERSION = 2;

	/** Статусы записи. */
	const STATUSES = array( 'planned', 'confirmed', 'arrived', 'done', 'canceled', 'noshow' );

	public static function t( $name ) {
		global $wpdb;
		return $wpdb->prefix . 'occ_' . $name;
	}

	public static function maybe_upgrade() {
		if ( (int) get_option( 'occ_db_version' ) < self::VERSION ) {
			self::install();
			OCC_Auth::install_role();
			update_option( 'occ_flush', 1, false );
		}
	}

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$c = $wpdb->get_charset_collate();

		dbDelta( 'CREATE TABLE ' . self::t( 'patients' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			phone varchar(20) NOT NULL DEFAULT '',
			name varchar(190) NOT NULL DEFAULT '',
			birth date NULL,
			gender varchar(1) NOT NULL DEFAULT '',
			city varchar(20) NOT NULL DEFAULT '',
			lang varchar(5) NOT NULL DEFAULT 'ru',
			amo_id bigint(20) unsigned NOT NULL DEFAULT 0,
			qr_secret varchar(40) NOT NULL DEFAULT '',
			ref_code varchar(12) NOT NULL DEFAULT '',
			referred_by bigint(20) unsigned NOT NULL DEFAULT 0,
			sms_ok tinyint(1) NOT NULL DEFAULT 1,
			staff_note text NULL,
			drops longtext NULL,
			last_visit date NULL,
			last_seen datetime NULL,
			created datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY phone (phone),
			KEY user_id (user_id),
			KEY amo_id (amo_id),
			KEY ref_code (ref_code)
		) {$c};" );

		dbDelta( 'CREATE TABLE ' . self::t( 'medcard' ) . " (
			patient_id bigint(20) unsigned NOT NULL,
			data longtext NULL,
			updated datetime NULL,
			PRIMARY KEY  (patient_id)
		) {$c};" );

		dbDelta( 'CREATE TABLE ' . self::t( 'visits' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			patient_id bigint(20) unsigned NOT NULL DEFAULT 0,
			doctor_id varchar(20) NOT NULL DEFAULT '',
			city varchar(20) NOT NULL DEFAULT '',
			service varchar(190) NOT NULL DEFAULT '',
			starts datetime NULL,
			status varchar(20) NOT NULL DEFAULT 'planned',
			source varchar(10) NOT NULL DEFAULT 'local',
			amo_lead bigint(20) unsigned NOT NULL DEFAULT 0,
			amo_status varchar(120) NOT NULL DEFAULT '',
			wish text NULL,
			surgery tinyint(1) NOT NULL DEFAULT 0,
			arrived datetime NULL,
			flags varchar(190) NOT NULL DEFAULT '',
			created datetime NOT NULL,
			updated datetime NULL,
			PRIMARY KEY  (id),
			KEY patient_id (patient_id),
			KEY doctor_id (doctor_id),
			KEY starts (starts),
			KEY amo_lead (amo_lead)
		) {$c};" );

		dbDelta( 'CREATE TABLE ' . self::t( 'records' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			patient_id bigint(20) unsigned NOT NULL DEFAULT 0,
			doctor_id varchar(20) NOT NULL DEFAULT '',
			visit_id bigint(20) unsigned NOT NULL DEFAULT 0,
			author bigint(20) unsigned NOT NULL DEFAULT 0,
			data longtext NULL,
			visible tinyint(1) NOT NULL DEFAULT 1,
			control_date date NULL,
			created datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY patient_id (patient_id),
			KEY doctor_id (doctor_id),
			KEY control_date (control_date)
		) {$c};" );

		dbDelta( 'CREATE TABLE ' . self::t( 'messages' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			patient_id bigint(20) unsigned NOT NULL DEFAULT 0,
			doctor_id varchar(20) NOT NULL DEFAULT '',
			sender varchar(1) NOT NULL DEFAULT 'p',
			author bigint(20) unsigned NOT NULL DEFAULT 0,
			body text NOT NULL,
			created datetime NOT NULL,
			read_at datetime NULL,
			PRIMARY KEY  (id),
			KEY thread (patient_id, doctor_id),
			KEY doctor_id (doctor_id)
		) {$c};" );

		dbDelta( 'CREATE TABLE ' . self::t( 'feedback' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			patient_id bigint(20) unsigned NOT NULL DEFAULT 0,
			doctor_id varchar(20) NOT NULL DEFAULT '',
			visit_id bigint(20) unsigned NOT NULL DEFAULT 0,
			kind varchar(10) NOT NULL DEFAULT 'review',
			rating tinyint(2) NOT NULL DEFAULT 0,
			data longtext NULL,
			alert tinyint(1) NOT NULL DEFAULT 0,
			status varchar(10) NOT NULL DEFAULT 'new',
			created datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY patient_id (patient_id),
			KEY doctor_id (doctor_id),
			KEY status (status)
		) {$c};" );

		dbDelta( 'CREATE TABLE ' . self::t( 'sms' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			patient_id bigint(20) unsigned NOT NULL DEFAULT 0,
			phone varchar(20) NOT NULL DEFAULT '',
			kind varchar(20) NOT NULL DEFAULT '',
			body text NOT NULL,
			status varchar(10) NOT NULL DEFAULT 'queued',
			resp varchar(255) NOT NULL DEFAULT '',
			created datetime NOT NULL,
			sent datetime NULL,
			PRIMARY KEY  (id),
			KEY status (status),
			KEY kind (kind),
			KEY created (created)
		) {$c};" );

		update_option( 'occ_db_version', self::VERSION, false );
	}

	public static function now() {
		return current_time( 'mysql' );
	}

	/* ------------------------------------------------------------------ *
	 * Пациенты
	 * ------------------------------------------------------------------ */

	/** Телефон Казахстана → 7XXXXXXXXXX (или пусто). */
	public static function phone( $raw ) {
		$d = preg_replace( '/\D+/', '', (string) $raw );
		if ( 11 === strlen( $d ) && '8' === $d[0] ) {
			$d = '7' . substr( $d, 1 );
		}
		if ( 10 === strlen( $d ) ) {
			$d = '7' . $d;
		}
		return ( 11 === strlen( $d ) && '7' === $d[0] ) ? $d : '';
	}

	public static function phone_fmt( $p ) {
		return strlen( $p ) === 11 ? sprintf( '+7 %s %s %s %s', substr( $p, 1, 3 ), substr( $p, 4, 3 ), substr( $p, 7, 2 ), substr( $p, 9, 2 ) ) : $p;
	}

	public static function patient( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::t( 'patients' ) . ' WHERE id = %d', $id ), ARRAY_A ); // phpcs:ignore
	}

	public static function patient_by_phone( $phone ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::t( 'patients' ) . ' WHERE phone = %s', $phone ), ARRAY_A ); // phpcs:ignore
	}

	public static function patient_by_user( $uid ) {
		global $wpdb;
		if ( ! $uid ) {
			return null;
		}
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::t( 'patients' ) . ' WHERE user_id = %d', $uid ), ARRAY_A ); // phpcs:ignore
	}

	public static function create_patient( $data ) {
		global $wpdb;
		$row = wp_parse_args( $data, array(
			'user_id'  => 0,
			'phone'    => '',
			'name'     => '',
			'city'     => 'almaty',
			'lang'     => 'ru',
			'sms_ok'   => 1,
		) );
		$row['qr_secret'] = wp_generate_password( 32, false, false );
		$row['ref_code']  = strtoupper( wp_generate_password( 6, false, false ) );
		$row['created']   = self::now();
		$wpdb->insert( self::t( 'patients' ), $row );
		return (int) $wpdb->insert_id;
	}

	public static function update_patient( $id, $data ) {
		global $wpdb;
		return $wpdb->update( self::t( 'patients' ), $data, array( 'id' => (int) $id ) );
	}

	/** Данные пациента для приложения (без секретов). */
	public static function patient_public( $p ) {
		if ( ! $p ) {
			return null;
		}
		return array(
			'id'       => (int) $p['id'],
			'name'     => $p['name'],
			'phone'    => self::phone_fmt( $p['phone'] ),
			'birth'    => $p['birth'],
			'age'      => $p['birth'] ? (int) date_diff( date_create( $p['birth'] ), date_create( 'today' ) )->y : null,
			'gender'   => $p['gender'],
			'city'     => $p['city'],
			'lang'     => $p['lang'],
			'sms_ok'   => (bool) $p['sms_ok'],
			'ref_code' => $p['ref_code'],
			'last_visit' => $p['last_visit'],
			'created'  => $p['created'],
		);
	}

	/* ------------------------------------------------------------------ *
	 * Медкарта (анкета, которую заполняет пациент)
	 * ------------------------------------------------------------------ */

	public static function medcard( $pid ) {
		global $wpdb;
		$raw = $wpdb->get_var( $wpdb->prepare( 'SELECT data FROM ' . self::t( 'medcard' ) . ' WHERE patient_id = %d', $pid ) ); // phpcs:ignore
		$d   = $raw ? json_decode( $raw, true ) : array();
		return is_array( $d ) ? $d : array();
	}

	public static function save_medcard( $pid, $data ) {
		global $wpdb;
		$wpdb->replace( self::t( 'medcard' ), array(
			'patient_id' => (int) $pid,
			'data'       => wp_json_encode( $data, JSON_UNESCAPED_UNICODE ),
			'updated'    => self::now(),
		) );
	}

	/* ------------------------------------------------------------------ *
	 * Записи (визиты)
	 * ------------------------------------------------------------------ */

	public static function visits( $pid, $limit = 50 ) {
		global $wpdb;
		return array_map( array( __CLASS__, 'visit_public' ), (array) $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::t( 'visits' ) . ' WHERE patient_id = %d ORDER BY starts IS NULL, starts DESC LIMIT %d', $pid, $limit ), ARRAY_A ) ); // phpcs:ignore
	}

	public static function visit( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::t( 'visits' ) . ' WHERE id = %d', $id ), ARRAY_A ); // phpcs:ignore
	}

	public static function visit_public( $v ) {
		$doc = OCC_Settings::doctor( $v['doctor_id'] );
		$v['id']          = (int) $v['id'];
		$v['patient_id']  = (int) $v['patient_id'];
		$v['surgery']     = (bool) $v['surgery'];
		$v['doctor_name'] = $doc ? $doc['name'] : '';
		$v['doctor_photo'] = $doc ? $doc['photo'] : '';
		$v['upcoming']    = $v['starts'] && strtotime( $v['starts'] ) > current_time( 'timestamp' ) - 3 * HOUR_IN_SECONDS && ! in_array( $v['status'], array( 'canceled', 'done', 'noshow' ), true );
		unset( $v['flags'] );
		return $v;
	}

	/** Создать или обновить запись (по сделке amoCRM, если есть). */
	public static function upsert_visit( $data ) {
		global $wpdb;
		$data['updated'] = self::now();
		$id              = 0;
		if ( ! empty( $data['amo_lead'] ) ) {
			$id = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . self::t( 'visits' ) . ' WHERE amo_lead = %d', $data['amo_lead'] ) ); // phpcs:ignore
		}
		if ( $id ) {
			$old = self::visit( $id );
			// Отметки регистратуры («пришёл», «приём окончен») не затираем данными из CRM.
			if ( in_array( $old['status'], array( 'arrived', 'done' ), true ) && isset( $data['status'] ) && in_array( $data['status'], array( 'planned', 'confirmed' ), true ) ) {
				unset( $data['status'] );
			}
			$wpdb->update( self::t( 'visits' ), $data, array( 'id' => $id ) );
			return $id;
		}
		$data['created'] = self::now();
		$wpdb->insert( self::t( 'visits' ), $data );
		return (int) $wpdb->insert_id;
	}

	public static function set_visit( $id, $data ) {
		global $wpdb;
		$data['updated'] = self::now();
		return $wpdb->update( self::t( 'visits' ), $data, array( 'id' => (int) $id ) );
	}

	public static function flag( $visit, $flag ) {
		return false !== strpos( ',' . $visit['flags'] . ',', ',' . $flag . ',' );
	}

	public static function add_flag( $visit, $flag ) {
		global $wpdb;
		$flags = trim( $visit['flags'] . ',' . $flag, ',' );
		$wpdb->update( self::t( 'visits' ), array( 'flags' => $flags ), array( 'id' => (int) $visit['id'] ) );
	}

	/* ------------------------------------------------------------------ *
	 * Осмотры / назначения врача
	 * ------------------------------------------------------------------ */

	public static function records( $pid, $only_visible = false ) {
		global $wpdb;
		$sql  = 'SELECT * FROM ' . self::t( 'records' ) . ' WHERE patient_id = %d' . ( $only_visible ? ' AND visible = 1' : '' ) . ' ORDER BY created DESC LIMIT 100';
		$rows = (array) $wpdb->get_results( $wpdb->prepare( $sql, $pid ), ARRAY_A ); // phpcs:ignore
		return array_map( array( __CLASS__, 'record_public' ), $rows );
	}

	public static function record_public( $r ) {
		$doc = OCC_Settings::doctor( $r['doctor_id'] );
		$d   = json_decode( (string) $r['data'], true );
		return array(
			'id'           => (int) $r['id'],
			'visit_id'     => (int) $r['visit_id'],
			'doctor_id'    => $r['doctor_id'],
			'doctor_name'  => $doc ? $doc['name'] : '',
			'visible'      => (bool) $r['visible'],
			'control_date' => $r['control_date'],
			'created'      => $r['created'],
			'data'         => is_array( $d ) ? $d : array(),
		);
	}

	/* ------------------------------------------------------------------ *
	 * Сообщения пациент ↔ врач
	 * ------------------------------------------------------------------ */

	public static function messages( $pid, $doctor_id, $after = 0 ) {
		global $wpdb;
		$rows = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT id, sender, author, body, created, read_at FROM ' . self::t( 'messages' ) . ' WHERE patient_id = %d AND doctor_id = %s AND id > %d ORDER BY id ASC LIMIT 300', $pid, $doctor_id, $after ), ARRAY_A ); // phpcs:ignore
		foreach ( $rows as &$r ) {
			$r['id'] = (int) $r['id'];
			if ( 's' === $r['sender'] && $r['author'] ) {
				$u           = get_userdata( (int) $r['author'] );
				$r['author'] = $u ? $u->display_name : '';
			} else {
				$r['author'] = '';
			}
		}
		return $rows;
	}

	public static function add_message( $pid, $doctor_id, $sender, $body ) {
		global $wpdb;
		$wpdb->insert( self::t( 'messages' ), array(
			'patient_id' => (int) $pid,
			'doctor_id'  => $doctor_id,
			'sender'     => $sender,
			'author'     => get_current_user_id(),
			'body'       => $body,
			'created'    => self::now(),
		) );
		return (int) $wpdb->insert_id;
	}

	/** Отметить прочитанными сообщения другой стороны. */
	public static function mark_read( $pid, $doctor_id, $reader ) {
		global $wpdb;
		$cond = 'p' === $reader ? "sender <> 'p'" : "sender = 'p'";
		$wpdb->query( $wpdb->prepare( 'UPDATE ' . self::t( 'messages' ) . " SET read_at = %s WHERE patient_id = %d AND doctor_id = %s AND read_at IS NULL AND {$cond}", self::now(), $pid, $doctor_id ) ); // phpcs:ignore
	}

	/** Непрочитанные пациентом (ответы врачей). */
	public static function unread_for_patient( $pid ) {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . self::t( 'messages' ) . " WHERE patient_id = %d AND sender <> 'p' AND read_at IS NULL", $pid ) ); // phpcs:ignore
	}

	/* ------------------------------------------------------------------ *
	 * Отзывы и самочувствие
	 * ------------------------------------------------------------------ */

	public static function feedback_public( $f ) {
		$doc = OCC_Settings::doctor( $f['doctor_id'] );
		$d   = json_decode( (string) $f['data'], true );
		return array(
			'id'          => (int) $f['id'],
			'patient_id'  => (int) $f['patient_id'],
			'visit_id'    => (int) $f['visit_id'],
			'doctor_id'   => $f['doctor_id'],
			'doctor_name' => $doc ? $doc['name'] : '',
			'kind'        => $f['kind'],
			'rating'      => (int) $f['rating'],
			'alert'       => (bool) $f['alert'],
			'status'      => $f['status'],
			'created'     => $f['created'],
			'data'        => is_array( $d ) ? $d : array(),
		);
	}

	public static function feedback_of_patient( $pid ) {
		global $wpdb;
		return array_map( array( __CLASS__, 'feedback_public' ), (array) $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::t( 'feedback' ) . ' WHERE patient_id = %d ORDER BY id DESC LIMIT 100', $pid ), ARRAY_A ) ); // phpcs:ignore
	}

	/* ------------------------------------------------------------------ *
	 * Дневник капель: { "2026-12-03": { "r5-0": 2 } } — сколько раз закапано за день
	 * ------------------------------------------------------------------ */

	public static function drops_log( $p ) {
		$log = isset( $p['drops'] ) && $p['drops'] ? json_decode( $p['drops'], true ) : array();
		return is_array( $log ) ? $log : array();
	}

	public static function drops_mark( $p, $day, $key, $n ) {
		$log = self::drops_log( $p );
		if ( ! isset( $log[ $day ] ) || ! is_array( $log[ $day ] ) ) {
			$log[ $day ] = array();
		}
		if ( $n > 0 ) {
			$log[ $day ][ $key ] = $n;
		} else {
			unset( $log[ $day ][ $key ] );
		}
		$border = gmdate( 'Y-m-d', strtotime( current_time( 'Y-m-d' ) . ' -45 days' ) );
		foreach ( array_keys( $log ) as $d ) {
			if ( $d < $border || ! $log[ $d ] ) {
				unset( $log[ $d ] );
			}
		}
		ksort( $log );
		self::update_patient( $p['id'], array( 'drops' => wp_json_encode( (object) $log ) ) );
		return $log;
	}
}
