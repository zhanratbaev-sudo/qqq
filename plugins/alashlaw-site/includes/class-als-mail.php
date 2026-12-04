<?php
/**
 * Почта сайта: письма с адреса домена (no-reply@alash-law.kz) в фирменном стиле ALASH LAW.
 *   • Без настроек — через почтовый сервер хостинга (PHP mail), отправитель no-reply@<домен>.
 *   • С настройками SMTP (Настройки → ALASHLAW — Сайт → Почта) — через ящик на хостинге, так письма реже попадают в спам.
 * Шаблоны: код подтверждения (6 цифр в ячейках), пароль (логин + пароль), новость (обложка, заголовок, кнопка «Читать»).
 * Последняя ошибка отправки сохраняется и видна в админке (Сайт → Почта → «Проверить»).
 */
defined( 'ABSPATH' ) || exit;

class ALS_Mail {

	const OPT = 'alashlaw_mail';

	/* цвета сайта */
	const NAVY = '#14213A';
	const GOLD = '#C9973F';
	const SAND = '#F4F1EA';

	public static function defaults() {
		return array( 'host' => '', 'port' => 465, 'secure' => 'ssl', 'user' => '', 'pass' => '', 'from' => '', 'name' => 'ALASH LAW' );
	}
	public static function get() {
		return wp_parse_args( (array) get_option( self::OPT, array() ), self::defaults() );
	}
	public static function domain() {
		$h = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
		return preg_replace( '/^www\./', '', $h );
	}
	public static function from() {
		$s = self::get();
		if ( is_email( $s['from'] ) ) {
			return $s['from'];
		}
		if ( is_email( $s['user'] ) ) {
			return $s['user'];
		}
		return 'no-reply@' . self::domain();
	}
	public static function smtp() {
		$s = self::get();
		return $s['host'] && $s['user'] && $s['pass'];
	}

	public static function init() {
		add_filter( 'wp_mail_from', function ( $f ) {
			return ( 0 === strpos( (string) $f, 'wordpress@' ) || '' === (string) $f ) ? self::from() : $f;
		} );
		add_filter( 'wp_mail_from_name', function ( $n ) {
			return 'WordPress' === $n ? self::get()['name'] : $n;
		} );
		add_action( 'phpmailer_init', function ( $m ) {
			$s = self::get();
			if ( ! self::smtp() ) {
				$m->Sender = self::from(); // Return-Path с нашего домена — меньше отказов
				return;
			}
			$m->isSMTP();
			$m->Host       = $s['host'];
			$m->Port       = (int) $s['port'];
			$m->SMTPAuth   = true;
			$m->Username   = $s['user'];
			$m->Password   = $s['pass'];
			$m->SMTPSecure = in_array( $s['secure'], array( 'ssl', 'tls' ), true ) ? $s['secure'] : '';
			$m->Timeout    = 15;
			$m->Sender     = self::from();
		} );
		add_action( 'wp_mail_failed', function ( $e ) {
			update_option( 'alashlaw_mail_last_error', current_time( 'mysql' ) . ' — ' . wp_strip_all_tags( $e->get_error_message() ), false );
		} );
	}

	private static function site() {
		return class_exists( 'ALS_Front' ) ? ALS_Front::site_url() : home_url( '/' );
	}
	private static function ru( $lang ) {
		return 0 === strpos( (string) $lang, 'ru' );
	}

