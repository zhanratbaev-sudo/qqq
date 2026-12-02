<?php
/**
 * Планировщик:
 *  - каждую минуту — очередь SMS;
 *  - каждый час — сверка с amoCRM, напоминания о записи, просьба оценить приём, самочувствие после операции;
 *  - раз в день — контрольные осмотры, «давно не были», дни рождения.
 * На сайтах с малым трафиком лучше настроить системный cron (см. README).
 */
defined( 'ABSPATH' ) || exit;

class OCC_Cron {

	public static function init() {
		add_filter( 'cron_schedules', function ( $s ) {
			$s['occ_minute'] = array( 'interval' => 60, 'display' => 'Oscar Cabinet: каждую минуту' );
			return $s;
		} );
		add_action( 'occ_minute', array( 'OCC_SMS', 'process_queue' ) );
		add_action( 'occ_hourly', array( __CLASS__, 'hourly' ) );
		add_action( 'occ_daily', array( __CLASS__, 'daily' ) );
		add_action( 'init', array( __CLASS__, 'schedule' ) );
	}

	public static function schedule() {
		if ( ! wp_next_scheduled( 'occ_minute' ) ) {
			wp_schedule_event( time() + 60, 'occ_minute', 'occ_minute' );
		}
		if ( ! wp_next_scheduled( 'occ_hourly' ) ) {
			wp_schedule_event( time() + 120, 'hourly', 'occ_hourly' );
		}
		if ( ! wp_next_scheduled( 'occ_daily' ) ) {
			// Ежедневные сообщения — в 11:00 по времени сайта
			$t = strtotime( current_time( 'Y-m-d' ) . ' 11:00:00' ) - (int) ( get_option( 'gmt_offset' ) * HOUR_IN_SECONDS );
			wp_schedule_event( $t > time() ? $t : $t + DAY_IN_SECONDS, 'daily', 'occ_daily' );
		}
	}

	public static function unschedule() {
		foreach ( array( 'occ_minute', 'occ_hourly', 'occ_daily' ) as $h ) {
			wp_clear_scheduled_hook( $h );
		}
	}

	private static function vars( $p, $v = null ) {
		$vars = array(
			'name' => OCC_Settings::first_name( $p['name'] ),
			'link' => OCC_Pages::url( 'kabinet' ),
		);
		if ( $v ) {
			$cfg            = OCC_Settings::city_cfg( $v['city'] ? $v['city'] : $p['city'] );
			$doc            = OCC_Settings::doctor( $v['doctor_id'] );
			$ts             = strtotime( $v['starts'] );
			$vars['time']   = wp_date( 'H:i', $ts, new DateTimeZone( 'UTC' ) );
			$vars['date']   = wp_date( 'd.m', $ts, new DateTimeZone( 'UTC' ) );
			$vars['doctor'] = $doc ? OCC_Settings::short_name( $doc['name'] ) : 'врач клиники';
			$vars['address'] = OC_Data::t( $cfg['address'], 'ru' );
		}
		return $vars;
	}

	public static function hourly() {
		OCC_Amo::sync_recent();
		$s = OCC_Settings::get();
		if ( empty( $s['enabled'] ) ) {
			return;
		}
		global $wpdb;
		$V   = OCC_DB::t( 'visits' );
		$now = current_time( 'timestamp' );
		$fmt = function ( $ts ) { return gmdate( 'Y-m-d H:i:s', $ts ); };
		$rm  = $s['remind'];

		// 1. Напоминание накануне (после 10:00) и за N часов
		$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$V} WHERE starts > %s AND starts <= %s AND status IN ('planned','confirmed')", $fmt( $now ), $fmt( $now + 36 * HOUR_IN_SECONDS ) ), ARRAY_A ); // phpcs:ignore
		$tomorrow = gmdate( 'Y-m-d', $now + DAY_IN_SECONDS );
		foreach ( $rows as $v ) {
			$p = OCC_DB::patient( $v['patient_id'] );
			if ( ! $p || ! $p['sms_ok'] ) {
				continue;
			}
			$ts = strtotime( $v['starts'] );
			if ( $rm['day_before'] && substr( $v['starts'], 0, 10 ) === $tomorrow && (int) gmdate( 'G', $now ) >= 10 && ! OCC_DB::flag( $v, 'r1' ) ) {
				OCC_SMS::send( $p['phone'], OCC_Settings::tpl( 'day_before', self::vars( $p, $v ) ), 'remind', $p['id'] );
				OCC_DB::add_flag( $v, 'r1' );
				$v = OCC_DB::visit( $v['id'] );
			}
			$h = (int) $rm['hours_before'];
			if ( $h > 0 && $ts - $now <= $h * HOUR_IN_SECONDS && ! OCC_DB::flag( $v, 'r2' ) ) {
				OCC_SMS::send( $p['phone'], OCC_Settings::tpl( 'hours_before', self::vars( $p, $v ) ), 'remind', $p['id'] );
				OCC_DB::add_flag( $v, 'r2' );
			}
		}

