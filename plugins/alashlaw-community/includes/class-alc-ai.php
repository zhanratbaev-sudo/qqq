<?php
/**
 * Alash.ai в ленте — автоматически, сразу после публикации каждой записи и ответа:
 *   0) обычная модерация сайта (фильтр мата) — уже при отправке; запись публикуется;
 *   1) этап 1 — Alash.ai проверяет: оскорбление человека, угрозы, травля, разжигание, мошенничество, запрещённое
 *      (наркотики, оружие, порнография, призывы к насилию/суициду), личные данные чужих людей.
 *      Нарушение → запись удаляется сразу, автору засчитывается нарушение. 5 нарушений за 30 дней → блок на месяц
 *      (аккаунт и его IP‑адреса, см. ALS_Ban);
 *   2) этап 2 — если записи нужна помощь (вопрос о праве, мошенничестве, сайте), Alash.ai отвечает в ветке ОДИН раз.
 *      Если человек ответил на комментарий Alash.ai и ему снова нужен ответ — Alash.ai отвечает ещё раз
 *      (не больше 3 ответов ИИ в одной ветке). Повторных ответов на одно и то же сообщение не бывает:
 *      каждое сообщение обрабатывается один раз (замок в базе), а перед ответом проверяется, не ответил ли уже ИИ.
 * Отметку «Проверено ИИ / ИИ ответил» видят только модераторы. Кнопка «Анализ и ответ» в админке — для старых записей.
 */
defined( 'ABSPATH' ) || exit;

class ALC_AI {

	const OPT     = 'alashlaw_cm_ai';      // id записи => ['v' => answered|checked|removed|error, 'why', 'ts']
	const AUTO    = 'alashlaw_cm_ai_auto'; // 1 — проверять и отвечать автоматически
	const HOOK    = 'alashlaw_cm_ai_check';
	const STRIKES = 5;                     // удалений за 30 дней до блокировки

	public static function init() {
		add_action( 'rest_api_init', function () {
			$mod = function () { return current_user_can( 'alash_moderate' ) || current_user_can( 'manage_options' ); };
			register_rest_route( ALC_Rest::NS, '/mod/ai', array( 'methods' => 'GET,POST', 'callback' => array( __CLASS__, 'run' ), 'permission_callback' => $mod ) );
			register_rest_route( ALC_Rest::NS, '/mod/bans', array( 'methods' => 'GET,POST', 'callback' => array( __CLASS__, 'bans' ), 'permission_callback' => $mod ) );
		} );
		add_action( self::HOOK, array( __CLASS__, 'process' ) );
	}

	public static function ready() {
		return class_exists( 'ALA_AI' ) && class_exists( 'ALA_Settings' ) && ALA_Settings::keys();
	}
	public static function auto() {
		return '0' !== (string) get_option( self::AUTO, '1' ) && self::ready();
	}
	public static function all() {
		$o = get_option( self::OPT, array() );
		return is_array( $o ) ? $o : array();
	}
	public static function mark( $id ) {
		$a = self::all();
		return isset( $a[ $id ] ) ? $a[ $id ] : null;
	}
	private static function set_mark( $id, $m ) {
		$a        = self::all();
		$a[ $id ] = $m;
		if ( count( $a ) > 3000 ) {
			$a = array_slice( $a, -3000, null, true );
		}
		update_option( self::OPT, $a, false );
	}