	/**
	 * Каркас письма: логотип над карточкой, золотая полоса, контент, подвал.
	 * $o: title, text, inner (готовый HTML блока), note, button [текст, ссылка], cover (картинка сверху), kicker, foot (доп. строка подвала, HTML).
	 */
	public static function layout( $o ) {
		$o     = wp_parse_args( $o, array( 'title' => '', 'text' => '', 'inner' => '', 'note' => '', 'button' => null, 'cover' => '', 'kicker' => '', 'foot' => '', 'pre' => '' ) );
		$site  = esc_url( self::site() );
		$logo  = esc_url( ALS_URL . 'web/assets/img/logo.png' );
		$f     = 'font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,Helvetica,Arial,sans-serif;';
		$btn   = $o['button'] ? '<tr><td align="center" style="padding:8px 40px 6px"><a href="' . esc_url( $o['button'][1] ) . '" style="' . $f . 'display:inline-block;background:' . self::NAVY . ';color:#ffffff;text-decoration:none;font-size:15px;font-weight:600;line-height:20px;padding:14px 30px;border-radius:12px">' . esc_html( $o['button'][0] ) . '</a></td></tr>' : '';
		return '<!doctype html><html lang="kk"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="color-scheme" content="light"><meta name="supported-color-schemes" content="light"><title>' . esc_html( $o['title'] ) . '</title></head>'
			. '<body style="margin:0;padding:0;background:' . self::SAND . ';-webkit-text-size-adjust:100%">'
			. ( $o['pre'] ? '<div style="display:none;max-height:0;overflow:hidden;opacity:0">' . esc_html( $o['pre'] ) . '</div>' : '' )
			. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:' . self::SAND . '"><tr><td align="center" style="padding:32px 14px 40px">'
			. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:480px">'
			. '<tr><td align="center" style="padding:0 0 22px"><a href="' . $site . '"><img src="' . $logo . '" width="150" height="39" alt="ALASH LAW" style="display:block;width:150px;height:39px;border:0;' . $f . 'font-size:20px;font-weight:700;color:' . self::NAVY . '"></a></td></tr>'
			. '<tr><td style="background:#ffffff;border-radius:20px;overflow:hidden;border:1px solid #E8E2D4">'
			. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">'
			. '<tr><td style="height:4px;line-height:4px;font-size:0;background:' . self::GOLD . '">&nbsp;</td></tr>'
			. ( $o['cover'] ? '<tr><td><img src="' . esc_url( $o['cover'] ) . '" width="480" alt="" style="display:block;width:100%;max-width:480px;height:auto;border:0"></td></tr>' : '' )
			. ( $o['kicker'] ? '<tr><td align="center" style="padding:30px 40px 0;' . $f . 'font-size:12px;font-weight:700;letter-spacing:1.6px;text-transform:uppercase;color:' . self::GOLD . '">' . esc_html( $o['kicker'] ) . '</td></tr>' : '' )
			. '<tr><td align="center" style="padding:' . ( $o['kicker'] ? '10px' : '36px' ) . ' 40px 0;' . $f . 'font-size:24px;line-height:31px;font-weight:700;color:' . self::NAVY . '">' . esc_html( $o['title'] ) . '</td></tr>'
			. ( $o['text'] ? '<tr><td align="center" style="padding:12px 40px 0;' . $f . 'font-size:15px;line-height:23px;color:#4A5160">' . nl2br( esc_html( $o['text'] ) ) . '</td></tr>' : '' )
			. ( $o['inner'] ? '<tr><td align="center" style="padding:26px 32px 4px">' . $o['inner'] . '</td></tr>' : '' )
			. ( $o['note'] ? '<tr><td align="center" style="padding:16px 40px 0;' . $f . 'font-size:13px;line-height:20px;color:#8A8F99">' . nl2br( esc_html( $o['note'] ) ) . '</td></tr>' : '' )
			. ( $btn ? '<tr><td style="height:16px;font-size:0;line-height:0">&nbsp;</td></tr>' . $btn : '' )
			. '<tr><td style="height:36px;font-size:0;line-height:0">&nbsp;</td></tr>'
			. '</table></td></tr>'
			. '<tr><td align="center" style="padding:22px 24px 0;' . $f . 'font-size:12px;line-height:19px;color:#9A9384">ALASH LAW · <a href="' . $site . '" style="color:#9A9384;text-decoration:underline">' . esc_html( self::domain() ) . '</a>' . ( $o['foot'] ? '<br>' . $o['foot'] : '' ) . '</td></tr>'
			. '</table></td></tr></table></body></html>';
	}

	/** Отправить HTML‑письмо (с текстовой версией для старых почтовых программ) */
	public static function deliver( $to, $subject, $html, $plain, $headers = array() ) {
		$alt = function ( $m ) use ( $plain ) {
			$m->AltBody = $plain;
		};
		add_action( 'phpmailer_init', $alt );
		$ok = wp_mail( $to, $subject, $html, array_merge( array( 'Content-Type: text/html; charset=UTF-8' ), $headers ) );
		remove_action( 'phpmailer_init', $alt );
		return $ok;
	}

