<?php
/**
 * Данные: настройки, каталог законов (app/data/laws.json), таблицы журнала и статей (RAG),
 * импорт официальных текстов и проверка ссылок на adilet.zan.kz.
 */
defined( 'ABSPATH' ) || exit;

class AL_Data {

	const OPT = 'alashlaw_settings';
	const DBV = '1';

	public static function defaults() {
		return array(
			'keys'        => '',            // ключи Gemini, по одному в строке
			'model'       => 'gemini-3.1-flash-lite',
			'grounding'   => 1,             // поиск Google с указанием источников
			'front'       => 1,             // приложение на главной странице сайта
			'cors'        => "https://*.github.io\nhttp://localhost:8080",
			'per_ip'      => 20,            // сообщений за 10 минут с одного IP
			'daily'       => 3000,          // сообщений в сутки всего (0 — без лимита)
			'keep_days'   => 180,           // хранение журнала
			'news'        => '',            // доп. «изменения в законодательстве»: дата | қаз | рус
		);
	}

	public static function settings() {
		return wp_parse_args( (array) get_option( self::OPT, array() ), self::defaults() );
	}

	public static function keys() {
		$s = self::settings();
		$k = preg_split( '/[\s,]+/', (string) $s['keys'] );
		if ( defined( 'ALASHLAW_GEMINI_KEY' ) ) { // можно задать в wp-config.php
			array_unshift( $k, ALASHLAW_GEMINI_KEY );
		}
		return array_values( array_unique( array_filter( $k ) ) );
	}

