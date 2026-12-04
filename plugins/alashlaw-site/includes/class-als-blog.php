<?php
/**
 * Блог ALASHLAW: тип записей alash_post (kz/ru), публичный REST и стартовые статьи.
 * Статьи добавляются и редактируются в приложении администратора (плагин «ALASHLAW — Админ»).
 */
defined( 'ABSPATH' ) || exit;

class ALS_Blog {

	const PT   = 'alash_post';
	const SEED = 3;
	const AUTHOR = 'Муратбаев Нуржан'; // автор статей и новостей по умолчанию (с согласия владельца)

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'init', array( __CLASS__, 'fix_slugs' ), 40 );
		add_filter( 'rest_post_dispatch', array( __CLASS__, 'nocache' ), 10, 3 );
		add_action( 'rest_api_init', function () {
			register_rest_route( ALS_NS, '/blog', array( 'methods' => 'GET', 'permission_callback' => '__return_true', 'callback' => function () { return array( 'posts' => ALS_Blog::all( true ) ); } ) );
			register_rest_route( ALS_NS, '/blog/(?P<slug>[a-zA-Z0-9\-%]+)', array( 'methods' => 'GET', 'permission_callback' => '__return_true', 'callback' => function ( $r ) {
				$p = ALS_Blog::by_slug( rawurldecode( $r['slug'] ) );
				return $p ? $p : new WP_Error( 'als_404', 'not found', array( 'status' => 404 ) );
			} ) );
		} );
	}

	/* Блог не кэшируется (LiteSpeed и др. по умолчанию кэшируют REST) — новая статья видна сразу */
	public static function nocache( $res, $server, $req ) {
		if ( 0 === strpos( $req->get_route(), '/' . ALS_NS . '/blog' ) && $res instanceof WP_HTTP_Response ) {
			$res->header( 'Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0' );
			$res->header( 'X-LiteSpeed-Cache-Control', 'no-cache' );
			$res->header( 'CDN-Cache-Control', 'no-store' );
			do_action( 'litespeed_control_set_nocache', 'alashlaw blog' );
		}
		return $res;
	}
	public static function purge() {
		delete_transient( 'alashlaw_blog' );
		do_action( 'litespeed_purge_all' );                 // LiteSpeed Cache
		if ( function_exists( 'rocket_clean_domain' ) ) {   // WP Rocket
			rocket_clean_domain();
		}
		if ( function_exists( 'w3tc_flush_all' ) ) {         // W3 Total Cache
			w3tc_flush_all();
		}
		if ( function_exists( 'wp_cache_clear_cache' ) ) {   // WP Super Cache
			wp_cache_clear_cache();
		}
	}
	/** Латинский адрес статьи: «Новый закон о Pinduoduo» → novyy-zakon-o-pinduoduo */
	public static function slugify( $t ) {
		$map = array( 'а'=>'a','б'=>'b','в'=>'v','г'=>'g','д'=>'d','е'=>'e','ё'=>'e','ж'=>'zh','з'=>'z','и'=>'i','й'=>'y','к'=>'k','л'=>'l','м'=>'m','н'=>'n','о'=>'o','п'=>'p','р'=>'r','с'=>'s','т'=>'t','у'=>'u','ф'=>'f','х'=>'h','ц'=>'ts','ч'=>'ch','ш'=>'sh','щ'=>'sch','ъ'=>'','ы'=>'y','ь'=>'','э'=>'e','ю'=>'yu','я'=>'ya',
			'ә'=>'a','ғ'=>'g','қ'=>'k','ң'=>'n','ө'=>'o','ұ'=>'u','ү'=>'u','һ'=>'h','і'=>'i' );
		$t = strtr( mb_strtolower( (string) $t ), $map );
		$t = sanitize_title( remove_accents( $t ) );
		$t = preg_replace( '/%[0-9a-f]{2}/i', '', $t );
		$t = trim( preg_replace( '/-+/', '-', $t ), '-' );
		return $t ? substr( $t, 0, 80 ) : 'post-' . time();
	}
	/** Один раз: старые статьи с кириллицей в адресе (%d0%..) получают латинский адрес */
	public static function fix_slugs() {
		if ( get_option( 'alashlaw_blog_slugfix' ) ) {
			return;
		}
		foreach ( get_posts( array( 'post_type' => self::PT, 'post_status' => 'any', 'numberposts' => 500 ) ) as $p ) {
			if ( false !== strpos( $p->post_name, '%' ) || '' === $p->post_name ) {
				$t = (string) get_post_meta( $p->ID, '_al_title_ru', true );
				wp_update_post( array( 'ID' => $p->ID, 'post_name' => wp_unique_post_slug( self::slugify( $t ? $t : $p->post_title ), $p->ID, $p->post_status, self::PT, 0 ) ) );
			}
		}
		update_option( 'alashlaw_blog_slugfix', 1, false );
		self::purge();
	}

	public static function register() {
		register_post_type( self::PT, array( 'label' => 'ALASHLAW Блог', 'public' => false, 'show_ui' => false, 'supports' => array( 'title', 'editor' ), 'rewrite' => false ) );
	}

	/** Стартовые статьи (web/data/blog.json) — один раз при активации. */
	public static function seed() {
		$done = (int) get_option( 'alashlaw_blog_seeded' );
		if ( $done >= self::SEED ) {
			return;
		}
		self::register();
		$list = json_decode( (string) file_get_contents( ALS_DIR . 'web/data/blog.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		foreach ( (array) $list as $p ) {
			$v = isset( $p['v'] ) ? (int) $p['v'] : 1;
			/* новые стартовые записи добавляются при обновлении; удалённые администратором — не возвращаются */
			if ( $v > $done && ! get_posts( array( 'post_type' => self::PT, 'name' => sanitize_title( $p['slug'] ), 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids' ) ) ) {
				self::save( $p );
			}
		}
		/* v3: у стартовых новостей рисунки заменены фотографиями (если администратор не поменял обложку сам) */
		foreach ( (array) $list as $p ) {
			if ( empty( $p['cover'] ) || ! preg_match( '#\.jpg$#', $p['cover'] ) ) {
				continue;
			}
			$ids = get_posts( array( 'post_type' => self::PT, 'name' => sanitize_title( $p['slug'] ), 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids' ) );
			if ( $ids && preg_match( '#^@img/news-.*\.svg$#', (string) get_post_meta( $ids[0], '_al_cover', true ) ) ) {
				update_post_meta( $ids[0], '_al_cover', $p['cover'] );
				update_post_meta( $ids[0], '_al_credit', isset( $p['credit'] ) ? sanitize_text_field( $p['credit'] ) : '' );
				delete_transient( 'alashlaw_blog' );
			}
		}
		update_option( 'alashlaw_blog_seeded', self::SEED, false );
	}

	/** Обложка: ссылка или файл плагина «@img/…». */
	public static function cover( $c ) {
		$c = (string) $c;
		return preg_match( '#^@(img/[a-z0-9\-]+\.(svg|png|jpe?g|webp))$#', $c, $m ) ? ALS_URL . 'web/assets/' . $m[1] : $c;
	}

	public static function save( $p, $id = 0 ) {
		$data = array(
			'post_type'    => self::PT,
			'post_status'  => isset( $p['status'] ) && 'draft' === $p['status'] ? 'draft' : 'publish',
			'post_title'   => sanitize_text_field( isset( $p['title_kz'] ) ? $p['title_kz'] : '' ),
			'post_content' => sanitize_textarea_field( isset( $p['body_kz'] ) ? $p['body_kz'] : '' ),
			'post_name'    => self::slugify( ! empty( $p['slug'] ) ? rawurldecode( $p['slug'] ) : ( ! empty( $p['title_ru'] ) ? $p['title_ru'] : ( isset( $p['title_kz'] ) ? $p['title_kz'] : 'post' ) ) ),
		);
		if ( ! empty( $p['date'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $p['date'] ) ) {
			$data['post_date'] = $p['date'] . ' 10:00:00';
		}
		if ( $id ) {
			$data['ID'] = (int) $id;
			$id         = wp_update_post( $data, true );
		} else {
			$id = wp_insert_post( $data, true );
		}
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		foreach ( array( 'title_ru', 'excerpt_kz', 'excerpt_ru', 'tag', 'author', 'credit' ) as $k ) {
			update_post_meta( $id, '_al_' . $k, sanitize_text_field( isset( $p[ $k ] ) ? $p[ $k ] : '' ) );
		}
		update_post_meta( $id, '_al_body_ru', sanitize_textarea_field( isset( $p['body_ru'] ) ? $p['body_ru'] : '' ) );
		$cv = isset( $p['cover'] ) ? (string) $p['cover'] : '';
		update_post_meta( $id, '_al_cover', preg_match( '#^@img/[a-z0-9\-]+\.(svg|png|jpe?g|webp)$#', $cv ) ? $cv : esc_url_raw( $cv ) );
		self::purge();
		return $id;
	}

	public static function shape( $post, $full ) {
		$m   = function ( $k ) use ( $post ) { return (string) get_post_meta( $post->ID, '_al_' . $k, true ); };
		$out = array(
			'id' => $post->ID, 'slug' => $post->post_name, 'date' => substr( $post->post_date, 0, 10 ), 'time' => substr( $post->post_date, 11, 5 ), 'status' => $post->post_status, 'tag' => $m( 'tag' ),
			'title_kz' => $post->post_title, 'title_ru' => $m( 'title_ru' ), 'excerpt_kz' => $m( 'excerpt_kz' ), 'excerpt_ru' => $m( 'excerpt_ru' ), 'cover' => self::cover( $m( 'cover' ) ), 'author' => '' !== $m( 'author' ) ? $m( 'author' ) : self::AUTHOR, 'founder' => in_array( $m( 'author' ), array( '', self::AUTHOR ), true ), 'credit' => $m( 'credit' ),
		);
		if ( $full ) {
			$out['body_kz'] = $post->post_content;
			$out['body_ru'] = $m( 'body_ru' );
		}
		return $out;
	}

	public static function all( $public, $full = false ) {
		$q = get_posts( array( 'post_type' => self::PT, 'post_status' => $public ? 'publish' : array( 'publish', 'draft' ), 'numberposts' => 200, 'orderby' => 'date', 'order' => 'DESC' ) );
		return array_map( function ( $p ) use ( $full ) { return ALS_Blog::shape( $p, $full ); }, $q );
	}

	public static function by_slug( $slug ) {
		$q = get_posts( array( 'post_type' => self::PT, 'post_status' => 'publish', 'name' => sanitize_title( $slug ), 'numberposts' => 1 ) );
		if ( ! $q ) {
			$q = get_posts( array( 'post_type' => self::PT, 'post_status' => 'publish', 'name' => self::slugify( $slug ), 'numberposts' => 1 ) );
		}
		return $q ? self::shape( $q[0], true ) : null;
	}
}
