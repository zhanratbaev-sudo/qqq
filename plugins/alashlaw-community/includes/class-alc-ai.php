<?php
/**
 * «Анализ и ответ» — Alash.ai просматривает записи ленты.
 *   Человеку нужна помощь или он задал вопрос (право, цифровая безопасность, сайт) → Alash.ai отвечает в ветке
 *   от аккаунта «Alash.ai» (значок Alash Team).
 *   Ничего важного → запись помечается «Проверено ИИ». Эту отметку видят только модераторы и администраторы.
 * Кнопка — в приложении администратора (Сообщество). Обрабатывает по 4 записи за запрос, приложение повторяет.
 */
defined( 'ABSPATH' ) || exit;

class ALC_AI {

	const OPT = 'alashlaw_cm_ai'; // id записи => ['v' => answered|checked|error, 'why' => '', 'ts' => '']

	public static function init() {
		add_action( 'rest_api_init', function () {
			$mod = function () { return current_user_can( 'alash_moderate' ) || current_user_can( 'manage_options' ); };
			register_rest_route( ALC_Rest::NS, '/mod/ai', array( 'methods' => 'GET,POST', 'callback' => array( __CLASS__, 'run' ), 'permission_callback' => $mod ) );
		} );
	}

	public static function ready() {
		return class_exists( 'ALA_AI' ) && class_exists( 'ALA_Settings' ) && ALA_Settings::keys();
	}
	public static function all() {
		$o = get_option( self::OPT, array() );
		return is_array( $o ) ? $o : array();
	}
	public static function mark( $id ) {
		$a = self::all();
		return isset( $a[ $id ] ) ? $a[ $id ] : null;
	}

