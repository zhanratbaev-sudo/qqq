<?php
/**
 * REST приложения врача и регистратуры: /wp-json/occ/v1/staff/…
 *
 * Врач (oc_doctor, привязан к карточке врача) видит только своих пациентов: у кого есть запись к нему,
 * его осмотр или переписка с ним, либо кого он открыл по QR‑коду пациента.
 * Регистратура (менеджер, старший менеджер, администратор) видит всех пациентов, ведёт чат «Регистратура»,
 * отмечает приход по QR, создаёт записи и пациентов. Рассылки — старший менеджер и администратор.
 */
defined( 'ABSPATH' ) || exit;

class OCC_Staff_Rest {

	const NS = 'occ/v1';

	public static function routes() {
		$st  = array( __CLASS__, 'is_staff' );
		$rec = array( __CLASS__, 'is_reception' );
		$sen = array( __CLASS__, 'is_senior' );
		$r   = function ( $path, $method, $cb, $perm ) {
			register_rest_route( self::NS, '/staff/' . $path, array( 'methods' => $method, 'callback' => array( __CLASS__, $cb ), 'permission_callback' => $perm ) );
		};
		$r( 'boot', 'GET', 'boot', $st );
		$r( 'day', 'GET', 'day', $st );
		$r( 'patients', 'GET', 'patients', $st );
		$r( 'patients', 'POST', 'create_patient', $rec );
		$r( 'patient/(?P<id>\d+)', 'GET', 'patient', $st );
		$r( 'patient/(?P<id>\d+)/note', 'POST', 'note', $st );
		$r( 'patient/(?P<id>\d+)/record', 'POST', 'save_record', $st );
		$r( 'record/(?P<rid>\d+)/delete', 'POST', 'delete_record', $st );
		$r( 'patient/(?P<id>\d+)/visit', 'POST', 'save_visit', $st );
		$r( 'scan', 'POST', 'scan', $st );
		$r( 'inbox', 'GET', 'inbox', $st );
		$r( 'messages/(?P<id>\d+)/(?P<doctor>[a-zA-Z0-9_-]+)', 'GET', 'thread', $st );
		$r( 'messages/(?P<id>\d+)/(?P<doctor>[a-zA-Z0-9_-]+)', 'POST', 'reply', $st );
		$r( 'feedback', 'GET', 'feedback', $st );
		$r( 'feedback/(?P<fid>\d+)/seen', 'POST', 'feedback_seen', $st );
		$r( 'stats', 'GET', 'stats', $rec );
		$r( 'campaign', 'POST', 'campaign', $sen );
		$r( 'my-card', 'POST', 'my_card', $st );
	}

	/* ------------------------------------------------------------------ *
	 * Права
	 * ------------------------------------------------------------------ */

	public static function is_staff() {
		return class_exists( 'OC_Team' ) && OC_Team::can( 'oc_app' ) && ! OCC_Auth::is_patient_user();
	}

	public static function is_reception() {
		return self::is_staff() && ( OC_Team::can( 'oc_chats' ) || current_user_can( 'manage_options' ) );
	}

	public static function is_senior() {
		$u = wp_get_current_user();
		return current_user_can( 'manage_options' ) || ( $u && in_array( 'oc_senior', (array) $u->roles, true ) ) || current_user_can( 'edit_pages' );
	}

	public static function my_doctor() {
		return sanitize_key( (string) get_user_meta( get_current_user_id(), 'oc_doctor_id', true ) );
	}

	/** Может ли сотрудник открыть карту этого пациента. */
	public static function can_see( $pid ) {
		if ( self::is_reception() ) {
			return true;
		}
		$doc = self::my_doctor();
		if ( ! $doc ) {
			return false;
		}
		global $wpdb;
		foreach ( array( 'visits', 'records', 'messages' ) as $t ) {
			if ( $wpdb->get_var( $wpdb->prepare( 'SELECT 1 FROM ' . OCC_DB::t( $t ) . ' WHERE patient_id = %d AND doctor_id = %s LIMIT 1', $pid, $doc ) ) ) { // phpcs:ignore
				return true;
			}
		}
		return (bool) get_transient( 'occ_grant_' . get_current_user_id() . '_' . $pid ); // открыт по QR
	}

	private static function deny() {
		return new WP_Error( 'occ_403', 'Это не ваш пациент. Попросите пациента показать QR‑код из кабинета.', array( 'status' => 403 ) );
	}

	/* ------------------------------------------------------------------ *
	 * Старт приложения
	 * ------------------------------------------------------------------ */

