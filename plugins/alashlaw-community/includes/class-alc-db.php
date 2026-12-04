<?php
/**
 * Хранилище ленты: посты и ответы ({prefix}alash_threads), лайки, жалобы.
 */
defined( 'ABSPATH' ) || exit;

class ALC_DB {

	const DBV = '5';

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
			reply_to bigint(20) unsigned NOT NULL DEFAULT 0,
			body text NOT NULL,
			topic varchar(30) NOT NULL DEFAULT '',
			anon tinyint(1) NOT NULL DEFAULT 0,
			status varchar(12) NOT NULL DEFAULT 'publish',
			likes int(11) NOT NULL DEFAULT 0,
			replies int(11) NOT NULL DEFAULT 0,
			reports int(11) NOT NULL DEFAULT 0,
			images text NULL,
			files text NULL,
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
		/* v4: подписки (кто на кого подписан); взаимная подписка — «друзья» */
		dbDelta( 'CREATE TABLE ' . self::t( 'follows' ) . " (
			follower_id bigint(20) unsigned NOT NULL,
			user_id bigint(20) unsigned NOT NULL,
			created datetime NOT NULL,
			PRIMARY KEY  (follower_id, user_id),
			KEY user (user_id)
		) $c;" );
		/* v5: личные сообщения между друзьями */
		dbDelta( 'CREATE TABLE ' . self::t( 'dm' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			from_id bigint(20) unsigned NOT NULL,
			to_id bigint(20) unsigned NOT NULL,
			body text NOT NULL,
			images text NULL,
			seen tinyint(1) NOT NULL DEFAULT 0,
			created datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY pair (from_id, to_id),
			KEY inbox (to_id, seen)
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
	/** Самопроверка: таблица есть и все колонки на месте; иначе — создать/добавить. @return string[] проблемы */
	public static function repair() {
		global $wpdb;
		$t    = self::t( 'threads' );
		$have = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $t ) ) === $t;
		$out  = array();
		if ( ! $have ) {
			$out[] = 'таблица ' . $t . ' отсутствовала — создана';
		}
		self::install();
		$cols = $have || $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $t ) ) === $t ? $wpdb->get_col( "SHOW COLUMNS FROM $t", 0 ) : array(); // phpcs:ignore WordPress.DB
		foreach ( array( 'images' => 'text NULL', 'files' => 'text NULL', 'topic' => "varchar(30) NOT NULL DEFAULT ''", 'anon' => 'tinyint(1) NOT NULL DEFAULT 0', 'reports' => 'int(11) NOT NULL DEFAULT 0', 'likes' => 'int(11) NOT NULL DEFAULT 0', 'replies' => 'int(11) NOT NULL DEFAULT 0', 'reply_to' => 'bigint(20) unsigned NOT NULL DEFAULT 0' ) as $c => $def ) {
			if ( $cols && ! in_array( $c, $cols, true ) ) {
				$wpdb->query( "ALTER TABLE $t ADD $c $def" ); // phpcs:ignore WordPress.DB
				$out[] = 'добавлена колонка ' . $c;
			}
		}
		return $out;
	}
	public static function status() {
		global $wpdb;
		$t    = self::t( 'threads' );
		$have = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $t ) ) === $t;
		$cols = $have ? $wpdb->get_col( "SHOW COLUMNS FROM $t", 0 ) : array(); // phpcs:ignore WordPress.DB
		return array(
			'table'     => $have,
			'columns'   => $cols,
			'missing'   => $have ? array_values( array_diff( array( 'id', 'user_id', 'parent_id', 'body', 'status', 'images', 'files', 'topic', 'anon', 'reports', 'created' ), $cols ) ) : array(),
			'posts'     => $have ? (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t WHERE parent_id = 0" ) : 0, // phpcs:ignore WordPress.DB
			'published' => $have ? (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t WHERE parent_id = 0 AND status = 'publish'" ) : 0, // phpcs:ignore WordPress.DB
			'db'        => self::DBV . ' / ' . get_option( 'alashlaw_community_db' ),
			'lastError' => (string) get_option( 'alashlaw_community_last_error', '' ),
		);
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
