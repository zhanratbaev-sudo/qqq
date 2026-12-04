<?php
/**
 * Данные сайта: настройки, каталог законов (web/data/laws.json), таблица официальных статей (RAG),
 * импорт официальных текстов, новости законодательства, проверка ссылок на adilet.zan.kz.
 * Используется плагинами «ALASHLAW — AI» и «ALASHLAW — Админ».
 */
defined( 'ABSPATH' ) || exit;

class ALS_Data {

	const OPT = 'alashlaw_site';
	const DBV = '1';

	public static function defaults() {
		return array(
			'front'        => 1,   // сайт ALASHLAW на главной странице WordPress
			'registration' => 1,   // регистрация посетителей (личный кабинет)
			'cors'         => "https://*.github.io\nhttp://localhost:8080",
			'news'         => '',  // «изменения в законодательстве»: строка «ГГГГ-ММ-ДД | қазақша | по-русски»
			'ui'           => array(),
		);
	}

	/** Блоки сайта, логотип и слайды главной — меняются в приложении администратора («Сайт»). */
	public static function blocks() {
		return array( 'slides', 'groups', 'news', 'popular', 'cyber', 'help', 'about' );
	}
	public static function ui() {
		$u = (array) self::settings()['ui'];
		$b = isset( $u['blocks'] ) && is_array( $u['blocks'] ) ? $u['blocks'] : array();
		$out = array( 'blocks' => array(), 'logo' => isset( $u['logo'] ) ? esc_url_raw( $u['logo'] ) : '', 'slides' => array(), 'contacts' => self::contacts( isset( $u['contacts'] ) ? $u['contacts'] : array() ) );
		foreach ( self::blocks() as $k ) {
			$out['blocks'][ $k ] = isset( $b[ $k ] ) ? (bool) $b[ $k ] : true;
		}
		$list = isset( $u['slides'] ) && is_array( $u['slides'] ) && $u['slides'] ? $u['slides'] : self::default_slides();
		foreach ( $list as $sl ) {
			if ( ! empty( $sl['title_kz'] ) || ! empty( $sl['title_ru'] ) ) {
				$out['slides'][] = array_map( 'strval', wp_parse_args( $sl, array( 'img' => '', 'credit' => '', 'kicker' => '', 'title_kz' => '', 'title_ru' => '', 'text_kz' => '', 'text_ru' => '', 'href' => '' ) ) );
			}
		}
		return $out;
	}

	/** Контакты в подвале сайта (меняются в приложении администратора → «Сайт»). */
	public static function contacts( $c ) {
		$c = is_array( $c ) ? $c : array();
		$g = function ( $k ) use ( $c ) { return isset( $c[ $k ] ) ? trim( (string) $c[ $k ] ) : ''; };
		$ig = $g( 'instagram' );
		if ( $ig && ! preg_match( '#^https?://#', $ig ) ) {
			$ig = 'https://instagram.com/' . ltrim( $ig, '@/' );
		}
		return array(
			'phone'     => preg_replace( '/[^0-9+()\- ]/', '', mb_substr( $g( 'phone' ), 0, 30 ) ),
			'email'     => sanitize_email( $g( 'email' ) ),
			'instagram' => $ig ? esc_url_raw( $ig ) : '',
			'address'   => sanitize_text_field( mb_substr( $g( 'address' ), 0, 160 ) ),
		);
	}

	/** Стандартные слайды главной — в приложении администратора их можно заменить (картинка и текст). */
	public static function default_slides() {
		return array(
			array( 'img' => '@img/slide-akorda.jpg', 'credit' => 'Фото: jtstewart, CC BY-SA 2.0, Wikimedia Commons', 'kicker' => 'KNOW YOUR RIGHTS. PROTECT YOUR FUTURE.', 'title_kz' => 'Қазақстан заңдары — түсінікті тілмен', 'title_ru' => 'Законы Казахстана — понятным языком', 'text_kz' => 'Заңды, бапты және оның қарапайым түсіндірмесін табыңыз.', 'text_ru' => 'Найдите закон, статью и её простое объяснение.' ),
			array( 'img' => '@img/slide-court.jpg', 'credit' => 'Фото: Мазур Владимир, CC BY-SA 4.0, Wikimedia Commons', 'kicker' => 'Alash.ai', 'title_kz' => 'Жағдайыңызды жазыңыз — Alash.ai заңды тауып, түсіндіреді', 'title_ru' => 'Опишите ситуацию — Alash.ai найдёт закон и объяснит', 'text_kz' => 'Қай жерде құқығыңыз бар, не істеу керек — бірнеше секундта.', 'text_ru' => 'В чём вы правы и что делать дальше — за несколько секунд.' ),
			array( 'img' => '@img/slide-esil.jpg', 'credit' => 'Фото: Matti Blume, CC BY-SA 4.0, Wikimedia Commons', 'kicker' => 'Цифрлық қауіпсіздік · Цифровая безопасность', 'title_kz' => 'Күмәнді SMS пен сілтемені тексеріңіз', 'title_ru' => 'Проверьте подозрительное SMS или ссылку', 'text_kz' => 'Алаяқтардан қорғанудың қарапайым ережелері.', 'text_ru' => 'Простые правила защиты от мошенников.' ),
		);
	}

