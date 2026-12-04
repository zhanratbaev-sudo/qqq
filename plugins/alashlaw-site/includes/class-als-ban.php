<?php
/**
 * Блокировка за нарушения (выдаёт Alash.ai: 5 удалённых записей за 30 дней → блок на месяц).
 *   • Заблокированный аккаунт не может писать: записи, ответы, комментарии, личные сообщения, загрузки.
 *   • Блокируются все IP‑адреса, с которых он заходил, и каждый новый IP, с которого он зайдёт позже (другое устройство).
 *   • С заблокированного IP нельзя писать из другого аккаунта и нельзя зарегистрировать новый аккаунт —
 *     человек видит, до какой даты и времени действует блок.
 *   • Через месяц (точная дата и время) всё снимается само; администратор может снять раньше.
 * IP хранятся только как HMAC‑хэш.
 */
defined( 'ABSPATH' ) || exit;

class ALS_Ban {

	const IPS  = 'alashlaw_ip_bans'; // hash(ip) => ['until' => ts, 'user' => id]
	const DAYS = 30;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'track' ), 5 );
	}

	public static function ip() {
		return isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	}
	public static function hash( $ip = null ) {
		$ip = null === $ip ? self::ip() : $ip;
		return $ip ? substr( hash_hmac( 'sha256', 'ip|' . $ip, wp_salt( 'auth' ) ), 0, 32 ) : '';
	}

	/** Запоминаем IP вошедшего человека; если он заблокирован — блокируем и этот IP */
	public static function track() {
		$uid = get_current_user_id();
		$h   = self::hash();
		if ( ! $uid || ! $h ) {
			return;
		}
		$ips = (array) get_user_meta( $uid, 'alash_ips', true );
		if ( ! in_array( $h, $ips, true ) ) {
			array_unshift( $ips, $h );
			update_user_meta( $uid, 'alash_ips', array_slice( $ips, 0, 30 ) );
		}
		$until = self::user_until( $uid );
		if ( $until ) {
			$all = self::all();
			if ( empty( $all[ $h ] ) || $all[ $h ]['until'] < $until ) {
				$all[ $h ] = array( 'until' => $until, 'user' => $uid );
				update_option( self::IPS, $all, false );
			}
		}
	}

	public static function all() {
		$a   = get_option( self::IPS, array() );
		$a   = is_array( $a ) ? $a : array();
		$now = time();
		$ch  = false;
		foreach ( $a as $k => $x ) {
			if ( empty( $x['until'] ) || $x['until'] <= $now ) {
				unset( $a[ $k ] );
				$ch = true;
			}
		}
		if ( $ch ) {
			update_option( self::IPS, $a, false );
		}
		return $a;
	}
	public static function user_until( $uid ) {
		$u = (int) get_user_meta( (int) $uid, 'alash_ban_until', true );
		if ( $u && $u <= time() ) {
			delete_user_meta( (int) $uid, 'alash_ban_until' );
			delete_user_meta( (int) $uid, 'alash_ban_why' );
			return 0;
		}
		return $u;
	}
	public static function ip_until() {
		$all = self::all();
		$h   = self::hash();
		return $h && isset( $all[ $h ] ) ? (int) $all[ $h ]['until'] : 0;
	}

	/** Блок на 30 дней: аккаунт + все его IP */
	public static function ban( $uid, $why = '', $days = self::DAYS ) {
		$uid   = (int) $uid;
		$until = time() + $days * DAY_IN_SECONDS;
		update_user_meta( $uid, 'alash_ban_until', $until );
		update_user_meta( $uid, 'alash_ban_why', sanitize_text_field( $why ) );
		$all = self::all();
		foreach ( (array) get_user_meta( $uid, 'alash_ips', true ) as $h ) {
			if ( $h && ( empty( $all[ $h ] ) || $all[ $h ]['until'] < $until ) ) {
				$all[ $h ] = array( 'until' => $until, 'user' => $uid );
			}
		}
		update_option( self::IPS, $all, false );
		do_action( 'alashlaw_audit', 'ban.auto', array( 'user' => $uid, 'until' => wp_date( 'Y-m-d H:i', $until ), 'why' => $why ) );
		return $until;
	}
	public static function unban( $uid ) {
		$uid = (int) $uid;
		delete_user_meta( $uid, 'alash_ban_until' );
		delete_user_meta( $uid, 'alash_ban_why' );
		delete_user_meta( $uid, 'alash_strikes' );
		$all = self::all();
		foreach ( $all as $k => $x ) {
			if ( (int) $x['user'] === $uid ) {
				unset( $all[ $k ] );
			}
		}
		update_option( self::IPS, $all, false );
	}

	/** Действующий блок для текущего человека: свой аккаунт или IP. 0 — можно писать. */
	public static function until( $uid = 0 ) {
		$uid = $uid ? $uid : get_current_user_id();
		return max( $uid ? self::user_until( $uid ) : 0, self::ip_until() );
	}
	public static function message( $until ) {
		$d = wp_date( 'd.m.Y H:i', $until );
		return 'Аккаунт бұғатталған: ' . $d . ' дейін жаза алмайсыз (ережені бірнеше рет бұзғаны үшін) / Аккаунт заблокирован до ' . $d . ' — писать на сайте нельзя (неоднократные нарушения правил)';
	}
	/** Для REST: WP_Error, если писать нельзя */
	public static function check( $uid = 0 ) {
		$u = self::until( $uid );
		return $u ? new WP_Error( 'als_banned', self::message( $u ), array( 'status' => 403, 'until' => $u ) ) : null;
	}
	/** Регистрация с заблокированного IP запрещена */
	public static function check_register() {
		$u = self::ip_until();
		if ( ! $u ) {
			return null;
		}
		$d = wp_date( 'd.m.Y H:i', $u );
		return new WP_Error( 'als_banned', 'Бұл құрылғыдағы ескі аккаунт ' . $d . ' дейін бұғатталған — жаңа аккаунт ашуға болмайды / Ваш прежний аккаунт заблокирован до ' . $d . ' — открыть новый аккаунт нельзя', array( 'status' => 403 ) );
	}

	/** Список для админки */
	public static function list_all() {
		$out = array();
		foreach ( get_users( array( 'meta_key' => 'alash_ban_until', 'number' => 200 ) ) as $u ) { // phpcs:ignore WordPress.DB.SlowDBQuery
			$until = self::user_until( $u->ID );
			if ( ! $until ) {
				continue;
			}
			$n = 0;
			foreach ( self::all() as $x ) {
				if ( (int) $x['user'] === (int) $u->ID ) {
					$n++;
				}
			}
			$out[] = array( 'id' => $u->ID, 'name' => $u->display_name, 'until' => wp_date( 'd.m.Y H:i', $until ), 'why' => (string) get_user_meta( $u->ID, 'alash_ban_why', true ), 'ips' => $n );
		}
		return $out;
	}
}
