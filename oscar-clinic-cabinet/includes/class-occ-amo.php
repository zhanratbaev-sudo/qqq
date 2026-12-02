<?php
/**
 * amoCRM (API v4, долгосрочный токен приватной интеграции).
 *
 * Что делает:
 *  - находит контакт пациента по телефону и его сделки;
 *  - превращает сделки с полем «Дата записи» в записи кабинета (ближайшие и прошедшие);
 *  - заявка из кабинета → новая сделка (контакт находится или создаётся);
 *  - вебхук amoCRM и почасовая сверка обновлённых сделок держат записи актуальными.
 * Существующую связку WPForms → amoCRM плагин не трогает.
 */
defined( 'ABSPATH' ) || exit;

class OCC_Amo {

	public static function cfg() {
		$s = OCC_Settings::get();
		return $s['amo'];
	}

	public static function ready() {
		$c = self::cfg();
		return ! empty( $c['domain'] ) && ! empty( $c['token'] );
	}

	private static function base() {
		$d = strtolower( trim( (string) self::cfg()['domain'] ) );
		$d = preg_replace( '#^https?://#', '', $d );
		$d = trim( $d, '/' );
		if ( $d && false === strpos( $d, '.' ) ) {
			$d .= '.amocrm.ru';
		}
		return 'https://' . $d;
	}

	/** @return array|WP_Error */
	public static function api( $method, $path, $body = null, $query = array() ) {
		if ( ! self::ready() ) {
			return new WP_Error( 'occ_amo', 'amoCRM не подключена' );
		}
		$url  = self::base() . '/api/v4/' . ltrim( $path, '/' );
		if ( $query ) {
			$url .= ( false === strpos( $url, '?' ) ? '?' : '&' ) . http_build_query( $query );
		}
		$args = array(
			'method'  => $method,
			'timeout' => 15,
			'headers' => array(
				'Authorization' => 'Bearer ' . trim( self::cfg()['token'] ),
				'Content-Type'  => 'application/json',
			),
		);
		if ( null !== $body ) {
			$args['body'] = wp_json_encode( $body, JSON_UNESCAPED_UNICODE );
		}
		$r = wp_remote_request( $url, $args );
		if ( is_wp_error( $r ) ) {
			return $r;
		}
		$code = wp_remote_retrieve_response_code( $r );
		if ( 204 === $code ) {
			return array();
		}
		$j = json_decode( wp_remote_retrieve_body( $r ), true );
		if ( $code >= 400 ) {
			$msg = isset( $j['detail'] ) ? $j['detail'] : ( isset( $j['title'] ) ? $j['title'] : 'HTTP ' . $code );
			update_option( 'occ_amo_error', current_time( 'mysql' ) . ' — ' . $msg, false );
			return new WP_Error( 'occ_amo', 'amoCRM: ' . $msg, array( 'code' => $code ) );
		}
		return is_array( $j ) ? $j : array();
	}

	/** Проверка подключения + списки полей и воронок (для настройки). */
	public static function probe() {
		$acc = self::api( 'GET', 'account' );
		if ( is_wp_error( $acc ) ) {
			return $acc;
		}
		$fields = self::api( 'GET', 'leads/custom_fields', null, array( 'limit' => 250 ) );
		$pipes  = self::pipelines( true );
		$f      = array();
		if ( ! is_wp_error( $fields ) && ! empty( $fields['_embedded']['custom_fields'] ) ) {
			foreach ( $fields['_embedded']['custom_fields'] as $cf ) {
				$f[] = array( 'id' => $cf['id'], 'name' => $cf['name'], 'type' => $cf['type'] );
			}
		}
		return array( 'account' => isset( $acc['name'] ) ? $acc['name'] : '', 'fields' => $f, 'pipelines' => is_wp_error( $pipes ) ? array() : $pipes );
	}

