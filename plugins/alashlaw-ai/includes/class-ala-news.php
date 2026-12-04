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
		$photo = self::photo( ! empty( $a['photo'] ) ? $a['photo'] : 'Kazakhstan law' );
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
		do_action( 'alashlaw_audit', 'blog.ai', array( 'id' => $id, 'src' => $item['link'] ) );
		return $id;
	}

	/* ---------- 4. реальное фото: Wikimedia Commons (свободные лицензии) ---------- */
	public static function photo( $q ) {
		$api = add_query_arg( array(
			'action' => 'query', 'format' => 'json', 'generator' => 'search', 'gsrsearch' => 'filetype:bitmap ' . $q, 'gsrnamespace' => 6, 'gsrlimit' => 12,
			'prop' => 'imageinfo', 'iiprop' => 'url|mime|size|extmetadata', 'iiurlwidth' => 1280,
		), 'https://commons.wikimedia.org/w/api.php' );
		$r = wp_remote_get( $api, array( 'timeout' => 15, 'user-agent' => 'ALASHLAW/4.8 (' . home_url( '/' ) . ')' ) );
		if ( is_wp_error( $r ) ) {
			return null;
		}
		$j     = json_decode( (string) wp_remote_retrieve_body( $r ), true );
		$pages = isset( $j['query']['pages'] ) ? $j['query']['pages'] : array();
		usort( $pages, function ( $a, $b ) { return ( isset( $a['index'] ) ? $a['index'] : 0 ) - ( isset( $b['index'] ) ? $b['index'] : 0 ); } );
		foreach ( $pages as $p ) {
			$ii = isset( $p['imageinfo'][0] ) ? $p['imageinfo'][0] : null;
			if ( ! $ii || 'image/jpeg' !== $ii['mime'] || $ii['width'] < 900 || $ii['width'] < $ii['height'] ) {
				continue; // только горизонтальные фотографии (не рисунки, не схемы)
			}
			$m   = isset( $ii['extmetadata'] ) ? $ii['extmetadata'] : array();
			$lic = isset( $m['LicenseShortName']['value'] ) ? wp_strip_all_tags( $m['LicenseShortName']['value'] ) : '';
			if ( ! preg_match( '/^(CC0|CC BY|CC BY-SA|Public domain|PD)/i', $lic ) ) {
				continue;
			}
			$who = isset( $m['Artist']['value'] ) ? trim( wp_strip_all_tags( $m['Artist']['value'] ) ) : '';
			return array( 'url' => esc_url_raw( ! empty( $ii['thumburl'] ) ? $ii['thumburl'] : $ii['url'] ), 'credit' => 'Фото: ' . ( $who ? mb_substr( $who, 0, 60 ) . ', ' : '' ) . $lic . ', Wikimedia Commons', 'page' => isset( $ii['descriptionurl'] ) ? $ii['descriptionurl'] : '' );
		}
		return null;
	}
	/** Фото для существующей статьи: ИИ подбирает запрос по заголовку */
	public static function photo_for( $post_id ) {
		$p = get_post( $post_id );
		if ( ! $p ) {
			return new WP_Error( 'ala', 'Статья не найдена' );
		}
		$title = (string) get_post_meta( $post_id, '_al_title_ru', true );
		$title = $title ? $title : $p->post_title;
		$q     = 'Kazakhstan';
		$res   = ALA_AI::request( array(
			'contents'         => array( array( 'role' => 'user', 'parts' => array( array( 'text' => 'Дай 2–4 английских слова для поиска реальной фотографии на Wikimedia Commons к статье «' . $title . '». Только слова, без кавычек.' ) ) ) ),
			'generationConfig' => array( 'temperature' => 0.2, 'maxOutputTokens' => 30 ),
		), ALA_Settings::keys(), 'check' );
		if ( ! is_wp_error( $res ) ) {
			$q = trim( preg_replace( '/[^\p{L}\p{N} \-]/u', '', (string) $res['text'] ) );
		}
		$ph = self::photo( $q ) ?: self::photo( 'Kazakhstan ' . preg_replace( '/\s.*$/', '', $q ) ) ?: self::photo( 'Astana city' );
		if ( ! $ph ) {
			return new WP_Error( 'ala', 'Подходящее фото не найдено' );
		}
		update_post_meta( $post_id, '_al_cover', $ph['url'] );
		update_post_meta( $post_id, '_al_credit', $ph['credit'] );
		delete_transient( 'alashlaw_blog' );
		return $ph;
	}
}
