<?php
/**
 * REST ленты: /wp-json/alashlaw-community/v1/…
 *   GET  feed?sort=new|top&page=N        — посты
 *   GET  post/<id>                        — пост и ответы
 *   POST post {body, parent?, anon?, topic?} — написать (только вошедшим; проверка мата)
 *   POST like {id} · POST report {id, reason} · POST delete {id}
 *   GET  user/<id>                        — профиль и посты пользователя (подписчики, подписки, «друзья»)
 *   POST follow {id}                      — подписаться / отписаться
 *   dm · dm/<id> — личные сообщения друзьям (см. ALC_DM)
 *   push/key · push/sub · push/unsub · push/pull · notif — уведомления «вам ответили» (см. ALC_Push)
 *   Модерация (право alash_moderate): GET mod?f=pending|reported|hidden|all · POST mod/act {id, act} · GET/POST mod/settings
 */
defined( 'ABSPATH' ) || exit;

class ALC_Rest {

	const NS = 'alashlaw-community/v1';

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( 'delete_user', array( __CLASS__, 'purge_user' ) );
		add_filter( 'rest_post_dispatch', function ( $res, $server, $req ) {
			if ( 0 === strpos( $req->get_route(), '/' . self::NS ) && $res instanceof WP_HTTP_Response ) {
				$res->header( 'Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0' );
				$res->header( 'X-LiteSpeed-Cache-Control', 'no-cache' );
				$res->header( 'CDN-Cache-Control', 'no-store' );
				do_action( 'litespeed_control_set_nocache', 'alashlaw community' );
			}
			return $res;
		}, 10, 3 );
	}
	private static function r( $path, $m, $cb, $perm ) {
		register_rest_route( self::NS, $path, array( 'methods' => $m, 'callback' => array( __CLASS__, $cb ), 'permission_callback' => $perm ) );
	}
	public static function routes() {
		$all  = '__return_true';
		$user = function () { return is_user_logged_in(); };
		$mod  = function () { return current_user_can( 'alash_moderate' ) || current_user_can( 'manage_options' ); };
		self::r( '/feed', 'GET', 'feed', $all );
		self::r( '/post/(?P<id>\d+)', 'GET', 'post', $all );
		self::r( '/article/(?P<slug>[a-z0-9\-%]+)', 'GET', 'article', $all );
		self::r( '/post', 'POST', 'create', $user );
		self::r( '/like', 'POST', 'like', $user );
		self::r( '/upload', 'POST', 'upload', $user );
		self::r( '/report', 'POST', 'report', $user );
		self::r( '/delete', 'POST', 'delete', $user );
		self::r( '/user/(?P<id>\d+)', 'GET', 'user', $all );
		self::r( '/follow', 'POST', 'follow', $user );
		self::r( '/mod', 'GET', 'mod_list', $mod );
		self::r( '/mod/act', 'POST', 'mod_act', $mod );
		self::r( '/mod/settings', 'GET,POST', 'mod_settings', $mod );
		self::r( '/mod/status', 'GET,POST', 'mod_status', $mod );
		ALC_Push::routes( $all, $user );
		ALC_DM::routes( $user );
	}
	private static function err( $kz, $ru, $code = 400 ) {
		return new WP_Error( 'alc', $kz . ' / ' . $ru, array( 'status' => $code ) );
	}

	/* ---------- представление ---------- */
	public static function author( $uid, $anon = false ) {
		if ( $anon ) {
			return array( 'id' => 0, 'name' => 'Аноним', 'nick' => '', 'avatar' => '', 'anon' => true );
		}
		$u = get_user_by( 'id', $uid );
		if ( ! $u ) {
			return array( 'id' => 0, 'name' => '—', 'nick' => '', 'avatar' => '' );
		}
		$rel = self::rel( (int) $u->ID );
		return array(
			'fol' => $rel[0], 'friend' => $rel[0] && $rel[1],
			'id' => (int) $u->ID, 'name' => $u->display_name, 'nick' => (string) get_user_meta( $u->ID, 'nickname', true ),
			'avatar' => (string) get_user_meta( $u->ID, 'alash_avatar', true ), 'staff' => user_can( $u, 'alash_panel' ), 'owner' => user_can( $u, 'manage_options' ),
			'egov' => (bool) get_user_meta( $u->ID, 'alash_egov', true ),
		);
	}
	/** [я подписан на него, он подписан на меня] — один запрос на всю страницу */
	private static $fl = null;
	public static function rel( $uid ) {
		global $wpdb;
		$me = get_current_user_id();
		if ( ! $me || $uid === $me ) {
			return array( false, false );
		}
		if ( null === self::$fl ) {
			$f        = ALC_DB::t( 'follows' );
			self::$fl = array(
				array_flip( array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT user_id FROM $f WHERE follower_id = %d", $me ) ) ) ), // phpcs:ignore WordPress.DB
				array_flip( array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT follower_id FROM $f WHERE user_id = %d", $me ) ) ) ), // phpcs:ignore WordPress.DB
			);
		}
		return array( isset( self::$fl[0][ $uid ] ), isset( self::$fl[1][ $uid ] ) );
	}
	public static function follow( WP_REST_Request $r ) {
		global $wpdb;
		$f  = ALC_DB::t( 'follows' );
		$me = get_current_user_id();
		$id = (int) $r->get_param( 'id' );
		if ( ! $id || $id === $me || ! get_user_by( 'id', $id ) ) {
			return self::err( 'Пайдаланушы табылмады', 'Пользователь не найден', 404 );
		}
		if ( $wpdb->get_var( $wpdb->prepare( "SELECT user_id FROM $f WHERE follower_id = %d AND user_id = %d", $me, $id ) ) ) { // phpcs:ignore WordPress.DB
			$wpdb->delete( $f, array( 'follower_id' => $me, 'user_id' => $id ) ); // phpcs:ignore WordPress.DB
		} else {
			$wpdb->insert( $f, array( 'follower_id' => $me, 'user_id' => $id, 'created' => current_time( 'mysql' ) ) ); // phpcs:ignore WordPress.DB
		}
		self::$fl = null;
		$rel = self::rel( $id );
		return array( 'following' => $rel[0], 'friends' => $rel[0] && $rel[1], 'followers' => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $f WHERE user_id = %d", $id ) ) ); // phpcs:ignore WordPress.DB
	}
	private static function shape( $r, $liked = array() ) {
		$me = get_current_user_id();
		return array(
			'id' => (int) $r['id'], 'parent' => (int) $r['parent_id'], 'to' => isset( $r['reply_to'] ) ? (int) $r['reply_to'] : 0, 'body' => $r['body'], 'topic' => $r['topic'],
			'likes' => (int) $r['likes'], 'replies' => (int) $r['replies'], 'created' => get_gmt_from_date( $r['created'], 'Y-m-d\TH:i:s\Z' ),
			'status' => $r['status'], 'author' => self::author( (int) $r['user_id'], (bool) $r['anon'] ), 'images' => ! empty( $r['images'] ) ? (array) json_decode( $r['images'], true ) : array(), 'files' => ! empty( $r['files'] ) ? (array) json_decode( $r['files'], true ) : array(),
			'liked' => in_array( (int) $r['id'], $liked, true ), 'mine' => $me && (int) $r['user_id'] === $me,
			'ai' => self::ai_mark( (int) $r['id'] ), // отметка «Анализ и ответ» — только для модераторов
		);
	}
	private static $mod = null;
	private static function ai_mark( $id ) {
		if ( null === self::$mod ) {
			self::$mod = current_user_can( 'alash_moderate' ) || current_user_can( 'manage_options' );
		}
		if ( ! self::$mod || ! class_exists( 'ALC_AI' ) ) {
			return null;
		}
		$m = ALC_AI::mark( $id );
		return $m ? array( 'v' => $m['v'], 'why' => $m['why'] ) : null;
	}
	private static function liked( $ids ) {
		global $wpdb;
		$me = get_current_user_id();
		if ( ! $me || ! $ids ) {
			return array();
		}
		$in = implode( ',', array_map( 'intval', $ids ) );
		return array_map( 'intval', $wpdb->get_col( $wpdb->prepare( 'SELECT thread_id FROM ' . ALC_DB::t( 'thread_likes' ) . " WHERE user_id = %d AND thread_id IN ($in)", $me ) ) ); // phpcs:ignore WordPress.DB
	}
	private static function rows( $sql ) {
		global $wpdb;
		$rows = $wpdb->get_results( $sql, ARRAY_A ); // phpcs:ignore WordPress.DB
		$lk   = self::liked( wp_list_pluck( $rows, 'id' ) );
		return array_map( function ( $r ) use ( $lk ) { return ALC_Rest::shape( $r, $lk ); }, $rows );
	}

	/* ---------- лента ---------- */
	public static function feed( WP_REST_Request $r ) {
		global $wpdb;
		$t     = ALC_DB::t( 'threads' );
		$page  = max( 1, (int) $r->get_param( 'page' ) );
		$top   = 'top' === $r->get_param( 'sort' );
		$topic = sanitize_key( (string) $r->get_param( 'topic' ) );
		$where = "parent_id = 0 AND status = 'publish'" . ( $topic ? $wpdb->prepare( ' AND topic = %s', $topic ) : '' );
		if ( ! $top ) {
			$posts = self::rows( $wpdb->prepare( "SELECT * FROM $t WHERE $where ORDER BY id DESC LIMIT 20 OFFSET %d", ( $page - 1 ) * 20 ) ); // phpcs:ignore WordPress.DB
			return array( 'posts' => $posts, 'more' => count( $posts ) === 20 );
		}
		/* «Ұсынылған / Рекомендации»: лайки и ответы, свежие выше (считается в PHP — одинаково на MySQL и SQLite) */
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE $where AND created >= %s ORDER BY id DESC LIMIT 300", gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - 30 * DAY_IN_SECONDS ) ), ARRAY_A ); // phpcs:ignore WordPress.DB
		if ( ! $rows ) {
			$rows = $wpdb->get_results( "SELECT * FROM $t WHERE $where ORDER BY id DESC LIMIT 60", ARRAY_A ); // phpcs:ignore WordPress.DB
		}
		$now  = current_time( 'timestamp' );
		$me   = get_current_user_id();
		$pref = self::prefs( $me );
		$sc   = array();
		foreach ( $rows as $x ) {
			$h    = max( 0, ( $now - strtotime( $x['created'] ) ) / 3600 );
			$base = ( 1 + (int) $x['likes'] * 2 + (int) $x['replies'] * 3 ) / pow( $h + 2, 1.2 );
			$au   = (int) $x['anon'] ? 0 : (int) $x['user_id'];
			$boost = 1 + ( $au && isset( $pref['au'][ $au ] ) ? $pref['au'][ $au ] : 0 ) + ( $x['topic'] && isset( $pref['topic'][ $x['topic'] ] ) ? $pref['topic'][ $x['topic'] ] : 0 );
			/* у каждого своя лента: небольшой личный разброс (одинаковый для человека и записи) */
			$jit = $me ? 0.85 + ( hexdec( substr( md5( $me . '|' . $x['id'] ), 0, 6 ) ) / 0xFFFFFF ) * 0.3 : 1;
			$sc[ $x['id'] ] = $base * $boost * $jit;
		}
		usort( $rows, function ( $a, $b ) use ( $sc ) { return $sc[ $b['id'] ] <=> $sc[ $a['id'] ]; } );
		/* автор, которого человек лайкнул последним, — первым: его свежая запись, которую человек ещё не лайкал */
		if ( $me && 1 === $page && ! empty( $pref['last'] ) ) {
			$mine_likes = array_flip( self::liked( wp_list_pluck( $rows, 'id' ) ) );
			foreach ( $pref['last'] as $au ) {
				foreach ( $rows as $i => $x ) {
					if ( (int) $x['user_id'] === $au && ! (int) $x['anon'] && ! isset( $mine_likes[ (int) $x['id'] ] ) ) {
						array_splice( $rows, $i, 1 );
						array_unshift( $rows, $x );
						break 2;
					}
				}
			}
		}
		$rows  = array_slice( $rows, ( $page - 1 ) * 20, 20 );
		$lk    = self::liked( wp_list_pluck( $rows, 'id' ) );
		$posts = array_map( function ( $r ) use ( $lk ) { return ALC_Rest::shape( $r, $lk ); }, $rows );
		$out   = array( 'posts' => $posts, 'more' => count( $posts ) === 20 );
		if ( $page <= 2 && ! $topic ) {
			$out['news'] = self::news_for( $me, $pref, 2 === $page ? 3 : 0 );
		}
		return $out;
	}

	/**
	 * Интересы человека для «Ұсынылған»: авторы, которых он лайкал (последние — сильнее), на кого подписан,
	 * кому отвечал; темы записей, которые лайкал. Слова из этих записей — для подбора новостей.
	 */
	private static function prefs( $me ) {
		$p = array( 'au' => array(), 'topic' => array(), 'last' => array(), 'words' => array() );
		if ( ! $me ) {
			return $p;
		}
		$c = wp_cache_get( 'alc_pref_' . $me, 'alashlaw' );
		if ( is_array( $c ) ) {
			return $c;
		}
		global $wpdb;
		$t    = ALC_DB::t( 'threads' );
		$last = array_map( 'intval', (array) get_user_meta( $me, 'alc_liked_au', true ) );
		$p['last'] = array_slice( $last, 0, 3 );
		foreach ( $last as $i => $au ) {
			$p['au'][ $au ] = ( isset( $p['au'][ $au ] ) ? $p['au'][ $au ] : 0 ) + max( 0.4, 3 - $i * 0.25 );
		}
		$liked = (array) $wpdb->get_results( $wpdb->prepare( "SELECT t.user_id, t.anon, t.topic, t.body FROM " . ALC_DB::t( 'thread_likes' ) . " l JOIN $t t ON t.id = l.thread_id WHERE l.user_id = %d ORDER BY l.thread_id DESC LIMIT 200", $me ), ARRAY_A ); // phpcs:ignore WordPress.DB
		$text  = '';
		foreach ( $liked as $i => $x ) {
			if ( ! (int) $x['anon'] && (int) $x['user_id'] !== $me ) {
				$p['au'][ (int) $x['user_id'] ] = ( isset( $p['au'][ (int) $x['user_id'] ] ) ? $p['au'][ (int) $x['user_id'] ] : 0 ) + 0.5;
			}
			if ( $x['topic'] ) {
				$p['topic'][ $x['topic'] ] = min( 1.5, ( isset( $p['topic'][ $x['topic'] ] ) ? $p['topic'][ $x['topic'] ] : 0 ) + 0.2 );
			}
			if ( $i < 40 ) {
				$text .= ' ' . $x['body'];
			}
		}
		foreach ( array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( 'SELECT user_id FROM ' . ALC_DB::t( 'follows' ) . ' WHERE follower_id = %d', $me ) ) ) as $au ) { // phpcs:ignore WordPress.DB
			$p['au'][ $au ] = ( isset( $p['au'][ $au ] ) ? $p['au'][ $au ] : 0 ) + 1.5;
		}
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT p.user_id, COUNT(*) AS n FROM $t r JOIN $t p ON p.id = r.parent_id WHERE r.user_id = %d AND p.user_id <> %d AND p.anon = 0 GROUP BY p.user_id ORDER BY n DESC LIMIT 20", $me, $me ), ARRAY_A ) as $x ) { // phpcs:ignore WordPress.DB
			$p['au'][ (int) $x['user_id'] ] = ( isset( $p['au'][ (int) $x['user_id'] ] ) ? $p['au'][ (int) $x['user_id'] ] : 0 ) + min( 1.5, 0.3 * (int) $x['n'] );
		}
		foreach ( $p['au'] as $k => $v ) {
			$p['au'][ $k ] = min( 6, $v );
		}
		$text .= ' ' . implode( ' ', (array) $wpdb->get_col( $wpdb->prepare( "SELECT body FROM $t WHERE user_id = %d ORDER BY id DESC LIMIT 20", $me ) ) ); // phpcs:ignore WordPress.DB
		$p['words'] = self::words( $text );
		wp_cache_set( 'alc_pref_' . $me, $p, 'alashlaw', 120 );
		return $p;
	}
	private static function words( $text ) {
		preg_match_all( '/[\p{L}]{5,}/u', mb_strtolower( (string) $text ), $m );
		$stop = array_flip( array( 'которые', 'который', 'потому', 'сейчас', 'просто', 'спасибо', 'только', 'можно', 'нужно', 'будет', 'очень', 'когда', 'тоже', 'деген', 'болады', 'бойынша', 'туралы', 'керек', 'қазір', 'рахмет', 'немесе', 'сондай', 'сіздің', 'біздің' ) );
		$w    = array();
		foreach ( $m[0] as $x ) {
			$x = mb_substr( $x, 0, 6 ); // грубая основа слова: «налогов», «налоги» → «налого»
			if ( ! isset( $stop[ $x ] ) ) {
				$w[ $x ] = ( isset( $w[ $x ] ) ? $w[ $x ] : 0 ) + 1;
			}
		}
		arsort( $w );
		return array_slice( $w, 0, 60, true );
	}
	/** Новости блога в «Ұсынылған»: только те, что похожи на интересы человека (или самые свежие для новичка) */
	private static function news_for( $me, $pref, $skip ) {
		if ( ! class_exists( 'ALS_Blog' ) ) {
			return array();
		}
		$all = array_values( array_filter( ALS_Blog::all( true ), function ( $x ) { return 'news' === $x['tag'] && strtotime( $x['date'] ) > time() - 21 * DAY_IN_SECONDS; } ) );
		if ( ! $all ) {
			return array();
		}
		$now = time();
		foreach ( $all as $i => $n ) {
			$age = max( 0, ( $now - strtotime( $n['date'] ) ) / DAY_IN_SECONDS );
			$hit = 0;
			foreach ( self::words( $n['title_ru'] . ' ' . $n['title_kz'] . ' ' . $n['excerpt_ru'] . ' ' . $n['excerpt_kz'] ) as $w => $c ) {
				if ( isset( $pref['words'][ $w ] ) ) {
					$hit += min( 3, $pref['words'][ $w ] );
				}
			}
			$jit             = 0.9 + ( hexdec( substr( md5( $me . '|n|' . $n['id'] ), 0, 6 ) ) / 0xFFFFFF ) * 0.2;
			$all[ $i ]['_s'] = ( 1 + $hit ) / pow( $age + 1, 0.6 ) * $jit;
			$all[ $i ]['_h'] = $hit;
		}
		usort( $all, function ( $a, $b ) { return $b['_s'] <=> $a['_s']; } );
		/* у кого есть интересы — показываем только совпавшие новости; у новичка — 3 свежие */
		if ( ! empty( $pref['words'] ) ) {
			$fit = array_values( array_filter( $all, function ( $x ) { return $x['_h'] > 0; } ) );
			$all = $fit ? $fit : array_slice( $all, 0, 1 );
		}
		$out = array();
		foreach ( array_slice( $all, $skip, 3 ) as $n ) {
			$out[] = array( 'slug' => $n['slug'], 'date' => $n['date'], 'title_kz' => $n['title_kz'], 'title_ru' => $n['title_ru'], 'excerpt_kz' => $n['excerpt_kz'], 'excerpt_ru' => $n['excerpt_ru'], 'cover' => $n['cover'], 'author' => $n['author'] );
		}
		return $out;
	}
	public static function post( WP_REST_Request $r ) {
		global $wpdb;
		$t  = ALC_DB::t( 'threads' );
		$id = (int) $r['id'];
		$art = $wpdb->get_var( $wpdb->prepare( "SELECT body FROM $t WHERE id = %d AND parent_id = 0 AND status = 'article'", $id ) ); // phpcs:ignore WordPress.DB
		if ( $art ) {
			return array( 'article' => $art ); // комментарии к статье блога — приложение откроет статью
		}
		$p  = self::rows( $wpdb->prepare( "SELECT * FROM $t WHERE id = %d AND parent_id = 0 AND (status = 'publish' OR user_id = %d)", $id, get_current_user_id() ) ); // phpcs:ignore WordPress.DB
		if ( ! $p ) {
			return self::err( 'Жазба табылмады', 'Пост не найден', 404 );
		}
		$replies = self::rows( $wpdb->prepare( "SELECT * FROM $t WHERE parent_id = %d AND (status = 'publish' OR user_id = %d) ORDER BY id ASC LIMIT 300", $id, get_current_user_id() ) ); // phpcs:ignore WordPress.DB
		return array( 'post' => $p[0], 'replies' => $replies );
	}
	/**
	 * Комментарии под статьёй блога. Для каждой статьи — скрытая «опорная» запись (status = article, body = slug),
	 * комментарии — обычные ответы к ней: лайки, ответы друг другу, подписка и профиль работают как в ленте.
	 */
	public static function article_anchor( $slug, $create ) {
		global $wpdb;
		$t    = ALC_DB::t( 'threads' );
		$slug = sanitize_title( $slug );
		$id   = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $t WHERE parent_id = 0 AND status = 'article' AND body = %s LIMIT 1", $slug ) ); // phpcs:ignore WordPress.DB
		if ( ! $id && $create && class_exists( 'ALS_Blog' ) && ALS_Blog::by_slug( $slug ) ) {
			$wpdb->insert( $t, array( 'user_id' => 0, 'parent_id' => 0, 'reply_to' => 0, 'body' => $slug, 'topic' => 'article', 'anon' => 0, 'status' => 'article', 'images' => '', 'files' => '', 'created' => current_time( 'mysql' ) ) ); // phpcs:ignore WordPress.DB
			$id = (int) $wpdb->insert_id;
		}
		return $id;
	}
	public static function article( WP_REST_Request $r ) {
		global $wpdb;
		$t  = ALC_DB::t( 'threads' );
		$id = self::article_anchor( rawurldecode( (string) $r['slug'] ), true );
		if ( ! $id ) {
			return self::err( 'Мақала табылмады', 'Статья не найдена', 404 );
		}
		$replies = self::rows( $wpdb->prepare( "SELECT * FROM $t WHERE parent_id = %d AND (status = 'publish' OR user_id = %d) ORDER BY id ASC LIMIT 300", $id, get_current_user_id() ) ); // phpcs:ignore WordPress.DB
		return array( 'id' => $id, 'replies' => $replies );
	}
	public static function create( WP_REST_Request $r ) {
		global $wpdb;
		$s   = ALC_DB::settings();
		$me  = get_current_user_id();
		if ( get_user_meta( $me, 'alash_banned', true ) ) {
			return self::err( 'Сізге жазуға тыйым салынған', 'Вам запрещено писать в ленту', 403 );
		}
		if ( class_exists( 'ALS_Ban' ) && ALS_Ban::check( $me ) ) {
			return ALS_Ban::check( $me );
		}
		$body = trim( preg_replace( "/\n{3,}/", "\n\n", str_replace( "\r", '', sanitize_textarea_field( (string) $r->get_param( 'body' ) ) ) ) );
		if ( mb_strlen( $body ) < 3 && ! $r->get_param( 'images' ) && ! $r->get_param( 'files' ) ) {
			return self::err( 'Мәтін тым қысқа', 'Слишком короткий текст' );
		}
		if ( mb_strlen( $body ) > 3000 ) {
			return self::err( 'Мәтін 3000 таңбадан аспауы керек', 'Не больше 3000 символов' );
		}
		if ( ALC_Filter::check( $body ) ) {
			return self::err( 'Мәтінде әдепсіз сөздер бар. Түзетіп, қайта жіберіңіз', 'В тексте есть нецензурные слова. Исправьте и отправьте снова', 422 );
		}
		if ( preg_match_all( '#https?://#i', $body ) > 2 ) {
			return self::err( 'Сілтемелер тым көп', 'Слишком много ссылок' );
		}
		/* повторное нажатие «Отправить» (тот же текст в ту же ветку за минуту) — возвращаем уже сохранённую запись, без дубля */
		$dup = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . ALC_DB::t( 'threads' ) . ' WHERE user_id = %d AND parent_id = %d AND body = %s AND created >= %s ORDER BY id DESC LIMIT 1', $me, (int) $r->get_param( 'parent' ), $body, gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - 60 ) ), ARRAY_A ); // phpcs:ignore WordPress.DB
		if ( $dup && '' !== $body ) {
			return array( 'post' => self::shape( $dup ), 'pending' => false, 'dup' => true );
		}
		/* записи — не чаще раза в 20 секунд, ответы — раз в 5 секунд; всего не больше 30 в сутки (ответы — 100) */
		$is_reply = (int) $r->get_param( 'parent' ) > 0;
		$k        = 'alc_rl_' . ( $is_reply ? 'r' : '' ) . $me;
		if ( get_transient( $k ) ) {
			return self::err( 'Сәл күтіңіз', 'Подождите немного', 429 );
		}
		$day = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . ALC_DB::t( 'threads' ) . ' WHERE user_id = %d AND created >= %s', $me, gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - DAY_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB
		if ( $day >= ( $is_reply ? 100 : 30 ) ) {
			return self::err( 'Бүгінге лимит бітті', 'Лимит записей на сегодня исчерпан', 429 );
		}
		/* фото: только загруженные через /upload на этот сайт, до 4 */
		$imgs = array();
		$up   = wp_upload_dir();
		foreach ( array_slice( (array) $r->get_param( 'images' ), 0, 4 ) as $u ) {
			$u = esc_url_raw( (string) $u );
			if ( $u && 0 === strpos( $u, $up['baseurl'] . '/alash-community/' ) ) {
				$imgs[] = $u;
			}
		}
		$files = array();
		foreach ( array_slice( (array) $r->get_param( 'files' ), 0, 4 ) as $f ) {
			$fu = esc_url_raw( (string) ( isset( $f['url'] ) ? $f['url'] : '' ) );
			if ( $fu && 0 === strpos( $fu, $up['baseurl'] . '/alash-community/' ) ) {
				$files[] = array( 'url' => $fu, 'name' => sanitize_file_name( mb_substr( (string) ( isset( $f['name'] ) ? $f['name'] : basename( $fu ) ), 0, 120 ) ) );
			}
		}
		$parent = (int) $r->get_param( 'parent' );
		if ( $parent && ! $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . ALC_DB::t( 'threads' ) . " WHERE id = %d AND parent_id = 0 AND status IN ('publish','article')", $parent ) ) ) { // phpcs:ignore WordPress.DB
			return self::err( 'Жазба табылмады', 'Пост не найден', 404 );
		}
		/* ответ конкретному человеку внутри ветки (как в Threads) */
		$to = (int) $r->get_param( 'to' );
		if ( $to && ( ! $parent || ! $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . ALC_DB::t( 'threads' ) . ' WHERE id = %d AND parent_id = %d', $to, $parent ) ) ) ) { // phpcs:ignore WordPress.DB
			$to = 0;
		}
		$status = 'publish'; // публикуется сразу у всех; мат блокирует фильтр, остальное удаляет модератор
		$row = array( 'user_id' => $me, 'parent_id' => $parent, 'reply_to' => $to, 'body' => $body, 'topic' => sanitize_key( (string) $r->get_param( 'topic' ) ), 'anon' => $r->get_param( 'anon' ) && ! $parent ? 1 : 0, 'status' => $status, 'images' => $imgs ? wp_json_encode( $imgs ) : '', 'files' => $files ? wp_json_encode( $files ) : '', 'created' => current_time( 'mysql' ) );
		$ok  = $wpdb->insert( ALC_DB::t( 'threads' ), $row ); // phpcs:ignore WordPress.DB
		if ( ! $ok ) {
			/* таблица не та (старая версия, сбой обновления) — чиним и пробуем ещё раз */
			$first = $wpdb->last_error;
			ALC_DB::repair();
			$ok = $wpdb->insert( ALC_DB::t( 'threads' ), $row ); // phpcs:ignore WordPress.DB
			if ( ! $ok ) {
				update_option( 'alashlaw_community_last_error', current_time( 'mysql' ) . ' — ' . ( $wpdb->last_error ? $wpdb->last_error : $first ), false );
				return self::err( 'Жазба сақталмады: ' . ( $wpdb->last_error ? $wpdb->last_error : $first ), 'Запись не сохранилась: ' . ( $wpdb->last_error ? $wpdb->last_error : $first ), 500 );
			}
		}
		$id = (int) $wpdb->insert_id;
		if ( $parent && 'publish' === $status ) {
			$wpdb->query( $wpdb->prepare( 'UPDATE ' . ALC_DB::t( 'threads' ) . ' SET replies = replies + 1 WHERE id = %d', $parent ) ); // phpcs:ignore WordPress.DB
			ALC_Push::on_reply( $id, $parent, $me ); // уведомление автору записи и участникам ветки
		}
		set_transient( $k, 1, $is_reply ? 5 : 20 );
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . ALC_DB::t( 'threads' ) . ' WHERE id = %d', $id ), ARRAY_A ); // phpcs:ignore WordPress.DB
		if ( ! $row ) {
			return self::err( 'Жазба сақталмады', 'Запись не сохранилась', 500 );
		}
		/* после публикации: Alash.ai проверяет на нарушения (удаляет) и при необходимости отвечает */
		if ( class_exists( 'ALC_AI' ) ) {
			ALC_AI::queue( $id );
		}
		return array( 'post' => self::shape( $row ), 'pending' => false );
	}
	/**
	 * Вложение к записи (FormData, поле «file»): фото (jpg/png/webp/heic, уже уменьшено в браузере)
	 * или документ (pdf, doc, docx, txt) до 8 МБ. Лимит — 20 файлов в сутки.
	 */
	public static function upload( WP_REST_Request $r ) {
		$me = get_current_user_id();
		if ( get_user_meta( $me, 'alash_banned', true ) ) {
			return self::err( 'Сізге жазуға тыйым салынған', 'Вам запрещено писать в ленту', 403 );
		}
		if ( class_exists( 'ALS_Ban' ) && ALS_Ban::check( $me ) ) {
			return ALS_Ban::check( $me );
		}
		$k = 'alc_up_' . $me . gmdate( 'Ymd' );
		$n = (int) get_transient( $k );
		if ( $n >= 20 ) {
			return self::err( 'Бүгінге лимит бітті', 'Лимит файлов на сегодня исчерпан', 429 );
		}
		$f = $r->get_file_params();
		$f = isset( $f['file'] ) ? $f['file'] : null;
		if ( ! $f || ! empty( $f['error'] ) || ! is_uploaded_file( $f['tmp_name'] ) ) {
			return self::err( 'Файл жүктелмеді', 'Файл не загрузился (возможно, слишком большой)', 400 );
		}
		if ( $f['size'] > 8 * MB_IN_BYTES ) {
			return self::err( 'Файл 8 МБ-тан аспауы керек', 'Файл не больше 8 МБ', 400 );
		}
		$allowed = array( 'jpg|jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'pdf' => 'application/pdf', 'doc' => 'application/msword', 'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'txt' => 'text/plain' );
		$chk = wp_check_filetype_and_ext( $f['tmp_name'], $f['name'], $allowed );
		if ( empty( $chk['ext'] ) ) {
			return self::err( 'Бұл файл түріне болмайды (сурет, PDF, DOC, DOCX, TXT)', 'Такой тип файла нельзя (фото, PDF, DOC, DOCX, TXT)', 400 );
		}
		$is_img = 0 === strpos( $chk['type'], 'image/' );
		if ( $is_img && ! @getimagesize( $f['tmp_name'] ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
			return self::err( 'Сурет қате', 'Неверное изображение', 400 );
		}
		$dir = function ( $u ) { $u['subdir'] = '/alash-community' . $u['subdir']; $u['path'] = $u['basedir'] . $u['subdir']; $u['url'] = $u['baseurl'] . $u['subdir']; return $u; };
		add_filter( 'upload_dir', $dir );
		$res = wp_upload_bits( ( $is_img ? 'photo-' : 'doc-' ) . $me . '-' . wp_generate_password( 10, false ) . '.' . $chk['ext'], null, file_get_contents( $f['tmp_name'] ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		remove_filter( 'upload_dir', $dir );
		if ( ! empty( $res['error'] ) ) {
			return self::err( 'Сақтау мүмкін болмады', 'Не удалось сохранить: ' . $res['error'], 500 );
		}
		set_transient( $k, $n + 1, DAY_IN_SECONDS );
		return array( 'url' => $res['url'], 'image' => $is_img, 'name' => sanitize_file_name( $f['name'] ), 'size' => (int) $f['size'] );
	}

	public static function like( WP_REST_Request $r ) {
		global $wpdb;
		$id = (int) $r->get_param( 'id' );
		$me = get_current_user_id();
		$lt = ALC_DB::t( 'thread_likes' );
		$t  = ALC_DB::t( 'threads' );
		if ( $wpdb->get_var( $wpdb->prepare( "SELECT thread_id FROM $lt WHERE thread_id = %d AND user_id = %d", $id, $me ) ) ) { // phpcs:ignore WordPress.DB
			$wpdb->delete( $lt, array( 'thread_id' => $id, 'user_id' => $me ) ); // phpcs:ignore WordPress.DB
			$wpdb->query( $wpdb->prepare( "UPDATE $t SET likes = CASE WHEN likes > 0 THEN likes - 1 ELSE 0 END WHERE id = %d", $id ) ); // phpcs:ignore WordPress.DB
			$on = false;
		} else {
			$wpdb->insert( $lt, array( 'thread_id' => $id, 'user_id' => $me ) ); // phpcs:ignore WordPress.DB
			$wpdb->query( $wpdb->prepare( "UPDATE $t SET likes = likes + 1 WHERE id = %d", $id ) ); // phpcs:ignore WordPress.DB
			$on = true;
			/* рекомендации: автор, которого лайкнули последним, выходит первым в «Ұсынылған» */
			$au = (int) $wpdb->get_var( $wpdb->prepare( "SELECT user_id FROM $t WHERE id = %d AND anon = 0", $id ) ); // phpcs:ignore WordPress.DB
			if ( $au && $au !== $me ) {
				$last = array_values( array_diff( array_map( 'intval', (array) get_user_meta( $me, 'alc_liked_au', true ) ), array( $au ) ) );
				array_unshift( $last, $au );
				update_user_meta( $me, 'alc_liked_au', array_slice( $last, 0, 20 ) );
			}
		}
		return array( 'liked' => $on, 'likes' => (int) $wpdb->get_var( $wpdb->prepare( "SELECT likes FROM $t WHERE id = %d", $id ) ) ); // phpcs:ignore WordPress.DB
	}
	public static function report( WP_REST_Request $r ) {
		global $wpdb;
		$id = (int) $r->get_param( 'id' );
		$t  = ALC_DB::t( 'threads' );
		$ok = $wpdb->insert( ALC_DB::t( 'thread_reports' ), array( 'thread_id' => $id, 'user_id' => get_current_user_id(), 'reason' => sanitize_text_field( mb_substr( (string) $r->get_param( 'reason' ), 0, 200 ) ), 'created' => current_time( 'mysql' ) ) ); // phpcs:ignore WordPress.DB
		if ( $ok ) {
			$wpdb->query( $wpdb->prepare( "UPDATE $t SET reports = reports + 1 WHERE id = %d", $id ) ); // phpcs:ignore WordPress.DB
			/* много жалоб — скрыть до проверки модератором */
			$lim = (int) ALC_DB::settings()['reports_hide'];
			if ( $lim > 0 ) {
				$wpdb->query( $wpdb->prepare( "UPDATE $t SET status = 'pending' WHERE id = %d AND status = 'publish' AND reports >= %d", $id, $lim ) ); // phpcs:ignore WordPress.DB
			}
		}
		return array( 'ok' => true );
	}
	public static function delete( WP_REST_Request $r ) {
		global $wpdb;
		$id  = (int) $r->get_param( 'id' );
		$t   = ALC_DB::t( 'threads' );
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE id = %d", $id ), ARRAY_A ); // phpcs:ignore WordPress.DB
		if ( ! $row || ( (int) $row['user_id'] !== get_current_user_id() && ! current_user_can( 'alash_moderate' ) ) ) {
			return self::err( 'Рұқсат жоқ', 'Нет доступа', 403 );
		}
		self::remove( $row );
		return array( 'ok' => true );
	}
	/** Человека удалили (из админки или из WordPress) — убираем его записи, лайки, подписки и личные сообщения */
	public static function purge_user( $uid ) {
		global $wpdb;
		$uid = (int) $uid;
		$t   = ALC_DB::t( 'threads' );
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE user_id = %d", $uid ), ARRAY_A ) as $row ) { // phpcs:ignore WordPress.DB
			self::remove( $row );
		}
		$lt = ALC_DB::t( 'thread_likes' );
		$wpdb->query( $wpdb->prepare( "UPDATE $t SET likes = CASE WHEN likes > 0 THEN likes - 1 ELSE 0 END WHERE id IN ( SELECT thread_id FROM $lt WHERE user_id = %d )", $uid ) ); // phpcs:ignore WordPress.DB
		$wpdb->delete( ALC_DB::t( 'thread_likes' ), array( 'user_id' => $uid ) ); // phpcs:ignore WordPress.DB
		$wpdb->delete( ALC_DB::t( 'thread_reports' ), array( 'user_id' => $uid ) ); // phpcs:ignore WordPress.DB
		$wpdb->delete( ALC_DB::t( 'follows' ), array( 'user_id' => $uid ) ); // phpcs:ignore WordPress.DB
		$wpdb->delete( ALC_DB::t( 'follows' ), array( 'follower_id' => $uid ) ); // phpcs:ignore WordPress.DB
		$wpdb->delete( ALC_DB::t( 'dm' ), array( 'from_id' => $uid ) ); // phpcs:ignore WordPress.DB
		$wpdb->delete( ALC_DB::t( 'dm' ), array( 'to_id' => $uid ) ); // phpcs:ignore WordPress.DB
	}
	private static function remove( $row ) {
		global $wpdb;
		$t = ALC_DB::t( 'threads' );
		$wpdb->delete( $t, array( 'id' => (int) $row['id'] ) ); // phpcs:ignore WordPress.DB
		$wpdb->delete( $t, array( 'parent_id' => (int) $row['id'] ) ); // phpcs:ignore WordPress.DB
		if ( (int) $row['parent_id'] && 'publish' === $row['status'] ) {
			$wpdb->query( $wpdb->prepare( "UPDATE $t SET replies = CASE WHEN replies > 0 THEN replies - 1 ELSE 0 END WHERE id = %d", (int) $row['parent_id'] ) ); // phpcs:ignore WordPress.DB
		}
	}

	/* ---------- профиль ---------- */
	public static function user( WP_REST_Request $r ) {
		global $wpdb;
		$id = (int) $r['id'];
		$u  = get_user_by( 'id', $id );
		if ( ! $u ) {
			return self::err( 'Пайдаланушы табылмады', 'Пользователь не найден', 404 );
		}
		$t    = ALC_DB::t( 'threads' );
		$self = get_current_user_id() === $id;
		$an   = $self ? '' : ' AND anon = 0';
		$posts = self::rows( $wpdb->prepare( "SELECT * FROM $t WHERE user_id = %d AND parent_id = 0 AND status = 'publish'$an ORDER BY id DESC LIMIT 50", $id ) ); // phpcs:ignore WordPress.DB
		$replies = self::rows( $wpdb->prepare( "SELECT * FROM $t WHERE user_id = %d AND parent_id > 0 AND status = 'publish' ORDER BY id DESC LIMIT 50", $id ) ); // phpcs:ignore WordPress.DB
		$a = self::author( $id );
		$a['since'] = substr( $u->user_registered, 0, 10 );
		$a['count'] = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE user_id = %d AND parent_id = 0 AND status = 'publish'$an", $id ) ); // phpcs:ignore WordPress.DB
		$f              = ALC_DB::t( 'follows' );
		$a['followers'] = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $f WHERE user_id = %d", $id ) ); // phpcs:ignore WordPress.DB
		$a['following'] = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $f WHERE follower_id = %d", $id ) ); // phpcs:ignore WordPress.DB
		$a['friends']   = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $f a JOIN $f b ON b.follower_id = a.user_id AND b.user_id = a.follower_id WHERE a.follower_id = %d", $id ) ); // phpcs:ignore WordPress.DB
		return array( 'user' => $a, 'posts' => $posts, 'replies' => $replies, 'self' => $self );
	}

	/* ---------- модерация ---------- */
	public static function mod_list( WP_REST_Request $r ) {
		global $wpdb;
		$t = ALC_DB::t( 'threads' );
		$f = sanitize_key( (string) $r->get_param( 'f' ) );
		$w = array( 'pending' => "status = 'pending'", 'reported' => 'reports > 0', 'hidden' => "status = 'hidden'" );
		$where = isset( $w[ $f ] ) ? $w[ $f ] : '1=1';
		$rows  = $wpdb->get_results( "SELECT * FROM $t WHERE $where ORDER BY id DESC LIMIT 100", ARRAY_A ); // phpcs:ignore WordPress.DB
		$out   = array();
		foreach ( $rows as $x ) {
			$s                = self::shape( $x );
			$s['real']        = self::author( (int) $x['user_id'] ); // модератор видит автора даже у анонимных
			$s['reports']     = (int) $x['reports'];
			$s['banned']      = (bool) get_user_meta( (int) $x['user_id'], 'alash_banned', true );
			$s['reasons']     = $wpdb->get_col( $wpdb->prepare( 'SELECT reason FROM ' . ALC_DB::t( 'thread_reports' ) . ' WHERE thread_id = %d', (int) $x['id'] ) ); // phpcs:ignore WordPress.DB
			$out[]            = $s;
		}
		$c = function ( $w2 ) use ( $wpdb, $t ) { return (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t WHERE $w2" ); }; // phpcs:ignore WordPress.DB
		return array( 'rows' => $out, 'counts' => array( 'pending' => $c( $w['pending'] ), 'reported' => $c( $w['reported'] ), 'hidden' => $c( $w['hidden'] ) ) );
	}
	public static function mod_act( WP_REST_Request $r ) {
		global $wpdb;
		$t   = ALC_DB::t( 'threads' );
		$id  = (int) $r->get_param( 'id' );
		$act = sanitize_key( (string) $r->get_param( 'act' ) );
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE id = %d", $id ), ARRAY_A ); // phpcs:ignore WordPress.DB
		if ( ! $row ) {
			return self::err( 'Жоқ', 'Не найдено', 404 );
		}
		if ( 'approve' === $act ) {
			$wpdb->update( $t, array( 'status' => 'publish', 'reports' => 0 ), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB
			$wpdb->delete( ALC_DB::t( 'thread_reports' ), array( 'thread_id' => $id ) ); // phpcs:ignore WordPress.DB
			if ( 'pending' === $row['status'] && (int) $row['parent_id'] ) {
				$wpdb->query( $wpdb->prepare( "UPDATE $t SET replies = replies + 1 WHERE id = %d", (int) $row['parent_id'] ) ); // phpcs:ignore WordPress.DB
			}
		} elseif ( 'hide' === $act ) {
			$wpdb->update( $t, array( 'status' => 'hidden' ), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB
		} elseif ( 'delete' === $act ) {
			self::remove( $row );
		} elseif ( 'ban' === $act || 'unban' === $act ) {
			if ( user_can( (int) $row['user_id'], 'manage_options' ) ) {
				return self::err( 'Болмайды', 'Нельзя заблокировать владельца', 400 );
			}
			'ban' === $act ? update_user_meta( (int) $row['user_id'], 'alash_banned', 1 ) : delete_user_meta( (int) $row['user_id'], 'alash_banned' );
			if ( 'ban' === $act ) {
				$wpdb->update( $t, array( 'status' => 'hidden' ), array( 'user_id' => (int) $row['user_id'] ) ); // phpcs:ignore WordPress.DB
			}
		}
		do_action( 'alashlaw_audit', 'community.' . $act, array( 'id' => $id ) );
		return array( 'ok' => true );
	}
	public static function mod_status( WP_REST_Request $r ) {
		$fixed = 'POST' === $r->get_method() ? ALC_DB::repair() : array();
		if ( 'POST' === $r->get_method() ) {
			delete_option( 'alashlaw_community_last_error' );
		}
		return array_merge( ALC_DB::status(), array( 'fixed' => $fixed ) );
	}
	public static function mod_settings( WP_REST_Request $r ) {
		if ( 'POST' === $r->get_method() ) {
			update_option( 'alashlaw_community', array(
				'premod'       => 0,
				'words'        => sanitize_textarea_field( (string) $r->get_param( 'words' ) ),
				'reports_hide' => max( 0, (int) $r->get_param( 'reports_hide' ) ),
				'on'           => 1,
			), false );
		}
		return ALC_DB::settings();
	}
}