	/** Воронки и этапы: [{id, name, statuses:[{id,name}]}] (кэш сутки). */
	public static function pipelines( $fresh = false ) {
		$c = get_transient( 'occ_amo_pipes' );
		if ( ! $fresh && is_array( $c ) ) {
			return $c;
		}
		$r = self::api( 'GET', 'leads/pipelines' );
		if ( is_wp_error( $r ) ) {
			return $r;
		}
		$out = array();
		foreach ( (array) ( isset( $r['_embedded']['pipelines'] ) ? $r['_embedded']['pipelines'] : array() ) as $p ) {
			$st = array();
			foreach ( (array) ( isset( $p['_embedded']['statuses'] ) ? $p['_embedded']['statuses'] : array() ) as $s ) {
				$st[] = array( 'id' => $s['id'], 'name' => $s['name'] );
			}
			$out[] = array( 'id' => $p['id'], 'name' => $p['name'], 'statuses' => $st );
		}
		set_transient( 'occ_amo_pipes', $out, DAY_IN_SECONDS );
		return $out;
	}

	public static function status_name( $pipeline, $status ) {
		$p = self::pipelines();
		if ( is_wp_error( $p ) ) {
			return '';
		}
		foreach ( $p as $pp ) {
			if ( (int) $pp['id'] === (int) $pipeline ) {
				foreach ( $pp['statuses'] as $s ) {
					if ( (int) $s['id'] === (int) $status ) {
						return $s['name'];
					}
				}
			}
		}
		return '';
	}

	/** ID контакта по телефону (последние 10 цифр — amoCRM ищет по подстроке). */
	public static function find_contact( $phone ) {
		$r = self::api( 'GET', 'contacts', null, array( 'query' => substr( $phone, -10 ), 'limit' => 10 ) );
		if ( is_wp_error( $r ) || empty( $r['_embedded']['contacts'] ) ) {
			return 0;
		}
		foreach ( $r['_embedded']['contacts'] as $c ) {
			foreach ( (array) ( isset( $c['custom_fields_values'] ) ? $c['custom_fields_values'] : array() ) as $cf ) {
				if ( isset( $cf['field_code'] ) && 'PHONE' === $cf['field_code'] ) {
					foreach ( $cf['values'] as $v ) {
						if ( OCC_DB::phone( $v['value'] ) === $phone ) {
							return (int) $c['id'];
						}
					}
				}
			}
		}
		return (int) $r['_embedded']['contacts'][0]['id'];
	}

	private static function field( $lead, $field_id ) {
		if ( ! $field_id || empty( $lead['custom_fields_values'] ) ) {
			return null;
		}
		foreach ( $lead['custom_fields_values'] as $cf ) {
			if ( (int) $cf['field_id'] === (int) $field_id ) {
				return isset( $cf['values'][0]['value'] ) ? $cf['values'][0]['value'] : null;
			}
		}
		return null;
	}

	/** Сделка → запись кабинета. */
	private static function lead_to_visit( $lead, $pid ) {
		$c      = self::cfg();
		$date   = self::field( $lead, $c['f_date'] );
		$doctor = (string) self::field( $lead, $c['f_doctor'] );
		$city   = mb_strtolower( (string) self::field( $lead, $c['f_city'] ) );
		$svc    = (string) self::field( $lead, $c['f_service'] );
		$st     = (int) $lead['status_id'];
		$status = 'planned';
		if ( 143 === $st ) {
			$status = 'canceled';
		} elseif ( 142 === $st || in_array( $st, array_map( 'intval', (array) $c['done'] ), true ) ) {
			$status = 'done';
		} elseif ( in_array( $st, array_map( 'intval', (array) $c['confirmed'] ), true ) ) {
			$status = 'confirmed';
		}
		$starts = null;
		if ( $date ) {
			$ts     = is_numeric( $date ) ? (int) $date : strtotime( (string) $date );
			$starts = $ts ? wp_date( 'Y-m-d H:i:s', $ts ) : null;
		}
		return array(
			'patient_id' => $pid,
			'doctor_id'  => OCC_Settings::doctor_by_text( $doctor ),
			'city'       => ( false !== mb_strpos( $city, 'шым' ) || false !== mb_strpos( $city, 'shym' ) ) ? 'shymkent' : ( $city ? 'almaty' : '' ),
			'service'    => mb_substr( $svc ? $svc : (string) $lead['name'], 0, 190 ),
			'starts'     => $starts,
			'status'     => $status,
			'source'     => 'amo',
			'amo_lead'   => (int) $lead['id'],
			'amo_status' => mb_substr( self::status_name( $lead['pipeline_id'], $st ), 0, 120 ),
		);
	}