	public static function settings() {
		return wp_parse_args( (array) get_option( self::OPT, array() ), self::defaults() );
	}

	public static function save_settings( $s ) {
		update_option( self::OPT, wp_parse_args( $s, self::settings() ), false );
		self::bust();
	}

	/* ---------- таблицы ---------- */
	public static function t_art() { global $wpdb; return $wpdb->prefix . 'alash_articles'; }

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$c = $wpdb->get_charset_collate();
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
		update_option( 'alashlaw_site_db', self::DBV, false );
	}

	public static function maybe_upgrade() {
		if ( get_option( 'alashlaw_site_db' ) !== self::DBV ) {
			self::install();
		}
	}

	/* ---------- каталог ---------- */
	private static $catalog = null;
	public static function catalog() {
		if ( null === self::$catalog ) {
			$raw            = file_get_contents( ALS_DIR . 'web/data/laws.json' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			self::$catalog  = json_decode( (string) $raw, true );
			if ( ! is_array( self::$catalog ) ) {
				self::$catalog = array( 'laws' => array(), 'branches' => array(), 'news' => array() );
			}
			$ok = get_option( 'alashlaw_doc_ok', array() );
			if ( is_array( $ok ) && $ok ) {
				foreach ( self::$catalog['laws'] as &$l ) {
					if ( empty( $l['doc'] ) && ! empty( $ok[ $l['id'] ] ) ) {
						$l['doc'] = $ok[ $l['id'] ];
					}
				}
				unset( $l );
			}
		}
		return self::$catalog;
	}
	public static function cyber() {
		$raw = file_get_contents( ALS_DIR . 'web/data/cyber.json' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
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
	/** Страница закона на нашем сайте (документы открываются у нас, а не на внешних сайтах). */
	public static function page_url( $law ) {
		return ALS_Front::site_url() . '#/zan/' . rawurlencode( $law['id'] );
	}

	/**
	 * Полный текст закона из нашей базы. Если текста ещё нет — сервер сайта один раз сам загружает
	 * официальный текст (adilet.zan.kz) и сохраняет его у нас; дальше всё открывается с нашего сайта.
	 */
	public static function full_text( $law_id, $lang ) {
		global $wpdb;
		$law = self::law( $law_id );
		if ( ! $law ) {
			return null;
		}
		$get = function ( $lg ) use ( $wpdb, $law_id ) {
			return $wpdb->get_results( $wpdb->prepare( 'SELECT id, num, title, body, updated FROM ' . self::t_art() . ' WHERE law_id = %s AND lang = %s ORDER BY id', $law_id, $lg ), ARRAY_A ); // phpcs:ignore WordPress.DB
		};
		$rows = $get( $lang );
		if ( ! $rows && ! empty( $law['doc'] ) && ! get_transient( 'als_fetch_' . md5( $law_id . $lang ) ) ) {
			set_transient( 'als_fetch_' . md5( $law_id . $lang ), 1, 6 * HOUR_IN_SECONDS ); // не чаще раза в 6 часов, если не вышло
			if ( function_exists( 'set_time_limit' ) ) {
				@set_time_limit( 90 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			}
			$n = self::fetch_adilet( $law_id, $lang );
			if ( ! is_wp_error( $n ) && $n ) {
				$rows = $get( $lang );
			}
		}
		$used = $lang;
		if ( ! $rows ) {
			$other = 'ru' === $lang ? 'kz' : 'ru';
			$rows  = $get( $other );
			$used  = $rows ? $other : $lang;
		}
		return array(
			'law'      => $law_id,
			'lang'     => $used,
			'official' => (bool) $rows,
			'updated'  => $rows ? substr( max( wp_list_pluck( $rows, 'updated' ) ), 0, 10 ) : '',
			'articles' => array_map( function ( $r ) { return array( 'id' => (int) $r['id'], 'n' => $r['num'], 'title' => $r['title'], 'body' => $r['body'] ); }, $rows ),
		);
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
		$ver = ALS_VERSION . '.' . (int) @filemtime( ALS_DIR . 'web/data/laws.json' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		if ( is_array( $c ) && isset( $c['_v'] ) && $c['_v'] === $ver ) {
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
		$cat['_v'] = $ver; // каталог пересобирается после обновления плагина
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
		if ( ! preg_match_all( '/^[ \t]*(?:(?:Статья|Article)\s+(\d+(?:-\d+)?)|(\d+(?:-\d+)?)\s*-?\s*бап(?!\p{L}))\.?[ \t]*/mu', $text, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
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

	/**
	 * Загрузка официального текста прямо с adilet.zan.kz (сервер сайта скачивает страницу документа,
	 * убирает разметку и делит текст на статьи). Нужен код документа (doc) или ссылка $url.
	 * @return int|WP_Error количество статей
	 */
	public static function fetch_adilet( $law_id, $lang, $url = '' ) {
		$law = self::law( $law_id );
		if ( ! $law ) {
			return new WP_Error( 'als', 'unknown law' );
		}
		if ( ! $url ) {
			$codes = ! empty( $law['doc'] ) ? array( $law['doc'] ) : ( class_exists( 'ALS_Import' ) && ! empty( ALS_Import::guesses()[ $law_id ] ) ? ALS_Import::guesses()[ $law_id ] : array() );
			if ( ! $codes ) {
				return new WP_Error( 'als', 'Нет кода документа adilet — укажите ссылку' );
			}
			$err = null;
			foreach ( $codes as $code ) {
				$n = self::fetch_adilet( $law_id, $lang, 'https://adilet.zan.kz/' . ( 'kz' === $lang ? 'kaz' : 'rus' ) . '/docs/' . $code );
				if ( ! is_wp_error( $n ) ) {
					if ( empty( $law['doc'] ) ) {
						$ok             = (array) get_option( 'alashlaw_doc_ok', array() );
						$ok[ $law_id ] = $code; // код подтверждён: ссылки на сайте тоже ведут прямо на документ
						update_option( 'alashlaw_doc_ok', $ok, false );
						self::$catalog = null;
						self::bust();
					}
					return $n;
				}
				$err = $n;
			}
			return $err;
		}
		if ( ! preg_match( '#^https://(www\.)?adilet\.zan\.kz/#', $url ) ) {
			return new WP_Error( 'als', 'Только ссылки adilet.zan.kz' );
		}
		$args = array( 'timeout' => 90, 'redirection' => 5, 'user-agent' => 'Mozilla/5.0 (compatible; ALASHLAW/3.0; +' . home_url( '/' ) . ')', 'headers' => array( 'Accept-Language' => 'kz' === $lang ? 'kk,ru' : 'ru,kk', 'Accept' => 'text/html,application/xhtml+xml' ) );
		$r    = wp_remote_get( $url, $args );
		if ( is_wp_error( $r ) || (int) wp_remote_retrieve_response_code( $r ) >= 500 ) {
			sleep( 2 );
			$r = wp_remote_get( $url, $args ); // adilet иногда не отвечает с первого раза
		}
		if ( is_wp_error( $r ) ) {
			return new WP_Error( 'als', 'adilet не ответил: ' . $r->get_error_message() );
		}
		if ( 200 !== (int) wp_remote_retrieve_response_code( $r ) ) {
			return new WP_Error( 'als', 'adilet: HTTP ' . wp_remote_retrieve_response_code( $r ) );
		}
		$html = (string) wp_remote_retrieve_body( $r );
		/* защита от неверного кода документа: на странице должно быть название именно этого закона */
		$title = preg_match( '#<title[^>]*>(.*?)</title>#si', $html, $tm ) ? html_entity_decode( wp_strip_all_tags( $tm[1] ), ENT_QUOTES, 'UTF-8' ) : '';
		if ( ! self::same_law( $law, $lang, $title . ' ' . mb_substr( wp_strip_all_tags( $html ), 0, 6000 ) ) ) {
			return new WP_Error( 'als', 'По ссылке другой документ («' . mb_substr( trim( $title ), 0, 90 ) . '») — проверьте код или вставьте ссылку на нужный закон' );
		}
		$html = preg_replace( '#<(script|style|noscript|header|footer|nav)[^>]*>.*?</\1>#si', ' ', $html );
		$html = preg_replace( '#<\s*(br|/p|/div|/h\d|/li|/tr)\s*/?>#i', "\n", $html );
		$text = html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$text = preg_replace( "/[ \t\x{00A0}]+/u", ' ', $text );
		$text = preg_replace( "/\n\s*\n+/", "\n", $text );
		$n    = self::import( $law_id, $lang, $text, $url );
		return $n ? $n : new WP_Error( 'als', 'Статьи не найдены на странице (возможно, adilet изменил вёрстку) — вставьте текст вручную' );
	}

	/** Совпадает ли страница с законом: ищем 2 самых длинных слова из названия (по основе) */
	private static function same_law( $law, $lang, $hay ) {
		$name = 'kz' === $lang ? $law['kz'] : $law['ru'];
		if ( preg_match( '/«([^»]+)»/u', $name, $m ) ) {
			$name = $m[1];
		}
		$ws = preg_split( '/[^\p{L}]+/u', mb_strtolower( $name ), -1, PREG_SPLIT_NO_EMPTY );
		$ws = array_filter( $ws, function ( $w ) { return mb_strlen( $w ) >= 5 && ! in_array( $w, array( 'республики', 'казахстан', 'қазақстан', 'республикасының', 'кодекс', 'кодексі', 'туралы' ), true ); } );
		usort( $ws, function ( $a, $b ) { return mb_strlen( $b ) - mb_strlen( $a ); } );
		$ws = array_slice( $ws, 0, 2 );
		if ( ! $ws ) {
			return true;
		}
		$hay = mb_strtolower( $hay );
		foreach ( $ws as $w ) {
			if ( false === mb_strpos( $hay, mb_substr( $w, 0, max( 4, mb_strlen( $w ) - 3 ) ) ) ) {
				return false;
			}
		}
		return true;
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
}
