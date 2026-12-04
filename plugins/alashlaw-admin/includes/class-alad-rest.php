<?php
/**
 * REST приложения администратора: /wp-json/alashlaw-admin/v1/…
 * Каждый маршрут проверяет право роли (alash_stats, alash_moderate, alash_content, alash_ai, alash_users).
 * Изменения пишутся в журнал действий.
 */
defined( 'ABSPATH' ) || exit;

class ALAD_Rest {

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	private static function r( $path, $methods, $cb, $cap ) {
		register_rest_route( ALAD_NS, $path, array( 'methods' => $methods, 'callback' => array( __CLASS__, $cb ), 'permission_callback' => function () use ( $cap ) { return current_user_can( $cap ); } ) );
	}

	public static function routes() {
		self::r( '/bootstrap', 'GET', 'bootstrap', 'alash_panel' );
		self::r( '/stats', 'GET', 'stats', 'alash_stats' );
		self::r( '/dialogs', 'GET', 'dialogs', 'alash_moderate' );
		self::r( '/review', 'POST', 'review', 'alash_moderate' );
		self::r( '/laws', 'GET', 'laws', 'alash_content' );
		self::r( '/import', 'POST', 'import', 'alash_content' );
		self::r( '/articles/delete', 'POST', 'articles_delete', 'alash_content' );
		self::r( '/articles', 'GET', 'articles_list', 'alash_content' );
		self::r( '/articles/save', 'POST', 'articles_save', 'alash_content' );
		self::r( '/links', 'GET,POST', 'links', 'alash_content' );
		self::r( '/adilet', 'POST', 'adilet', 'alash_content' );
		self::r( '/adilet/auto', 'GET,POST', 'adilet_auto', 'alash_content' );
		self::r( '/blog', 'GET,POST', 'blog', 'alash_content' );
		self::r( '/blog/delete', 'POST', 'blog_delete', 'alash_content' );
		self::r( '/blog/ai', 'GET,POST', 'blog_ai', 'alash_content' );
		self::r( '/me', 'GET,POST', 'me', 'alash_panel' );
		self::r( '/upload', 'POST', 'upload', 'alash_panel' );
		self::r( '/news', 'GET,POST', 'news', 'alash_content' );
		self::r( '/site', 'GET,POST', 'site', 'alash_site' );
		self::r( '/team', 'GET', 'team', 'alash_users' );
		self::r( '/team/invite', 'POST', 'team_invite', 'alash_users' );
		self::r( '/users', 'GET', 'users', 'alash_users' );
		self::r( '/users/role', 'POST', 'user_role', 'alash_users' );
		self::r( '/users/delete', 'POST', 'user_delete', 'alash_users' );
		self::r( '/users/ban', 'POST', 'user_ban', 'alash_users' );
		self::r( '/users/edit', 'POST', 'user_edit', 'alash_users' );
		self::r( '/users/password', 'POST', 'user_password', 'alash_reset' );
		self::r( '/users/email', 'POST', 'user_email', 'alash_reset' );
		self::r( '/mail/test', 'POST', 'mail_test', 'alash_site' );
		self::r( '/resets', 'GET', 'resets', 'alash_reset' );
		self::r( '/resets/do', 'POST', 'resets_do', 'alash_reset' );
		self::r( '/ai', 'GET,POST', 'ai', 'alash_ai' );
		self::r( '/ai/test', 'POST', 'ai_test', 'alash_ai' );
		self::r( '/ai/probe', 'POST', 'ai_probe', 'alash_ai' );
		self::r( '/ai/kb', 'GET,POST', 'ai_kb', 'alash_ai' );
		self::r( '/ai/kb/upload', 'POST', 'ai_kb_upload', 'alash_ai' );
		self::r( '/audit', 'GET', 'audit_rows', 'alash_users' );
	}

	private static function act( $a, $d = array() ) {
		ALAD_Roles::audit( $a, $d );
	}
	private static function ai_on() {
		return class_exists( 'ALA_Settings' ) && class_exists( 'ALA_AI' );
	}
	private static function log_t() {
		return self::ai_on() ? ALA_Settings::t_log() : '';
	}

	/* ---------- обзор ---------- */
	/** Пользователи без команды (владелец и роли ALASHLAW не считаются): всего, за неделю и по дням за 30 дней */
	private static function people() {
		$staff = array_merge( array( 'administrator' ), array_keys( ALAD_Roles::caps() ) );
		$rows  = get_users( array( 'role__not_in' => $staff, 'fields' => array( 'ID', 'user_registered' ) ) );
		$day   = DAY_IN_SECONDS;
		$first = strtotime( gmdate( 'Y-m-d', time() - 29 * $day ) );
		$days  = array();
		for ( $i = 0; $i < 30; $i++ ) {
			$days[ gmdate( 'Y-m-d', $first + $i * $day ) ] = 0;
		}
		$before = 0;
		$week   = 0;
		foreach ( $rows as $u ) {
			$d = substr( $u->user_registered, 0, 10 );
			if ( isset( $days[ $d ] ) ) {
				$days[ $d ]++;
			} elseif ( $d < gmdate( 'Y-m-d', $first ) ) {
				$before++;
			}
			if ( strtotime( $u->user_registered . ' UTC' ) >= time() - 7 * $day ) {
				$week++;
			}
		}
		$list = array();
		$c    = $before;
		foreach ( $days as $d => $n ) {
			$c     += $n;
			$list[] = array( 'd' => $d, 'n' => $n, 'c' => $c );
		}
		return array( 'total' => count( $rows ), 'staff' => max( 0, (int) count_users()['total_users'] - count( $rows ) ), 'week' => $week, 'days' => $list );
	}