	/**
	 * Подтянуть записи пациента из amoCRM (не чаще раза в 5 минут, если не $force).
	 * В кабинет попадают только сделки с заполненной датой записи.
	 */
	public static function sync_patient( $p, $force = false ) {
		if ( ! self::ready() || ! $p ) {
			return false;
		}
		$lock = 'occ_amo_sync_' . $p['id'];
		if ( ! $force && get_transient( $lock ) ) {
			return true;
		}
		set_transient( $lock, 1, 5 * MINUTE_IN_SECONDS );
		$cid = (int) $p['amo_id'];
		if ( ! $cid ) {
			$cid = self::find_contact( $p['phone'] );
			if ( ! $cid ) {
				return false;
			}
			OCC_DB::update_patient( $p['id'], array( 'amo_id' => $cid ) );
		}
		$c = self::api( 'GET', 'contacts/' . $cid, null, array( 'with' => 'leads' ) );
		if ( is_wp_error( $c ) || empty( $c['_embedded']['leads'] ) ) {
			return false;
		}
		$ids = array_slice( array_map( function ( $l ) { return (int) $l['id']; }, $c['_embedded']['leads'] ), -50 );
		$q   = array( 'limit' => 50 );
		foreach ( $ids as $i => $id ) {
			$q[ "filter[id][$i]" ] = $id;
		}
		$leads = self::api( 'GET', 'leads', null, $q );
		if ( is_wp_error( $leads ) || empty( $leads['_embedded']['leads'] ) ) {
			return false;
		}
		$cfg = self::cfg();
		foreach ( $leads['_embedded']['leads'] as $lead ) {
			if ( $cfg['f_date'] && null === self::field( $lead, $cfg['f_date'] ) ) {
				continue; // сделка без даты записи (просто заявка/вопрос) — не показываем
			}
			OCC_DB::upsert_visit( self::lead_to_visit( $lead, (int) $p['id'] ) );
		}
		return true;
	}

	/** Обработать одну сделку (вебхук / сверка): найти пациента по контактам сделки. */
	public static function sync_lead( $lead_id ) {
		$lead = self::api( 'GET', 'leads/' . (int) $lead_id, null, array( 'with' => 'contacts' ) );
		if ( is_wp_error( $lead ) || empty( $lead['id'] ) ) {
			return;
		}
		self::apply_lead( $lead );
	}

