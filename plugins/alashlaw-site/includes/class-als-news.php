<?php
/**
 * Рассылка новостей на почту.
 * Новая запись блога опубликована → письмо (обложка, заголовок, кратко, «Читать полностью») всем, у кого есть почта
 * и кто не отписался. Отправка партиями по 40 писем раз в 2 минуты — чтобы хостинг не посчитал сайт спамером.
 * Отписаться: ссылка в каждом письме (без входа) или переключатель в Аккаунте.
 */
defined( 'ABSPATH' ) || exit;

class ALS_News {

	const Q     = 'alashlaw_news_q';
	const BATCH = 40;
	const META  = 'alash_news'; // 'off' — отписан

	public static function init() {
		add_action( 'transition_post_status', array( __CLASS__, 'publish' ), 10, 3 );
		add_action( 'alashlaw_news_send', array( __CLASS__, 'run' ) );
		add_action( 'init', array( __CLASS__, 'unsub' ), 1 );
	}

	public static function enabled() {
		$a = class_exists( 'ALS_Auth' ) ? ALS_Auth::get() : array();
		return ! isset( $a['news_mail'] ) || ! empty( $a['news_mail'] );
	}

	/** Новая запись опубликована — ставим в очередь (один раз на запись; стартовые и старые записи не рассылаются) */
	public static function publish( $new, $old, $post ) {
		if ( 'publish' !== $new || 'publish' === $old || ALS_Blog::PT !== $post->post_type || ! self::enabled() ) {
			return;
		}
		if ( get_post_meta( $post->ID, '_al_mailed', true ) || strtotime( $post->post_date ) < current_time( 'timestamp' ) - 3 * DAY_IN_SECONDS ) {
			return;
		}
		update_post_meta( $post->ID, '_al_mailed', time() );
		self::queue( $post->ID );
	}

	public static function queue( $post_id ) {
		$q   = (array) get_option( self::Q, array() );
		$q[] = array( 'post' => (int) $post_id, 'after' => 0, 'sent' => 0 );
		update_option( self::Q, $q, false );
		if ( ! wp_next_scheduled( 'alashlaw_news_send' ) ) {
			wp_schedule_single_event( time() + 60, 'alashlaw_news_send' );
		}
	}

	/** Одна партия писем */
	public static function run() {
		$q = (array) get_option( self::Q, array() );
		if ( ! $q ) {
			return;
		}
		$job  = $q[0];
		$post = get_post( (int) $job['post'] );
		if ( ! $post || 'publish' !== $post->post_status ) {
			array_shift( $q );
		} else {
			$p     = ALS_Blog::shape( $post, false );
			$n = 0;
			foreach ( self::users_after( (int) $job['after'] ) as $u ) {
				if ( $n >= self::BATCH ) {
					break;
				}
				$job['after'] = $u->ID; // двигаемся по всем аккаунтам, даже если этому письмо не положено
				if ( ! ALS_Reset::real_email( $u ) || 'off' === get_user_meta( $u->ID, self::META, true ) || get_user_meta( $u->ID, 'alash_banned', true ) ) {
					continue;
				}
				$n++;
				if ( ALS_Mail::news( $u, $p ) ) {
					$job['sent']++;
				}
			}
			if ( ! self::ids_after( (int) $job['after'] ) ) {
				array_shift( $q );
				do_action( 'alashlaw_audit', 'news.mail', array( 'post' => $post->ID, 'sent' => $job['sent'] ) );
			} else {
				$q[0] = $job;
			}
		}
		update_option( self::Q, $q, false );
		if ( $q ) {
			wp_schedule_single_event( time() + 120, 'alashlaw_news_send' );
		}
	}

	/** ID пользователей после указанного (порциями по 200) */
	private static function ids_after( $after ) {
		global $wpdb;
		return array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->users} WHERE ID > %d ORDER BY ID ASC LIMIT 200", $after ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	private static function users_after( $after ) {
		$ids = self::ids_after( $after );
		return $ids ? get_users( array( 'include' => $ids, 'orderby' => 'ID', 'order' => 'ASC' ) ) : array();
	}

	/** Сколько писем в очереди (для админки) */
	public static function status() {
		$q = (array) get_option( self::Q, array() );
		return array( 'jobs' => count( $q ), 'on' => self::enabled() );
	}

	/** Ссылка «Отписаться» из письма */
	public static function unsub() {
		if ( empty( $_GET['alashlaw_unsub'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$v  = sanitize_text_field( wp_unslash( $_GET['alashlaw_unsub'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		$ok = false;
		if ( preg_match( '/^(\d+)\.([a-f0-9]{20})$/', $v, $m ) && hash_equals( substr( wp_hash( 'unsub|' . $m[1] ), 0, 20 ), $m[2] ) && get_user_by( 'id', (int) $m[1] ) ) {
			update_user_meta( (int) $m[1], self::META, 'off' );
			$ok = true;
		}
		nocache_headers();
		$site = esc_url( ALS_Front::site_url() );
		echo '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>ALASH LAW</title></head><body style="margin:0;background:#F4F1EA;font-family:-apple-system,Segoe UI,Roboto,Arial,sans-serif;color:#14213A;display:flex;min-height:100vh;align-items:center;justify-content:center;padding:20px;box-sizing:border-box"><div style="max-width:420px;background:#fff;border-radius:20px;border-top:4px solid #C9973F;padding:36px 32px;text-align:center"><img src="' . esc_url( ALS_URL . 'web/assets/img/logo.png' ) . '" width="150" alt="ALASH LAW"><h1 style="font-size:22px;margin:24px 0 10px">'
			. ( $ok ? 'Жаңалықтардан бас тарттыңыз<br><span style="font-weight:500;font-size:17px;color:#4A5160">Вы отписались от новостей</span>' : 'Сілтеме жарамсыз<br><span style="font-weight:500;font-size:17px;color:#4A5160">Ссылка недействительна</span>' )
			. '</h1><p style="color:#8A8F99;font-size:14px;line-height:21px">' . ( $ok ? 'Қайта қосу: Аккаунт → «Жаңалықтар поштаға». / Включить снова: Аккаунт → «Новости на почту».' : '' ) . '</p><a href="' . $site . '" style="display:inline-block;margin-top:12px;background:#14213A;color:#fff;text-decoration:none;padding:12px 26px;border-radius:12px;font-weight:600">ALASH LAW</a></div></body></html>';
		exit;
	}
}
