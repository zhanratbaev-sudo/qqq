<?php
/**
 * ИИ‑статьи по новостям.
 *   1) Каждый день сервер читает RSS казахстанских СМИ (список — в приложении администратора → Блог).
 *   2) Alash.ai выбирает до N новостей, которые касаются права, прав граждан, законов и цифровой безопасности.
 *   3) По каждой пишет СВОЮ статью на казахском и русском: что произошло, что говорит закон (статьи из базы ALASHLAW
 *      со ссылками), что это значит для человека, что делать. В конце — ссылка на первоисточник.
 *      Цитаты и цифры — только из первоисточника, чужой текст не копируется.
 *   4) Обложка — настоящее фото с Wikimedia Commons (свободная лицензия, автор и лицензия подписаны под фото).
 *   5) Статья сохраняется черновиком «на проверку» (или публикуется сразу — переключатель в админке) от имени автора.
 */
defined( 'ABSPATH' ) || exit;

class ALA_News {

	const OPT  = 'alashlaw_ai_news';
	const SEEN = 'alashlaw_ai_news_seen';
	const HOOK = 'alashlaw_ai_news_run';

	public static function defaults() {
		return array(
			'on'      => 0,
			'per_day' => 5,
			'publish' => 0, // 0 — черновик на проверку, 1 — сразу на сайт
			'author'  => class_exists( 'ALS_Blog' ) ? ALS_Blog::AUTHOR : '',
			'feeds'   => "https://tengrinews.kz/news.rss\nhttps://www.inform.kz/rss/rus.xml\nhttps://www.zakon.kz/",
			'hour'    => 9,
		);
	}
	public static function get() {
		return wp_parse_args( (array) get_option( self::OPT, array() ), self::defaults() );
	}
	public static function save( $in ) {
		$s            = self::get();
		$s['on']      = empty( $in['on'] ) ? 0 : 1;
		$s['publish'] = empty( $in['publish'] ) ? 0 : 1;
		$s['per_day'] = max( 1, min( 10, (int) ( isset( $in['per_day'] ) ? $in['per_day'] : 5 ) ) );
		$s['hour']    = max( 0, min( 23, (int) ( isset( $in['hour'] ) ? $in['hour'] : 9 ) ) );
		$s['author']  = sanitize_text_field( mb_substr( (string) ( isset( $in['author'] ) ? $in['author'] : $s['author'] ), 0, 80 ) );
		$feeds        = array();
		foreach ( preg_split( '/\s+/', (string) ( isset( $in['feeds'] ) ? $in['feeds'] : '' ) ) as $u ) {
			$u = esc_url_raw( trim( $u ) );
			if ( $u && preg_match( '#^https?://#', $u ) ) {
				$feeds[] = $u;
			}
		}
		$s['feeds'] = implode( "\n", array_slice( array_unique( $feeds ), 0, 12 ) );
		update_option( self::OPT, $s, false );
		self::schedule();
		return $s;
	}