	private static function apply_lead( $lead ) {
		global $wpdb;
		$cfg = self::cfg();
		if ( $cfg['f_date'] && null === self::field( $lead, $cfg['f_date'] ) ) {
			return;
		}
		foreach ( (array) ( isset( $lead['_embedded']['contacts'] ) ? $lead['_embedded']['contacts'] : array() ) as $ct ) {
			$pid = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . OCC_DB::t( 'patients' ) . ' WHERE amo_id = %d', $ct['id'] ) ); // phpcs:ignore
			if ( $pid ) {
				OCC_DB::upsert_visit( self::lead_to_visit( $lead, $pid ) );
				return;
			}
		}
	}

	/** Сверка: сделки, изменённые за последние 2 часа (крон раз в час). */
	public static function sync_recent() {
		if ( ! self::ready() ) {
			return;
		}
		$page = 1;
		do {
			$r = self::api( 'GET', 'leads', null, array(
				'filter[updated_at][from]' => time() - 2 * HOUR_IN_SECONDS,
				'with'                     => 'contacts',
				'limit'                    => 100,
				'page'                     => $page,
			) );
			if ( is_wp_error( $r ) || empty( $r['_embedded']['leads'] ) ) {
				break;
			}
			foreach ( $r['_embedded']['leads'] as $lead ) {
				self::apply_lead( $lead );
			}
			$page++;
		} while ( ! empty( $r['_links']['next'] ) && $page < 20 );
	}

	/**
	 * Заявка из кабинета → сделка (контакт пациента находится или создаётся).
	 *
	 * @return int|WP_Error ID сделки
	 */
	public static function create_lead( $p, $title, $note, $extra = array() ) {
		$c    = self::cfg();
		$lead = array(
			'name' => $title,
		);
		if ( $c['pipeline'] ) {
			$lead['pipeline_id'] = (int) $c['pipeline'];
		}
		if ( $c['status'] ) {
			$lead['status_id'] = (int) $c['status'];
		}
		$cf = array();
		if ( ! empty( $extra['city'] ) && $c['f_city'] ) {
			// Текстовое поле: пишем название города (у полей‑списков amoCRM сам сопоставит значение)
			$cf[] = array( 'field_id' => (int) $c['f_city'], 'values' => array( array( 'value' => 'shymkent' === $extra['city'] ? 'Шымкент' : 'Алматы' ) ) );
		}
		if ( $cf ) {
			$lead['custom_fields_values'] = $cf;
		}
		$cid = (int) $p['amo_id'] ? (int) $p['amo_id'] : self::find_contact( $p['phone'] );
		if ( $cid ) {
			$lead['_embedded'] = array( 'contacts' => array( array( 'id' => $cid ) ) );
		} else {
			$lead['_embedded'] = array( 'contacts' => array( array(
				'first_name'           => $p['name'],
				'custom_fields_values' => array( array( 'field_code' => 'PHONE', 'values' => array( array( 'value' => '+' . $p['phone'], 'enum_code' => 'MOB' ) ) ) ),
			) ) );
		}
		$lead['_embedded']['tags'] = array( array( 'name' => 'Личный кабинет' ) );
		$r = self::api( 'POST', 'leads/complex', array( $lead ) );
		if ( is_wp_error( $r ) ) {
			// Поле города может быть списком с другими значениями — повторяем без него.
			if ( isset( $lead['custom_fields_values'] ) ) {
				unset( $lead['custom_fields_values'] );
				$r = self::api( 'POST', 'leads/complex', array( $lead ) );
			}
			if ( is_wp_error( $r ) ) {
				return $r;
			}
		}
		$lid = isset( $r[0]['id'] ) ? (int) $r[0]['id'] : 0;
		if ( ! $cid && isset( $r[0]['contact_id'] ) ) {
			OCC_DB::update_patient( $p['id'], array( 'amo_id' => (int) $r[0]['contact_id'] ) );
		} elseif ( $cid && ! (int) $p['amo_id'] ) {
			OCC_DB::update_patient( $p['id'], array( 'amo_id' => $cid ) );
		}
		if ( $lid && $note ) {
			self::api( 'POST', 'leads/' . $lid . '/notes', array( array( 'note_type' => 'common', 'params' => array( 'text' => $note ) ) ) );
		}
		return $lid;
	}

	/** Примечание в контакт (регистрация в кабинете, отзыв, жалоба). */
	public static function contact_note( $p, $text ) {
		if ( ! self::ready() ) {
			return;
		}
		$cid = (int) $p['amo_id'] ? (int) $p['amo_id'] : self::find_contact( $p['phone'] );
		if ( ! $cid ) {
			return;
		}
		if ( ! (int) $p['amo_id'] ) {
			OCC_DB::update_patient( $p['id'], array( 'amo_id' => $cid ) );
		}
		self::api( 'POST', 'contacts/' . $cid . '/notes', array( array( 'note_type' => 'common', 'params' => array( 'text' => $text ) ) ) );
	}

	/** Вебхук amoCRM: /wp-json/occ/v1/amo/hook?secret=… (Настройки → Вебхуки: «Сделка изменена», «Смена этапа»). */
	public static function hook( WP_REST_Request $r ) {
		$c = self::cfg();
		if ( ! $c['hook_secret'] || ! hash_equals( (string) $c['hook_secret'], (string) $r['secret'] ) ) {
			return new WP_Error( 'occ_403', 'forbidden', array( 'status' => 403 ) );
		}
		$ids   = array();
		$leads = $r->get_param( 'leads' );
		foreach ( array( 'status', 'update', 'add' ) as $ev ) {
			if ( ! empty( $leads[ $ev ] ) && is_array( $leads[ $ev ] ) ) {
				foreach ( $leads[ $ev ] as $l ) {
					if ( ! empty( $l['id'] ) ) {
						$ids[] = (int) $l['id'];
					}
				}
			}
		}
		foreach ( array_slice( array_unique( $ids ), 0, 20 ) as $id ) {
			self::sync_lead( $id );
		}
		return array( 'ok' => true );
	}
}
