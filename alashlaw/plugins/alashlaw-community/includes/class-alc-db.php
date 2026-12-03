<?php
/**
 * Хранилище ленты: посты и ответы ({prefix}alash_threads), лайки, жалобы.
 */
defined( 'ABSPATH' ) || exit;

class ALC_DB {

	const DBV = '2';

	public static function t( $n ) {
		global $wpdb;
		return $wpdb->prefix . 'alash_' . $n;
	}
	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$c = $wpdb->get_charset_collate();
		dbDelta( 'CREATE TABLE ' . self::t( 'threads' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			user_id bigint(20) unsigned NOT NULL,
			parent_id bigint(20) unsigned NOT NULL DEFAULT 0,
			body text NOT NULL,
			topic varchar(30) NOT NULL DEFAULT '',
			anon tinyint(1) NOT NULL DEFAULT 0,
			status varchar(12) NOT NULL DEFAULT 'publish',
			likes int(11) NOT NULL DEFAULT 0,
			replies int(11) NOT NULL DEFAULT 0,
			reports int(11) NOT NULL DEFAULT 0,
			images text NULL,
			created datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY parent (parent_id, status),
			KEY user (user_id),
			KEY created (created)
		) $c;" );
		dbDelta( 'CREATE TABLE ' . self::t( 'thread_likes' ) . " (
			thread_id bigint(20) unsigned NOT NULL,
			user_id bigint(20) unsigned NOT NULL,
			PRIMARY KEY  (thread_id, user_id)
		) $c;" );
		dbDelta( 'CREATE TABLE ' . self::t( 'thread_reports' ) . " (
			thread_id bigint(20) unsigned NOT NULL,
			user_id bigint(20) unsigned NOT NULL,
			reason varchar(200) NOT NULL DEFAULT '',
			created datetime NOT NULL,
			PRIMARY KEY  (thread_id, user_id)
		) $c;" );
		/* v2: публикация всегда сразу — всё, что ждало проверки, публикуем; премодерация и автоскрытие выключены */
		$wpdb->query( 'UPDATE ' . self::t( 'threads' ) . " SET status = 'publish' WHERE status = 'pending'" ); // phpcs:ignore WordPress.DB
		$s = (array) get_option( 'alashlaw_community', array() );
		$s['premod'] = 0;
		$s['reports_hide'] = 0;
		update_option( 'alashlaw_community', $s, false );
		update_option( 'alashlaw_community_db', self::DBV, false );
	}
	public static function maybe_upgrade() {
		if ( get_option( 'alashlaw_community_db' ) !== self::DBV ) {
			self::install();
		}
	}
	public static function settings() {
		return wp_parse_args( (array) get_option( 'alashlaw_community', array() ), array( 'premod' => 0, 'words' => '', 'reports_hide' => 0, 'on' => 1 ) );
	}
}