	/** Код подтверждения: шесть цифр в отдельных ячейках */
	public static function code( $to, $code, $purpose, $lang = 'kz', $name = '' ) {
		$ru  = self::ru( $lang );
		$f   = 'font-family:\'SF Mono\',Menlo,Consolas,\'Courier New\',monospace;';
		$box = '<table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr>';
		foreach ( str_split( (string) $code ) as $i => $d ) {
			$box .= ( 3 === $i ? '<td style="width:10px">&nbsp;</td>' : '' ) . '<td style="padding:0 3px"><div style="width:44px;height:56px;line-height:56px;text-align:center;background:#FBF7EE;border:1px solid #E9C27A;border-radius:12px;' . $f . 'font-size:28px;font-weight:700;color:' . self::NAVY . '">' . esc_html( $d ) . '</div></td>';
		}
		$box .= '</tr></table>';
		$T = array(
			'register' => $ru ? array( 'Подтвердите почту', 'Введите этот код на сайте, чтобы завершить регистрацию в ALASH LAW.' ) : array( 'Поштаңызды растаңыз', 'ALASH LAW-да тіркелуді аяқтау үшін осы кодты сайтқа енгізіңіз.' ),
			'login'    => $ru ? array( 'Код для входа', 'Кто-то (надеемся, вы) входит в ваш аккаунт ALASH LAW. Введите код на сайте.' ) : array( 'Кіру коды', 'Сіздің ALASH LAW аккаунтыңызға кіріп жатыр (сіз деп үміттенеміз). Кодты сайтқа енгізіңіз.' ),
			'reset'    => $ru ? array( 'Восстановление пароля', 'Введите этот код на сайте и придумайте новый пароль.' ) : array( 'Құпиясөзді қалпына келтіру', 'Осы кодты сайтқа енгізіп, жаңа құпиясөз ойлап табыңыз.' ),
			'email'    => $ru ? array( 'Код для входа', 'Введите этот код на сайте, чтобы войти.' ) : array( 'Кіру коды', 'Сайтқа кіру үшін осы кодты енгізіңіз.' ),
		);
		$t     = isset( $T[ $purpose ] ) ? $T[ $purpose ] : $T['email'];
		$hello = $name ? ( $ru ? 'Здравствуйте, ' . $name . "!\n" : 'Сәлеметсіз бе, ' . $name . "!\n" ) : '';
		$note  = $ru ? "Код действует 10 минут. Никому его не сообщайте — сотрудники ALASH LAW никогда его не спрашивают.\nЕсли это были не вы — просто проигнорируйте письмо." : "Код 10 минут жарамды. Оны ешкімге айтпаңыз — ALASH LAW қызметкерлері оны ешқашан сұрамайды.\nЕгер бұл сіз болмасаңыз — хатты елемеңіз.";
		$html  = self::layout( array( 'title' => $t[0], 'text' => $hello . $t[1], 'inner' => $box, 'note' => $note, 'pre' => ( $ru ? 'Ваш код: ' : 'Сіздің кодыңыз: ' ) . $code ) );
		return self::deliver( $to, $code . ' — ' . $t[0] . ' · ALASH LAW', $html, $t[0] . "\n\n" . $hello . $t[1] . "\n\n" . $code . "\n\n" . $note . "\n\n" . self::site() );
	}

	/** Логин и пароль (пароль выдала команда) */
	public static function send( $to, $subject, $title, $text, $rows = array(), $note = '' ) {
		$f     = 'font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,Helvetica,Arial,sans-serif;';
		$m     = 'font-family:\'SF Mono\',Menlo,Consolas,\'Courier New\',monospace;';
		$inner = '';
		if ( $rows ) {
			$inner = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#FBF7EE;border:1px solid #E9C27A;border-radius:14px">';
			foreach ( $rows as $i => $r ) {
				$inner .= '<tr><td align="center" style="padding:' . ( $i ? '4px' : '18px' ) . ' 16px 0;' . $f . 'font-size:11px;font-weight:700;letter-spacing:1.4px;text-transform:uppercase;color:#9A7A3A">' . esc_html( $r[0] ) . '</td></tr>'
					. '<tr><td align="center" style="padding:4px 16px ' . ( count( $rows ) - 1 === $i ? '18px' : '10px' ) . ';' . $m . 'font-size:24px;line-height:32px;font-weight:700;letter-spacing:1px;color:' . self::NAVY . '">' . esc_html( $r[1] ) . '</td></tr>';
			}
			$inner .= '</table>';
		}
		$html  = self::layout( array( 'title' => $title, 'text' => $text, 'inner' => $inner, 'note' => $note, 'button' => array( 'Сайтқа кіру · Войти на сайт', self::site() . '#/kabinet' ) ) );
		$plain = $title . "\n\n" . $text . "\n\n";
		foreach ( $rows as $r ) {
			$plain .= $r[0] . ': ' . $r[1] . "\n";
		}
		return self::deliver( $to, $subject, $html, $plain . ( $note ? "\n" . $note . "\n" : '' ) . "\n" . self::site() );
	}

