<?php
/**
 * Уведомления ленты: «вам ответили».
 *
 * Web Push без содержимого: сервер только «будит» телефон/компьютер (подпись VAPID, ES256),
 * а service worker сам забирает текст уведомления из /push/pull. Шифровать тело не нужно —
 * его нет, а данные человек получает по своему адресу подписки (он известен только браузеру и сайту).
 *
 *   GET  push/key            — открытый ключ VAPID
 *   POST push/sub {sub}      — сохранить подписку (вошедшим)
 *   POST push/unsub {endpoint}
 *   POST push/pull {endpoint}— новые ответы для этой подписки (вызывает service worker)
 *   GET  notif?since=ID      — новые ответы мне (сайт опрашивает каждые 30 секунд, пока открыт)
 */
defined( 'ABSPATH' ) || exit;

class ALC_Push {

	const OPT   = 'alashlaw_vapid';
	const SUBS  = 'alc_push';   // user meta: [{e: endpoint, t: время}]
	const IDX   = 'alc_pep';    // user meta (много значений): md5(endpoint) — поиск человека по подписке
	const SEEN  = 'alc_pseen';  // user meta: последний ответ, о котором уже сообщили через push
	/* только настоящие службы push браузеров — сервер не отправит запрос на чужой адрес */
	const HOSTS = '/(^|\.)(fcm\.googleapis\.com|push\.services\.mozilla\.com|push\.apple\.com|notify\.windows\.com|push\.api\.chrome\.google\.com)$/i';