	/** Аккаунт «Alash.ai» — от него публикуются ответы ИИ */
	public static function bot_id() {
		$id = (int) get_option( 'alashlaw_ai_user' );
		if ( $id && get_user_by( 'id', $id ) ) {
			return $id;
		}
		$login = 'alash-ai';
		$u     = get_user_by( 'login', $login );
		$id    = $u ? (int) $u->ID : (int) wp_insert_user( array( 'user_login' => $login, 'user_pass' => wp_generate_password( 32, true, true ), 'user_email' => 'alash-ai@' . preg_replace( '/^www\./', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) ), 'display_name' => 'Alash.ai', 'nickname' => 'alash.ai', 'role' => get_role( 'alash_content' ) ? 'alash_content' : 'subscriber' ) );
		if ( $id && ! is_wp_error( $id ) ) {
			update_user_meta( $id, 'alash_avatar', defined( 'ALS_URL' ) ? ALS_URL . 'web/assets/img/logo-mark.png' : '' );
			update_user_meta( $id, 'alash_bot', 1 );
			update_option( 'alashlaw_ai_user', $id, false );
			return $id;
		}
		return 0;
	}

	/** GET — сколько записей ещё не просмотрено; POST — просмотреть следующие 4 */
	public static function run( WP_REST_Request $r ) {
		global $wpdb;
		$t    = ALC_DB::t( 'threads' );
		$done = self::all();
		$ids  = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT id FROM $t WHERE parent_id = 0 AND status = 'publish' AND created >= %s ORDER BY id DESC LIMIT 500", gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - 60 * DAY_IN_SECONDS ) ) ) ); // phpcs:ignore WordPress.DB
		$todo = array_values( array_filter( $ids, function ( $id ) use ( $done ) { return ! isset( $done[ $id ] ) || 'error' === $done[ $id ]['v']; } ) );
		$cnt  = function () use ( $done ) {
			$c = array( 'answered' => 0, 'checked' => 0 );
			foreach ( $done as $x ) {
				if ( isset( $c[ $x['v'] ] ) ) {
					$c[ $x['v'] ]++;
				}
			}
			return $c;
		};
		if ( 'POST' !== $r->get_method() ) {
			return array( 'left' => count( $todo ), 'counts' => $cnt(), 'ready' => self::ready() );
		}
		if ( ! self::ready() ) {
			return new WP_Error( 'alc', 'Alash.ai не подключён (нет ключа ИИ)', array( 'status' => 400 ) );
		}
		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 180 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		}
		$bot = self::bot_id();
		$out = array();
		foreach ( array_slice( $todo, 0, 4 ) as $id ) {
			$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE id = %d", $id ), ARRAY_A ); // phpcs:ignore WordPress.DB
			if ( ! $row ) {
				continue;
			}
			$res          = self::one( $row, $bot );
			$done[ $id ]  = $res;
			$out[]        = array( 'id' => $id, 'v' => $res['v'], 'why' => $res['why'], 'text' => mb_substr( $row['body'], 0, 140 ) );
		}
		if ( count( $done ) > 3000 ) {
			$done = array_slice( $done, -3000, null, true );
		}
		update_option( self::OPT, $done, false );
		do_action( 'alashlaw_audit', 'community.ai', array( 'n' => count( $out ) ) );
		$left = count( $todo ) - count( $out );
		return array( 'done' => $out, 'left' => max( 0, $left ), 'counts' => $cnt() );
	}

	private static function one( $row, $bot ) {
		global $wpdb;
		$t    = ALC_DB::t( 'threads' );
		$now  = current_time( 'mysql' );
		$body = trim( (string) $row['body'] );
		/* уже ответила команда или сам Alash.ai — не дублируем */
		$staff_replied = false;
		foreach ( (array) $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT user_id FROM $t WHERE parent_id = %d AND status = 'publish'", (int) $row['id'] ) ) as $uid ) { // phpcs:ignore WordPress.DB
			if ( (int) $uid === $bot || user_can( (int) $uid, 'alash_panel' ) ) {
				$staff_replied = true;
			}
		}
		if ( mb_strlen( $body ) < 12 || (int) $row['user_id'] === $bot ) {
			return array( 'v' => 'checked', 'why' => 'Короткая запись без вопроса', 'ts' => $now );
		}
		$tri = ALA_AI::request( array(
			'systemInstruction' => array( 'parts' => array( array( 'text' => 'Ты модератор-помощник правового сайта ALASH LAW (Казахстан). Тебе дают запись из ленты. Реши: нужна ли автору помощь — он задаёт вопрос или описывает проблему (право, мошенничество, цифровая безопасность, госуслуги, работа сайта). Благодарность, мнение, шутка, приветствие, реклама — помощь не нужна. Ответь строго JSON без пояснений: {"need": true|false, "mode": "law"|"cyber", "lang": "kz"|"ru", "why": "до 80 знаков по-русски"}' ) ) ),
			'contents'          => array( array( 'role' => 'user', 'parts' => array( array( 'text' => mb_substr( $body, 0, 4000 ) ) ) ) ),
			'generationConfig'  => array( 'temperature' => 0, 'maxOutputTokens' => 200, 'responseMimeType' => 'application/json' ),
		), ALA_Settings::keys() );
		if ( is_wp_error( $tri ) ) {
			return array( 'v' => 'error', 'why' => 'ИИ недоступен', 'ts' => $now );
		}
		$j = json_decode( preg_replace( '/^```(?:json)?|```$/m', '', trim( (string) $tri['text'] ) ), true );
		if ( ! is_array( $j ) ) {
			return array( 'v' => 'error', 'why' => 'Непонятный ответ ИИ', 'ts' => $now );
		}
		$why = sanitize_text_field( mb_substr( isset( $j['why'] ) ? (string) $j['why'] : '', 0, 120 ) );
		if ( empty( $j['need'] ) ) {
			return array( 'v' => 'checked', 'why' => $why ? $why : 'Помощь не нужна', 'ts' => $now );
		}
		if ( $staff_replied ) {
			return array( 'v' => 'checked', 'why' => 'Команда уже ответила', 'ts' => $now );
		}
		$lang = isset( $j['lang'] ) && 'ru' === $j['lang'] ? 'ru' : 'kz';
		$ans  = ALA_AI::ask( array(
			'mode'     => isset( $j['mode'] ) && 'cyber' === $j['mode'] ? 'cyber' : 'law',
			'lang'     => $lang,
			'messages' => array( array( 'role' => 'user', 'text' => $body . "\n\n(Это запись в ленте сайта. Ответь как комментарий: по делу, до 1500 знаков, с номером статьи закона и что делать дальше. Без заголовков ###.)" ) ),
		) );
		if ( is_wp_error( $ans ) || '' === trim( (string) $ans['reply'] ) ) {
			return array( 'v' => 'error', 'why' => 'Ответ не получен', 'ts' => $now );
		}
		$text = self::plain( (string) $ans['reply'] );
		$src  = array();
		foreach ( array_slice( (array) $ans['sources'], 0, 2 ) as $s ) {
			if ( ! empty( $s['url'] ) ) {
				$src[] = $s['url'];
			}
		}
		if ( $src ) {
			$text .= "\n\n" . ( 'ru' === $lang ? 'Источник: ' : 'Дереккөз: ' ) . implode( ' ', $src );
		}
		$wpdb->insert( $t, array( 'user_id' => $bot, 'parent_id' => (int) $row['id'], 'reply_to' => 0, 'body' => $text, 'topic' => '', 'anon' => 0, 'status' => 'publish', 'images' => '', 'files' => '', 'created' => $now ) ); // phpcs:ignore WordPress.DB
		$rid = (int) $wpdb->insert_id;
		if ( $rid ) {
			$wpdb->query( $wpdb->prepare( "UPDATE $t SET replies = replies + 1 WHERE id = %d", (int) $row['id'] ) ); // phpcs:ignore WordPress.DB
			if ( class_exists( 'ALC_Push' ) ) {
				ALC_Push::on_reply( $rid, (int) $row['id'], $bot );
			}
		}
		return array( 'v' => $rid ? 'answered' : 'error', 'why' => $why ? $why : 'Вопрос', 'ts' => $now, 'reply' => $rid );
	}

	/** Markdown → обычный текст для комментария */
	private static function plain( $t ) {
		$t = preg_replace( '/^#{1,6}\s*/m', '', $t );
		$t = preg_replace( '/\*\*(.+?)\*\*/s', '$1', $t );
		$t = preg_replace( '/(?<!\w)_(.+?)_(?!\w)/s', '$1', $t );
		$t = preg_replace( '/\[([^\]]+)\]\((https?:[^)]+)\)/', '$1 ($2)', $t );
		$t = preg_replace( '/^\s*[-*]\s+/m', '• ', $t );
		return trim( preg_replace( "/\n{3,}/", "\n\n", $t ) );
	}
}
