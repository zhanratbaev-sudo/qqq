<?php
/**
 * Коды входа через Telegram‑бота — бесплатно (Telegram Bot API).
 *   1) Человек вводит номер на сайте → если номер уже привязан к боту, код сразу приходит в Telegram.
 *   2) Если нет — сайт даёт ссылку t.me/<бот>?start=<метка>. Человек жмёт «Start», затем «Нөмірді жіберу»:
 *      Telegram сам подтверждает номер (контакт своего аккаунта), бот присылает 6‑значный код и запоминает номер.
 * Токен бота вводится в WP‑консоли (Настройки → ALASHLAW — Сайт → Telegram бот). Номера хранятся как HMAC‑хэш.
 */
defined( 'ABSPATH' ) || exit;

class ALS_Tg {

	const MAP = 'alashlaw_tg_map'; // hash(номер) => chat_id

	public static function init() {
		add_action( 'rest_api_init', function () {
			register_rest_route( ALS_NS, '/tg/hook', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'hook' ), 'permission_callback' => '__return_true' ) );
		} );
	}

	public static function token() {
		$a = ALS_Auth::get();
		return isset( $a['tg_token'] ) ? (string) $a['tg_token'] : '';
	}
	public static function bot() {
		$a = ALS_Auth::get();
		return isset( $a['tg_bot'] ) ? (string) $a['tg_bot'] : '';
	}
	public static function ready() {
		return self::token() && self::bot();
	}
	private static function secret() {
		return substr( hash_hmac( 'sha256', 'tg-hook|' . self::token(), wp_salt( 'auth' ) ), 0, 48 );
	}

	public static function api( $method, $args = array(), $token = '' ) {
		$t = $token ? $token : self::token();
		if ( ! $t ) {
			return null;
		}
		$r = wp_remote_post( 'https://api.telegram.org/bot' . $t . '/' . $method, array( 'timeout' => 15, 'headers' => array( 'Content-Type' => 'application/json' ), 'body' => wp_json_encode( $args ) ) );
		if ( is_wp_error( $r ) ) {
			update_option( 'alashlaw_tg_last_error', current_time( 'mysql' ) . ' — ' . $r->get_error_message(), false );
			return null;
		}
		$j = json_decode( wp_remote_retrieve_body( $r ), true );
		if ( ! is_array( $j ) || empty( $j['ok'] ) ) {
			update_option( 'alashlaw_tg_last_error', current_time( 'mysql' ) . ' — ' . ( is_array( $j ) && isset( $j['description'] ) ? $j['description'] : 'нет ответа' ), false );
			return null;
		}
		return $j['result'];
	}

	/** Сохранение токена: проверяем, узнаём имя бота, ставим webhook. Возвращает текст для консоли. */
	public static function connect( $token ) {
		$me = self::api( 'getMe', array(), $token );
		if ( ! $me || empty( $me['username'] ) ) {
			return array( false, 'Токен не подошёл: ' . get_option( 'alashlaw_tg_last_error' ) );
		}
		$au             = ALS_Auth::get();
		$au['tg_token'] = $token;
		$au['tg_bot']   = $me['username'];
		update_option( ALS_Auth::OPT, $au, false );
		$ok = self::api( 'setWebhook', array( 'url' => rest_url( ALS_NS . '/tg/hook' ), 'secret_token' => self::secret(), 'allowed_updates' => array( 'message' ), 'drop_pending_updates' => true ) );
		if ( null === $ok ) {
			return array( false, 'Бот @' . $me['username'] . ' найден, но webhook не установлен: ' . get_option( 'alashlaw_tg_last_error' ) );
		}
		self::api( 'setMyCommands', array( 'commands' => array( array( 'command' => 'start', 'description' => 'ALASH LAW — кіру коды / код входа' ) ) ) );
		return array( true, 'Бот @' . $me['username'] . ' подключён' );
	}
	public static function disconnect() {
		self::api( 'deleteWebhook' );
		$au             = ALS_Auth::get();
		$au['tg_token'] = '';
		$au['tg_bot']   = '';
		update_option( ALS_Auth::OPT, $au, false );
	}
	/** Состояние webhook для консоли */
	public static function status() {
		if ( ! self::ready() ) {
			return '';
		}
		$i = self::api( 'getWebhookInfo' );
		if ( ! $i ) {
			return 'нет связи с Telegram';
		}
		$s = empty( $i['url'] ) ? 'webhook не установлен — нажмите «Сохранить» ещё раз' : 'webhook работает';
		if ( ! empty( $i['last_error_message'] ) ) {
			$s .= ' · последняя ошибка Telegram: ' . $i['last_error_message'];
		}
		return $s;
	}

	/* ---------- привязка номера ---------- */
	public static function chat( $phone ) {
		$m = (array) get_option( self::MAP, array() );
		$h = ALS_Auth::phone_hash( $phone );
		return isset( $m[ $h ] ) ? $m[ $h ] : 0;
	}
	private static function link_phone( $phone, $chat ) {
		$m = (array) get_option( self::MAP, array() );
		$m[ ALS_Auth::phone_hash( $phone ) ] = $chat;
		update_option( self::MAP, $m, false );
	}
	/** Отправить текст на номер, если он привязан к боту */
	public static function send( $phone, $text ) {
		if ( ! self::ready() ) {
			return false;
		}
		$chat = self::chat( $phone );
		return $chat && null !== self::api( 'sendMessage', array( 'chat_id' => $chat, 'text' => $text, 'protect_content' => true ) );
	}
	/** Ссылка для привязки номера: t.me/<бот>?start=<метка> (метка живёт 10 минут) */
	public static function link( $phone ) {
		$tag = wp_generate_password( 20, false );
		set_transient( 'als_tgs_' . $tag, $phone, 10 * MINUTE_IN_SECONDS );
		return 'https://t.me/' . self::bot() . '?start=' . $tag;
	}

	/* ---------- webhook ---------- */
	public static function hook( WP_REST_Request $r ) {
		if ( ! self::ready() || ! hash_equals( self::secret(), (string) $r->get_header( 'x_telegram_bot_api_secret_token' ) ) ) {
			return new WP_REST_Response( array( 'ok' => false ), 403 );
		}
		$u = $r->get_json_params();
		$m = is_array( $u ) && isset( $u['message'] ) ? $u['message'] : null;
		if ( ! $m || empty( $m['chat']['id'] ) || 'private' !== ( isset( $m['chat']['type'] ) ? $m['chat']['type'] : '' ) ) {
			return array( 'ok' => true );
		}
		$chat = $m['chat']['id'];
		$ru   = isset( $m['from']['language_code'] ) && 'ru' === $m['from']['language_code'];

		if ( ! empty( $m['contact'] ) ) {
			$c = $m['contact'];
			if ( empty( $c['user_id'] ) || empty( $m['from']['id'] ) || (int) $c['user_id'] !== (int) $m['from']['id'] ) {
				self::say( $chat, $ru ? 'Нажмите кнопку «Отправить номер» — нужен номер вашего аккаунта Telegram.' : '«Нөмірді жіберу» батырмасын басыңыз — Telegram аккаунтыңыздың нөмірі керек.' );
				return array( 'ok' => true );
			}
			$phone = ALS_Auth::norm_phone( $c['phone_number'] );
			if ( ! $phone ) {
				self::say( $chat, $ru ? 'Вход по номерам Казахстана (+7 7XX).' : 'Кіру тек Қазақстан нөмірлерімен (+7 7XX).', true );
				return array( 'ok' => true );
			}
			self::link_phone( $phone, $chat );
			$tag  = get_transient( 'als_tgc_' . $chat );
			$want = $tag ? get_transient( 'als_tgs_' . $tag ) : '';
			if ( $want && $want !== $phone ) {
				self::say( $chat, $ru ? 'Этот номер не совпадает с номером, который вы ввели на сайте. Проверьте номер на сайте и попробуйте снова.' : 'Бұл нөмір сайтта енгізген нөміріңізбен сәйкес келмейді. Сайттағы нөмірді тексеріп, қайталаңыз.', true );
				return array( 'ok' => true );
			}
			delete_transient( 'als_tgc_' . $chat );
			if ( $tag ) {
				delete_transient( 'als_tgs_' . $tag );
			}
			$code = ALS_Auth::phone_code( $phone );
			self::say( $chat, ( $ru ? 'ALASH LAW — код входа: ' : 'ALASH LAW — кіру коды: ' ) . $code . "\n" . ( $ru ? 'Введите его на сайте. Никому не сообщайте код.' : 'Оны сайтқа енгізіңіз. Кодты ешкімге айтпаңыз.' ), true );
			return array( 'ok' => true );
		}

		$text = isset( $m['text'] ) ? trim( (string) $m['text'] ) : '';
		if ( preg_match( '#^/start(?:\s+([A-Za-z0-9]{20}))?#', $text, $mm ) && ! empty( $mm[1] ) && get_transient( 'als_tgs_' . $mm[1] ) ) {
			set_transient( 'als_tgc_' . $chat, $mm[1], 10 * MINUTE_IN_SECONDS );
			self::api( 'sendMessage', array(
				'chat_id'      => $chat,
				'text'         => $ru ? "ALASH LAW\nНажмите «Отправить номер» ниже — пришлём код для входа на сайт." : "ALASH LAW\nТөмендегі «Нөмірді жіберу» батырмасын басыңыз — сайтқа кіру кодын жібереміз.",
				'reply_markup' => array( 'keyboard' => array( array( array( 'text' => $ru ? 'Отправить номер' : 'Нөмірді жіберу', 'request_contact' => true ) ) ), 'resize_keyboard' => true, 'one_time_keyboard' => true ),
			) );
			return array( 'ok' => true );
		}
		self::say( $chat, $ru ? 'Это бот ALASH LAW для кодов входа. На сайте ' . wp_parse_url( home_url(), PHP_URL_HOST ) . ' выберите вход по номеру телефона — код придёт сюда.' : 'Бұл — ALASH LAW кіру кодтарының боты. ' . wp_parse_url( home_url(), PHP_URL_HOST ) . ' сайтында телефон нөмірімен кіруді таңдаңыз — код осында келеді.' );
		return array( 'ok' => true );
	}
	private static function say( $chat, $text, $remove_kb = false ) {
		$a = array( 'chat_id' => $chat, 'text' => $text );
		if ( $remove_kb ) {
			$a['reply_markup'] = array( 'remove_keyboard' => true );
		}
		self::api( 'sendMessage', $a );
	}
}