	public static function init() {
		add_action( self::HOOK, array( __CLASS__, 'cron' ) );
		/* Кнопка «ИИ‑новости» на сайте — только владелец (администратор WordPress): 5 статей сразу, публикуются по очереди */
		add_action( 'rest_api_init', function () {
			register_rest_route( ALS_NS, '/ai/news', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'rest' ), 'permission_callback' => function () { return current_user_can( 'manage_options' ); } ) );
		} );
		add_action( 'init', array( __CLASS__, 'schedule' ), 30 );
	}
	/** Раз в день в выбранный час (по времени сайта) + повторы через 3 минуты, пока не готовы все статьи дня */
	public static function schedule() {
		$s    = self::get();
		$next = wp_next_scheduled( self::HOOK );
		if ( empty( $s['on'] ) ) {
			if ( $next ) {
				wp_clear_scheduled_hook( self::HOOK );
			}
			return;
		}
		if ( ! $next ) {
			$tz  = wp_timezone();
			$at  = new DateTime( 'today ' . (int) $s['hour'] . ':05', $tz );
			if ( $at->getTimestamp() < time() ) {
				$at->modify( '+1 day' );
			}
			wp_schedule_single_event( $at->getTimestamp(), self::HOOK );
		}
	}
	public static function cron() {
		$s     = self::get();
		$today = wp_date( 'Y-m-d' );
		$st    = (array) get_option( 'alashlaw_ai_news_day', array() );
		if ( ( isset( $st['d'] ) ? $st['d'] : '' ) !== $today ) {
			$st = array( 'd' => $today, 'n' => 0, 'queue' => array() );
		}
		if ( $st['n'] < $s['per_day'] ) {
			if ( ! $st['queue'] ) {
				$st['queue'] = self::pick( $s['per_day'] - $st['n'] );
			}
			$item = array_shift( $st['queue'] );
			if ( $item ) {
				$r = self::write( $item );
				if ( ! is_wp_error( $r ) ) {
					$st['n']++;
				}
			}
		}
		update_option( 'alashlaw_ai_news_day', $st, false );
		if ( $st['n'] < $s['per_day'] && $st['queue'] ) {
			wp_schedule_single_event( time() + 180, self::HOOK );
		} else {
			self::schedule();
		}
	}

	public static function rest( WP_REST_Request $r ) {
		if ( ! ALA_Settings::keys() ) {
			return new WP_Error( 'ala', 'Нет ключа ИИ / ЖИ кілті жоқ', array( 'status' => 400 ) );
		}
		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 240 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		}
		if ( 'pick' === $r->get_param( 'act' ) ) {
			return array( 'items' => self::pick( 5 ), 'error' => get_option( 'alashlaw_ai_news_err', '' ) );
		}
		$it = (array) $r->get_param( 'item' );
		$it = array( 'title' => sanitize_text_field( isset( $it['title'] ) ? $it['title'] : '' ), 'desc' => sanitize_textarea_field( isset( $it['desc'] ) ? $it['desc'] : '' ), 'link' => esc_url_raw( isset( $it['link'] ) ? $it['link'] : '' ), 'source' => sanitize_text_field( isset( $it['source'] ) ? $it['source'] : '' ) );
		if ( ! $it['link'] || ! $it['title'] ) {
			return new WP_Error( 'ala', 'Нет новости', array( 'status' => 400 ) );
		}
		$id = self::write( $it, true ); // сразу на сайт, дата — сегодня, время — момент публикации
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		$p = get_post( $id );
		return array( 'id' => $id, 'slug' => $p->post_name, 'title' => get_post_meta( $id, '_al_title_ru', true ), 'time' => wp_date( 'H:i', strtotime( $p->post_date_gmt . ' UTC' ) ) );
	}

	/* ---------- 1. новости из RSS ---------- */
	public static function collect() {
		$s    = self::get();
		$seen = (array) get_option( self::SEEN, array() );
		$out  = array();
		$errs = array();
		foreach ( array_filter( preg_split( '/\s+/', (string) $s['feeds'] ) ) as $feed ) {
			$x = self::feed( $feed );
			if ( is_wp_error( $x ) ) {
				$errs[] = wp_parse_url( $feed, PHP_URL_HOST ) . ': ' . $x->get_error_message();
				continue;
			}
			$src = trim( (string) $x->channel->title );
			foreach ( $x->channel->item as $it ) {
				$link = esc_url_raw( trim( (string) $it->link ) );
				$ts   = strtotime( (string) $it->pubDate );
				if ( ! $link || isset( $seen[ md5( $link ) ] ) || ( $ts && $ts < time() - 2 * DAY_IN_SECONDS ) ) {
					continue;
				}
				$out[] = array( 'title' => wp_strip_all_tags( (string) $it->title ), 'desc' => mb_substr( trim( wp_strip_all_tags( html_entity_decode( (string) $it->description, ENT_QUOTES, 'UTF-8' ) ) ), 0, 400 ), 'link' => $link, 'source' => $src ? $src : wp_parse_url( $link, PHP_URL_HOST ), 'ts' => $ts );
				if ( count( $out ) >= 120 ) {
					break 2;
				}
			}
		}
		update_option( 'alashlaw_ai_news_err', $errs ? current_time( 'mysql' ) . ' — ' . implode( '; ', $errs ) : '', false );
		return $out;
	}

	/**
	 * Лента RSS. Если адрес не работает (404) или это не RSS — ищем ленту на главной странице сайта
	 * (<link rel="alternate" type="application/rss+xml">) и по частым адресам; найденный адрес запоминаем.
	 */
	private static function feed( $url ) {
		$ua  = array( 'timeout' => 20, 'user-agent' => 'Mozilla/5.0 (compatible; ALASHLAW news; +' . home_url( '/' ) . ')' );
		$map = (array) get_option( 'alashlaw_ai_news_feedmap', array() );
		$try = array( isset( $map[ $url ] ) ? $map[ $url ] : $url );
		$x   = null;
		$err = '';
		for ( $i = 0; $i < count( $try ) && $i < 8; $i++ ) {
			$r = wp_remote_get( $try[ $i ], $ua );
			$c = is_wp_error( $r ) ? 0 : (int) wp_remote_retrieve_response_code( $r );
			if ( 200 === $c ) {
				libxml_use_internal_errors( true );
				$body = (string) wp_remote_retrieve_body( $r );
				$x    = simplexml_load_string( $body, 'SimpleXMLElement', LIBXML_NOCDATA | LIBXML_NONET );
				if ( $x && ! empty( $x->channel->item ) ) {
					if ( $try[ $i ] !== $url ) {
						$map[ $url ] = $try[ $i ];
						update_option( 'alashlaw_ai_news_feedmap', $map, false );
					}
					return $x;
				}
				/* HTML: ищем ссылку на RSS */
				if ( preg_match_all( '#<link[^>]+type=["\']application/(?:rss|atom)\+xml["\'][^>]*>#i', $body, $mm ) ) {
					foreach ( $mm[0] as $tag ) {
						if ( preg_match( '#href=["\']([^"\']+)#i', $tag, $h ) ) {
							$try[] = 0 === strpos( $h[1], 'http' ) ? $h[1] : 'https://' . wp_parse_url( $url, PHP_URL_HOST ) . '/' . ltrim( $h[1], '/' );
						}
					}
				}
			}
			if ( ! $err ) {
				$err = is_wp_error( $r ) ? $r->get_error_message() : 'HTTP ' . $c;
			}
			if ( 0 === $i ) {
				$host = 'https://' . wp_parse_url( $url, PHP_URL_HOST );
				foreach ( array( $host . '/', $host . '/rss', $host . '/rss/', $host . '/rss.xml', $host . '/feed/', $host . '/rss/news' ) as $u ) {
					if ( $u !== $url ) {
						$try[] = $u;
					}
				}
			}
		}
		return new WP_Error( 'ala', $err . ' (лента не найдена — проверьте адрес RSS на сайте издания)' );
	}

	/* ---------- 2. выбор новостей, связанных с правом ---------- */
	public static function pick( $n ) {
		$items = self::collect();
		if ( ! $items ) {
			return array();
		}
		$list = '';
		foreach ( array_slice( $items, 0, 80 ) as $i => $it ) {
			$list .= $i . '. ' . $it['title'] . ' — ' . mb_substr( $it['desc'], 0, 160 ) . "\n";
		}
		$res = ALA_AI::request( array(
			'systemInstruction' => array( 'parts' => array( array( 'text' => 'Ты редактор правового сайта ALASH LAW (Казахстан). Из списка новостей выбери самые полезные для обычных людей с правовой точки зрения: новые и изменённые законы, права граждан, штрафы, налоги, пособия, труд, семья, жильё, суды, защита прав потребителей, мошенничество и цифровая безопасность, госуслуги. Не выбирай происшествия без правового смысла, спорт, шоу-бизнес, политические заявления без последствий для людей. Не выбирай две новости об одном и том же. Ответь JSON: {"pick": [номера по убыванию важности]}' ) ) ),
			'contents'          => array( array( 'role' => 'user', 'parts' => array( array( 'text' => "Нужно не больше $n.\n\n" . $list ) ) ) ),
			'generationConfig'  => array( 'temperature' => 0.1, 'maxOutputTokens' => 200, 'responseMimeType' => 'application/json' ),
		), ALA_Settings::keys(), 'check' );
		if ( is_wp_error( $res ) ) {
			return array();
		}
		$j   = json_decode( preg_replace( '/^```(?:json)?|```$/m', '', trim( (string) $res['text'] ) ), true );
		$out = array();
		foreach ( (array) ( isset( $j['pick'] ) ? $j['pick'] : array() ) as $i ) {
			if ( isset( $items[ (int) $i ] ) && count( $out ) < $n ) {
				$out[] = $items[ (int) $i ];
			}
		}
		return $out;
	}

	/* ---------- 3. статья ---------- */
	public static function write( $item, $publish = null ) {
		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 240 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		}
		$seen                        = (array) get_option( self::SEEN, array() );
		$seen[ md5( $item['link'] ) ] = time();
		if ( count( $seen ) > 800 ) {
			$seen = array_slice( $seen, -800, null, true );
		}
		update_option( self::SEEN, $seen, false );

		/* текст первоисточника — только как материал для пересказа своими словами */
		$src = '';
		$r   = wp_remote_get( $item['link'], array( 'timeout' => 20, 'user-agent' => 'Mozilla/5.0 (compatible; ALASHLAW news; +' . home_url( '/' ) . ')' ) );
		if ( ! is_wp_error( $r ) && 200 === (int) wp_remote_retrieve_response_code( $r ) ) {
			$h   = preg_replace( '#<(script|style|noscript|header|footer|nav|aside|form)[^>]*>.*?</\1>#si', ' ', (string) wp_remote_retrieve_body( $r ) );
			$h   = preg_replace( '#<\s*(br|/p|/div|/h\d|/li)\s*/?>#i', "\n", $h );
			$src = trim( preg_replace( "/\n\s*\n+/", "\n", preg_replace( "/[ \t\x{00A0}]+/u", ' ', html_entity_decode( wp_strip_all_tags( $h ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) ) );
			$src = mb_substr( $src, 0, 9000 );
		}
		if ( mb_strlen( $src ) < 300 ) {
			$src = $item['title'] . "\n" . $item['desc'];
		}
		/* законы из базы ALASHLAW, которые касаются новости */
		$laws = '';
		if ( class_exists( 'ALS_Data' ) ) {
			foreach ( ALS_Data::retrieve( $item['title'] . ' ' . $item['desc'], 'law' ) as $hit ) {
				$law   = $hit['law'];
				$laws .= '- ' . $law['ru'] . ( $hit['a'] ? ', ст. ' . $hit['a']['n'] . ' «' . $hit['a']['ru'] . '»: ' . mb_substr( $hit['a']['sum_ru'], 0, 400 ) : '' ) . ' | ссылка: ' . ( ! empty( $hit['url'] ) ? $hit['url'] : ALS_Data::adilet( $law, 'ru' ) ) . "\n";
			}
		}
		$sys = 'Ты — автор правового сайта ALASH LAW (Казахстан). Напиши СОБСТВЕННУЮ статью по новости: не копируй предложения первоисточника, пересказывай своими словами. '
			. 'Цитаты, цифры, даты и имена — только те, что есть в первоисточнике; ничего не выдумывай. Если цитируешь человека — укажи, кто он, как в первоисточнике. '
			. 'Структура (Markdown, заголовки ##, без эмодзи): вводный абзац (2–3 предложения, суть для читателя); ## Что произошло; ## Что говорит закон (конкретные статьи, ссылки в формате [название](url) — бери из списка законов ниже, номер статьи только если уверен); ## Что это значит для вас; ## Что делать (список шагов: куда обратиться — egov.kz, eotinish.kz, суд, полиция 102 и т.д.); в конце строка «Источник: [название материала](ссылка)». '
			. 'Длина: 2500–4000 знаков на каждом языке. Две версии: казахская (body_kz) и русская (body_ru) — по смыслу одинаковые, каждая написана естественно на своём языке. '
			. 'Ответь строго JSON: {"title_kz","title_ru","excerpt_kz","excerpt_ru" (по 1–2 предложения),"body_kz","body_ru","tag" (news|labour|tax|family|cyber),"photo" (2–4 английских слова для поиска реальной фотографии по теме, например "Kazakhstan court building", "Almaty bank")}';
		$res = ALA_AI::request( array(
			'systemInstruction' => array( 'parts' => array( array( 'text' => $sys ) ) ),
			'contents'          => array( array( 'role' => 'user', 'parts' => array( array( 'text' => 'НОВОСТЬ: ' . $item['title'] . "\nИСТОЧНИК: " . $item['source'] . ' — ' . $item['link'] . "\n\nТЕКСТ ПЕРВОИСТОЧНИКА (материал для пересказа):\n" . $src . "\n\nЗАКОНЫ ИЗ БАЗЫ ALASHLAW:\n" . ( $laws ? $laws : '(нет совпадений — используй общие знания и ссылку https://adilet.zan.kz)' ) ) ) ) ),
			'generationConfig'  => array( 'temperature' => 0.4, 'maxOutputTokens' => 8192, 'responseMimeType' => 'application/json' ),
		), ALA_Settings::keys(), 'write' );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$a = json_decode( preg_replace( '/^```(?:json)?|```$/m', '', trim( (string) $res['text'] ) ), true );
		if ( ! is_array( $a ) || empty( $a['title_ru'] ) || empty( $a['body_ru'] ) ) {
			return new WP_Error( 'ala', 'ИИ вернул неполную статью' );
		}
		$src_line = 'Источник: [' . $item['source'] . '](' . $item['link'] . ')';
		foreach ( array( 'body_kz' => 'Дереккөз: [' . $item['source'] . '](' . $item['link'] . ')', 'body_ru' => $src_line ) as $k => $line ) {
			if ( ! empty( $a[ $k ] ) && false === strpos( $a[ $k ], $item['link'] ) ) {
				$a[ $k ] .= "\n\n" . $line;
			}
		}
		$photo = self::photo( array( ! empty( $a['photo'] ) ? $a['photo'] : 'Kazakhstan law', 'Kazakhstan law court' ), array(), $a['title_ru'] );
		$s     = self::get();
		$id    = ALS_Blog::save( array(
			'status'     => ( null === $publish ? $s['publish'] : $publish ) ? 'publish' : 'draft',
			'title_kz'   => ! empty( $a['title_kz'] ) ? $a['title_kz'] : $a['title_ru'],
			'title_ru'   => $a['title_ru'],
			'excerpt_kz' => isset( $a['excerpt_kz'] ) ? $a['excerpt_kz'] : '',
			'excerpt_ru' => isset( $a['excerpt_ru'] ) ? $a['excerpt_ru'] : '',
			'body_kz'    => ! empty( $a['body_kz'] ) ? $a['body_kz'] : $a['body_ru'],
			'body_ru'    => $a['body_ru'],
			'tag'        => isset( $a['tag'] ) && in_array( $a['tag'], array( 'news', 'labour', 'tax', 'family', 'cyber' ), true ) ? $a['tag'] : 'news',
			'author'     => $s['author'],
			'cover'      => $photo ? $photo['url'] : '',
			'credit'     => $photo ? $photo['credit'] : '',
			'slug'       => sanitize_title( $a['title_ru'] ) . '-' . wp_date( 'md' ),
		) );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		update_post_meta( $id, '_al_src', $item['link'] );
		update_post_meta( $id, '_al_ai', 1 );
		if ( $photo ) {
			self::mark( $id, $photo );
		}
		do_action( 'alashlaw_audit', 'blog.ai', array( 'id' => $id, 'src' => $item['link'] ) );
		return $id;
	}

	/* ---------- фото: поиск по нескольким фотобанкам интернета ----------
	 * Только фото, которые можно законно публиковать: Openverse (сотни миллионов фото со свободной лицензией
	 * из Flickr, Wikimedia, музеев и др.), Pexels (если в админке указан ключ), Wikimedia Commons.
	 * Фото, которые уже стоят в других статьях или были убраны в этой, повторно не предлагаются.
	 */
	const PKEYS = 'alashlaw_photo_keys';

	private static function landscape( $w, $h ) {
		return $w >= 900 && $w >= $h * 1.15;
	}
	/** Openverse — без ключа */
	private static function src_openverse( $q ) {
		$r = wp_remote_get( add_query_arg( array( 'q' => $q, 'license' => 'cc0,pdm,by,by-sa', 'aspect_ratio' => 'wide', 'size' => 'large', 'page_size' => 20, 'mature' => 'false' ), 'https://api.openverse.org/v1/images/' ), array( 'timeout' => 15, 'user-agent' => 'ALASHLAW/4.9 (' . home_url( '/' ) . ')' ) );
		$j = is_wp_error( $r ) ? null : json_decode( (string) wp_remote_retrieve_body( $r ), true );
		$o = array();
		foreach ( (array) ( isset( $j['results'] ) ? $j['results'] : array() ) as $x ) {
			if ( empty( $x['url'] ) || ! self::landscape( (int) ( isset( $x['width'] ) ? $x['width'] : 0 ), (int) ( isset( $x['height'] ) ? $x['height'] : 0 ) ) ) {
				continue;
			}
			if ( isset( $x['filetype'] ) && $x['filetype'] && ! in_array( strtolower( $x['filetype'] ), array( 'jpg', 'jpeg' ), true ) ) {
				continue;
			}
			$lic   = strtoupper( (string) $x['license'] );
			$lic   = 'PDM' === $lic ? 'Public domain' : ( 'CC0' === $lic ? 'CC0' : 'CC ' . $lic . ( ! empty( $x['license_version'] ) ? ' ' . $x['license_version'] : '' ) );
			$where = ucfirst( (string) ( ! empty( $x['source'] ) ? $x['source'] : ( isset( $x['provider'] ) ? $x['provider'] : '' ) ) );
			$o[]   = array( 'thumb' => ! empty( $x['thumbnail'] ) ? $x['thumbnail'] : $x['url'], 'url' => $x['url'], 'credit' => 'Фото: ' . ( ! empty( $x['creator'] ) ? mb_substr( wp_strip_all_tags( $x['creator'] ), 0, 60 ) . ', ' : '' ) . $lic . ( $where ? ', ' . $where : '' ), 'page' => isset( $x['foreign_landing_url'] ) ? $x['foreign_landing_url'] : '' );
		}
		return $o;
	}
	/** Pexels — бесплатная лицензия, нужен ключ (pexels.com/api) */
	private static function src_pexels( $q ) {
		$k = self::pkeys();
		if ( empty( $k['pexels'] ) ) {
			return array();
		}
		$r = wp_remote_get( add_query_arg( array( 'query' => $q, 'orientation' => 'landscape', 'per_page' => 15 ), 'https://api.pexels.com/v1/search' ), array( 'timeout' => 15, 'headers' => array( 'Authorization' => $k['pexels'] ) ) );
		$j = is_wp_error( $r ) ? null : json_decode( (string) wp_remote_retrieve_body( $r ), true );
		$o = array();
		foreach ( (array) ( isset( $j['photos'] ) ? $j['photos'] : array() ) as $x ) {
			if ( empty( $x['src']['large2x'] ) || ! self::landscape( (int) $x['width'], (int) $x['height'] ) ) {
				continue;
			}
			$o[] = array( 'thumb' => isset( $x['src']['medium'] ) ? $x['src']['medium'] : $x['src']['large2x'], 'url' => $x['src']['large2x'], 'credit' => 'Фото: ' . mb_substr( (string) $x['photographer'], 0, 60 ) . ', Pexels', 'page' => (string) $x['url'] );
		}
		return $o;
	}
	/** Pixabay — бесплатная лицензия, нужен ключ (pixabay.com/api/docs) */
	private static function src_pixabay( $q ) {
		$k = self::pkeys();
		if ( empty( $k['pixabay'] ) ) {
			return array();
		}
		$r = wp_remote_get( add_query_arg( array( 'key' => $k['pixabay'], 'q' => $q, 'image_type' => 'photo', 'orientation' => 'horizontal', 'safesearch' => 'true', 'per_page' => 20 ), 'https://pixabay.com/api/' ), array( 'timeout' => 15 ) );
		$j = is_wp_error( $r ) ? null : json_decode( (string) wp_remote_retrieve_body( $r ), true );
		$o = array();
		foreach ( (array) ( isset( $j['hits'] ) ? $j['hits'] : array() ) as $x ) {
			if ( empty( $x['largeImageURL'] ) || ! self::landscape( (int) $x['imageWidth'], (int) $x['imageHeight'] ) ) {
				continue;
			}
			$o[] = array( 'thumb' => isset( $x['webformatURL'] ) ? $x['webformatURL'] : $x['largeImageURL'], 'url' => $x['largeImageURL'], 'credit' => 'Фото: ' . mb_substr( (string) $x['user'], 0, 60 ) . ', Pixabay', 'page' => (string) $x['pageURL'] );
		}
		return $o;
	}
	/** Wikimedia Commons — без ключа */
	private static function src_commons( $q ) {
		$api = add_query_arg( array(
			'action' => 'query', 'format' => 'json', 'generator' => 'search', 'gsrsearch' => 'filetype:bitmap ' . $q, 'gsrnamespace' => 6, 'gsrlimit' => 15,
			'prop' => 'imageinfo', 'iiprop' => 'url|mime|size|extmetadata', 'iiurlwidth' => 1280,
		), 'https://commons.wikimedia.org/w/api.php' );
		$r = wp_remote_get( $api, array( 'timeout' => 15, 'user-agent' => 'ALASHLAW/4.9 (' . home_url( '/' ) . ')' ) );
		$j = is_wp_error( $r ) ? null : json_decode( (string) wp_remote_retrieve_body( $r ), true );
		$pages = isset( $j['query']['pages'] ) ? $j['query']['pages'] : array();
		usort( $pages, function ( $a, $b ) { return ( isset( $a['index'] ) ? $a['index'] : 0 ) - ( isset( $b['index'] ) ? $b['index'] : 0 ); } );
		$o = array();
		foreach ( $pages as $p ) {
			$ii = isset( $p['imageinfo'][0] ) ? $p['imageinfo'][0] : null;
			if ( ! $ii || 'image/jpeg' !== $ii['mime'] || ! self::landscape( (int) $ii['width'], (int) $ii['height'] ) ) {
				continue;
			}
			$m   = isset( $ii['extmetadata'] ) ? $ii['extmetadata'] : array();
			$lic = isset( $m['LicenseShortName']['value'] ) ? wp_strip_all_tags( $m['LicenseShortName']['value'] ) : '';
			if ( ! preg_match( '/^(CC0|CC BY|CC BY-SA|Public domain|PD)/i', $lic ) ) {
				continue;
			}
			$who = isset( $m['Artist']['value'] ) ? trim( wp_strip_all_tags( $m['Artist']['value'] ) ) : '';
			$o[] = array( 'thumb' => ! empty( $ii['thumburl'] ) ? $ii['thumburl'] : $ii['url'], 'url' => ! empty( $ii['thumburl'] ) ? $ii['thumburl'] : $ii['url'], 'credit' => 'Фото: ' . ( $who ? mb_substr( $who, 0, 60 ) . ', ' : '' ) . $lic . ', Wikimedia Commons', 'page' => isset( $ii['descriptionurl'] ) ? $ii['descriptionurl'] : '' );
		}
		return $o;
	}

	public static function pkeys() {
		$k = get_option( self::PKEYS, array() );
		return is_array( $k ) ? $k : array();
	}
	public static function save_pkeys( $in ) {
		$k = self::pkeys();
		if ( isset( $in['pexels'] ) && '' !== trim( (string) $in['pexels'] ) ) {
			$k['pexels'] = '-' === trim( (string) $in['pexels'] ) ? '' : preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) $in['pexels'] );
		}
		if ( isset( $in['pixabay'] ) && '' !== trim( (string) $in['pixabay'] ) ) {
			$k['pixabay'] = '-' === trim( (string) $in['pixabay'] ) ? '' : preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) $in['pixabay'] );
		}
		update_option( self::PKEYS, $k, false );
	}

	/** Фото, которые уже стоят в статьях (чтобы не повторяться) */
	private static function used() {
		global $wpdb;
		return array_filter( (array) $wpdb->get_col( "SELECT meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_al_photo_src'" ) ); // phpcs:ignore WordPress.DB
	}

	/**
	 * Лучшее подходящее фото к статье, кроме $no (адреса, которые не подходят).
	 * Собираем кандидатов из всех фотобанков по нескольким запросам, затем Alash.ai (модель «проверка»)
	 * смотрит на сами картинки и выбирает ту, что действительно подходит к заголовку — а не первую попавшуюся.
	 * Фото сохраняется в медиатеку сайта, чтобы не зависеть от чужого сервера.
	 */
	public static function photo( $q, $no = array(), $title = '' ) {
		$no   = array_merge( (array) $no, self::used() );
		$seen = array();
		$all  = array();
		foreach ( (array) $q as $one ) {
			$one = trim( (string) $one );
			if ( '' === $one ) {
				continue;
			}
			$got = array();
			foreach ( array( 'src_openverse', 'src_pexels', 'src_pixabay', 'src_commons' ) as $fn ) {
				$n = 0;
				foreach ( self::$fn( $one ) as $c ) {
					if ( in_array( $c['url'], $no, true ) || isset( $seen[ $c['url'] ] ) ) {
						continue;
					}
					$seen[ $c['url'] ] = 1;
					$got[]             = $c;
					if ( ++$n >= 4 ) {
						break; // из каждого источника — лучшие 4, чтобы было из чего выбрать
					}
				}
			}
			$all = array_merge( $all, $got );
			if ( count( $all ) >= 10 ) {
				break;
			}
		}
		if ( ! $all ) {
			return null;
		}
		$best = $title ? self::judge( $title, array_slice( $all, 0, 10 ) ) : 0;
		if ( $best < 0 ) {
			return null; // ИИ посмотрел — ни одно фото не подходит
		}
		$c        = $all[ $best ];
		$c['src'] = $c['url'];
		$c['url'] = self::keep( $c['url'] );
		unset( $c['thumb'] );
		return $c;
	}
	/** Alash.ai смотрит на миниатюры и возвращает индекс лучшего фото (-1 — ни одно не подходит, 0 — если ИИ недоступен) */
	private static function judge( $title, $cands ) {
		if ( ! class_exists( 'ALA_AI' ) || ! ALA_Settings::keys() ) {
			return 0;
		}
		$parts = array( array( 'text' => 'Статья на правовом сайте: «' . $title . '». Ниже пронумерованные фото-кандидаты на обложку.' ) );
		$map   = array();
		foreach ( $cands as $i => $c ) {
			$r = wp_remote_get( $c['thumb'], array( 'timeout' => 8, 'limit_response_size' => 600 * 1024, 'user-agent' => 'ALASHLAW/4.9 (' . home_url( '/' ) . ')' ) );
			if ( is_wp_error( $r ) || 200 !== (int) wp_remote_retrieve_response_code( $r ) ) {
				continue;
			}
			$bin = (string) wp_remote_retrieve_body( $r );
			$sz  = $bin ? @getimagesizefromstring( $bin ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors
			if ( ! $sz || ! in_array( $sz['mime'], array( 'image/jpeg', 'image/png', 'image/webp' ), true ) ) {
				continue;
			}
			$map[]   = $i;
			$parts[] = array( 'text' => 'Фото ' . count( $map ) . ':' );
			$parts[] = array( 'inlineData' => array( 'mimeType' => $sz['mime'], 'data' => base64_encode( $bin ) ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
		}
		if ( ! $map ) {
			return 0;
		}
		$parts[] = array( 'text' => 'Выбери ОДНО фото, которое лучше всего подходит как обложка к этой статье: реальная фотография по теме статьи (суд, документы, деньги, транспорт, город, люди за работой — то, о чём статья), хорошего качества, без надписей, логотипов, коллажей, рисунков и схем, без неприличного. Если ни одно не подходит по смыслу — ответь 0. Ответ строго JSON: {"best": номер, "why": "кратко"}' );
		$res = ALA_AI::request( array(
			'contents'         => array( array( 'role' => 'user', 'parts' => $parts ) ),
			'generationConfig' => array( 'temperature' => 0, 'maxOutputTokens' => 120, 'responseMimeType' => 'application/json' ),
		), ALA_Settings::keys(), 'check' );
		if ( is_wp_error( $res ) ) {
			return 0;
		}
		$j = json_decode( preg_replace( '/^```(?:json)?|```$/m', '', trim( (string) $res['text'] ) ), true );
		$n = isset( $j['best'] ) ? (int) $j['best'] : 1;
		if ( 0 === $n ) {
			return -1;
		}
		return isset( $map[ $n - 1 ] ) ? $map[ $n - 1 ] : 0;
	}
	/** Скачать фото к нам (до 8 МБ); не вышло — оставляем ссылку на источник */
	private static function keep( $url ) {
		$r = wp_remote_get( $url, array( 'timeout' => 25, 'limit_response_size' => 8 * MB_IN_BYTES, 'user-agent' => 'ALASHLAW/4.9 (' . home_url( '/' ) . ')' ) );
		if ( is_wp_error( $r ) || 200 !== (int) wp_remote_retrieve_response_code( $r ) ) {
			return esc_url_raw( $url );
		}
		$bin = (string) wp_remote_retrieve_body( $r );
		$sz  = $bin ? @getimagesizefromstring( $bin ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors
		if ( ! $sz || ! in_array( $sz['mime'], array( 'image/jpeg', 'image/png', 'image/webp' ), true ) ) {
			return esc_url_raw( $url );
		}
		$up = wp_upload_bits( 'alash-photo-' . gmdate( 'Ymd-His' ) . '-' . substr( md5( $url ), 0, 6 ) . ( 'image/png' === $sz['mime'] ? '.png' : ( 'image/webp' === $sz['mime'] ? '.webp' : '.jpg' ) ), null, $bin );
		return empty( $up['error'] ) ? $up['url'] : esc_url_raw( $url );
	}
	/** Запомнить, откуда фото у статьи */
	public static function mark( $post_id, $ph ) {
		update_post_meta( $post_id, '_al_photo_src', $ph['src'] );
	}

	/** Фото для статьи: ИИ придумывает 3 разных запроса по заголовку; прошлое фото больше не предлагается */
	public static function photo_for( $post_id ) {
		$p = get_post( $post_id );
		if ( ! $p ) {
			return new WP_Error( 'ala', 'Статья не найдена' );
		}
		$title = (string) get_post_meta( $post_id, '_al_title_ru', true );
		$title = $title ? $title : $p->post_title;
		/* текущее фото и всё, что уже было у этой статьи, — не подходит */
		$no  = array_filter( (array) get_post_meta( $post_id, '_al_photo_no', true ) );
		$cur = (string) get_post_meta( $post_id, '_al_photo_src', true );
		foreach ( array( $cur, (string) get_post_meta( $post_id, '_al_cover', true ) ) as $u ) {
			if ( $u && ! in_array( $u, $no, true ) ) {
				$no[] = $u;
			}
		}
		$no = array_slice( $no, -60 );
		update_post_meta( $post_id, '_al_photo_no', $no );
		delete_post_meta( $post_id, '_al_photo_src' );
		$qs  = array();
		$res = ALA_AI::request( array(
			'contents'         => array( array( 'role' => 'user', 'parts' => array( array( 'text' => 'Статья: «' . $title . '». Дай 3 разных поисковых запроса на английском (2–4 слова каждый) для поиска реальной фотографии к ней в фотобанке: первый — точно по теме, второй — шире, третий — общий вид, связанный с темой в Казахстане. Каждый запрос на новой строке, без нумерации и кавычек.' ) ) ) ),
			'generationConfig' => array( 'temperature' => 0.4, 'maxOutputTokens' => 60 ),
		), ALA_Settings::keys(), 'check' );
		if ( ! is_wp_error( $res ) ) {
			foreach ( preg_split( '/\r?\n/', (string) $res['text'] ) as $l ) {
				$l = trim( preg_replace( '/[^\p{L}\p{N} \-]/u', '', preg_replace( '/^\s*\d+[.)]\s*/', '', $l ) ) );
				if ( $l ) {
					$qs[] = $l;
				}
			}
		}
		$qs  = array_merge( array_slice( $qs, 0, 3 ), array( 'Kazakhstan law court', 'Astana city' ) );
		$ph  = self::photo( $qs, $no, $title );
		if ( ! $ph ) {
			return new WP_Error( 'ala', 'Другого подходящего фото не нашлось — загрузите свою картинку' );
		}
		update_post_meta( $post_id, '_al_cover', $ph['url'] );
		update_post_meta( $post_id, '_al_credit', $ph['credit'] );
		self::mark( $post_id, $ph );
		delete_transient( 'alashlaw_blog' );
		if ( class_exists( 'ALS_Blog' ) && method_exists( 'ALS_Blog', 'purge' ) ) {
			ALS_Blog::purge();
		}
		return $ph;
	}
}
