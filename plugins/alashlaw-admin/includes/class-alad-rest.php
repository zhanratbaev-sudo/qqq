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
		self::r( '/blog', 'GET,POST', 'blog', 'alash_content' );
		self::r( '/blog/delete', 'POST', 'blog_delete', 'alash_content' );
		self::r( '/upload', 'POST', 'upload', 'alash_panel' );
		self::r( '/news', 'GET,POST', 'news', 'alash_content' );
		self::r( '/site', 'GET,POST', 'site', 'alash_site' );
		self::r( '/team', 'GET', 'team', 'alash_users' );
		self::r( '/team/invite', 'POST', 'team_invite', 'alash_users' );
		self::r( '/team/group', 'POST', 'team_group', 'alash_users' );
		self::r( '/users', 'GET', 'users', 'alash_users' );
		self::r( '/users/role', 'POST', 'user_role', 'alash_users' );
		self::r( '/ai', 'GET,POST', 'ai', 'alash_ai' );
		self::r( '/ai/test', 'POST', 'ai_test', 'alash_ai' );
		self::r( '/ai/probe', 'POST', 'ai_probe', 'alash_ai' );
		self::r( '/ai/kb', 'GET,POST', 'ai_kb', 'alash_ai' );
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
	public static function bootstrap() {
		global $wpdb;
		$u     = wp_get_current_user();
		$caps  = array();
		foreach ( array( 'stats', 'moderate', 'content', 'ai', 'users', 'site' ) as $c ) {
			$caps[ $c ] = current_user_can( 'alash_' . $c );
		}
		$cat   = ALS_Data::catalog();
		$out   = array(
			'me'    => array( 'id' => $u->ID, 'name' => $u->display_name, 'email' => $u->user_email, 'role' => ALAD_Roles::role_of( $u ), 'roleName' => ALAD_Roles::names()[ ALAD_Roles::role_of( $u ) ] ),
			'caps'  => $caps,
			'site'  => ALS_Front::site_url(),
			'community' => class_exists( 'ALC_Rest' ) ? esc_url_raw( rest_url( ALC_Rest::NS . '/' ) ) : '',
			'wpAi'  => current_user_can( 'manage_options' ) ? admin_url( 'options-general.php?page=alashlaw-ai' ) : '',
			'wpSite' => current_user_can( 'manage_options' ) ? admin_url( 'options-general.php?page=alashlaw-site' ) : '',
			'logo'  => ALS_Data::ui()['logo'],
			'ai'    => self::ai_on(),
			'laws'  => array( 'acts' => count( $cat['laws'] ), 'articles' => array_sum( array_map( function ( $l ) { return count( $l['articles'] ); }, $cat['laws'] ) ), 'imported' => (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . ALS_Data::t_art() ) ), // phpcs:ignore WordPress.DB
			'blog'  => count( ALS_Blog::all( false ) ),
			'users' => array( 'total' => (int) count_users()['total_users'], 'week' => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->users} WHERE user_registered >= %s", gmdate( 'Y-m-d H:i:s', time() - 7 * DAY_IN_SECONDS ) ) ) ), // phpcs:ignore WordPress.DB
		);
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
	/** Обложка статьи: картинка уже сжата в браузере (до 1600 px). */
	public static function upload( WP_REST_Request $r ) {
		if ( ! current_user_can( 'alash_content' ) && ! current_user_can( 'alash_site' ) ) {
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
	public static function site( WP_REST_Request $r ) {
		if ( 'POST' === $r->get_method() ) {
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
		return array( 'ui' => ALS_Data::ui(), 'base' => ALS_URL . 'web/assets/' );
	}

	/* ---------- команда ---------- */
	public static function team() {
		$rows = array();
		foreach ( get_users( array( 'role__in' => array( 'administrator', 'alash_admin', 'alash_manager', 'alash_moderator', 'alash_content', 'alash_analyst' ), 'number' => 200 ) ) as $u ) {
			$role   = ALAD_Roles::role_of( $u );
			$rows[] = array( 'id' => $u->ID, 'name' => $u->display_name, 'email' => $u->user_email, 'role' => $role, 'roleName' => ALAD_Roles::names()[ $role ], 'me' => $u->ID === get_current_user_id(), 'group' => (string) get_user_meta( $u->ID, 'alash_team', true ) );
		}
		return array( 'rows' => $rows, 'about' => ALAD_Roles::about(), 'canAdmin' => current_user_can( 'alash_users' ), 'groups' => ALAD_Roles::groups() );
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
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$g = sanitize_key( (string) $r->get_param( 'group' ) );
		if ( isset( ALAD_Roles::groups()[ $g ] ) ) {
			update_user_meta( $u->ID, 'alash_team', $g );
		}
		return self::team();
	}
	/** Направление в команде: разработчики сайта, видеомейкеры, дебат */
	public static function team_group( WP_REST_Request $r ) {
		$u = get_user_by( 'id', (int) $r->get_param( 'id' ) );
		$g = sanitize_key( (string) $r->get_param( 'group' ) );
		if ( ! $u || ( '' !== $g && ! isset( ALAD_Roles::groups()[ $g ] ) ) ) {
			return new WP_Error( 'alad', 'Неверное направление', array( 'status' => 400 ) );
		}
		if ( '' === $g ) {
			delete_user_meta( $u->ID, 'alash_team' );
		} else {
			update_user_meta( $u->ID, 'alash_team', $g );
		}
		self::act( 'team.group', array( 'user' => $u->ID, 'group' => $g ) );
		return self::team();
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
			$rows[] = array( 'id' => $u->ID, 'name' => $u->display_name, 'email' => preg_match( '/\.invalid$/', $u->user_email ) ? '' : $u->user_email, 'registered' => $u->user_registered, 'role' => $role, 'roleName' => ALAD_Roles::names()[ $role ], 'via' => $via );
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

	/* ---------- ИИ ---------- */
	public static function ai( WP_REST_Request $r ) {
		if ( ! self::ai_on() ) {
			return new WP_Error( 'alad', 'Плагин ALASHLAW — AI выключен', array( 'status' => 400 ) );
		}
		if ( 'POST' === $r->get_method() ) {
			$s   = ALA_Settings::get();
			/* API‑ключи меняются только в консоли WordPress (Настройки → ALASHLAW — AI) */
			$new = array( 'model' => (string) $r->get_param( 'model' ), 'grounding' => (bool) $r->get_param( 'grounding' ), 'per_ip' => (int) $r->get_param( 'per_ip' ), 'daily' => (int) $r->get_param( 'daily' ), 'keep_days' => (int) $r->get_param( 'keep_days' ), 'guest_daily' => (int) $r->get_param( 'guest_daily' ) );
			ALA_Settings::save( array_merge( $s, $new ) );
			self::act( 'ai.settings', array( 'model' => $new['model'] ) );
		}
		$s = ALA_Settings::get();
		return array(
			'keys'      => array_map( function ( $k ) { return substr( $k, 0, 4 ) . '…' . substr( $k, -4 ); }, array_values( array_filter( preg_split( '/[\s,]+/', (string) ALA_Settings::get()['keys'] ) ) ) ),
			'constKey'  => defined( 'ALASHLAW_GEMINI_KEY' ),
			'model'     => $s['model'], 'modelOk' => get_option( 'alashlaw_ai_model_ok', '' ), 'grounding' => (bool) $s['grounding'],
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