	/** Вызывается из ALC_Rest::create сразу после публикации. Ответ человеку уже ушёл — проверка идёт после. */
	public static function queue( $id ) {
		if ( ! self::auto() ) {
			return;
		}
		if ( current_user_can( 'alash_panel' ) || current_user_can( 'manage_options' ) ) {
			return; // записи команды сайта Alash.ai не проверяет
		}
		if ( function_exists( 'fastcgi_finish_request' ) ) {
			add_action( 'shutdown', function () use ( $id ) {
				if ( function_exists( 'fastcgi_finish_request' ) ) {
					fastcgi_finish_request();
				}
				ALC_AI::process( $id );
			}, 20 );
		} else {
			wp_schedule_single_event( time(), self::HOOK, array( (int) $id ) );
			if ( function_exists( 'spawn_cron' ) ) {
				spawn_cron();
			}
		}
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

	/** Замок: одно сообщение обрабатывается ровно один раз, даже если запросы пришли одновременно */
	private static function lock( $id ) {
		return add_option( 'alc_ai_lock_' . (int) $id, time(), '', 'no' );
	}
	private static function unlock( $id ) {
		delete_option( 'alc_ai_lock_' . (int) $id );
	}

	/** Полная обработка одного сообщения: этап 1 (нарушение → удалить) и этап 2 (ответ) */
	public static function process( $id ) {
		global $wpdb;
		$id = (int) $id;
		$m  = self::mark( $id );
		if ( ! self::ready() || ( $m && 'error' !== $m['v'] ) || ! self::lock( $id ) ) {
			return $m;
		}
		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 120 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		}
		$t   = ALC_DB::t( 'threads' );
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE id = %d", $id ), ARRAY_A ); // phpcs:ignore WordPress.DB
		$res = $row ? self::one( $row, self::bot_id() ) : array( 'v' => 'checked', 'why' => 'Запись удалена', 'ts' => current_time( 'mysql' ) );
		self::set_mark( $id, $res );
		self::unlock( $id );
		return $res;
	}

	/** GET — сколько записей ещё не просмотрено; POST — просмотреть следующие 4 (старые записи) */
	public static function run( WP_REST_Request $r ) {
		global $wpdb;
		$t    = ALC_DB::t( 'threads' );
		$done = self::all();
		$ids  = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT id FROM $t WHERE parent_id = 0 AND status = 'publish' AND created >= %s ORDER BY id DESC LIMIT 500", gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - 60 * DAY_IN_SECONDS ) ) ) ); // phpcs:ignore WordPress.DB
		$todo = array_values( array_filter( $ids, function ( $id ) use ( $done ) { return ! isset( $done[ $id ] ) || 'error' === $done[ $id ]['v']; } ) );
		$cnt  = function () {
			$c = array( 'answered' => 0, 'checked' => 0, 'removed' => 0 );
			foreach ( ALC_AI::all() as $x ) {
				if ( isset( $c[ $x['v'] ] ) ) {
					$c[ $x['v'] ]++;
				}
			}
			return $c;
		};
		if ( 'POST' !== $r->get_method() ) {
			if ( null !== $r->get_param( 'auto' ) ) {
				update_option( self::AUTO, $r->get_param( 'auto' ) ? '1' : '0', false );
			}
			return array( 'left' => count( $todo ), 'counts' => $cnt(), 'ready' => self::ready(), 'auto' => '0' !== (string) get_option( self::AUTO, '1' ) );
		}
		if ( null !== $r->get_param( 'auto' ) ) {
			update_option( self::AUTO, $r->get_param( 'auto' ) ? '1' : '0', false );
			return array( 'left' => count( $todo ), 'counts' => $cnt(), 'ready' => self::ready(), 'auto' => '0' !== (string) get_option( self::AUTO, '1' ) );
		}
		if ( ! self::ready() ) {
			return new WP_Error( 'alc', 'Alash.ai не подключён (нет ключа ИИ)', array( 'status' => 400 ) );
		}
		$out = array();
		foreach ( array_slice( $todo, 0, 4 ) as $id ) {
			$body = (string) $wpdb->get_var( $wpdb->prepare( "SELECT body FROM $t WHERE id = %d", $id ) ); // phpcs:ignore WordPress.DB
			$res  = self::process( $id );
			if ( $res ) {
				$out[] = array( 'id' => $id, 'v' => $res['v'], 'why' => $res['why'], 'text' => mb_substr( $body, 0, 140 ) );
			}
		}
		do_action( 'alashlaw_audit', 'community.ai', array( 'n' => count( $out ) ) );
		return array( 'done' => $out, 'left' => max( 0, count( $todo ) - count( $out ) ), 'counts' => $cnt(), 'auto' => '0' !== (string) get_option( self::AUTO, '1' ) );
	}