	/* ---------- таблицы ---------- */
	public static function t_log() { global $wpdb; return $wpdb->prefix . 'alash_log'; }
	public static function t_art() { global $wpdb; return $wpdb->prefix . 'alash_articles'; }

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$c = $wpdb->get_charset_collate();
		dbDelta( 'CREATE TABLE ' . self::t_log() . " (
			id varchar(40) NOT NULL,
			ts datetime NOT NULL,
			mode varchar(10) NOT NULL DEFAULT 'law',
			lang varchar(4) NOT NULL DEFAULT 'kz',
			q text NOT NULL,
			reply mediumtext NOT NULL,
			sources text NULL,
			model varchar(60) NOT NULL DEFAULT '',
			rating tinyint(4) NOT NULL DEFAULT 0,
			review varchar(10) NOT NULL DEFAULT '',
			note text NULL,
			who varchar(64) NOT NULL DEFAULT '',
			PRIMARY KEY  (id),
			KEY ts (ts),
			KEY mode (mode)
		) $c;" );
		dbDelta( 'CREATE TABLE ' . self::t_art() . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			law_id varchar(60) NOT NULL,
			law_title varchar(400) NOT NULL,
			num varchar(20) NOT NULL,
			title varchar(500) NOT NULL DEFAULT '',
			body mediumtext NOT NULL,
			lang varchar(4) NOT NULL DEFAULT 'ru',
			url varchar(300) NOT NULL DEFAULT '',
			updated datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY law (law_id, lang),
			KEY num (num)
		) $c;" );
		update_option( 'alashlaw_db', self::DBV, false );
	}

	public static function maybe_upgrade() {
		if ( get_option( 'alashlaw_db' ) !== self::DBV ) {
			self::install();
		}
	}

	/* ---------- каталог ---------- */
	private static $catalog = null;
	public static function catalog() {
		if ( null === self::$catalog ) {
			$raw            = file_get_contents( AL_DIR . 'app/data/laws.json' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			self::$catalog  = json_decode( (string) $raw, true );
			if ( ! is_array( self::$catalog ) ) {
				self::$catalog = array( 'laws' => array(), 'branches' => array(), 'news' => array() );
			}
		}
		return self::$catalog;
	}
	public static function cyber() {
		$raw = file_get_contents( AL_DIR . 'app/data/cyber.json' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		$j   = json_decode( (string) $raw, true );
		return is_array( $j ) ? $j : array();
	}
	public static function law( $id ) {
		foreach ( self::catalog()['laws'] as $l ) {
			if ( $l['id'] === $id ) {
				return $l;
			}
		}
		return null;
	}
	public static function adilet( $law, $lang ) {
		if ( ! empty( $law['doc'] ) ) {
			return 'https://adilet.zan.kz/' . ( 'ru' === $lang ? 'rus' : 'kaz' ) . '/docs/' . $law['doc'];
		}
		return 'https://www.google.com/search?q=' . rawurlencode( 'site:adilet.zan.kz ' . ( 'ru' === $lang ? $law['ru'] : $law['kz'] ) );
	}

	/**
	 * Каталог для приложения: базовый JSON + статьи, импортированные администратором, + новости из настроек.
	 * Кэшируется до следующего изменения.
	 */
	public static function merged() {
		$c = get_transient( 'alashlaw_merged' );
		if ( is_array( $c ) ) {
			return $c;
		}
		global $wpdb;
		$cat  = self::catalog();
		$rows = $wpdb->get_results( 'SELECT law_id, num, title, body, lang, url FROM ' . self::t_art() . ' ORDER BY id', ARRAY_A ); // phpcs:ignore WordPress.DB
		$add  = array();
		foreach ( (array) $rows as $r ) {
			$add[ $r['law_id'] ][ $r['num'] ][ $r['lang'] ] = $r;
		}
		foreach ( $cat['laws'] as &$law ) {
			if ( empty( $add[ $law['id'] ] ) ) {
				continue;
			}
			$have = array();
			foreach ( $law['articles'] as $a ) {
				$have[ $a['n'] ] = true;
			}
			foreach ( $add[ $law['id'] ] as $num => $by ) {
				if ( isset( $have[ $num ] ) ) {
					continue;
				}
				$ru = isset( $by['ru'] ) ? $by['ru'] : reset( $by );
				$kz = isset( $by['kz'] ) ? $by['kz'] : $ru;
				$law['articles'][] = array(
					'n' => (string) $num, 'kz' => $kz['title'], 'ru' => $ru['title'],
					'sum_kz' => self::clip( $kz['body'] ), 'sum_ru' => self::clip( $ru['body'] ), 'official' => 1,
				);
			}
			usort( $law['articles'], function ( $a, $b ) { return (int) $a['n'] <=> (int) $b['n']; } );
		}
		unset( $law );
		foreach ( preg_split( '/\r?\n/', (string) self::settings()['news'] ) as $line ) {
			$p = array_map( 'trim', explode( '|', $line ) );
			if ( count( $p ) >= 3 && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $p[0] ) ) {
				array_unshift( $cat['news'], array( 'date' => $p[0], 'kz' => $p[1], 'ru' => $p[2] ) );
			}
		}
		set_transient( 'alashlaw_merged', $cat, DAY_IN_SECONDS );
		return $cat;
	}
	private static function clip( $t ) {
		$t = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $t ) ) );
		return mb_strlen( $t ) > 700 ? mb_substr( $t, 0, 700 ) . '…' : $t;
	}
	public static function bust() {
		delete_transient( 'alashlaw_merged' );
	}

	/**
	 * Импорт официального текста (скопирован с adilet.zan.kz): делит на статьи по «Статья N.» / «N-бап.».
	 * @return int количество статей
	 */
	public static function import( $law_id, $lang, $text, $url = '' ) {
		global $wpdb;
		$law = self::law( $law_id );
		if ( ! $law ) {
			return 0;
		}
		$text  = str_replace( array( "\r\n", "\r" ), "\n", (string) $text );
		$n     = 0;
		if ( ! preg_match_all( '/^[ \t]*(?:(?:Статья|Article)\s+(\d+(?:-\d+)?)|(\d+(?:-\d+)?)\s*-\s*бап)\.?[ \t]*/mu', $text, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
			return 0;
		}
		$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . self::t_art() . ' WHERE law_id = %s AND lang = %s', $law_id, $lang ) ); // phpcs:ignore WordPress.DB
		foreach ( $m as $i => $hit ) {
			$num   = isset( $hit[1] ) && '' !== $hit[1][0] ? $hit[1][0] : ( isset( $hit[2] ) ? $hit[2][0] : '' );
			$start = $hit[0][1] + strlen( $hit[0][0] );
			$end   = isset( $m[ $i + 1 ] ) ? $m[ $i + 1 ][0][1] : strlen( $text );
			$body  = trim( substr( $text, $start, $end - $start ) );
			if ( '' === $num || '' === $body ) {
				continue;
			}
			$lines = explode( "\n", $body, 2 );
			$wpdb->insert( self::t_art(), array( // phpcs:ignore WordPress.DB
				'law_id'    => $law_id,
				'law_title' => 'ru' === $lang ? $law['ru'] : $law['kz'],
				'num'       => $num,
				'title'     => mb_substr( trim( $lines[0] ), 0, 500 ),
				'body'      => trim( isset( $lines[1] ) ? $lines[1] : $lines[0] ),
				'lang'      => $lang,
				'url'       => $url ? esc_url_raw( $url ) : self::adilet( $law, $lang ),
				'updated'   => current_time( 'mysql' ),
			) );
			$n++;
		}
		self::bust();
		return $n;
	}

	/* ---------- RAG: поиск по базе ---------- */
	public static function terms( $q ) {
		$q  = mb_strtolower( (string) $q );
		$ws = preg_split( '/[^\p{L}\p{N}\-]+/u', $q, -1, PREG_SPLIT_NO_EMPTY );
		$stop = array( 'и', 'в', 'на', 'по', 'о', 'об', 'с', 'к', 'за', 'из', 'у', 'не', 'ли', 'без', 'для', 'при', 'от', 'до', 'что', 'как', 'мне', 'меня', 'я', 'мой', 'моя', 'это', 'және', 'мен', 'туралы', 'бойынша', 'үшін', 'қалай', 'не', 'бұл', 'менің', 'ма', 'ме', 'бе', 'ба' );
		$out  = array();
		foreach ( $ws as $w ) {
			if ( in_array( $w, $stop, true ) || mb_strlen( $w ) < 2 ) {
				continue;
			}
			$out[] = preg_match( '/^\d/', $w ) ? $w : ( mb_strlen( $w ) > 5 ? mb_substr( $w, 0, max( 4, mb_strlen( $w ) - 3 ) ) : $w );
		}
		return array_slice( array_values( array_unique( $out ) ), 0, 10 );
	}

	/** @return array of ['s','law','a'] — лучшие совпадения из каталога и официальных текстов */
	public static function retrieve( $q, $mode ) {
		$ts   = self::terms( $q );
		preg_match_all( '/\b\d{1,4}\b/', (string) $q, $m );
		$nums = $m[0];
		$hits = array();
		foreach ( self::catalog()['laws'] as $law ) {
			if ( 'cyber' === $mode && ! array_intersect( $law['branches'], array( 'digital', 'data', 'criminal' ) ) ) {
				continue;
			}
			$lh = mb_strtolower( $law['kz'] . ' ' . $law['ru'] . ' ' . $law['sum_kz'] . ' ' . $law['sum_ru'] . ' ' . $law['tags'] );
			$ls = 0;
			foreach ( $ts as $w ) {
				if ( ! preg_match( '/^\d/', $w ) && false !== mb_strpos( $lh, $w ) ) {
					$ls++;
				}
			}
			foreach ( $law['articles'] as $a ) {
				$ah = mb_strtolower( $a['kz'] . ' ' . $a['ru'] . ' ' . $a['sum_kz'] . ' ' . $a['sum_ru'] );
				$s  = 0;
				foreach ( $ts as $w ) {
					if ( ! preg_match( '/^\d/', $w ) && false !== mb_strpos( $ah, $w ) ) {
						$s += 1.5;
					}
				}
				if ( in_array( $a['n'], $nums, true ) ) {
					$s += $ls > 0 ? 4 : 1;
				}
				if ( $s > 0 ) {
					$hits[] = array( 's' => $s + $ls * 0.5, 'law' => $law, 'a' => $a, 'official' => false );
				}
			}
			if ( $ls >= 2 ) {
				$hits[] = array( 's' => $ls, 'law' => $law, 'a' => null, 'official' => false );
			}
		}
		// Официальные тексты, загруженные администратором
		$words = array_filter( $ts, function ( $w ) { return ! preg_match( '/^\d/', $w ) && mb_strlen( $w ) >= 3; } );
		if ( $words ) {
			global $wpdb;
			$score = array();
			$args  = array();
			foreach ( array_slice( $words, 0, 6 ) as $w ) {
				$score[] = '(CASE WHEN title LIKE %s THEN 3 ELSE 0 END + CASE WHEN body LIKE %s THEN 1 ELSE 0 END)';
				$like    = '%' . $wpdb->esc_like( $w ) . '%';
				$args[]  = $like;
				$args[]  = $like;
			}
			$sql  = 'SELECT law_id, law_title, num, title, body, url, (' . implode( '+', $score ) . ') AS sc FROM ' . self::t_art() . ' HAVING sc > 1 ORDER BY sc DESC LIMIT 6';
			$rows = $wpdb->get_results( $wpdb->prepare( $sql, $args ), ARRAY_A ); // phpcs:ignore WordPress.DB
			foreach ( (array) $rows as $r ) {
				$law = self::law( $r['law_id'] );
				if ( $law ) {
					$hits[] = array( 's' => 2 + (float) $r['sc'], 'law' => $law, 'a' => array( 'n' => $r['num'], 'ru' => $r['title'], 'kz' => $r['title'], 'sum_ru' => mb_substr( $r['body'], 0, 1800 ), 'sum_kz' => mb_substr( $r['body'], 0, 1800 ) ), 'official' => true, 'url' => $r['url'] );
				}
			}
		}
		usort( $hits, function ( $a, $b ) { return $b['s'] <=> $a['s']; } );
		return array_slice( $hits, 0, 8 );
	}

	/* ---------- проверка ссылок и статуса документов на adilet.zan.kz ---------- */
	public static function check_links() {
		$out = array();
		foreach ( self::catalog()['laws'] as $law ) {
			if ( empty( $law['doc'] ) ) {
				continue;
			}
			$url = self::adilet( $law, 'ru' );
			$r   = wp_remote_get( $url, array( 'timeout' => 20, 'redirection' => 3, 'user-agent' => 'ALASHLAW link checker (WordPress)' ) );
			$row = array( 'id' => $law['id'], 'url' => $url, 'code' => 0, 'status' => 'error' );
			if ( ! is_wp_error( $r ) ) {
				$row['code'] = (int) wp_remote_retrieve_response_code( $r );
				$html        = (string) wp_remote_retrieve_body( $r );
				if ( 200 === $row['code'] ) {
					$row['status'] = preg_match( '/Утративший силу|утратил силу|Күшін жойған|күші жойылды/u', mb_substr( $html, 0, 20000 ) ) ? 'repealed?' : 'ok';
				}
			} else {
				$row['status'] = $r->get_error_message();
			}
			$out[] = $row;
		}
		update_option( 'alashlaw_links', array( 'ts' => current_time( 'mysql' ), 'rows' => $out ), false );
		return $out;
	}

	/* ---------- журнал ---------- */
	public static function log( $row ) {
		global $wpdb;
		$wpdb->insert( self::t_log(), $row ); // phpcs:ignore WordPress.DB
		if ( 1 === wp_rand( 1, 50 ) ) {
			$days = max( 7, (int) self::settings()['keep_days'] );
			$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . self::t_log() . ' WHERE ts < %s', gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB
		}
	}
}
