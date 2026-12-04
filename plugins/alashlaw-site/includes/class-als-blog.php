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
		add_action( 'rest_api_init', function () {
			register_rest_route( ALS_NS, '/blog', array( 'methods' => 'GET', 'permission_callback' => '__return_true', 'callback' => function () { return array( 'posts' => ALS_Blog::all( true ) ); } ) );
			register_rest_route( ALS_NS, '/blog/(?P<slug>[a-z0-9\-]+)', array( 'methods' => 'GET', 'permission_callback' => '__return_true', 'callback' => function ( $r ) {
				$p = ALS_Blog::by_slug( $r['slug'] );
				return $p ? $p : new WP_Error( 'als_404', 'not found', array( 'status' => 404 ) );
			} ) );
		} );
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
			'post_name'    => sanitize_title( ! empty( $p['slug'] ) ? $p['slug'] : ( ! empty( $p['title_ru'] ) ? $p['title_ru'] : ( isset( $p['title_kz'] ) ? $p['title_kz'] : 'post' ) ) ),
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
		delete_transient( 'alashlaw_blog' );
		return $id;
	}

	public static function shape( $post, $full ) {
		$m   = function ( $k ) use ( $post ) { return (string) get_post_meta( $post->ID, '_al_' . $k, true ); };
		$out = array(
			'id' => $post->ID, 'slug' => $post->post_name, 'date' => substr( $post->post_date, 0, 10 ), 'time' => substr( $post->post_date, 11, 5 ), 'status' => $post->post_status, 'tag' => $m( 'tag' ),
			'title_kz' => $post->post_title, 'title_ru' => $m( 'title_ru' ), 'excerpt_kz' => $m( 'excerpt_kz' ), 'excerpt_ru' => $m( 'excerpt_ru' ), 'cover' => self::cover( $m( 'cover' ) ), 'author' => '' !== $m( 'author' ) ? $m( 'author' ) : self::AUTHOR, 'credit' => $m( 'credit' ),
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
		return $q ? self::shape( $q[0], true ) : null;
	}
}