	public static function boot() {
		global $wpdb;
		$u    = wp_get_current_user();
		$doc  = self::my_doctor();
		$card = null;
		if ( $doc ) {
			foreach ( OC_Data::get( 'doctors' ) as $d ) {
				if ( $d['id'] === $doc ) {
					$card = $d;
				}
			}
		}
		$alerts = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . OCC_DB::t( 'feedback' ) . " WHERE alert = 1 AND status = 'new'" . ( self::is_reception() ? '' : $wpdb->prepare( ' AND doctor_id = %s', $doc ) ) ); // phpcs:ignore
		return array(
			'me'        => array(
				'id'        => $u->ID,
				'name'      => $u->display_name,
				'avatar'    => get_avatar_url( $u->ID, array( 'size' => 96 ) ),
				'doctor'    => $doc,
				'card'      => $card,
				'reception' => self::is_reception(),
				'senior'    => self::is_senior(),
				'admin'     => current_user_can( 'manage_options' ),
			),
			'doctors'   => array_values( OCC_Settings::doctors() ),
			'unread'    => self::unread_total(),
			'alerts'    => $alerts,
			'schema'    => OCC_Rest::medcard_schema(),
			'services'  => array_values( array_filter( array_map( function ( $s ) { return ( ! isset( $s['visible'] ) || $s['visible'] ) ? OC_Data::t( $s['title'], 'ru' ) : ''; }, OC_Data::get( 'services' ) ) ) ),
			'amo'       => OCC_Amo::ready(),
			'adminUrl'  => class_exists( 'OC_Admin_App' ) ? OC_Admin_App::url() . ( OCC_Auth::doctor_only( $u ) ? '?classic=1' : '' ) : '',
			'cabinet'   => OCC_Pages::url( 'kabinet' ),
		);
	}

	private static function inbox_where() {
		global $wpdb;
		$doc = self::my_doctor();
		$w   = array();
		if ( $doc ) {
			$w[] = $wpdb->prepare( 'doctor_id = %s', $doc );
		}
		if ( self::is_reception() ) {
			$w[] = "doctor_id = 'clinic'";
		}
		return $w ? '(' . implode( ' OR ', $w ) . ')' : '1=0';
	}

	private static function unread_total() {
		global $wpdb;
		return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . OCC_DB::t( 'messages' ) . " WHERE sender = 'p' AND read_at IS NULL AND " . self::inbox_where() ); // phpcs:ignore
	}

	/* ------------------------------------------------------------------ *
	 * День: записи на дату (врач — свои, регистратура — все или по врачу)
	 * ------------------------------------------------------------------ */

	public static function day( WP_REST_Request $r ) {
		global $wpdb;
		$date = preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $r['date'] ) ? $r['date'] : current_time( 'Y-m-d' );
		$doc  = self::is_reception() ? sanitize_key( (string) $r['doctor'] ) : self::my_doctor();
		$sql  = 'SELECT v.*, p.name AS p_name, p.phone AS p_phone, p.birth AS p_birth FROM ' . OCC_DB::t( 'visits' ) . ' v JOIN ' . OCC_DB::t( 'patients' ) . ' p ON p.id = v.patient_id WHERE v.starts >= %s AND v.starts < %s';
		$args = array( $date . ' 00:00:00', gmdate( 'Y-m-d', strtotime( $date . ' +1 day' ) ) . ' 00:00:00' );
		if ( $doc ) {
			$sql   .= ' AND v.doctor_id = %s';
			$args[] = $doc;
		} elseif ( ! self::is_reception() ) {
			return array( 'date' => $date, 'items' => array(), 'pending' => array() );
		}
		$rows  = (array) $wpdb->get_results( $wpdb->prepare( $sql . ' ORDER BY v.starts ASC', $args ), ARRAY_A ); // phpcs:ignore
		$items = array();
		foreach ( $rows as $v ) {
			$x            = OCC_DB::visit_public( $v );
			$x['patient'] = array( 'name' => $v['p_name'], 'phone' => OCC_DB::phone_fmt( $v['p_phone'] ), 'age' => $v['p_birth'] ? date_diff( date_create( $v['p_birth'] ), date_create( 'today' ) )->y : null );
			$items[]      = $x;
		}
		// Заявки из кабинета без даты — регистратуре на обработку
		$pending = array();
		if ( self::is_reception() ) {
			$rows = (array) $wpdb->get_results( 'SELECT v.*, p.name AS p_name, p.phone AS p_phone FROM ' . OCC_DB::t( 'visits' ) . ' v JOIN ' . OCC_DB::t( 'patients' ) . " p ON p.id = v.patient_id WHERE v.starts IS NULL AND v.status = 'planned' ORDER BY v.id DESC LIMIT 30", ARRAY_A ); // phpcs:ignore
			foreach ( $rows as $v ) {
				$x            = OCC_DB::visit_public( $v );
				$x['patient'] = array( 'name' => $v['p_name'], 'phone' => OCC_DB::phone_fmt( $v['p_phone'] ) );
				$pending[]    = $x;
			}
		}
		return array( 'date' => $date, 'items' => $items, 'pending' => $pending );
	}

	/* ------------------------------------------------------------------ *
	 * Пациенты
	 * ------------------------------------------------------------------ */

	public static function patients( WP_REST_Request $r ) {
		global $wpdb;
		$q     = trim( sanitize_text_field( (string) $r['q'] ) );
		$where = array( '1=1' );
		if ( '' !== $q ) {
			$digits = preg_replace( '/\D+/', '', $q );
			$like   = '%' . $wpdb->esc_like( $q ) . '%';
			$where[] = strlen( $digits ) >= 4
				? $wpdb->prepare( '(p.phone LIKE %s OR p.name LIKE %s)', '%' . $wpdb->esc_like( $digits ) . '%', $like )
				: $wpdb->prepare( 'p.name LIKE %s', $like );
		}
		if ( ! self::is_reception() ) {
			$doc = self::my_doctor();
			if ( ! $doc ) {
				return array( 'items' => array() );
			}
			$sub = array();
			foreach ( array( 'visits', 'records', 'messages' ) as $t ) {
				$sub[] = $wpdb->prepare( 'SELECT patient_id FROM ' . OCC_DB::t( $t ) . ' WHERE doctor_id = %s', $doc ); // phpcs:ignore
			}
			$where[] = 'p.id IN (' . implode( ' UNION ', $sub ) . ')';
		}
		$rows = (array) $wpdb->get_results( 'SELECT p.* FROM ' . OCC_DB::t( 'patients' ) . ' p WHERE ' . implode( ' AND ', $where ) . ' ORDER BY COALESCE(p.last_seen, p.created) DESC LIMIT 60', ARRAY_A ); // phpcs:ignore
		$out  = array();
		foreach ( $rows as $p ) {
			$x               = OCC_DB::patient_public( $p );
			$x['registered'] = (bool) $p['user_id'];
			$out[]           = $x;
		}
		return array( 'items' => $out );
	}

	/** Регистратура заводит пациента по телефону (он потом войдёт в кабинет по SMS и увидит всё). */
	public static function create_patient( WP_REST_Request $r ) {
		$phone = OCC_DB::phone( $r['phone'] );
		$name  = trim( sanitize_text_field( (string) $r['name'] ) );
		if ( ! $phone || mb_strlen( $name ) < 2 ) {
			return new WP_Error( 'occ_bad', 'Укажите ФИО и телефон', array( 'status' => 400 ) );
		}
		$p = OCC_DB::patient_by_phone( $phone );
		if ( $p ) {
			return array( 'id' => (int) $p['id'], 'exists' => true );
		}
		$id = OCC_DB::create_patient( array(
			'phone' => $phone,
			'name'  => $name,
			'birth' => preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $r['birth'] ) ? $r['birth'] : null,
			'city'  => in_array( $r['city'], OC_Data::CITIES, true ) ? $r['city'] : OC_Data::settings()['default_city'],
		) );
		if ( OCC_Amo::ready() ) {
			OCC_Amo::sync_patient( OCC_DB::patient( $id ), true );
		}
		return array( 'id' => $id, 'exists' => false );
	}

	public static function patient( WP_REST_Request $r ) {
		$pid = (int) $r['id'];
		$p   = OCC_DB::patient( $pid );
		if ( ! $p ) {
			return new WP_Error( 'occ_404', 'Пациент не найден', array( 'status' => 404 ) );
		}
		if ( ! self::can_see( $pid ) ) {
			return self::deny();
		}
		OCC_Amo::sync_patient( $p );
		$pub               = OCC_DB::patient_public( $p );
		$pub['phone_raw']  = $p['phone'];
		$pub['registered'] = (bool) $p['user_id'];
		$pub['staff_note'] = (string) $p['staff_note'];
		$pub['last_seen']  = $p['last_seen'];
		$threads = array();
		$doc     = self::my_doctor();
		if ( $doc ) {
			$threads[] = array( 'id' => $doc, 'name' => 'Моя переписка' );
		}
		if ( self::is_reception() ) {
			$threads[] = array( 'id' => 'clinic', 'name' => 'Регистратура' );
		}
		return array(
			'patient'  => $pub,
			'medcard'  => OCC_DB::medcard( $pid ),
			'visits'   => OCC_DB::visits( $pid ),
			'records'  => OCC_DB::records( $pid ),
			'feedback' => OCC_DB::feedback_of_patient( $pid ),
			'drops'    => OCC_DB::drops_log( $p ),
			'today'    => current_time( 'Y-m-d' ),
			'threads'  => $threads,
		);
	}

	public static function note( WP_REST_Request $r ) {
		$pid = (int) $r['id'];
		if ( ! self::can_see( $pid ) ) {
			return self::deny();
		}
		OCC_DB::update_patient( $pid, array( 'staff_note' => mb_substr( sanitize_textarea_field( (string) $r['note'] ), 0, 3000 ) ) );
		return array( 'ok' => true );
	}

	/* ------------------------------------------------------------------ *
	 * Осмотр / заключение / назначения
	 * ------------------------------------------------------------------ */

	public static function save_record( WP_REST_Request $r ) {
		global $wpdb;
		$pid = (int) $r['id'];
		if ( ! self::can_see( $pid ) ) {
			return self::deny();
		}
		$in   = (array) $r->get_param( 'data' );
		$data = array();
		foreach ( array( 'va_od', 'va_os', 'vacc_od', 'vacc_os', 'iop_od', 'iop_os', 'ref_od', 'ref_os' ) as $k ) {
			if ( isset( $in[ $k ] ) && '' !== trim( (string) $in[ $k ] ) ) {
				$data[ $k ] = mb_substr( sanitize_text_field( (string) $in[ $k ] ), 0, 40 );
			}
		}
		foreach ( array( 'complaints', 'diagnosis', 'conclusion', 'recommend' ) as $k ) {
			if ( isset( $in[ $k ] ) && '' !== trim( (string) $in[ $k ] ) ) {
				$data[ $k ] = mb_substr( sanitize_textarea_field( (string) $in[ $k ] ), 0, 4000 );
			}
		}
		$drops = array();
		foreach ( array_slice( (array) ( isset( $in['drops'] ) ? $in['drops'] : array() ), 0, 12 ) as $d ) {
			if ( ! is_array( $d ) || empty( $d['name'] ) ) {
				continue;
			}
			$drops[] = array(
				'name'  => mb_substr( sanitize_text_field( (string) $d['name'] ), 0, 120 ),
				'eye'   => in_array( isset( $d['eye'] ) ? $d['eye'] : '', array( 'OD', 'OS', 'OU' ), true ) ? $d['eye'] : 'OU',
				'times' => max( 0, min( 12, (int) ( isset( $d['times'] ) ? $d['times'] : 0 ) ) ),
				'days'  => max( 0, min( 365, (int) ( isset( $d['days'] ) ? $d['days'] : 0 ) ) ),
				'note'  => mb_substr( sanitize_text_field( (string) ( isset( $d['note'] ) ? $d['note'] : '' ) ), 0, 200 ),
			);
		}
		if ( $drops ) {
			$data['drops'] = $drops;
		}
		$control = preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $r['control_date'] ) ? $r['control_date'] : null;
		$doc     = self::my_doctor();
		$vid     = (int) $r['visit_id'];
		$v       = $vid ? OCC_DB::visit( $vid ) : null;
		if ( $v && (int) $v['patient_id'] !== $pid ) {
			$v = null;
		}
		if ( ! $doc && $v ) {
			$doc = $v['doctor_id'];
		}
		$row = array(
			'patient_id'   => $pid,
			'doctor_id'    => $doc ? $doc : sanitize_key( (string) $r['doctor'] ),
			'visit_id'     => $v ? (int) $v['id'] : 0,
			'author'       => get_current_user_id(),
			'data'         => wp_json_encode( $data, JSON_UNESCAPED_UNICODE ),
			'visible'      => $r['visible'] ? 1 : 0,
			'control_date' => $control,
		);
		$rid = (int) $r['rid'];
		if ( $rid ) {
			$old = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . OCC_DB::t( 'records' ) . ' WHERE id = %d AND patient_id = %d', $rid, $pid ), ARRAY_A ); // phpcs:ignore
			if ( ! $old || ( ! self::is_reception() && $old['doctor_id'] !== self::my_doctor() ) ) {
				return self::deny();
			}
			unset( $row['author'] );
			$wpdb->update( OCC_DB::t( 'records' ), $row, array( 'id' => $rid ) );
		} else {
			$row['created'] = OCC_DB::now();
			$wpdb->insert( OCC_DB::t( 'records' ), $row );
		}
		// Осмотр завершает приём; «операция» включает опрос самочувствия
		if ( $v ) {
			$upd = array( 'status' => 'done' );
			if ( null !== $r['surgery'] ) {
				$upd['surgery'] = $r['surgery'] ? 1 : 0;
			}
			OCC_DB::set_visit( $v['id'], $upd );
			OCC_DB::update_patient( $pid, array( 'last_visit' => substr( $v['starts'] ? $v['starts'] : OCC_DB::now(), 0, 10 ) ) );
		} else {
			OCC_DB::update_patient( $pid, array( 'last_visit' => current_time( 'Y-m-d' ) ) );
		}
		return array( 'records' => OCC_DB::records( $pid ), 'visits' => OCC_DB::visits( $pid ) );
	}

	public static function delete_record( WP_REST_Request $r ) {
		global $wpdb;
		$old = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . OCC_DB::t( 'records' ) . ' WHERE id = %d', (int) $r['rid'] ), ARRAY_A ); // phpcs:ignore
		if ( ! $old || ( ! current_user_can( 'manage_options' ) && ( $old['doctor_id'] !== self::my_doctor() || (int) $old['author'] !== get_current_user_id() ) ) ) {
			return self::deny();
		}
		$wpdb->delete( OCC_DB::t( 'records' ), array( 'id' => (int) $old['id'] ) );
		return array( 'records' => OCC_DB::records( (int) $old['patient_id'] ) );
	}

	/* ------------------------------------------------------------------ *
	 * Записи: создать / изменить статус / отметить приход
	 * ------------------------------------------------------------------ */

	public static function save_visit( WP_REST_Request $r ) {
		$pid = (int) $r['id'];
		if ( ! self::can_see( $pid ) ) {
			return self::deny();
		}
		$vid  = (int) $r['visit_id'];
		$data = array();
		if ( null !== $r['starts'] ) {
			$ts             = strtotime( (string) $r['starts'] );
			$data['starts'] = $ts ? gmdate( 'Y-m-d H:i:s', $ts ) : null;
		}
		if ( in_array( $r['status'], OCC_DB::STATUSES, true ) ) {
			$data['status'] = $r['status'];
			if ( 'arrived' === $r['status'] ) {
				$data['arrived'] = OCC_DB::now();
			}
		}
		if ( null !== $r['doctor'] ) {
			$data['doctor_id'] = self::is_reception() ? sanitize_key( (string) $r['doctor'] ) : self::my_doctor();
		}
		if ( null !== $r['service'] ) {
			$data['service'] = mb_substr( sanitize_text_field( (string) $r['service'] ), 0, 190 );
		}
		if ( in_array( $r['city'], OC_Data::CITIES, true ) ) {
			$data['city'] = $r['city'];
		}
		if ( null !== $r['surgery'] ) {
			$data['surgery'] = $r['surgery'] ? 1 : 0;
		}
		if ( $vid ) {
			$v = OCC_DB::visit( $vid );
			if ( ! $v || (int) $v['patient_id'] !== $pid ) {
				return self::deny();
			}
			OCC_DB::set_visit( $vid, $data );
			if ( isset( $data['status'] ) && 'done' === $data['status'] ) {
				OCC_DB::update_patient( $pid, array( 'last_visit' => substr( $v['starts'] ? $v['starts'] : OCC_DB::now(), 0, 10 ) ) );
			}
		} else {
			if ( ! self::is_reception() ) {
				$data['doctor_id'] = self::my_doctor();
			}
			$data['patient_id'] = $pid;
			$data['source']     = 'local';
			$data['status']     = isset( $data['status'] ) ? $data['status'] : 'confirmed';
			if ( empty( $data['city'] ) ) {
				$data['city'] = OCC_DB::patient( $pid )['city'];
			}
			OCC_DB::upsert_visit( $data );
		}
		return array( 'visits' => OCC_DB::visits( $pid ) );
	}

	/** Сканирование QR пациента: открыть карту, отметить приход на сегодняшнюю запись. */
	public static function scan( WP_REST_Request $r ) {
		global $wpdb;
		$p = OCC_Rest::qr_check( (string) $r['code'] );
		if ( ! $p ) {
			return new WP_Error( 'occ_qr', 'QR недействителен или устарел. Попросите пациента обновить код в кабинете.', array( 'status' => 400 ) );
		}
		set_transient( 'occ_grant_' . get_current_user_id() . '_' . $p['id'], 1, 12 * HOUR_IN_SECONDS );
		$today = current_time( 'Y-m-d' );
		$v     = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . OCC_DB::t( 'visits' ) . " WHERE patient_id = %d AND starts >= %s AND starts < %s AND status IN ('planned','confirmed') ORDER BY starts ASC LIMIT 1", $p['id'], $today . ' 00:00:00', $today . ' 23:59:59' ), ARRAY_A ); // phpcs:ignore
		$arrived = false;
		if ( $v ) {
			OCC_DB::set_visit( $v['id'], array( 'status' => 'arrived', 'arrived' => OCC_DB::now() ) );
			$arrived = true;
			if ( $v['doctor_id'] ) {
				// Врач видит в своём чате, что пациент пришёл
				OCC_DB::add_message( $p['id'], $v['doctor_id'], 's', '✅ Отметка на ресепшене: пациент в клинике (' . wp_date( 'H:i' ) . ')' );
				global $wpdb;
				$wpdb->query( $wpdb->prepare( 'UPDATE ' . OCC_DB::t( 'messages' ) . ' SET read_at = %s WHERE id = %d', OCC_DB::now(), $wpdb->insert_id ) ); // phpcs:ignore — для пациента не «новое»
			}
		}
		return array( 'id' => (int) $p['id'], 'name' => $p['name'], 'arrived' => $arrived, 'visit' => $v ? (int) $v['id'] : 0 );
	}

	/* ------------------------------------------------------------------ *
	 * Сообщения
	 * ------------------------------------------------------------------ */

	public static function inbox() {
		global $wpdb;
		$rows = (array) $wpdb->get_results( 'SELECT m.patient_id, m.doctor_id, MAX(m.id) AS last_id, SUM(m.sender = \'p\' AND m.read_at IS NULL) AS unread FROM ' . OCC_DB::t( 'messages' ) . ' m WHERE ' . self::inbox_where() . ' GROUP BY m.patient_id, m.doctor_id ORDER BY last_id DESC LIMIT 100', ARRAY_A ); // phpcs:ignore
		$out  = array();
		foreach ( $rows as $t ) {
			$p    = OCC_DB::patient( (int) $t['patient_id'] );
			$last = $wpdb->get_row( $wpdb->prepare( 'SELECT body, sender, created FROM ' . OCC_DB::t( 'messages' ) . ' WHERE id = %d', $t['last_id'] ), ARRAY_A ); // phpcs:ignore
			if ( ! $p ) {
				continue;
			}
			$out[] = array(
				'patient_id' => (int) $p['id'],
				'name'       => $p['name'],
				'doctor_id'  => $t['doctor_id'],
				'channel'    => 'clinic' === $t['doctor_id'] ? 'Регистратура' : 'Врач',
				'unread'     => (int) $t['unread'],
				'last'       => $last,
			);
		}
		return array( 'items' => $out );
	}

	private static function thread_ok( $pid, $doctor ) {
		if ( 'clinic' === $doctor ) {
			return self::is_reception();
		}
		return $doctor === self::my_doctor() || current_user_can( 'manage_options' );
	}

	public static function thread( WP_REST_Request $r ) {
		$pid = (int) $r['id'];
		$doc = sanitize_key( (string) $r['doctor'] );
		if ( ! self::thread_ok( $pid, $doc ) ) {
			return self::deny();
		}
		OCC_DB::mark_read( $pid, $doc, 's' );
		return array( 'messages' => OCC_DB::messages( $pid, $doc, (int) $r['after'] ) );
	}

	public static function reply( WP_REST_Request $r ) {
		$pid  = (int) $r['id'];
		$doc  = sanitize_key( (string) $r['doctor'] );
		$body = trim( mb_substr( sanitize_textarea_field( (string) $r['body'] ), 0, 3000 ) );
		if ( '' === $body ) {
			return new WP_Error( 'occ_bad', 'Пустое сообщение', array( 'status' => 400 ) );
		}
		if ( ! self::thread_ok( $pid, $doc ) || ! OCC_DB::patient( $pid ) ) {
			return self::deny();
		}
		OCC_DB::add_message( $pid, $doc, 'clinic' === $doc ? 's' : 'd', $body );
		OCC_DB::mark_read( $pid, $doc, 's' );
		self::notify_patient( OCC_DB::patient( $pid ) );
		return array( 'messages' => OCC_DB::messages( $pid, $doc, (int) $r['after'] ) );
	}

	/** SMS «вам ответили», если пациент не в кабинете прямо сейчас (не чаще раза в 3 часа). */
	private static function notify_patient( $p ) {
		$s = OCC_Settings::get();
		if ( empty( $s['remind']['doctor_reply'] ) || ! $p['sms_ok'] ) {
			return;
		}
		if ( $p['last_seen'] && strtotime( $p['last_seen'] ) > current_time( 'timestamp' ) - 10 * MINUTE_IN_SECONDS ) {
			return;
		}
		if ( get_transient( 'occ_reply_sms_' . $p['id'] ) ) {
			return;
		}
		set_transient( 'occ_reply_sms_' . $p['id'], 1, 3 * HOUR_IN_SECONDS );
		OCC_SMS::send( $p['phone'], OCC_Settings::tpl( 'doctor_reply', array( 'name' => OCC_Settings::first_name( $p['name'] ), 'link' => OCC_Pages::url( 'kabinet' ) . '#/chat' ) ), 'doctor_reply', $p['id'] );
	}

	/* ------------------------------------------------------------------ *
	 * Отзывы и самочувствие
	 * ------------------------------------------------------------------ */

	public static function feedback( WP_REST_Request $r ) {
		global $wpdb;
		$where = array( '1=1' );
		if ( ! self::is_reception() ) {
			$where[] = $wpdb->prepare( 'f.doctor_id = %s', self::my_doctor() );
		} elseif ( $r['doctor'] ) {
			$where[] = $wpdb->prepare( 'f.doctor_id = %s', sanitize_key( (string) $r['doctor'] ) );
		}
		if ( $r['alert'] ) {
			$where[] = 'f.alert = 1';
		}
		$rows = (array) $wpdb->get_results( 'SELECT f.*, p.name AS p_name FROM ' . OCC_DB::t( 'feedback' ) . ' f JOIN ' . OCC_DB::t( 'patients' ) . ' p ON p.id = f.patient_id WHERE ' . implode( ' AND ', $where ) . ' ORDER BY f.id DESC LIMIT 100', ARRAY_A ); // phpcs:ignore
		$items = array();
		foreach ( $rows as $f ) {
			$x                 = OCC_DB::feedback_public( $f );
			$x['patient_name'] = $f['p_name'];
			$items[]           = $x;
		}
		// Средняя оценка по врачам
		$avg = (array) $wpdb->get_results( 'SELECT doctor_id, ROUND(AVG(rating),2) AS avg, COUNT(*) AS n FROM ' . OCC_DB::t( 'feedback' ) . " WHERE kind = 'review' AND rating > 0 GROUP BY doctor_id", ARRAY_A ); // phpcs:ignore
		if ( ! self::is_reception() ) {
			$mine = self::my_doctor();
			$avg  = array_values( array_filter( $avg, function ( $a ) use ( $mine ) { return $a['doctor_id'] === $mine; } ) );
		}
		foreach ( $avg as &$a ) {
			$d         = OCC_Settings::doctor( $a['doctor_id'] );
			$a['name'] = $d ? $d['name'] : ( $a['doctor_id'] ? $a['doctor_id'] : 'Без врача' );
		}
		return array( 'items' => $items, 'avg' => $avg );
	}

	public static function feedback_seen( WP_REST_Request $r ) {
		global $wpdb;
		$f = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . OCC_DB::t( 'feedback' ) . ' WHERE id = %d', (int) $r['fid'] ), ARRAY_A ); // phpcs:ignore
		if ( ! $f || ( ! self::is_reception() && $f['doctor_id'] !== self::my_doctor() ) ) {
			return self::deny();
		}
		$wpdb->update( OCC_DB::t( 'feedback' ), array( 'status' => 'seen' ), array( 'id' => (int) $f['id'] ) );
		return array( 'ok' => true );
	}

	/* ------------------------------------------------------------------ *
	 * Показатели для руководства
	 * ------------------------------------------------------------------ */

	public static function stats() {
		global $wpdb;
		$P     = OCC_DB::t( 'patients' );
		$V     = OCC_DB::t( 'visits' );
		$month = current_time( 'Y-m' ) . '-01 00:00:00';
		$now   = current_time( 'mysql' );
		$year  = gmdate( 'Y-m-d', current_time( 'timestamp' ) - 365 * DAY_IN_SECONDS );
		$seen  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$P} WHERE last_visit IS NOT NULL" ); // phpcs:ignore
		$back  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM (SELECT patient_id FROM {$V} WHERE status = 'done' GROUP BY patient_id HAVING COUNT(*) > 1) x" ); // phpcs:ignore
		return array(
			'patients'      => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$P}" ), // phpcs:ignore
			'registered'    => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$P} WHERE user_id > 0" ), // phpcs:ignore
			'new_month'     => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$P} WHERE created >= %s", $month ) ), // phpcs:ignore
			'active_week'   => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$P} WHERE last_seen >= %s", gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - 7 * DAY_IN_SECONDS ) ) ), // phpcs:ignore
			'upcoming'      => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$V} WHERE starts >= %s AND status IN ('planned','confirmed')", $now ) ), // phpcs:ignore
			'cab_bookings'  => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$V} WHERE source = 'cab' AND created >= %s", $month ) ), // phpcs:ignore
			'noshow_month'  => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$V} WHERE status = 'noshow' AND starts >= %s", $month ) ), // phpcs:ignore
			'returning_pct' => $seen ? round( 100 * $back / $seen ) : 0,
			'lost_year'     => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$P} WHERE last_visit IS NOT NULL AND last_visit < %s", $year ) ), // phpcs:ignore
			'rating'        => (float) $wpdb->get_var( 'SELECT ROUND(AVG(rating),2) FROM ' . OCC_DB::t( 'feedback' ) . " WHERE kind = 'review' AND rating > 0" ), // phpcs:ignore
			'sms_month'     => (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . OCC_DB::t( 'sms' ) . " WHERE status IN ('sent','logged') AND created >= %s", $month ) ), // phpcs:ignore
			'referrals'     => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$P} WHERE referred_by > 0" ), // phpcs:ignore
		);
	}

	/* ------------------------------------------------------------------ *
	 * Рассылка: «давно не были», по городу, всем
	 * ------------------------------------------------------------------ */

	public static function campaign( WP_REST_Request $r ) {
		global $wpdb;
		$P     = OCC_DB::t( 'patients' );
		$where = array( 'sms_ok = 1' );
		if ( in_array( $r['city'], OC_Data::CITIES, true ) ) {
			$where[] = $wpdb->prepare( 'city = %s', $r['city'] );
		}
		$months = (int) $r['months'];
		if ( $months > 0 ) {
			$where[] = $wpdb->prepare( 'last_visit IS NOT NULL AND last_visit < %s', gmdate( 'Y-m-d', strtotime( current_time( 'Y-m-d' ) . " -{$months} months" ) ) );
		}
		if ( $r['registered'] ) {
			$where[] = 'user_id > 0';
		}
		$sql   = "FROM {$P} WHERE " . implode( ' AND ', $where );
		$count = (int) $wpdb->get_var( "SELECT COUNT(*) {$sql}" ); // phpcs:ignore
		$text  = trim( sanitize_textarea_field( (string) $r['text'] ) );
		if ( ! $r['send'] ) {
			return array( 'count' => $count );
		}
		if ( mb_strlen( $text ) < 5 ) {
			return new WP_Error( 'occ_bad', 'Напишите текст сообщения', array( 'status' => 400 ) );
		}
		$rows = (array) $wpdb->get_results( "SELECT id, phone, name {$sql} LIMIT 5000", ARRAY_A ); // phpcs:ignore
		foreach ( $rows as $p ) {
			OCC_SMS::send( $p['phone'], str_replace( array( '{name}', '{link}' ), array( OCC_Settings::first_name( $p['name'] ), OCC_Pages::url( 'kabinet' ) ), $text ), 'campaign', $p['id'] );
		}
		return array( 'count' => count( $rows ), 'queued' => true );
	}

	/** Врач редактирует свою карточку на сайте (те же поля, что в приложении‑админке). */
	public static function my_card( WP_REST_Request $r ) {
		$did = self::my_doctor();
		if ( ! $did ) {
			return new WP_Error( 'occ_403', 'Аккаунт не привязан к врачу', array( 'status' => 403 ) );
		}
		$item  = (array) $r->get_param( 'item' );
		$items = OC_Data::get( 'doctors' );
		foreach ( $items as &$d ) {
			if ( $d['id'] === $did ) {
				foreach ( array( 'role', 'bio' ) as $k ) {
					if ( isset( $item[ $k ] ) && is_array( $item[ $k ] ) ) {
						$d[ $k ] = array(
							'ru' => sanitize_textarea_field( (string) ( isset( $item[ $k ]['ru'] ) ? $item[ $k ]['ru'] : '' ) ),
							'kz' => sanitize_textarea_field( (string) ( isset( $item[ $k ]['kz'] ) ? $item[ $k ]['kz'] : '' ) ),
						);
					}
				}
				if ( isset( $item['exp_since'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $item['exp_since'] ) ) {
					$d['exp_since'] = $item['exp_since'];
				}
			}
		}
		unset( $d );
		OC_Data::save( 'doctors', $items );
		return self::boot();
	}
}