	/** Приветствие после регистрации */
	public static function welcome( $u ) {
		$ru   = self::ru( get_user_meta( $u->ID, 'alash_lang', true ) );
		$text = $ru
			? $u->display_name . ", рады видеть вас в ALASH LAW!\nЗдесь законы Казахстана простым языком, ИИ‑помощник Alash.ai и блог юристов. Новости о важных изменениях в законах будем присылать на эту почту."
			: $u->display_name . ", ALASH LAW-ға қош келдіңіз!\nМұнда — Қазақстан заңдары қарапайым тілмен, Alash.ai ЖИ‑көмекшісі және заңгерлер блогы. Заңдардағы маңызды өзгерістер туралы жаңалықтарды осы поштаға жіберіп отырамыз.";
		$html = self::layout( array( 'title' => $ru ? 'Добро пожаловать' : 'Қош келдіңіз', 'text' => $text, 'button' => array( $ru ? 'Открыть ALASH LAW' : 'ALASH LAW ашу', self::site() ), 'foot' => self::unsub_link( $u->ID, $ru ) ) );
		return self::deliver( $u->user_email, $ru ? 'Добро пожаловать в ALASH LAW' : 'ALASH LAW-ға қош келдіңіз', $html, $text . "\n\n" . self::site(), self::unsub_headers( $u->ID ) );
	}

	/** Письмо‑новость (рассылка) */
	public static function news( $u, $p ) {
		$ru    = self::ru( get_user_meta( $u->ID, 'alash_lang', true ) );
		$title = $ru && $p['title_ru'] ? $p['title_ru'] : $p['title_kz'];
		$ex    = $ru && $p['excerpt_ru'] ? $p['excerpt_ru'] : $p['excerpt_kz'];
		$cover = preg_match( '/\.(png|jpe?g|webp)$/i', (string) $p['cover'] ) ? $p['cover'] : ''; // SVG почтовые программы не показывают
		$url   = self::site() . '#/blog/' . rawurlencode( $p['slug'] );
		$html  = self::layout( array( 'kicker' => $ru ? 'Новое в ALASH LAW' : 'ALASH LAW жаңалығы', 'title' => $title, 'text' => $ex, 'cover' => $cover, 'button' => array( $ru ? 'Читать полностью' : 'Толық оқу', $url ), 'pre' => $ex, 'foot' => self::unsub_link( $u->ID, $ru ) ) );
		return self::deliver( $u->user_email, $title, $html, $title . "\n\n" . $ex . "\n\n" . $url, self::unsub_headers( $u->ID ) );
	}

	/* ---------- отписка от рассылки: ссылка с подписью, без входа ---------- */
	public static function unsub_url( $uid ) {
		return add_query_arg( 'alashlaw_unsub', $uid . '.' . substr( wp_hash( 'unsub|' . $uid ), 0, 20 ), home_url( '/' ) );
	}
	private static function unsub_link( $uid, $ru ) {
		return '<a href="' . esc_url( self::unsub_url( $uid ) ) . '" style="color:#9A9384;text-decoration:underline">' . ( $ru ? 'Отписаться от новостей' : 'Жаңалықтардан бас тарту' ) . '</a>';
	}
	private static function unsub_headers( $uid ) {
		return array( 'List-Unsubscribe: <' . self::unsub_url( $uid ) . '>' );
	}

	/** Проверка из админки: письмо на адрес сотрудника */
	public static function test( $to ) {
		delete_option( 'alashlaw_mail_last_error' );
		$ok = self::code( $to, '482193', 'email', 'ru' );
		return array( 'ok' => $ok, 'to' => $to, 'from' => self::from(), 'smtp' => self::smtp(), 'error' => $ok ? '' : (string) get_option( 'alashlaw_mail_last_error', '' ) );
	}
}