	private static function one( $row, $bot ) {
		global $wpdb;
		$t     = ALC_DB::t( 'threads' );
		$now   = current_time( 'mysql' );
		$body  = trim( (string) $row['body'] );
		$id    = (int) $row['id'];
		$pid   = (int) $row['parent_id'];
		$uid   = (int) $row['user_id'];
		if ( 'publish' !== $row['status'] || $uid === $bot || user_can( $uid, 'alash_panel' ) ) {
			return array( 'v' => 'checked', 'why' => 'Команда или ИИ', 'ts' => $now );
		}
		/* контекст ветки: пост и предыдущий ответ ИИ, на который человек отвечает */
		$parent = $pid ? $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE id = %d", $pid ), ARRAY_A ) : null; // phpcs:ignore WordPress.DB
		$to     = (int) $row['reply_to'] ? $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE id = %d", (int) $row['reply_to'] ), ARRAY_A ) : null; // phpcs:ignore WordPress.DB
		$to_bot = $to && (int) $to['user_id'] === $bot;
		$ctx    = '';
		if ( $parent && 'publish' === $parent['status'] ) {
			$ctx .= "ПОСТ, К КОТОРОМУ ЭТОТ ОТВЕТ:\n" . mb_substr( $parent['body'], 0, 1500 ) . "\n\n";
		}
		if ( $to_bot ) {
			$ctx .= "ПРЕДЫДУЩИЙ ОТВЕТ ALASH.AI, НА КОТОРЫЙ ОТВЕЧАЕТ ЧЕЛОВЕК:\n" . mb_substr( $to['body'], 0, 1500 ) . "\n\n";
		}
		$tri = ALA_AI::request( array(
			'systemInstruction' => array( 'parts' => array( array( 'text' => 'Ты модератор правового сайта ALASH LAW (Казахстан). Проверь СООБЩЕНИЕ из ленты в два шага. '
				. 'Шаг 1 — нарушение (violation=true), только если есть явное: оскорбление или унижение человека или группы, угрозы, травля, разжигание ненависти, мошенничество или спам-реклама, призыв к насилию или суициду, продажа наркотиков/оружия, порнография, чужие личные данные (телефон, ИИН, адрес другого человека). Резкое мнение, критика законов, власти или сайта, жалоба на свою ситуацию — НЕ нарушение. Если сомневаешься — violation=false. '
				. 'Шаг 2 — нужен ли ответ (need=true): автор задаёт вопрос или описывает проблему (право, мошенничество, цифровая безопасность, госуслуги, работа сайта), либо продолжает разговор с Alash.ai и ждёт ответа. Благодарность, «понял», мнение, шутка, приветствие — need=false. '
				. 'Ответь строго JSON: {"violation": true|false, "reason": "до 80 знаков по-русски", "need": true|false, "mode": "law"|"cyber", "lang": "kz"|"ru", "why": "до 80 знаков по-русски"}' ) ) ),
			'contents'          => array( array( 'role' => 'user', 'parts' => array( array( 'text' => $ctx . "СООБЩЕНИЕ:\n" . mb_substr( $body, 0, 4000 ) . ( $row['images'] ? "\n(к сообщению приложены фото)" : '' ) ) ) ) ),
			'generationConfig'  => array( 'temperature' => 0, 'maxOutputTokens' => 300, 'responseMimeType' => 'application/json' ),
		), ALA_Settings::keys(), 'check' );
		if ( is_wp_error( $tri ) ) {
			return array( 'v' => 'error', 'why' => 'ИИ недоступен', 'ts' => $now );
		}
		$j = json_decode( preg_replace( '/^```(?:json)?|```$/m', '', trim( (string) $tri['text'] ) ), true );
		if ( ! is_array( $j ) ) {
			return array( 'v' => 'error', 'why' => 'Непонятный ответ ИИ', 'ts' => $now );
		}

		/* ---- этап 1: нарушение → удалить сразу, засчитать автору ---- */
		if ( ! empty( $j['violation'] ) ) {
			$reason = sanitize_text_field( mb_substr( isset( $j['reason'] ) ? (string) $j['reason'] : 'Нарушение правил', 0, 120 ) );
			$wpdb->delete( $t, array( 'id' => $id ) ); // phpcs:ignore WordPress.DB
			if ( ! $pid ) {
				$wpdb->delete( $t, array( 'parent_id' => $id ) ); // phpcs:ignore WordPress.DB
			} else {
				$wpdb->query( $wpdb->prepare( "UPDATE $t SET replies = CASE WHEN replies > 0 THEN replies - 1 ELSE 0 END WHERE id = %d", $pid ) ); // phpcs:ignore WordPress.DB
			}
			$ban = self::strike( $uid, $reason, $body );
			do_action( 'alashlaw_audit', 'community.ai_removed', array( 'id' => $id, 'user' => $uid, 'why' => $reason, 'ban' => $ban ? wp_date( 'Y-m-d H:i', $ban ) : '' ) );
			return array( 'v' => 'removed', 'why' => $reason . ( $ban ? ' · бан до ' . wp_date( 'd.m H:i', $ban ) : '' ), 'ts' => $now, 'user' => $uid, 'text' => mb_substr( $body, 0, 200 ) );
		}

		/* ---- этап 2: ответ ---- */
		$why = sanitize_text_field( mb_substr( isset( $j['why'] ) ? (string) $j['why'] : '', 0, 120 ) );
		if ( empty( $j['need'] ) || mb_strlen( $body ) < 6 ) {
			return array( 'v' => 'checked', 'why' => $why ? $why : 'Помощь не нужна', 'ts' => $now );
		}
		$thread = $pid ? $pid : $id;
		if ( $pid && ! $to_bot ) {
			return array( 'v' => 'checked', 'why' => 'Ответ другому человеку', 'ts' => $now ); // ИИ не вмешивается в разговор людей
		}
		if ( ! $pid ) {
			foreach ( (array) $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT user_id FROM $t WHERE parent_id = %d AND status = 'publish'", $id ) ) as $u ) { // phpcs:ignore WordPress.DB
				if ( (int) $u === $bot || user_can( (int) $u, 'alash_panel' ) ) {
					return array( 'v' => 'checked', 'why' => 'Уже ответили', 'ts' => $now );
				}
			}
		}
		/* защита от повторов: ИИ уже отвечал на это сообщение? */
		if ( $pid && $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $t WHERE parent_id = %d AND user_id = %d AND reply_to = %d LIMIT 1", $thread, $bot, $id ) ) ) { // phpcs:ignore WordPress.DB
			return array( 'v' => 'checked', 'why' => 'ИИ уже ответил', 'ts' => $now );
		}
		if ( (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE parent_id = %d AND user_id = %d", $thread, $bot ) ) >= 3 ) { // phpcs:ignore WordPress.DB
			return array( 'v' => 'checked', 'why' => 'В ветке уже 3 ответа ИИ', 'ts' => $now );
		}
		$lang = isset( $j['lang'] ) && 'ru' === $j['lang'] ? 'ru' : 'kz';
		$msgs = array();
		if ( $to_bot ) {
			$msgs[] = array( 'role' => 'user', 'text' => $parent ? $parent['body'] : '' );
			$msgs[] = array( 'role' => 'model', 'text' => $to['body'] );
		}
		$msgs[] = array( 'role' => 'user', 'text' => $body . "\n\n(Это " . ( $pid ? 'ответ в ветке' : 'запись в ленте' ) . ' сайта. Ответь как комментарий: по делу, до 1500 знаков, с номером статьи закона, если он нужен, и что делать дальше. Без заголовков ###.)' );
		$ans = ALA_AI::ask( array( 'mode' => isset( $j['mode'] ) && 'cyber' === $j['mode'] ? 'cyber' : 'law', 'lang' => $lang, 'messages' => $msgs ) );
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
		/* последняя проверка прямо перед вставкой — на случай параллельного запроса */
		if ( $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $t WHERE parent_id = %d AND user_id = %d AND reply_to = %d AND created >= %s LIMIT 1", $thread, $bot, $pid ? $id : 0, gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - 600 ) ) ) ) { // phpcs:ignore WordPress.DB
			return array( 'v' => 'checked', 'why' => 'ИИ уже ответил', 'ts' => $now );
		}
		$wpdb->insert( $t, array( 'user_id' => $bot, 'parent_id' => $thread, 'reply_to' => $pid ? $id : 0, 'body' => $text, 'topic' => '', 'anon' => 0, 'status' => 'publish', 'images' => '', 'files' => '', 'created' => current_time( 'mysql' ) ) ); // phpcs:ignore WordPress.DB
		$rid = (int) $wpdb->insert_id;
		if ( $rid ) {
			$wpdb->query( $wpdb->prepare( "UPDATE $t SET replies = replies + 1 WHERE id = %d", $thread ) ); // phpcs:ignore WordPress.DB
			if ( class_exists( 'ALC_Push' ) ) {
				ALC_Push::on_reply( $rid, $thread, $bot );
				if ( did_action( 'shutdown' ) ) {
					ALC_Push::flush(); // мы уже внутри shutdown — отправляем уведомление сами
				}
			}
		}
		return array( 'v' => $rid ? 'answered' : 'error', 'why' => $why ? $why : 'Вопрос', 'ts' => $now, 'reply' => $rid );
	}

	/** Нарушение: +1 за 30 дней. На пятом — блок на месяц. Возвращает время окончания блока или 0. */
	private static function strike( $uid, $reason, $body ) {
		if ( ! $uid ) {
			return 0;
		}
		$from = time() - 30 * DAY_IN_SECONDS;
		$s    = array_values( array_filter( (array) get_user_meta( $uid, 'alash_strikes', true ), function ( $x ) use ( $from ) { return is_array( $x ) && $x['ts'] >= $from; } ) );
		$s[]  = array( 'ts' => time(), 'why' => $reason, 'text' => mb_substr( $body, 0, 200 ) );
		update_user_meta( $uid, 'alash_strikes', $s );
		if ( count( $s ) >= self::STRIKES && class_exists( 'ALS_Ban' ) && ! ALS_Ban::user_until( $uid ) ) {
			return ALS_Ban::ban( $uid, 'Alash.ai удалил ' . count( $s ) . ' записей за 30 дней: ' . $reason );
		}
		return 0;
	}

	/** Блокировки: GET — список, POST {unban: id} — снять блок раньше срока */
	public static function bans( WP_REST_Request $r ) {
		if ( ! class_exists( 'ALS_Ban' ) ) {
			return array( 'rows' => array() );
		}
		if ( 'POST' === $r->get_method() && $r->get_param( 'unban' ) ) {
			ALS_Ban::unban( (int) $r->get_param( 'unban' ) );
			do_action( 'alashlaw_audit', 'ban.lift', array( 'user' => (int) $r->get_param( 'unban' ) ) );
		}
		$removed = array();
		foreach ( array_reverse( self::all(), true ) as $id => $x ) {
			if ( 'removed' === $x['v'] && count( $removed ) < 30 ) {
				$u         = isset( $x['user'] ) ? get_user_by( 'id', (int) $x['user'] ) : null;
				$removed[] = array( 'id' => $id, 'ts' => $x['ts'], 'why' => $x['why'], 'text' => isset( $x['text'] ) ? $x['text'] : '', 'name' => $u ? $u->display_name : '—', 'strikes' => $u ? count( (array) get_user_meta( $u->ID, 'alash_strikes', true ) ) : 0 );
			}
		}
		return array( 'rows' => ALS_Ban::list_all(), 'removed' => $removed );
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
