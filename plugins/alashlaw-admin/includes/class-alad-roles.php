<?php
/**
 * Роли и права (ТЗ п. 4.4) и журнал действий администраторов.
 *   Super Admin       — администратор WordPress (все права, пользователи и роли)
 *   Администратор     — alash_admin: всё, кроме управления пользователями
 *   Модератор         — alash_moderator: проверка диалогов ИИ
 *   Контент‑менеджер  — alash_content: база законов, новости
 *   Аналитик          — alash_analyst: статистика
 */
defined( 'ABSPATH' ) || exit;

class ALAD_Roles {

	const DBV = '2';

	public static function caps() {
		return array(
			'alash_admin'     => array( 'alash_panel', 'alash_stats', 'alash_moderate', 'alash_content', 'alash_ai', 'alash_users', 'alash_site' ),
			'alash_manager'   => array( 'alash_panel', 'alash_stats', 'alash_moderate', 'alash_content' ),
			'alash_moderator' => array( 'alash_panel', 'alash_moderate' ),
			'alash_content'   => array( 'alash_panel', 'alash_content' ),
			'alash_analyst'   => array( 'alash_panel', 'alash_stats' ),
		);
	}
	public static function names() {
		return array( 'administrator' => 'Владелец', 'alash_admin' => 'Администратор', 'alash_manager' => 'Менеджер', 'alash_moderator' => 'Модератор', 'alash_content' => 'Контент‑менеджер', 'alash_analyst' => 'Аналитик', 'subscriber' => 'Пользователь' );
	}
	/** Направления команды (отделы) */
	public static function groups() {
		return array( 'dev' => 'Разработчики сайта', 'video' => 'Видеомейкеры', 'debate' => 'Дебат' );
	}
	/** Что может каждая роль — показывается в разделе «Команда». */
	public static function about() {
		return array(
			'alash_admin'   => 'Всё в приложении: сайт, блог, законы, диалоги, ИИ, команда (может назначать администраторов и менеджеров), журнал. Без доступа к консоли WordPress.',
			'alash_manager' => 'Блог и новости, база законов, диалоги с ИИ (проверка ответов), статистика.',
		);
	}

	public static function install() {
		$names = self::names();
		foreach ( self::caps() as $role => $caps ) {
			remove_role( $role );
			add_role( $role, 'ALASHLAW: ' . $names[ $role ], array_merge( array( 'read' => true ), array_fill_keys( $caps, true ) ) );
		}
		$admin = get_role( 'administrator' );
		if ( $admin ) {
			foreach ( array( 'alash_panel', 'alash_stats', 'alash_moderate', 'alash_content', 'alash_ai', 'alash_users', 'alash_site' ) as $c ) {
				$admin->add_cap( $c );
			}
		}
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( 'CREATE TABLE ' . self::t_audit() . ' (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			ts datetime NOT NULL,
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			action varchar(60) NOT NULL,
			detail text NULL,
			PRIMARY KEY  (id),
			KEY ts (ts)
		) ' . $wpdb->get_charset_collate() . ';' );
		update_option( 'alashlaw_admin_db', self::DBV, false );
	}
	public static function maybe_upgrade() {
		if ( get_option( 'alashlaw_admin_db' ) !== self::DBV ) {
			self::install();
		}
	}
	public static function t_audit() {
		global $wpdb;
		return $wpdb->prefix . 'alash_audit';
	}
	/** Запись в журнал действий (вызывается через do_action('alashlaw_audit', 'действие', [...])). */
	public static function audit( $action, $detail = array() ) {
		global $wpdb;
		$wpdb->insert( self::t_audit(), array( 'ts' => current_time( 'mysql' ), 'user_id' => get_current_user_id(), 'action' => substr( sanitize_key( str_replace( '.', '_', $action ) ), 0, 60 ), 'detail' => wp_json_encode( $detail, JSON_UNESCAPED_UNICODE ) ) ); // phpcs:ignore WordPress.DB
	}
	public static function role_of( $user ) {
		foreach ( array_keys( self::names() ) as $r ) {
			if ( in_array( $r, (array) $user->roles, true ) ) {
				return $r;
			}
		}
		return 'subscriber';
	}
}
