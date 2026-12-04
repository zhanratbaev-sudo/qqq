<?php
/**
 * Настройки ИИ и журнал диалогов (таблица {prefix}alash_log).
 */
defined( 'ABSPATH' ) || exit;

class ALA_Settings {

	const OPT = 'alashlaw_ai';
	const DBV = '2';

	public static function defaults() {
		return array( 'keys' => '', 'model' => '', 'model_check' => '', 'model_answer' => '', 'model_write' => '', 'grounding' => 1, 'guest_daily' => 5, 'per_ip' => 20, 'daily' => 3000, 'keep_days' => 180 );
	}
	public static function get() {
		return wp_parse_args( (array) get_option( self::OPT, array() ), self::defaults() );
	}
	public static function save( $s ) {
		$s = wp_parse_args( $s, self::get() );
		$s['model']     = preg_replace( '/[^a-z0-9.\-_]/i', '', (string) $s['model'] );
		foreach ( array( 'check', 'answer', 'write' ) as $r ) {
			$s[ 'model_' . $r ] = preg_replace( '/[^a-z0-9.\-_]/i', '', (string) $s[ 'model_' . $r ] );
			delete_option( 'alashlaw_ai_model_ok_' . $r );
		}
		$s['per_ip']    = max( 1, (int) $s['per_ip'] );
		$s['daily']     = max( 0, (int) $s['daily'] );
		$s['keep_days'] = max( 7, (int) $s['keep_days'] );
		$s['guest_daily'] = max( 0, (int) $s['guest_daily'] );
		$s['grounding'] = $s['grounding'] ? 1 : 0;
		update_option( self::OPT, $s, false );
		delete_option( 'alashlaw_ai_model_ok' );
	}
	public static function keys() {
		$k = preg_split( '/[\s,]+/', (string) self::get()['keys'] );
		if ( defined( 'ALASHLAW_GEMINI_KEY' ) ) {
			array_unshift( $k, ALASHLAW_GEMINI_KEY );
		}
		return array_values( array_unique( array_filter( $k ) ) );
	}

	/** База знаний ИИ: [{id,title,text,mode:law|cyber|all,on}] — меняется в приложении администратора. */
	public static function kb() {
		$k = get_option( 'alashlaw_ai_kb', array() );
		return is_array( $k ) ? array_values( $k ) : array();
	}
	public static function save_kb( $items ) {
		$out = array();
		foreach ( array_slice( (array) $items, 0, 600 ) as $it ) {
			$title = sanitize_text_field( mb_substr( (string) ( isset( $it['title'] ) ? $it['title'] : '' ), 0, 200 ) );
			$text  = sanitize_textarea_field( mb_substr( (string) ( isset( $it['text'] ) ? $it['text'] : '' ), 0, 8000 ) );
			if ( '' === trim( $title . $text ) ) {
				continue;
			}
			$mode  = isset( $it['mode'] ) && in_array( $it['mode'], array( 'law', 'cyber', 'all' ), true ) ? $it['mode'] : 'all';
			$type  = isset( $it['type'] ) && 'qa' === $it['type'] ? 'qa' : 'fact';
			$q     = sanitize_textarea_field( mb_substr( (string) ( isset( $it['q'] ) ? $it['q'] : '' ), 0, 2000 ) );
			$out[] = array( 'id' => ! empty( $it['id'] ) ? sanitize_key( $it['id'] ) : substr( md5( $title . $q . microtime() ), 0, 10 ), 'type' => $type, 'title' => $title, 'q' => $q, 'text' => $text, 'mode' => $mode, 'on' => ! empty( $it['on'] ) );
		}
		update_option( 'alashlaw_ai_kb', $out, false );
		return $out;
	}

	public static function t_log() {
		global $wpdb;
		return $wpdb->prefix . 'alash_log';
	}
	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( 'CREATE TABLE ' . self::t_log() . " (
			id varchar(40) NOT NULL,
			ts datetime NOT NULL,
			mode varchar(10) NOT NULL DEFAULT 'law',
			lang varchar(4) NOT NULL DEFAULT 'kz',
			q text NOT NULL,
			reply mediumtext NOT NULL,
			sources text NULL,
			model varchar(60) NOT NULL DEFAULT '',
			rating tinyint(4) NOT NULL DEFAULT 0,
			review varchar(10) NOT NULL DEFAULT '',
			note text NULL,
			who varchar(64) NOT NULL DEFAULT '',
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			KEY ts (ts),
			KEY mode (mode)
		) " . $wpdb->get_charset_collate() . ';' );
		/* v2: устаревшие модели больше не выдаются новым пользователям — включаем автовыбор */
		$o = (array) get_option( self::OPT, array() );
		if ( isset( $o['model'] ) && preg_match( '/^gemini-(1|2|3\.0|3\.1)/', $o['model'] ) ) {
			$o['model'] = '';
			update_option( self::OPT, $o, false );
		}
		delete_option( 'alashlaw_ai_model_ok' );
		update_option( 'alashlaw_ai_db', self::DBV, false );
	}
	public static function maybe_upgrade() {
		if ( get_option( 'alashlaw_ai_db' ) !== self::DBV ) {
			self::install();
		}
	}
	public static function log( $row ) {
		global $wpdb;
		$wpdb->insert( self::t_log(), $row ); // phpcs:ignore WordPress.DB
		if ( 1 === wp_rand( 1, 50 ) ) {
			$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . self::t_log() . ' WHERE ts < %s', gmdate( 'Y-m-d H:i:s', time() - max( 7, (int) self::get()['keep_days'] ) * DAY_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB
		}
	}
	/** Обезличенный код устройства: IP не хранится. */
	public static function who() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		return substr( hash_hmac( 'sha256', $ip, wp_salt( 'auth' ) ), 0, 32 );
	}
}