		// 2. Просьба оценить приём (через N часов после приёма)
		if ( $rm['review'] ) {
			$delay = max( 1, (int) $rm['review_delay'] ) * HOUR_IN_SECONDS;
			$rows  = (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$V} WHERE starts > %s AND starts <= %s AND status IN ('done','arrived')", $fmt( $now - 3 * DAY_IN_SECONDS ), $fmt( $now - $delay ) ), ARRAY_A ); // phpcs:ignore
			foreach ( $rows as $v ) {
				$p = OCC_DB::patient( $v['patient_id'] );
				if ( ! $p || ! $p['sms_ok'] || OCC_DB::flag( $v, 'rv' ) ) {
					continue;
				}
				$has = $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . OCC_DB::t( 'feedback' ) . " WHERE visit_id = %d AND kind = 'review'", $v['id'] ) ); // phpcs:ignore
				if ( ! $has ) {
					$vars         = self::vars( $p, $v );
					$vars['link'] = OCC_Pages::url( 'kabinet' ) . '#/review/' . $v['id'];
					OCC_SMS::send( $p['phone'], OCC_Settings::tpl( 'review', $vars ), 'review', $p['id'] );
				}
				OCC_DB::add_flag( $v, 'rv' );
			}
		}

		// 3. Самочувствие после операции: дни 1, 7, 30 (после 12:00)
		$days = array_filter( array_map( 'intval', explode( ',', (string) $rm['wellbeing'] ) ) );
		if ( $days && (int) gmdate( 'G', $now ) >= 12 ) {
			$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$V} WHERE surgery = 1 AND status IN ('done','arrived') AND starts > %s", $fmt( $now - ( max( $days ) + 2 ) * DAY_IN_SECONDS ) ), ARRAY_A ); // phpcs:ignore
			foreach ( $rows as $v ) {
				$ago = (int) floor( ( strtotime( gmdate( 'Y-m-d', $now ) ) - strtotime( substr( $v['starts'], 0, 10 ) ) ) / DAY_IN_SECONDS );
				if ( ! in_array( $ago, $days, true ) || OCC_DB::flag( $v, 'w' . $ago ) ) {
					continue;
				}
				$p = OCC_DB::patient( $v['patient_id'] );
				if ( $p && $p['sms_ok'] ) {
					$vars         = self::vars( $p, $v );
					$vars['link'] = OCC_Pages::url( 'kabinet' ) . '#/wellbeing/' . $v['id'];
					OCC_SMS::send( $p['phone'], OCC_Settings::tpl( 'wellbeing', $vars ), 'wellbeing', $p['id'] );
				}
				OCC_DB::add_flag( $v, 'w' . $ago );
			}
		}
	}

	public static function daily() {
		$s = OCC_Settings::get();
		if ( empty( $s['enabled'] ) ) {
			return;
		}
		global $wpdb;
		$P     = OCC_DB::t( 'patients' );
		$V     = OCC_DB::t( 'visits' );
		$today = current_time( 'Y-m-d' );
		$rm    = $s['remind'];
		$has_upcoming = function ( $pid ) use ( $wpdb, $V ) {
			return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$V} WHERE patient_id = %d AND status IN ('planned','confirmed') AND (starts IS NULL OR starts > %s) LIMIT 1", $pid, current_time( 'mysql' ) ) ); // phpcs:ignore
		};

		// Контрольный осмотр: за 3 дня до даты, которую поставил врач
		if ( $rm['control'] ) {
			$d    = gmdate( 'Y-m-d', strtotime( $today . ' +3 days' ) );
			$rows = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT patient_id, control_date FROM ' . OCC_DB::t( 'records' ) . ' WHERE control_date = %s', $d ), ARRAY_A ); // phpcs:ignore
			foreach ( $rows as $r ) {
				$p = OCC_DB::patient( $r['patient_id'] );
				if ( $p && $p['sms_ok'] && ! $has_upcoming( $p['id'] ) && ! OCC_SMS::sent_recently( $p['id'], 'control', 20 ) ) {
					$vars         = self::vars( $p );
					$vars['date'] = wp_date( 'd.m', strtotime( $r['control_date'] ), new DateTimeZone( 'UTC' ) );
					$vars['link'] = OCC_Pages::url( 'kabinet' ) . '#/book';
					OCC_SMS::send( $p['phone'], OCC_Settings::tpl( 'control', $vars ), 'control', $p['id'] );
				}
			}
		}

		// «Давно не были»: N месяцев без визита, не чаще раза в полгода, до 100 в день
		$months = (int) $rm['recall'];
		if ( $months > 0 ) {
			$border = gmdate( 'Y-m-d', strtotime( $today . " -{$months} months" ) );
			$rows   = (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$P} WHERE sms_ok = 1 AND last_visit IS NOT NULL AND last_visit < %s ORDER BY last_visit DESC LIMIT 400", $border ), ARRAY_A ); // phpcs:ignore
			$sent   = 0;
			foreach ( $rows as $p ) {
				if ( $sent >= 100 ) {
					break;
				}
				if ( $has_upcoming( $p['id'] ) || OCC_SMS::sent_recently( $p['id'], 'recall', 180 ) ) {
					continue;
				}
				$vars         = self::vars( $p );
				$vars['link'] = OCC_Pages::url( 'kabinet' ) . '#/book';
				OCC_SMS::send( $p['phone'], OCC_Settings::tpl( 'recall', $vars ), 'recall', $p['id'] );
				$sent++;
			}
		}

		// Дни рождения
		if ( $rm['birthday'] ) {
			$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$P} WHERE sms_ok = 1 AND birth IS NOT NULL AND DATE_FORMAT(birth, '%%m-%%d') = %s", substr( $today, 5 ) ), ARRAY_A ); // phpcs:ignore
			foreach ( $rows as $p ) {
				if ( ! OCC_SMS::sent_recently( $p['id'], 'birthday', 300 ) ) {
					OCC_SMS::send( $p['phone'], OCC_Settings::tpl( 'birthday', self::vars( $p ) ), 'birthday', $p['id'] );
				}
			}
		}
	}
}