	public static function routes( $all, $user ) {
		$ns = ALC_Rest::NS;
		register_rest_route( $ns, '/push/key', array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'key' ), 'permission_callback' => $all ) );
		register_rest_route( $ns, '/push/sub', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'sub' ), 'permission_callback' => $user ) );
		register_rest_route( $ns, '/push/unsub', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'unsub' ), 'permission_callback' => $all ) );
		register_rest_route( $ns, '/push/pull', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'pull' ), 'permission_callback' => $all ) );
		register_rest_route( $ns, '/notif', array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'notif' ), 'permission_callback' => $user ) );
	}

	/* ---------- ключи VAPID (создаются один раз) ---------- */
	private static function b64u( $s ) {
		return rtrim( strtr( base64_encode( $s ), '+/', '-_' ), '=' );
	}
	public static function vapid() {
		$v = get_option( self::OPT );
		if ( is_array( $v ) && ! empty( $v['pem'] ) && ! empty( $v['pub'] ) ) {
			return $v;
		}
		if ( ! function_exists( 'openssl_pkey_new' ) ) {
			return null;
		}
		$k = openssl_pkey_new( array( 'curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC ) );
		if ( ! $k ) {
			return null;
		}
		openssl_pkey_export( $k, $pem );
		$d = openssl_pkey_get_details( $k );
		if ( empty( $d['ec']['x'] ) ) {
			return null;
		}
		$x = str_pad( $d['ec']['x'], 32, "\0", STR_PAD_LEFT );
		$y = str_pad( $d['ec']['y'], 32, "\0", STR_PAD_LEFT );
		$v = array( 'pem' => $pem, 'pub' => self::b64u( "\x04" . $x . $y ) );
		update_option( self::OPT, $v, false );
		return $v;
	}
	public static function key() {
		$v = self::vapid();
		return array( 'key' => $v ? $v['pub'] : '' );
	}

	/** Подпись ES256: openssl выдаёт DER, JWT нужен «сырой» r||s по 32 байта. */
	private static function der2raw( $der ) {
		$o = 3;
		$o += ( ord( $der[1] ) & 0x80 ) ? ( ord( $der[1] ) & 0x7f ) : 0;
		$rl = ord( $der[ $o ] );
		$r  = substr( $der, $o + 1, $rl );
		$o  = $o + 1 + $rl + 1;
		$sl = ord( $der[ $o ] );
		$s  = substr( $der, $o + 1, $sl );
		$fix = function ( $n ) { return str_pad( substr( ltrim( $n, "\0" ), -32 ), 32, "\0", STR_PAD_LEFT ); };
		return $fix( $r ) . $fix( $s );
	}
	public static function jwt( $endpoint, $v ) {
		$p   = wp_parse_url( $endpoint );
		$aud = $p['scheme'] . '://' . $p['host'];
		$h   = self::b64u( wp_json_encode( array( 'typ' => 'JWT', 'alg' => 'ES256' ) ) );
		$c   = self::b64u( wp_json_encode( array( 'aud' => $aud, 'exp' => time() + 12 * HOUR_IN_SECONDS, 'sub' => home_url( '/' ) ), JSON_UNESCAPED_SLASHES ) );
		if ( ! openssl_sign( $h . '.' . $c, $sig, $v['pem'], OPENSSL_ALGO_SHA256 ) ) {
			return '';
		}
		return $h . '.' . $c . '.' . self::b64u( self::der2raw( $sig ) );
	}
	private static function ok_endpoint( $e ) {
		$p = wp_parse_url( (string) $e );
		return $p && 'https' === ( isset( $p['scheme'] ) ? $p['scheme'] : '' ) && ! empty( $p['host'] ) && preg_match( self::HOSTS, $p['host'] ) && strlen( $e ) < 800;
	}

	/* ---------- подписки ---------- */
	public static function sub( WP_REST_Request $r ) {
		$s  = (array) $r->get_param( 'sub' );
		$ep = isset( $s['endpoint'] ) ? esc_url_raw( (string) $s['endpoint'] ) : '';
		if ( ! self::ok_endpoint( $ep ) ) {
			return new WP_Error( 'alc', 'Bad endpoint', array( 'status' => 400 ) );
		}
		$me   = get_current_user_id();
		self::drop( $ep ); // подписка могла принадлежать другому аккаунту на этом устройстве
		$list = array_values( array_filter( (array) get_user_meta( $me, self::SUBS, true ), 'is_array' ) );
		array_unshift( $list, array( 'e' => $ep, 't' => time() ) );
		foreach ( array_slice( $list, 8 ) as $old ) {
			delete_user_meta( $me, self::IDX, md5( $old['e'] ) );
		}
		update_user_meta( $me, self::SUBS, array_slice( $list, 0, 8 ) );
		add_user_meta( $me, self::IDX, md5( $ep ) );
		if ( ! get_user_meta( $me, self::SEEN, true ) ) {
			update_user_meta( $me, self::SEEN, self::last_id() );
		}
		return array( 'ok' => true );
	}
	private static function drop( $ep ) {
		foreach ( get_users( array( 'meta_key' => self::IDX, 'meta_value' => md5( $ep ), 'fields' => 'ID', 'number' => 5 ) ) as $uid ) { // phpcs:ignore WordPress.DB.SlowDBQuery
			delete_user_meta( $uid, self::IDX, md5( $ep ) );
			$list = array_values( array_filter( (array) get_user_meta( $uid, self::SUBS, true ), function ( $x ) use ( $ep ) { return is_array( $x ) && $x['e'] !== $ep; } ) );
			update_user_meta( $uid, self::SUBS, $list );
		}
	}
	public static function unsub( WP_REST_Request $r ) {
		self::drop( esc_url_raw( (string) $r->get_param( 'endpoint' ) ) );
		return array( 'ok' => true );
	}

	/* ---------- что показать ---------- */
	private static function last_id() {
		global $wpdb;
		return (int) $wpdb->get_var( 'SELECT MAX(id) FROM ' . ALC_DB::t( 'threads' ) ); // phpcs:ignore WordPress.DB
	}
	/** Ответы на записи человека (и в ветках, где он отвечал) от других людей, новее $since. */
	private static function items( $uid, $since, $limit = 10 ) {
		global $wpdb;
		$t    = ALC_DB::t( 'threads' );
		$rows = $wpdb->get_results( $wpdb->prepare( // phpcs:ignore WordPress.DB
			"SELECT r.id, r.parent_id, r.user_id, r.anon, r.body, p.user_id AS owner, q.user_id AS target FROM $t r JOIN $t p ON p.id = r.parent_id LEFT JOIN $t q ON q.id = r.reply_to
			 WHERE r.id > %d AND r.status = 'publish' AND r.user_id <> %d
			   AND ( p.user_id = %d OR q.user_id = %d OR EXISTS ( SELECT 1 FROM $t m WHERE m.parent_id = r.parent_id AND m.user_id = %d AND m.id < r.id ) )
			 ORDER BY r.id DESC LIMIT %d",
			$since, $uid, $uid, $uid, $uid, $limit
		), ARRAY_A );
		$ru  = 0 === strpos( (string) get_user_meta( $uid, 'alash_lang', true ), 'ru' );
		$out = array();
		foreach ( (array) $rows as $x ) {
			$a     = ALC_Rest::author( (int) $x['user_id'], (bool) $x['anon'] );
			$name  = ! empty( $a['anon'] ) ? 'Аноним' : $a['name'];
			$mine  = (int) $x['owner'] === (int) $uid || (int) $x['target'] === (int) $uid;
			$out[] = array(
				'id'     => (int) $x['id'],
				'post'   => (int) $x['parent_id'],
				'name'   => $name,
				'avatar' => $a['avatar'],
				'title'  => $name . ( $mine ? ( $ru ? ' ответил(а) вам' : ' сізге жауап берді' ) : ( $ru ? ' ответил(а) в обсуждении' : ' талқылауда жауап берді' ) ),
				'body'   => mb_substr( preg_replace( '/\s+/u', ' ', (string) $x['body'] ), 0, 140 ),
			);
		}
		return $out;
	}
	public static function notif( WP_REST_Request $r ) {
		$me    = get_current_user_id();
		$since = (int) $r->get_param( 'since' );
		$last  = self::last_id();
		if ( $since <= 0 ) {
			return array( 'last' => $last, 'items' => array(), 'dmlast' => ALC_DM::last_id(), 'dm' => array(), 'unread' => ALC_DM::unread( $me ), 'fr' => count( ALC_DM::friends( $me ) ) ); // первый запрос — только запомнить, с какого места
		}
		$items = self::items( $me, max( $since, (int) get_user_meta( $me, self::SEEN, true ) ) ); // то, что уже пришло push‑уведомлением, второй раз не показываем
		if ( $items ) {
			update_user_meta( $me, self::SEEN, max( (int) get_user_meta( $me, self::SEEN, true ), $items[0]['id'] ) ); // уже показали на сайте — push не повторит
		}
		/* личные сообщения: свой счётчик dm */
		$dms   = (int) $r->get_param( 'dm' );
		$dlast = ALC_DM::last_id();
		$dm    = $dms > 0 ? ALC_DM::items( $me, $dms ) : array();
		if ( $dm ) {
			update_user_meta( $me, ALC_DM::SEEN, max( (int) get_user_meta( $me, ALC_DM::SEEN, true ), $dm[0]['id'] ) );
		}
		return array( 'last' => max( $last, $since ), 'items' => $items, 'dmlast' => max( $dlast, $dms ), 'dm' => $dm, 'unread' => ALC_DM::unread( $me ), 'fr' => count( ALC_DM::friends( $me ) ) );
	}
	public static function pull( WP_REST_Request $r ) {
		$ep = esc_url_raw( (string) $r->get_param( 'endpoint' ) );
		if ( ! self::ok_endpoint( $ep ) ) {
			return array( 'items' => array() );
		}
		$u = get_users( array( 'meta_key' => self::IDX, 'meta_value' => md5( $ep ), 'fields' => 'ID', 'number' => 1 ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		if ( ! $u ) {
			return array( 'items' => array() );
		}
		$uid   = (int) $u[0];
		$seen  = (int) get_user_meta( $uid, self::SEEN, true );
		$items = self::items( $uid, $seen, 5 );
		if ( $items ) {
			update_user_meta( $uid, self::SEEN, $items[0]['id'] );
		}
		$ds = (int) get_user_meta( $uid, ALC_DM::SEEN, true );
		$dm = ALC_DM::items( $uid, $ds, 5 );
		if ( $dm ) {
			update_user_meta( $uid, ALC_DM::SEEN, $dm[0]['id'] );
		}
		$all = array_merge( $dm, $items );
		/* у человека несколько устройств (подписок): первое забрало уведомление, остальные получают то же самое
		   с пометкой again — оно заменяет прежнее с тем же tag, а не приходит вторым («Вам ответили») */
		$rk = 'alc_push_recent_' . $uid;
		if ( $all ) {
			set_transient( $rk, $all, 3 * MINUTE_IN_SECONDS );
		} else {
			$all = array_map( function ( $x ) { $x['again'] = 1; return $x; }, (array) get_transient( $rk ) );
		}
		return array( 'items' => $all );
	}

	/* ---------- отправка: после ответа «будим» автора записи и участников ветки ---------- */
	private static $queue = array();
	/** поставить человека в очередь push (личное сообщение) */
	public static function queue( $uid ) {
		self::$queue[ (int) $uid ] = 1;
		if ( ! has_action( 'shutdown', array( __CLASS__, 'flush' ) ) ) {
			add_action( 'shutdown', array( __CLASS__, 'flush' ) );
		}
	}
	public static function on_reply( $reply_id, $parent, $author ) {
		global $wpdb;
		$t   = ALC_DB::t( 'threads' );
		$ids = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT user_id FROM $t WHERE ( id = %d OR parent_id = %d ) AND user_id <> %d LIMIT 50", $parent, $parent, $author ) ) ); // phpcs:ignore WordPress.DB
		foreach ( $ids as $uid ) {
			self::$queue[ $uid ] = 1;
		}
		if ( $ids && ! has_action( 'shutdown', array( __CLASS__, 'flush' ) ) ) {
			add_action( 'shutdown', array( __CLASS__, 'flush' ) );
		}
	}
	public static function flush() {
		$v = self::vapid();
		if ( ! $v || ! self::$queue ) {
			return;
		}
		if ( function_exists( 'fastcgi_finish_request' ) ) {
			fastcgi_finish_request(); // ответ человеку уже ушёл — рассылка не задерживает сайт
		}
		$n = 0;
		foreach ( array_keys( self::$queue ) as $uid ) {
			$list = array_values( array_filter( (array) get_user_meta( $uid, self::SUBS, true ), 'is_array' ) );
			$keep = array();
			foreach ( $list as $s ) {
				if ( ++$n > 40 ) {
					$keep[] = $s;
					continue;
				}
				$code = self::send( $s['e'], $v );
				if ( 404 === $code || 410 === $code ) {
					delete_user_meta( $uid, self::IDX, md5( $s['e'] ) ); // подписка больше не действует
				} else {
					$keep[] = $s;
				}
			}
			if ( count( $keep ) !== count( $list ) ) {
				update_user_meta( $uid, self::SUBS, $keep );
			}
		}
		self::$queue = array();
	}
	public static function send( $endpoint, $v ) {
		if ( ! self::ok_endpoint( $endpoint ) ) {
			return 0;
		}
		$jwt = self::jwt( $endpoint, $v );
		if ( ! $jwt ) {
			return 0;
		}
		$r = wp_remote_post( $endpoint, array(
			'timeout' => 6,
			'headers' => array( 'Authorization' => 'vapid t=' . $jwt . ', k=' . $v['pub'], 'TTL' => '86400', 'Urgency' => 'high', 'Content-Length' => '0' ),
			'body'    => '',
		) );
		return is_wp_error( $r ) ? 0 : (int) wp_remote_retrieve_response_code( $r );
	}
}