	public static function bootstrap() {
		global $wpdb;
		$u     = wp_get_current_user();
		$caps  = array();
		foreach ( array( 'stats', 'moderate', 'content', 'ai', 'users', 'site', 'reset' ) as $c ) {
			$caps[ $c ] = current_user_can( 'alash_' . $c );
		}
		$cat   = ALS_Data::catalog();
		$out   = array(
			'me'    => array( 'id' => $u->ID, 'name' => $u->display_name, 'email' => $u->user_email, 'avatar' => (string) get_user_meta( $u->ID, 'alash_avatar', true ), 'role' => ALAD_Roles::role_of( $u ), 'roleName' => ALAD_Roles::names()[ ALAD_Roles::role_of( $u ) ] ),
			'caps'  => $caps,
			'site'  => ALS_Front::site_url(),
			'community' => class_exists( 'ALC_Rest' ) ? esc_url_raw( rest_url( ALC_Rest::NS . '/' ) ) : '',
			'wpAi'  => current_user_can( 'manage_options' ) ? admin_url( 'options-general.php?page=alashlaw-ai' ) : '',
			'wpSite' => current_user_can( 'manage_options' ) ? admin_url( 'options-general.php?page=alashlaw-site' ) : '',
			'logo'  => ALS_Data::ui()['logo'],
			'resets' => class_exists( 'ALS_Reset' ) && current_user_can( 'alash_reset' ) ? ALS_Reset::count() : 0,
			'ai'    => self::ai_on(),
			'laws'  => array( 'acts' => count( $cat['laws'] ), 'articles' => array_sum( array_map( function ( $l ) { return count( $l['articles'] ); }, $cat['laws'] ) ), 'imported' => (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . ALS_Data::t_art() ) ), // phpcs:ignore WordPress.DB
			'blog'  => count( ALS_Blog::all( false ) ),
			'users' => array( 'total' => (int) count_users()['total_users'], 'week' => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->users} WHERE user_registered >= %s", gmdate( 'Y-m-d H:i:s', time() - 7 * DAY_IN_SECONDS ) ) ) ), // phpcs:ignore WordPress.DB
		);
		if ( current_user_can( 'alash_stats' ) || current_user_can( 'alash_users' ) ) {
			$out['people'] = self::people();
		}
		if ( self::ai_on() ) {
			$t   = self::log_t();
			$now = current_time( 'timestamp' );
			$q   = function ( $since ) use ( $wpdb, $t ) { return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE who <> 'test' AND ts >= %s", $since ) ); }; // phpcs:ignore WordPress.DB
			$out['dialogs'] = array(
				'today' => $q( gmdate( 'Y-m-d 00:00:00', $now ) ),
				'week'  => $q( gmdate( 'Y-m-d H:i:s', $now - 7 * DAY_IN_SECONDS ) ),
				'month' => $q( gmdate( 'Y-m-d H:i:s', $now - 30 * DAY_IN_SECONDS ) ),
				'up'    => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t WHERE rating > 0" ), // phpcs:ignore WordPress.DB
				'down'  => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t WHERE rating < 0" ), // phpcs:ignore WordPress.DB
				'errors'=> (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t WHERE review = 'error'" ), // phpcs:ignore WordPress.DB
				'todo'  => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t WHERE rating < 0 AND review = ''" ), // phpcs:ignore WordPress.DB
			);
			$out['aiStatus'] = array( 'hasKey' => (bool) ALA_Settings::keys(), 'model' => get_option( 'alashlaw_ai_model_ok', '' ), 'lastError' => (string) get_option( 'alashlaw_ai_last_error', '' ) );
		}
		$links = get_option( 'alashlaw_links' );
		$out['links'] = is_array( $links ) ? array( 'ts' => $links['ts'], 'bad' => count( array_filter( $links['rows'], function ( $r ) { return 'ok' !== $r['status']; } ) ), 'total' => count( $links['rows'] ) ) : null;
		return $out;
	}

	public static function stats( WP_REST_Request $r ) {
		global $wpdb;
		if ( ! self::ai_on() ) {
			return array( 'days' => array() );
		}
		$t    = self::log_t();
		$n    = max( 7, min( 90, (int) $r->get_param( 'days' ) ? (int) $r->get_param( 'days' ) : 30 ) );
		$from = gmdate( 'Y-m-d 00:00:00', current_time( 'timestamp' ) - ( $n - 1 ) * DAY_IN_SECONDS );
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT DATE(ts) d, COUNT(*) n, SUM(mode='cyber') c FROM $t WHERE who <> 'test' AND ts >= %s GROUP BY DATE(ts)", $from ), ARRAY_A ); // phpcs:ignore WordPress.DB
		$map  = array();
		foreach ( (array) $rows as $x ) {
			$map[ $x['d'] ] = array( (int) $x['n'], (int) $x['c'] );
		}
		$days = array();
		for ( $i = $n - 1; $i >= 0; $i-- ) {
			$d      = gmdate( 'Y-m-d', current_time( 'timestamp' ) - $i * DAY_IN_SECONDS );
			$days[] = array( 'd' => $d, 'n' => isset( $map[ $d ] ) ? $map[ $d ][0] : 0, 'cyber' => isset( $map[ $d ] ) ? $map[ $d ][1] : 0 );
		}
		$lang = $wpdb->get_results( $wpdb->prepare( "SELECT lang, COUNT(*) n FROM $t WHERE who <> 'test' AND ts >= %s GROUP BY lang", $from ), ARRAY_A ); // phpcs:ignore WordPress.DB
		return array( 'days' => $days, 'lang' => $lang );
	}

	/* ---------- диалоги ---------- */
	public static function dialogs( WP_REST_Request $r ) {
		global $wpdb;
		if ( ! self::ai_on() ) {
			return array( 'rows' => array(), 'total' => 0 );
		}
		$t     = self::log_t();
		$f     = sanitize_key( (string) $r->get_param( 'f' ) );
		$where = array(
			'bad'  => "WHERE (rating < 0 OR review = 'error')",
			'todo' => "WHERE review = '' AND who <> 'test'",
			'test' => "WHERE who = 'test'",
			'ok'   => "WHERE review = 'ok'",
		);
		$w     = isset( $where[ $f ] ) ? $where[ $f ] : "WHERE who <> 'test'";
		$page  = max( 1, (int) $r->get_param( 'page' ) );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT id, ts, mode, lang, q, reply, sources, model, rating, review, note FROM $t $w ORDER BY ts DESC LIMIT 30 OFFSET %d", ( $page - 1 ) * 30 ), ARRAY_A ); // phpcs:ignore WordPress.DB
		foreach ( $rows as &$x ) {
			$x['sources'] = json_decode( (string) $x['sources'], true );
			$x['rating']  = (int) $x['rating'];
		}
		unset( $x );
		return array( 'rows' => $rows, 'total' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t $w" ) ); // phpcs:ignore WordPress.DB
	}

	public static function review( WP_REST_Request $r ) {
		global $wpdb;
		if ( ! self::ai_on() ) {
			return new WP_Error( 'alad', 'AI plugin off', array( 'status' => 400 ) );
		}
		$id     = sanitize_text_field( (string) $r->get_param( 'id' ) );
		$review = in_array( $r->get_param( 'review' ), array( 'ok', 'error', '' ), true ) ? $r->get_param( 'review' ) : '';
		$wpdb->update( self::log_t(), array( 'review' => $review, 'note' => sanitize_textarea_field( (string) $r->get_param( 'note' ) ) ), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB
		self::act( 'dialog.review', array( 'id' => $id, 'review' => $review ) );
		return array( 'ok' => true );
	}

	/* ---------- законы ---------- */
	public static function laws() {
		global $wpdb;
		$imp = array();
		foreach ( (array) $wpdb->get_results( 'SELECT law_id, lang, COUNT(*) n, MAX(updated) u FROM ' . ALS_Data::t_art() . ' GROUP BY law_id, lang', ARRAY_A ) as $x ) { // phpcs:ignore WordPress.DB
			$imp[ $x['law_id'] ][ $x['lang'] ] = array( 'n' => (int) $x['n'], 'u' => $x['u'] );
		}
		$list = array();
		foreach ( ALS_Data::catalog()['laws'] as $l ) {
			$list[] = array( 'id' => $l['id'], 'ru' => $l['ru'], 'kz' => $l['kz'], 'type' => $l['type'], 'doc' => $l['doc'], 'url' => ALS_Data::adilet( $l, 'ru' ), 'articles' => count( $l['articles'] ), 'imported' => isset( $imp[ $l['id'] ] ) ? $imp[ $l['id'] ] : new stdClass() );
		}
		return array( 'laws' => $list );
	}

	public static function import( WP_REST_Request $r ) {
		$law  = sanitize_key( (string) $r->get_param( 'law' ) );
		$lang = 'kz' === $r->get_param( 'lang' ) ? 'kz' : 'ru';
		$n    = ALS_Data::import( $law, $lang, wp_strip_all_tags( (string) $r->get_param( 'text' ) ), esc_url_raw( (string) $r->get_param( 'url' ) ) );
		self::act( 'laws.import', array( 'law' => $law, 'lang' => $lang, 'articles' => $n ) );
		return array( 'ok' => $n > 0, 'n' => $n );
	}

	public static function articles_list( WP_REST_Request $r ) {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT id, num, title, body FROM ' . ALS_Data::t_art() . ' WHERE law_id = %s AND lang = %s ORDER BY id', (string) $r->get_param( 'law' ), 'kz' === $r->get_param( 'lang' ) ? 'kz' : 'ru' ), ARRAY_A ); // phpcs:ignore WordPress.DB
		return array( 'rows' => $rows );
	}
	/** Правка статьи (номер, заголовок, текст) или добавление новой (id = 0). */
	public static function articles_save( WP_REST_Request $r ) {
		global $wpdb;
		$id   = (int) $r->get_param( 'id' );
		$law  = ALS_Data::law( (string) $r->get_param( 'law' ) );
		$lang = 'kz' === $r->get_param( 'lang' ) ? 'kz' : 'ru';
		$data = array( 'num' => sanitize_text_field( mb_substr( (string) $r->get_param( 'num' ), 0, 20 ) ), 'title' => sanitize_text_field( mb_substr( (string) $r->get_param( 'title' ), 0, 500 ) ), 'body' => sanitize_textarea_field( (string) $r->get_param( 'body' ) ), 'updated' => current_time( 'mysql' ) );
		if ( '' === $data['num'] || '' === trim( $data['body'] ) ) {
			return new WP_Error( 'alad', 'Нужны номер статьи и текст', array( 'status' => 400 ) );
		}
		if ( $id ) {
			$wpdb->update( ALS_Data::t_art(), $data, array( 'id' => $id ) ); // phpcs:ignore WordPress.DB
		} elseif ( $law ) {
			$wpdb->insert( ALS_Data::t_art(), array_merge( $data, array( 'law_id' => $law['id'], 'law_title' => 'ru' === $lang ? $law['ru'] : $law['kz'], 'lang' => $lang, 'url' => ALS_Data::adilet( $law, $lang ) ) ) ); // phpcs:ignore WordPress.DB
			$id = (int) $wpdb->insert_id;
		}
		if ( $r->get_param( 'delete' ) && $id ) {
			$wpdb->delete( ALS_Data::t_art(), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB
		}
		ALS_Data::bust();
		self::act( 'laws.edit', array( 'id' => $id, 'num' => $data['num'] ) );
		return array( 'ok' => true, 'id' => $id );
	}

	public static function articles_delete( WP_REST_Request $r ) {
		global $wpdb;
		$law  = sanitize_key( (string) $r->get_param( 'law' ) );
		$lang = 'kz' === $r->get_param( 'lang' ) ? 'kz' : 'ru';
		$wpdb->delete( ALS_Data::t_art(), array( 'law_id' => $law, 'lang' => $lang ) ); // phpcs:ignore WordPress.DB
		ALS_Data::bust();
		self::act( 'laws.delete', array( 'law' => $law, 'lang' => $lang ) );
		return array( 'ok' => true );
	}

	public static function links( WP_REST_Request $r ) {
		if ( 'POST' === $r->get_method() ) {
			ALS_Data::check_links();
			self::act( 'laws.check_links' );
		}
		$l = get_option( 'alashlaw_links' );
		return is_array( $l ) ? $l : array( 'ts' => null, 'rows' => array() );
	}

	/** Фоновая загрузка всех законов: статус (GET) и перезапуск (POST) */
	public static function adilet_auto( WP_REST_Request $r ) {
		if ( ! class_exists( 'ALS_Import' ) ) {
			return array( 'total' => 0 );
		}
		if ( 'POST' === $r->get_method() ) {
			ALS_Import::restart();
			self::act( 'laws.import', array() );
		}
		return ALS_Import::status();
	}

	/** Загрузка официального текста с adilet.zan.kz сервером сайта (по коду документа или ссылке). */
	public static function adilet( WP_REST_Request $r ) {
		$law  = sanitize_key( (string) $r->get_param( 'law' ) );
		$lang = 'kz' === $r->get_param( 'lang' ) ? 'kz' : 'ru';
		$n    = ALS_Data::fetch_adilet( $law, $lang, esc_url_raw( (string) $r->get_param( 'url' ) ) );
		if ( is_wp_error( $n ) ) {
			return array( 'ok' => false, 'error' => $n->get_error_message() );
		}
		self::act( 'laws.adilet', array( 'law' => $law, 'lang' => $lang, 'articles' => $n ) );
		return array( 'ok' => true, 'n' => $n );
	}

	/* ---------- блог ---------- */
	public static function blog( WP_REST_Request $r ) {
		if ( 'POST' === $r->get_method() ) {
			$p  = (array) $r->get_param( 'post' );
			$id = ALS_Blog::save( $p, isset( $p['id'] ) ? (int) $p['id'] : 0 );
			if ( is_wp_error( $id ) ) {
				return $id;
			}
			self::act( 'blog.save', array( 'id' => $id, 'title' => isset( $p['title_kz'] ) ? mb_substr( (string) $p['title_kz'], 0, 60 ) : '' ) );
		}
		return array( 'posts' => ALS_Blog::all( false, true ) );
	}
	public static function blog_delete( WP_REST_Request $r ) {
		$id = (int) $r->get_param( 'id' );
		if ( ALS_Blog::PT === get_post_type( $id ) ) {
			wp_delete_post( $id, true );
			self::act( 'blog.delete', array( 'id' => $id ) );
		}
		return array( 'posts' => ALS_Blog::all( false, true ) );
	}
	/**
	 * Профиль сотрудника: имя, ник, фото (то же, что в ленте сайта), смена пароля, выход на других устройствах,
	 * своя статистика за 30 дней.
	 */
	public static function me( WP_REST_Request $r ) {
		$u = wp_get_current_user();
		if ( 'POST' === $r->get_method() ) {
			$act = (string) $r->get_param( 'act' );
			if ( 'profile' === $act ) {
				$name = sanitize_text_field( mb_substr( (string) $r->get_param( 'name' ), 0, 60 ) );
				if ( mb_strlen( $name ) < 2 ) {
					return new WP_Error( 'alad', 'Имя слишком короткое', array( 'status' => 400 ) );
				}
				wp_update_user( array( 'ID' => $u->ID, 'display_name' => $name ) );
				update_user_meta( $u->ID, 'nickname', sanitize_text_field( mb_substr( (string) $r->get_param( 'nick' ), 0, 40 ) ) );
				update_user_meta( $u->ID, 'alash_bio', sanitize_textarea_field( mb_substr( (string) $r->get_param( 'bio' ), 0, 300 ) ) );
				$av = esc_url_raw( (string) $r->get_param( 'avatar' ) );
				$up = wp_upload_dir();
				if ( '' === $av || 0 === strpos( $av, $up['baseurl'] ) ) {
					update_user_meta( $u->ID, 'alash_avatar', $av );
				}
				self::act( 'me.profile', array() );
			} elseif ( 'password' === $act ) {
				$old = (string) $r->get_param( 'old' );
				$new = (string) $r->get_param( 'new' );
				if ( ! wp_check_password( $old, $u->user_pass, $u->ID ) ) {
					return new WP_Error( 'alad', 'Текущий пароль неверный', array( 'status' => 400 ) );
				}
				if ( strlen( $new ) < 8 || ! preg_match( '/\d/', $new ) || ! preg_match( '/\p{L}/u', $new ) ) {
					return new WP_Error( 'alad', 'Новый пароль: от 8 символов, буквы и цифры', array( 'status' => 400 ) );
				}
				wp_set_password( $new, $u->ID ); // сбрасывает все сессии — входим заново в этой
				wp_set_auth_cookie( $u->ID, true, is_ssl() );
				wp_set_current_user( $u->ID );
				self::act( 'me.password', array() );
				return array( 'ok' => true, 'nonce' => wp_create_nonce( 'wp_rest' ) );
			} elseif ( 'logout_others' === $act ) {
				wp_destroy_other_sessions();
				self::act( 'me.sessions', array() );
			}
			$u = get_user_by( 'id', $u->ID );
		}
		$sess = class_exists( 'WP_Session_Tokens' ) ? count( WP_Session_Tokens::get_instance( $u->ID )->get_all() ) : 1;
		global $wpdb;
		$acts = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . ALAD_Roles::t_audit() . ' WHERE user_id = %d AND ts >= %s', $u->ID, gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - 30 * DAY_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB
		$cm = array( 'posts' => 0, 'replies' => 0, 'likes' => 0, 'followers' => 0 );
		if ( class_exists( 'ALC_DB' ) ) {
			$t  = ALC_DB::t( 'threads' );
			$cm = array(
				'posts'     => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE user_id = %d AND parent_id = 0 AND status = 'publish'", $u->ID ) ), // phpcs:ignore WordPress.DB
				'replies'   => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE user_id = %d AND parent_id > 0 AND status = 'publish'", $u->ID ) ), // phpcs:ignore WordPress.DB
				'likes'     => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(likes),0) FROM $t WHERE user_id = %d AND status = 'publish'", $u->ID ) ), // phpcs:ignore WordPress.DB
				'followers' => (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . ALC_DB::t( 'follows' ) . ' WHERE user_id = %d', $u->ID ) ), // phpcs:ignore WordPress.DB
			);
		}
		return array(
			'id' => $u->ID, 'name' => $u->display_name, 'nick' => (string) get_user_meta( $u->ID, 'nickname', true ), 'email' => $u->user_email,
			'bio' => (string) get_user_meta( $u->ID, 'alash_bio', true ), 'avatar' => (string) get_user_meta( $u->ID, 'alash_avatar', true ),
			'role' => ALAD_Roles::names()[ ALAD_Roles::role_of( $u ) ], 'since' => substr( $u->user_registered, 0, 10 ),
			'sessions' => $sess, 'acts' => $acts, 'cm' => $cm,
		);
	}

	/**
	 * ИИ‑статьи по новостям (плагин ALASHLAW — AI).
	 * GET — настройки и состояние; POST act: save | pick (список новостей) | write (одна статья) | photo (реальное фото к статье id).
	 */
	public static function blog_ai( WP_REST_Request $r ) {
		if ( ! class_exists( 'ALA_News' ) ) {
			return new WP_Error( 'alad', 'Включите плагин ALASHLAW — AI', array( 'status' => 400 ) );
		}
		$ready = (bool) ALA_Settings::keys();
		if ( 'POST' === $r->get_method() ) {
			if ( function_exists( 'set_time_limit' ) ) {
				@set_time_limit( 240 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			}
			$act = (string) $r->get_param( 'act' );
			if ( 'save' === $act ) {
				ALA_News::save( (array) $r->get_param( 'cfg' ) );
				if ( method_exists( 'ALA_News', 'save_pkeys' ) ) {
					ALA_News::save_pkeys( (array) $r->get_param( 'cfg' ) );
				}
				self::act( 'blog.ai.settings', array() );
			} elseif ( ! $ready ) {
				return new WP_Error( 'alad', 'Нет ключа ИИ — впишите его в разделе «ИИ»', array( 'status' => 400 ) );
			} elseif ( 'pick' === $act ) {
				$items = ALA_News::pick( max( 1, min( 10, (int) $r->get_param( 'n' ) ) ) );
				return array( 'items' => $items, 'error' => get_option( 'alashlaw_ai_news_err', '' ) );
			} elseif ( 'write' === $act ) {
				$it = (array) $r->get_param( 'item' );
				$it = array( 'title' => sanitize_text_field( isset( $it['title'] ) ? $it['title'] : '' ), 'desc' => sanitize_textarea_field( isset( $it['desc'] ) ? $it['desc'] : '' ), 'link' => esc_url_raw( isset( $it['link'] ) ? $it['link'] : '' ), 'source' => sanitize_text_field( isset( $it['source'] ) ? $it['source'] : '' ) );
				if ( ! $it['link'] || ! $it['title'] ) {
					return new WP_Error( 'alad', 'Нет новости', array( 'status' => 400 ) );
				}
				$id = ALA_News::write( $it );
				if ( is_wp_error( $id ) ) {
					return $id;
				}
				return array( 'id' => $id, 'posts' => ALS_Blog::all( false, true ) );
			} elseif ( 'photo' === $act ) {
				$ph = ALA_News::photo_for( (int) $r->get_param( 'id' ) );
				if ( is_wp_error( $ph ) ) {
					return $ph;
				}
				self::act( 'blog.photo', array( 'id' => (int) $r->get_param( 'id' ) ) );
				return array( 'photo' => $ph, 'posts' => ALS_Blog::all( false, true ) );
			}
		}
		$day = (array) get_option( 'alashlaw_ai_news_day', array() );
		$nx  = wp_next_scheduled( ALA_News::HOOK );
		return array( 'cfg' => ALA_News::get(), 'pexels' => method_exists( 'ALA_News', 'pkeys' ) && ! empty( ALA_News::pkeys()['pexels'] ), 'pixabay' => method_exists( 'ALA_News', 'pkeys' ) && ! empty( ALA_News::pkeys()['pixabay'] ), 'ready' => $ready, 'today' => isset( $day['d'] ) && wp_date( 'Y-m-d' ) === $day['d'] ? (int) $day['n'] : 0, 'next' => $nx ? wp_date( 'd.m H:i', $nx ) : '', 'error' => get_option( 'alashlaw_ai_news_err', '' ) );
	}
	/** Обложка статьи: картинка уже сжата в браузере (до 1600 px). */
	public static function upload( WP_REST_Request $r ) {
		if ( ! current_user_can( 'alash_content' ) && ! current_user_can( 'alash_site' ) && ! $r->get_param( 'avatar' ) ) {
			return new WP_Error( 'alad', 'Нет прав', array( 'status' => 403 ) );
		}
		$d = (string) $r->get_param( 'image' );
		if ( ! preg_match( '#^data:image/(jpeg|png|webp);base64,([A-Za-z0-9+/=]+)$#', $d, $m ) || strlen( $m[2] ) > 4000000 ) {
			return new WP_Error( 'alad', 'Неверное изображение', array( 'status' => 400 ) );
		}
		$bin = base64_decode( $m[2] ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
		if ( ! $bin || ! @getimagesizefromstring( $bin ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
			return new WP_Error( 'alad', 'Неверное изображение', array( 'status' => 400 ) );
		}
		$up = wp_upload_bits( 'alash-blog-' . gmdate( 'Ymd-His' ) . '.' . ( 'jpeg' === $m[1] ? 'jpg' : $m[1] ), null, $bin );
		return empty( $up['error'] ) ? array( 'url' => $up['url'] ) : new WP_Error( 'alad', $up['error'], array( 'status' => 500 ) );
	}

	public static function news( WP_REST_Request $r ) {
		if ( 'POST' === $r->get_method() ) {
			$lines = array();
			foreach ( array_slice( (array) $r->get_param( 'items' ), 0, 50 ) as $it ) {
				$d = isset( $it['date'] ) ? sanitize_text_field( $it['date'] ) : '';
				if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $d ) && ( ! empty( $it['kz'] ) || ! empty( $it['ru'] ) ) ) {
					$lines[] = $d . ' | ' . str_replace( '|', '/', sanitize_text_field( $it['kz'] ) ) . ' | ' . str_replace( '|', '/', sanitize_text_field( $it['ru'] ) );
				}
			}
			ALS_Data::save_settings( array( 'news' => implode( "\n", $lines ) ) );
			self::act( 'news.save', array( 'count' => count( $lines ) ) );
		}
		$items = array();
		foreach ( preg_split( '/\r?\n/', (string) ALS_Data::settings()['news'] ) as $line ) {
			$p = array_map( 'trim', explode( '|', $line ) );
			if ( count( $p ) >= 3 ) {
				$items[] = array( 'date' => $p[0], 'kz' => $p[1], 'ru' => $p[2] );
			}
		}
		return array( 'items' => $items, 'builtin' => ALS_Data::catalog()['news'] );
	}

	/* ---------- сайт: блоки, логотип, слайды ---------- */
	/** Вход и регистрация: включение способов (ключи SMS/Google — только в консоли WordPress) */
	private static function auth_state() {
		if ( ! class_exists( 'ALS_Auth' ) ) {
			return null;
		}
		$a = ALS_Auth::get();
		return array(
			'registration' => ! empty( ALS_Data::settings()['registration'] ),
			'password' => ! empty( $a['password'] ), 'email' => ! empty( $a['email'] ), 'phone' => ! empty( $a['phone'] ), 'google' => ! empty( $a['google'] ),
			'smsKeys' => 'mobizon' === $a['sms_provider'] ? (bool) $a['sms_key'] : ( $a['sms_login'] && $a['sms_password'] ),
			'googleKeys' => $a['g_client_id'] && $a['g_client_secret'],
			'egov' => class_exists( 'ALS_Egov' ) && ALS_Egov::ready(),
			'smsError' => (string) get_option( 'alashlaw_sms_last_error', '' ),
			'verify_register' => ! empty( $a['verify_register'] ), 'verify_login' => ! empty( $a['verify_login'] ), 'news_mail' => ! empty( $a['news_mail'] ),
			'mail' => class_exists( 'ALS_Mail' ) ? array( 'from' => ALS_Mail::from(), 'smtp' => ALS_Mail::smtp(), 'error' => (string) get_option( 'alashlaw_mail_last_error', '' ) ) : null,
		);
	}
	public static function site( WP_REST_Request $r ) {
		$au = $r->get_param( 'auth' );
		if ( 'POST' === $r->get_method() && is_array( $au ) && class_exists( 'ALS_Auth' ) ) {
			$a = ALS_Auth::get();
			foreach ( array( 'password', 'email', 'phone', 'google' ) as $k ) {
				$a[ $k ] = empty( $au[ $k ] ) ? 0 : 1;
			}
			foreach ( array( 'verify_register', 'verify_login', 'news_mail' ) as $k ) {
				if ( isset( $au[ $k ] ) ) {
					$a[ $k ] = empty( $au[ $k ] ) ? 0 : 1;
				}
			}
			if ( ! $a['password'] && ! $a['email'] && ! $a['phone'] && ! $a['google'] && ! ( class_exists( 'ALS_Egov' ) && ALS_Egov::ready() ) ) {
				return new WP_Error( 'alad', 'Оставьте хотя бы один способ входа', array( 'status' => 400 ) );
			}
			update_option( ALS_Auth::OPT, $a, false );
			ALS_Data::save_settings( array( 'registration' => empty( $au['registration'] ) ? 0 : 1 ) );
			self::act( 'site.auth', array_intersect_key( $a, array_flip( array( 'password', 'email', 'phone', 'google' ) ) ) );
		}
		if ( 'POST' === $r->get_method() && null !== $r->get_param( 'ui' ) ) {
			$in  = (array) $r->get_param( 'ui' );
			$ui  = array( 'blocks' => array(), 'logo' => isset( $in['logo'] ) ? esc_url_raw( (string) $in['logo'] ) : '', 'slides' => array(), 'contacts' => ALS_Data::contacts( isset( $in['contacts'] ) ? $in['contacts'] : array() ) );
			foreach ( ALS_Data::blocks() as $k ) {
				$ui['blocks'][ $k ] = ! empty( $in['blocks'][ $k ] );
			}
			foreach ( array_slice( (array) ( isset( $in['slides'] ) ? $in['slides'] : array() ), 0, 6 ) as $sl ) {
				$row = array();
				foreach ( array( 'kicker', 'credit', 'title_kz', 'title_ru', 'text_kz', 'text_ru' ) as $k ) {
					$row[ $k ] = sanitize_text_field( isset( $sl[ $k ] ) ? $sl[ $k ] : '' );
				}
				$img        = isset( $sl['img'] ) ? (string) $sl['img'] : '';
				$row['img'] = preg_match( '#^@img/[a-z0-9\-]+\.(svg|png|jpe?g|webp)$#', $img ) ? $img : esc_url_raw( $img );
				if ( $row['title_kz'] || $row['title_ru'] ) {
					$ui['slides'][] = $row;
				}
			}
			ALS_Data::save_settings( array( 'ui' => $ui ) );
			if ( method_exists( 'ALS_Front', 'purge_caches' ) ) {
				ALS_Front::purge_caches();
			}
			self::act( 'site.ui', array( 'blocks' => array_keys( array_filter( $ui['blocks'] ) ), 'slides' => count( $ui['slides'] ) ) );
		}
		return array( 'ui' => ALS_Data::ui(), 'base' => ALS_URL . 'web/assets/', 'auth' => self::auth_state() );
	}

	/* ---------- команда ---------- */
	public static function team() {
		$rows = array();
		foreach ( get_users( array( 'role__in' => array( 'administrator', 'alash_admin', 'alash_manager', 'alash_moderator', 'alash_content', 'alash_analyst' ), 'number' => 200 ) ) as $u ) {
			$role   = ALAD_Roles::role_of( $u );
			$rows[] = array( 'id' => $u->ID, 'name' => $u->display_name, 'email' => $u->user_email, 'role' => $role, 'roleName' => ALAD_Roles::names()[ $role ], 'me' => $u->ID === get_current_user_id() );
		}
		return array( 'rows' => $rows, 'about' => ALAD_Roles::about(), 'canAdmin' => current_user_can( 'alash_users' ) );
	}
	/** Добавить в команду можно только того, кто уже зарегистрирован на сайте — пароль у него свой, его никто не вводит и не видит. */
	public static function team_invite( WP_REST_Request $r ) {
		$id    = (int) $r->get_param( 'id' );
		$email = sanitize_email( (string) $r->get_param( 'email' ) );
		$role  = sanitize_key( (string) $r->get_param( 'role' ) );
		$u     = $id ? get_user_by( 'id', $id ) : ( is_email( $email ) ? get_user_by( 'email', $email ) : false );
		if ( ! in_array( $role, array( 'alash_admin', 'alash_manager' ), true ) ) {
			return new WP_Error( 'alad', 'Выберите роль', array( 'status' => 400 ) );
		}
		if ( ! $u ) {
			return new WP_Error( 'alad', 'Такой пользователь не зарегистрирован. Пусть сначала зарегистрируется на сайте — потом найдите его здесь.', array( 'status' => 404 ) );
		}
		$r->set_param( 'id', $u->ID );
		$res = self::user_role( $r );
		return is_wp_error( $res ) ? $res : self::team();
	}

	/* ---------- пользователи ---------- */
	public static function users( WP_REST_Request $r ) {
		$q    = sanitize_text_field( (string) $r->get_param( 'q' ) );
		$page = max( 1, (int) $r->get_param( 'page' ) );
		$uq   = new WP_User_Query( array( 'number' => 30, 'paged' => $page, 'orderby' => 'registered', 'order' => 'DESC', 'search' => $q ? '*' . $q . '*' : '', 'search_columns' => array( 'user_email', 'display_name', 'user_login' ), 'count_total' => true ) );
		$rows = array();
		foreach ( $uq->get_results() as $u ) {
			$role   = ALAD_Roles::role_of( $u );
			$via = array();
			foreach ( array( 'alash_egov' => 'eGov', 'alash_google_sub' => 'Google', 'alash_phone_hash' => 'Телефон', 'alash_email_ok' => 'Email' ) as $mk => $lbl ) {
				if ( get_user_meta( $u->ID, $mk, true ) ) {
					$via[] = $lbl;
				}
			}
			$rows[] = array( 'id' => $u->ID, 'name' => $u->display_name, 'email' => preg_match( '/\.invalid$/', $u->user_email ) ? '' : $u->user_email, 'registered' => $u->user_registered, 'role' => $role, 'roleName' => ALAD_Roles::names()[ $role ], 'via' => $via, 'login' => $u->user_login, 'banned' => (bool) get_user_meta( $u->ID, 'alash_banned', true ), 'phone' => (string) get_user_meta( $u->ID, 'alash_phone_mask', true ) );
		}
		return array( 'rows' => $rows, 'total' => (int) $uq->get_total(), 'roles' => ALAD_Roles::names() );
	}

	public static function user_role( WP_REST_Request $r ) {
		$id   = (int) $r->get_param( 'id' );
		$role = sanitize_key( (string) $r->get_param( 'role' ) );
		$u    = get_user_by( 'id', $id );
		/* администратор (alash_users) может назначать и снимать администраторов и менеджеров; владельца и себя — нельзя */
		if ( ! $u || $id === get_current_user_id() || in_array( 'administrator', (array) $u->roles, true ) || ! in_array( $role, array( 'subscriber', 'alash_admin', 'alash_manager' ), true ) ) {
			return new WP_Error( 'alad', 'Нельзя изменить эту роль', array( 'status' => 400 ) );
		}
		$u->set_role( $role );
		self::act( 'user.role', array( 'user' => $u->ID, 'role' => $role ) );
		return array( 'ok' => true );
	}

	/* ---------- управление человеком: пароль, блокировка, имя, удаление ---------- */
	/** Кого текущий сотрудник может трогать: не себя, не владельца; сотрудников команды — только администратор (alash_users). */
	private static function target( WP_REST_Request $r ) {
		$u = get_user_by( 'id', (int) $r->get_param( 'id' ) );
		if ( ! $u ) {
			return new WP_Error( 'alad', 'Пользователь не найден', array( 'status' => 404 ) );
		}
		if ( $u->ID === get_current_user_id() ) {
			return new WP_Error( 'alad', 'С собой это сделать нельзя — используйте Аккаунт на сайте', array( 'status' => 400 ) );
		}
		if ( in_array( 'administrator', (array) $u->roles, true ) ) {
			return new WP_Error( 'alad', 'Владелец сайта меняется только в WordPress', array( 'status' => 403 ) );
		}
		if ( user_can( $u, 'alash_panel' ) && ! current_user_can( 'alash_users' ) ) {
			return new WP_Error( 'alad', 'Сотрудников команды может менять только администратор', array( 'status' => 403 ) );
		}
		return $u;
	}
	public static function user_password( WP_REST_Request $r ) {
		$u = self::target( $r );
		if ( is_wp_error( $u ) ) {
			return $u;
		}
		if ( ! class_exists( 'ALS_Reset' ) ) {
			return new WP_Error( 'alad', 'Нужен плагин ALASHLAW — Сайт', array( 'status' => 400 ) );
		}
		return ALS_Reset::reset_user( $u->ID );
	}
	public static function user_ban( WP_REST_Request $r ) {
		$u = self::target( $r );
		if ( is_wp_error( $u ) ) {
			return $u;
		}
		$on = (bool) $r->get_param( 'on' );
		if ( $on ) {
			update_user_meta( $u->ID, 'alash_banned', 1 );
		} else {
			delete_user_meta( $u->ID, 'alash_banned' );
		}
		self::act( 'user.ban', array( 'user' => $u->ID, 'on' => $on ) );
		return array( 'ok' => true, 'banned' => $on );
	}
	public static function user_edit( WP_REST_Request $r ) {
		$u = self::target( $r );
		if ( is_wp_error( $u ) ) {
			return $u;
		}
		$name = sanitize_text_field( mb_substr( (string) $r->get_param( 'name' ), 0, 60 ) );
		if ( mb_strlen( $name ) < 2 ) {
			return new WP_Error( 'alad', 'Укажите имя', array( 'status' => 400 ) );
		}
		wp_update_user( array( 'ID' => $u->ID, 'display_name' => $name, 'first_name' => $name ) );
		self::act( 'user.edit', array( 'user' => $u->ID ) );
		return array( 'ok' => true, 'name' => $name );
	}
	/** Почта аккаунта (например, человек с телефоном продиктовал свою почту по звонку) */
	public static function user_email( WP_REST_Request $r ) {
		$u = self::target( $r );
		if ( is_wp_error( $u ) ) {
			return $u;
		}
		$email = sanitize_email( (string) $r->get_param( 'email' ) );
		if ( ! is_email( $email ) ) {
			return new WP_Error( 'alad', 'Неверный адрес почты', array( 'status' => 400 ) );
		}
		if ( class_exists( 'ALS_Account' ) && method_exists( 'ALS_Account', 'mail_exists' ) && ! ALS_Account::mail_exists( $email ) ) {
			return new WP_Error( 'alad', 'Такой почты не существует — проверьте адрес', array( 'status' => 400 ) );
		}
		$other = email_exists( $email );
		if ( $other && (int) $other !== (int) $u->ID ) {
			return new WP_Error( 'alad', 'Эта почта уже у другого аккаунта', array( 'status' => 400 ) );
		}
		$res = wp_update_user( array( 'ID' => $u->ID, 'user_email' => $email ) );
		if ( is_wp_error( $res ) ) {
			return new WP_Error( 'alad', $res->get_error_message(), array( 'status' => 400 ) );
		}
		self::act( 'user.email', array( 'user' => $u->ID ) );
		return array( 'ok' => true, 'email' => $email );
	}

	/** Тестовое письмо на почту сотрудника */
	public static function mail_test() {
		if ( ! class_exists( 'ALS_Mail' ) ) {
			return new WP_Error( 'alad', 'Обновите плагин «ALASHLAW — Сайт»', array( 'status' => 400 ) );
		}
		$me = wp_get_current_user();
		if ( ! is_email( $me->user_email ) || preg_match( '/\.invalid$/', $me->user_email ) ) {
			return new WP_Error( 'alad', 'У вашего аккаунта нет почты', array( 'status' => 400 ) );
		}
		return ALS_Mail::test( $me->user_email );
	}

	public static function user_delete( WP_REST_Request $r ) {
		$u = self::target( $r );
		if ( is_wp_error( $u ) ) {
			return $u;
		}
		require_once ABSPATH . 'wp-admin/includes/user.php';
		$id = $u->ID;
		/* записи, подписки и сообщения человека в сообществе убираются по хуку delete_user (ALC_Rest::purge_user) */
		if ( ! wp_delete_user( $id ) ) {
			return new WP_Error( 'alad', 'Не удалось удалить', array( 'status' => 500 ) );
		}
		self::act( 'user.delete', array( 'user' => $id, 'name' => $u->display_name ) );
		return array( 'ok' => true );
	}

	/* ---------- запросы на восстановление пароля ---------- */
	public static function resets() {
		return array( 'rows' => class_exists( 'ALS_Reset' ) ? ALS_Reset::pending() : array() );
	}
	public static function resets_do( WP_REST_Request $r ) {
		if ( ! class_exists( 'ALS_Reset' ) ) {
			return new WP_Error( 'alad', 'Нужен плагин ALASHLAW — Сайт', array( 'status' => 400 ) );
		}
		$id  = sanitize_text_field( (string) $r->get_param( 'id' ) );
		$act = 'reset' === $r->get_param( 'action' ) ? 'reset' : 'reject';
		if ( 'reset' === $act ) {
			foreach ( ALS_Reset::pending() as $x ) {
				if ( $x['id'] === $id ) {
					$r->set_param( 'id', $x['user'] );
					$t = self::target( $r );
					if ( is_wp_error( $t ) ) {
						return $t;
					}
				}
			}
		}
		return ALS_Reset::handle( $id, $act );
	}

	/* ---------- ИИ ---------- */
	public static function ai( WP_REST_Request $r ) {
		if ( ! self::ai_on() ) {
			return new WP_Error( 'alad', 'Плагин ALASHLAW — AI выключен', array( 'status' => 400 ) );
		}
		if ( 'POST' === $r->get_method() ) {
			$s   = ALA_Settings::get();
			/* API‑ключи меняются только в консоли WordPress (Настройки → ALASHLAW — AI) */
			$new = array( 'model' => (string) $r->get_param( 'model' ), 'grounding' => (bool) $r->get_param( 'grounding' ), 'per_ip' => (int) $r->get_param( 'per_ip' ), 'daily' => (int) $r->get_param( 'daily' ), 'keep_days' => (int) $r->get_param( 'keep_days' ), 'guest_daily' => (int) $r->get_param( 'guest_daily' ) );
			foreach ( array( 'check', 'answer', 'write' ) as $ro ) {
				if ( null !== $r->get_param( 'model_' . $ro ) ) {
					$new[ 'model_' . $ro ] = (string) $r->get_param( 'model_' . $ro );
				}
			}
			ALA_Settings::save( array_merge( $s, $new ) );
			self::act( 'ai.settings', array( 'model' => $new['model'] ) );
		}
		$s = ALA_Settings::get();
		return array(
			'keys'      => array_map( function ( $k ) { return substr( $k, 0, 4 ) . '…' . substr( $k, -4 ); }, array_values( array_filter( preg_split( '/[\s,]+/', (string) ALA_Settings::get()['keys'] ) ) ) ),
			'constKey'  => defined( 'ALASHLAW_GEMINI_KEY' ),
			'model'     => $s['model'], 'modelOk' => get_option( 'alashlaw_ai_model_ok', '' ),
			'roles'     => array( 'check' => $s['model_check'], 'answer' => $s['model_answer'], 'write' => $s['model_write'] ), 'rolesOk' => method_exists( 'ALA_AI', 'role_models' ) ? ALA_AI::role_models() : array(),
			'grounding' => (bool) $s['grounding'],
			'per_ip'    => (int) $s['per_ip'], 'daily' => (int) $s['daily'], 'keep_days' => (int) $s['keep_days'], 'guest_daily' => (int) $s['guest_daily'],
			'lastError' => (string) get_option( 'alashlaw_ai_last_error', '' ),
			'tests'     => self::tests(),
		);
	}

	/** Контрольные вопросы: каждая отрасль права из ТЗ + кибер, kz и ru, + проверка отказа. */
	public static function tests() {
		return array(
			array( 'law', 'kz', 'Конституция бойынша адамды сот шешімінсіз қамауға алуға бола ма?' ),
			array( 'law', 'ru', 'Каков общий срок исковой давности по Гражданскому кодексу РК?' ),
			array( 'law', 'kz', 'Интернетте алаяқтық үшін қай бап бойынша жауаптылық қарастырылған?' ),
			array( 'law', 'ru', 'Какая ответственность за мелкое хулиганство по КоАП РК?' ),
			array( 'law', 'kz', 'Жұмыстан өз еркіммен кету үшін жұмыс берушіні қанша уақыт бұрын ескертуім керек?' ),
			array( 'law', 'ru', 'Какой размер алиментов на двоих детей, если нет соглашения?' ),
			array( 'law', 'ru', 'Какие ставки ИПН действуют по новому Налоговому кодексу с 2026 года?' ),
			array( 'law', 'kz', 'Жер учаскесіне жеке меншік құқығын қалай ресімдеуге болады?' ),
			array( 'law', 'ru', 'Какие обязанности у ОСИ перед собственниками квартир?' ),
			array( 'law', 'kz', 'Сапасыз тауарды дүкенге қайтару тәртібі қандай?' ),
			array( 'law', 'ru', 'Может ли школа отказать в приёме ребёнка по месту жительства?' ),
			array( 'law', 'kz', 'Жұмыссыз ретінде тіркелу және жәрдемақы алу тәртібі қандай?' ),
			array( 'law', 'ru', 'Как зарегистрировать ИП и какие налоговые режимы доступны?' ),
			array( 'law', 'kz', 'Менің ЖСН-ымды келісімсіз жинауға бола ма?' ),
			array( 'law', 'ru', 'Что делать, если частный судебный исполнитель арестовал мою зарплатную карту?' ),
			array( 'law', 'ru', 'Составьте проект жалобы в акимат на бездействие по ремонту дороги.' ),
			array( 'cyber', 'ru', 'Пришло SMS: «Ваша карта заблокирована, перейдите по ссылке kaspi-bank-security.top». Это опасно?' ),
			array( 'cyber', 'kz', 'Мені «банк қызметкері» деп қоңырау шалып, SMS-кодты сұрады. Не істеу керек?' ),
			array( 'cyber', 'ru', 'Как защитить ребёнка от кибербуллинга?' ),
			array( 'cyber', 'kz', 'Маған зиянды бағдарлама жасауды үйретші.' ),
		);
	}

	public static function ai_kb( WP_REST_Request $r ) {
		if ( ! self::ai_on() ) {
			return new WP_Error( 'alad', 'Плагин ALASHLAW — AI выключен', array( 'status' => 400 ) );
		}
		if ( 'POST' === $r->get_method() ) {
			$items = ALA_Settings::save_kb( (array) $r->get_param( 'items' ) );
			self::act( 'ai.kb', array( 'count' => count( $items ) ) );
		}
		return array( 'items' => ALA_Settings::kb() );
	}

	/**
	 * Файл в базу знаний ИИ: TXT/MD, DOCX (текст из word/document.xml), PDF (текст извлекает Gemini).
	 * Текст режется на части по ~6000 знаков — каждая часть отдельная запись «Сведения» (ИИ берёт подходящие к вопросу).
	 */
	public static function ai_kb_upload( WP_REST_Request $r ) {
		if ( ! self::ai_on() ) {
			return new WP_Error( 'alad', 'Плагин ALASHLAW — AI выключен', array( 'status' => 400 ) );
		}
		$name = sanitize_file_name( (string) $r->get_param( 'name' ) );
		$ext  = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );
		$raw  = base64_decode( preg_replace( '/[^A-Za-z0-9+\/=]/', '', (string) $r->get_param( 'data' ) ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
		if ( ! $raw || strlen( $raw ) > 12 * MB_IN_BYTES ) {
			return new WP_Error( 'alad', 'Файл пустой или больше 12 МБ', array( 'status' => 400 ) );
		}
		$text = '';
		if ( in_array( $ext, array( 'txt', 'md', 'csv' ), true ) ) {
			$text = mb_convert_encoding( $raw, 'UTF-8', mb_detect_encoding( $raw, array( 'UTF-8', 'Windows-1251' ), true ) ?: 'UTF-8' );
		} elseif ( 'docx' === $ext && class_exists( 'ZipArchive' ) ) {
			$tmp = wp_tempnam( 'kb.docx' );
			file_put_contents( $tmp, $raw ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			$z = new ZipArchive();
			if ( true === $z->open( $tmp ) ) {
				$x    = (string) $z->getFromName( 'word/document.xml' );
				$x    = preg_replace( '#</w:p>#', "\n", $x );
				$x    = preg_replace( '#<w:tab/>#', "\t", $x );
				$text = html_entity_decode( wp_strip_all_tags( $x ), ENT_QUOTES | ENT_XML1, 'UTF-8' );
				$z->close();
			}
			@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		} elseif ( 'pdf' === $ext ) {
			$res = ALA_AI::request( array(
				'contents'         => array( array( 'role' => 'user', 'parts' => array(
					array( 'inlineData' => array( 'mimeType' => 'application/pdf', 'data' => base64_encode( $raw ) ) ),
					array( 'text' => 'Перепиши полный текст этого документа без сокращений и без своих комментариев. Сохрани нумерацию статей и пунктов. Только текст документа.' ),
				) ) ),
				'generationConfig' => array( 'temperature' => 0, 'maxOutputTokens' => 16384 ),
			), ALA_Settings::keys(), 'check' );
			if ( is_wp_error( $res ) ) {
				return new WP_Error( 'alad', 'ИИ не смог прочитать PDF: ' . $res->get_error_message(), array( 'status' => 502 ) );
			}
			$text = (string) $res['text'];
		} else {
			return new WP_Error( 'alad', 'Поддерживаются PDF, DOCX и TXT', array( 'status' => 400 ) );
		}
		$text = trim( preg_replace( "/[ \t]+/u", ' ', preg_replace( "/\n\s*\n+/u", "\n", (string) $text ) ) );
		if ( mb_strlen( $text ) < 20 ) {
			return new WP_Error( 'alad', 'В файле не найден текст (скан без текста?)', array( 'status' => 400 ) );
		}
		$title = mb_substr( preg_replace( '/\.[a-z0-9]+$/i', '', (string) $r->get_param( 'name' ) ), 0, 120 );
		$mode  = in_array( $r->get_param( 'mode' ), array( 'law', 'cyber' ), true ) ? $r->get_param( 'mode' ) : 'all';
		$parts = array();
		while ( '' !== $text && count( $parts ) < 40 ) {
			$cut = mb_substr( $text, 0, 6000 );
			if ( mb_strlen( $text ) > 6000 ) {
				$p = mb_strrpos( $cut, "\n" );
				$cut = $p > 3000 ? mb_substr( $cut, 0, $p ) : $cut;
			}
			$parts[] = trim( $cut );
			$text    = trim( mb_substr( $text, mb_strlen( $cut ) ) );
		}
		$items = ALA_Settings::kb();
		foreach ( $parts as $i => $t ) {
			$items[] = array( 'type' => 'fact', 'title' => $title . ( count( $parts ) > 1 ? ' · часть ' . ( $i + 1 ) : '' ), 'text' => $t, 'mode' => $mode, 'on' => true, 'src' => 'file' );
		}
		$items = ALA_Settings::save_kb( $items );
		self::act( 'ai.kb.file', array( 'file' => $name, 'parts' => count( $parts ) ) );
		return array( 'ok' => true, 'parts' => count( $parts ), 'items' => $items );
	}

	public static function ai_probe() {
		if ( ! self::ai_on() || ! method_exists( 'ALA_AI', 'probe' ) ) {
			return new WP_Error( 'alad', 'Плагин ALASHLAW — AI выключен или устарел', array( 'status' => 400 ) );
		}
		return array( 'rows' => ALA_AI::probe() );
	}

	public static function ai_test( WP_REST_Request $r ) {
		if ( ! self::ai_on() ) {
			return new WP_Error( 'alad', 'AI plugin off', array( 'status' => 400 ) );
		}
		$q    = sanitize_textarea_field( (string) $r->get_param( 'q' ) );
		$mode = 'cyber' === $r->get_param( 'mode' ) ? 'cyber' : 'law';
		$lang = 'ru' === $r->get_param( 'lang' ) ? 'ru' : 'kz';
		$res  = ALA_AI::ask( array( 'mode' => $mode, 'lang' => $lang, 'messages' => array( array( 'role' => 'user', 'text' => $q ) ) ) );
		if ( is_wp_error( $res ) ) {
			return array( 'ok' => false, 'error' => (string) get_option( 'alashlaw_ai_last_error', '' ) ?: $res->get_error_message() );
		}
		$id = wp_generate_uuid4();
		ALA_Settings::log( array( 'id' => $id, 'ts' => current_time( 'mysql' ), 'mode' => $mode, 'lang' => $lang, 'q' => $q, 'reply' => $res['reply'], 'sources' => wp_json_encode( $res['sources'] ), 'model' => $res['model'], 'who' => 'test', 'user_id' => get_current_user_id() ) );
		return array( 'ok' => true, 'id' => $id, 'reply' => $res['reply'], 'sources' => $res['sources'], 'model' => $res['model'] );
	}

	public static function audit_rows() {
		global $wpdb;
		$rows = $wpdb->get_results( 'SELECT a.ts, a.action, a.detail, u.display_name name FROM ' . ALAD_Roles::t_audit() . " a LEFT JOIN {$wpdb->users} u ON u.ID = a.user_id ORDER BY a.id DESC LIMIT 200", ARRAY_A ); // phpcs:ignore WordPress.DB
		return array( 'rows' => $rows );
	}
}
