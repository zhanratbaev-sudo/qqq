<?php
/**
 * Личные сообщения между друзьями (взаимная подписка).
 *   GET  dm              — друзья и переписки (последнее сообщение, непрочитанные)
 *   GET  dm/<id>?after=N — сообщения с человеком (новее N); входящие помечаются прочитанными
 *   POST dm/<id> {body, images?} — написать (только другу)
 * Уведомления — через ALC_Push (тот же push, что и для ответов).
 */
defined( 'ABSPATH' ) || exit;

class ALC_DM {

	const SEEN = 'alc_dmseen'; // user meta: последнее личное сообщение, о котором уже сообщили через push

	public static function routes( $user ) {
		register_rest_route( ALC_Rest::NS, '/dm', array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'index' ), 'permission_callback' => $user ) );
		register_rest_route( ALC_Rest::NS, '/dm/(?P<id>\d+)', array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'thread' ), 'permission_callback' => $user ) );
		register_rest_route( ALC_Rest::NS, '/dm/(?P<id>\d+)', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'send' ), 'permission_callback' => $user ) );
	}
	private static function err( $kz, $ru, $code = 400 ) {
		return new WP_Error( 'alc', $kz . ' / ' . $ru, array( 'status' => $code ) );
	}
	/** id друзей: я подписан на них и они на меня */
	public static function friends( $me ) {
		global $wpdb;
		$f = ALC_DB::t( 'follows' );
		return array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT a.user_id FROM $f a JOIN $f b ON b.follower_id = a.user_id AND b.user_id = a.follower_id WHERE a.follower_id = %d ORDER BY a.created DESC LIMIT 500", $me ) ) ); // phpcs:ignore WordPress.DB
	}
	public static function is_friend( $me, $id ) {
		return in_array( (int) $id, self::friends( $me ), true );
	}
	private static function shape( $r, $me ) {
		$imgs = $r['images'] ? json_decode( $r['images'], true ) : array();
		return array(
			'id'      => (int) $r['id'],
			'mine'    => (int) $r['from_id'] === (int) $me,
			'body'    => (string) $r['body'],
			'images'  => is_array( $imgs ) ? $imgs : array(),
			'seen'    => (bool) $r['seen'],
			'created' => get_gmt_from_date( $r['created'], 'Y-m-d\TH:i:s\Z' ),
		);
	}
	public static function unread( $me ) {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . ALC_DB::t( 'dm' ) . ' WHERE to_id = %d AND seen = 0', $me ) ); // phpcs:ignore WordPress.DB
	}
	public static function last_id() {
		global $wpdb;
		return (int) $wpdb->get_var( 'SELECT MAX(id) FROM ' . ALC_DB::t( 'dm' ) ); // phpcs:ignore WordPress.DB
	}

	public static function index() {
		global $wpdb;
		$me = get_current_user_id();
		$t  = ALC_DB::t( 'dm' );
		/* последнее сообщение в каждой переписке */
		$rows = $wpdb->get_results( $wpdb->prepare( // phpcs:ignore WordPress.DB
			"SELECT d.* FROM $t d JOIN ( SELECT MAX(id) AS id FROM $t WHERE from_id = %d OR to_id = %d GROUP BY IF(from_id = %d, to_id, from_id) ) x ON x.id = d.id ORDER BY d.id DESC LIMIT 100",
			$me, $me, $me
		), ARRAY_A );
		$un = array();
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT from_id, COUNT(*) n FROM $t WHERE to_id = %d AND seen = 0 GROUP BY from_id", $me ), ARRAY_A ) as $x ) { // phpcs:ignore WordPress.DB
			$un[ (int) $x['from_id'] ] = (int) $x['n'];
		}
		$fr    = self::friends( $me );
		$chats = array();
		$seen  = array();
		foreach ( (array) $rows as $r ) {
			$other = (int) $r['from_id'] === $me ? (int) $r['to_id'] : (int) $r['from_id'];
			if ( isset( $seen[ $other ] ) || ! get_user_by( 'id', $other ) ) {
				continue;
			}
			$seen[ $other ] = 1;
			$chats[]        = array( 'user' => ALC_Rest::author( $other ), 'last' => self::shape( $r, $me ), 'unread' => isset( $un[ $other ] ) ? $un[ $other ] : 0, 'friend' => in_array( $other, $fr, true ) );
		}
		$friends = array();
		foreach ( $fr as $id ) {
			if ( get_user_by( 'id', $id ) ) {
				$friends[] = ALC_Rest::author( $id );
			}
		}
		return array( 'friends' => $friends, 'chats' => $chats, 'unread' => array_sum( $un ) );
	}

	public static function thread( WP_REST_Request $r ) {
		global $wpdb;
		$me = get_current_user_id();
		$id = (int) $r['id'];
		if ( ! $id || $id === $me || ! get_user_by( 'id', $id ) ) {
			return self::err( 'Пайдаланушы табылмады', 'Пользователь не найден', 404 );
		}
		$t     = ALC_DB::t( 'dm' );
		$after = (int) $r->get_param( 'after' );
		$rows  = $wpdb->get_results( $wpdb->prepare( // phpcs:ignore WordPress.DB
			"SELECT * FROM $t WHERE ( ( from_id = %d AND to_id = %d ) OR ( from_id = %d AND to_id = %d ) ) AND id > %d ORDER BY id DESC LIMIT 200",
			$me, $id, $id, $me, $after
		), ARRAY_A );
		$wpdb->query( $wpdb->prepare( "UPDATE $t SET seen = 1 WHERE from_id = %d AND to_id = %d AND seen = 0", $id, $me ) ); // phpcs:ignore WordPress.DB
		$out = array();
		foreach ( array_reverse( (array) $rows ) as $x ) {
			$out[] = self::shape( $x, $me );
		}
		/* мои последние прочитаны собеседником? */
		$read = (int) $wpdb->get_var( $wpdb->prepare( "SELECT MAX(id) FROM $t WHERE from_id = %d AND to_id = %d AND seen = 1", $me, $id ) ); // phpcs:ignore WordPress.DB
		return array( 'user' => ALC_Rest::author( $id ), 'friend' => self::is_friend( $me, $id ), 'items' => $out, 'read' => $read );
	}

	public static function send( WP_REST_Request $r ) {
		global $wpdb;
		$me = get_current_user_id();
		$id = (int) $r['id'];
		if ( ! $id || $id === $me || ! get_user_by( 'id', $id ) ) {
			return self::err( 'Пайдаланушы табылмады', 'Пользователь не найден', 404 );
		}
		if ( get_user_meta( $me, 'alash_banned', true ) ) {
			return self::err( 'Сізге жазуға тыйым салынған', 'Вам запрещено писать', 403 );
		}
		if ( class_exists( 'ALS_Ban' ) && ALS_Ban::check( $me ) ) {
			return ALS_Ban::check( $me );
		}
		if ( ! self::is_friend( $me, $id ) ) {
			return self::err( 'Тек достарға жазуға болады — бір-біріңізге жазылыңыз', 'Писать можно только друзьям — подпишитесь друг на друга', 403 );
		}
		$body = trim( preg_replace( "/\n{3,}/", "\n\n", str_replace( "\r", '', sanitize_textarea_field( (string) $r->get_param( 'body' ) ) ) ) );
		$imgs = array();
		$up   = wp_upload_dir();
		foreach ( array_slice( (array) $r->get_param( 'images' ), 0, 4 ) as $u ) {
			$u = esc_url_raw( (string) $u );
			if ( $u && 0 === strpos( $u, $up['baseurl'] . '/alash-community/' ) ) {
				$imgs[] = $u;
			}
		}
		if ( '' === $body && ! $imgs ) {
			return self::err( 'Хабарлама бос', 'Пустое сообщение' );
		}
		if ( mb_strlen( $body ) > 2000 ) {
			return self::err( 'Хабарлама 2000 таңбадан аспауы керек', 'Не больше 2000 символов' );
		}
		if ( ALC_Filter::check( $body ) ) {
			return self::err( 'Мәтінде әдепсіз сөздер бар', 'В тексте есть нецензурные слова', 422 );
		}
		$t = ALC_DB::t( 'dm' );
		/* повторное нажатие — тот же текст за 15 секунд не дублируем */
		$dup = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE from_id = %d AND to_id = %d AND body = %s AND created >= %s ORDER BY id DESC LIMIT 1", $me, $id, $body, gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - 15 ) ), ARRAY_A ); // phpcs:ignore WordPress.DB
		if ( $dup && '' !== $body ) {
			return array( 'item' => self::shape( $dup, $me ) );
		}
		$day = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE from_id = %d AND created >= %s", $me, gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - DAY_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB
		if ( $day >= 500 ) {
			return self::err( 'Бүгінге лимит бітті', 'Лимит сообщений на сегодня исчерпан', 429 );
		}
		$row = array( 'from_id' => $me, 'to_id' => $id, 'body' => $body, 'images' => $imgs ? wp_json_encode( $imgs ) : '', 'seen' => 0, 'created' => current_time( 'mysql' ) );
		if ( ! $wpdb->insert( $t, $row ) ) { // phpcs:ignore WordPress.DB
			ALC_DB::install();
			if ( ! $wpdb->insert( $t, $row ) ) { // phpcs:ignore WordPress.DB
				return self::err( 'Хабарлама сақталмады', 'Сообщение не сохранилось', 500 );
			}
		}
		$row['id'] = (int) $wpdb->insert_id;
		ALC_Push::queue( $id );
		return array( 'item' => self::shape( $row, $me ) );
	}

	/** Новые личные сообщения для уведомлений (id > $since) */
	public static function items( $uid, $since, $limit = 5 ) {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . ALC_DB::t( 'dm' ) . ' WHERE to_id = %d AND id > %d AND seen = 0 ORDER BY id DESC LIMIT %d', $uid, $since, $limit ), ARRAY_A ); // phpcs:ignore WordPress.DB
		$ru   = 0 === strpos( (string) get_user_meta( $uid, 'alash_lang', true ), 'ru' );
		$out  = array();
		foreach ( (array) $rows as $x ) {
			$a     = ALC_Rest::author( (int) $x['from_id'] );
			$out[] = array(
				'id'     => (int) $x['id'],
				'dm'     => (int) $x['from_id'],
				'go'     => '#/dm/' . (int) $x['from_id'],
				'name'   => $a['name'],
				'avatar' => $a['avatar'],
				'title'  => $a['name'] . ( $ru ? ' — новое сообщение' : ' — жаңа хабарлама' ),
				'body'   => '' !== $x['body'] ? mb_substr( preg_replace( '/\s+/u', ' ', (string) $x['body'] ), 0, 140 ) : ( $ru ? 'Фото' : 'Сурет' ),
			);
		}
		return $out;
	}
}
