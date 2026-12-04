<?php
/**
 * Почта сайта: письма с адреса домена (no-reply@alash-law.kz) в фирменном стиле ALASH LAW.
 *   • Без настроек — через почтовый сервер хостинга (PHP mail), отправитель no-reply@<домен>.
 *   • С настройками SMTP (Настройки → ALASHLAW — Сайт → Почта) — через ящик на хостинге, так письма реже попадают в спам.
 * Последняя ошибка отправки сохраняется и видна в админке (Сайт → Почта → «Проверить»).
 */
defined( 'ABSPATH' ) || exit;

class ALS_Mail {

	const OPT = 'alashlaw_mail';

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

	/**
	 * Письмо в стиле сайта.
	 * $rows — пары [подпись, значение] крупным моноширинным шрифтом (логин, пароль, код).
	 */
	public static function send( $to, $subject, $title, $text, $rows = array(), $note = '' ) {
		$site  = esc_url( class_exists( 'ALS_Front' ) ? ALS_Front::site_url() : home_url( '/' ) );
		$logo  = esc_url( ALS_URL . 'web/assets/img/logo-dark.png' );
		$box   = '';
		foreach ( $rows as $r ) {
			$box .= '<tr><td style="padding:10px 18px 0;font:600 11px/1.4 Arial,sans-serif;letter-spacing:.08em;text-transform:uppercase;color:#8A6A2E">' . esc_html( $r[0] ) . '</td></tr>'
				. '<tr><td style="padding:2px 18px 10px;font:700 22px/1.35 Menlo,Consolas,monospace;letter-spacing:.04em;color:#14213A">' . esc_html( $r[1] ) . '</td></tr>';
		}
		$html = '<!doctype html><html><body style="margin:0;padding:0;background:#F4F1EA">'
			. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F4F1EA;padding:24px 12px"><tr><td align="center">'
			. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background:#ffffff;border-radius:18px;overflow:hidden;box-shadow:0 2px 12px rgba(20,33,58,.08)">'
			. '<tr><td style="background:#14213A;padding:22px 24px;border-bottom:3px solid #C9973F"><a href="' . $site . '" style="text-decoration:none"><img src="' . $logo . '" alt="ALASH LAW" width="140" height="36" style="display:inline-block;width:140px;height:36px;border:0;color:#E9C27A;font:700 18px Arial,sans-serif"></a></td></tr>'
			. '<tr><td style="padding:26px 24px 6px;font:700 21px/1.3 Arial,sans-serif;color:#14213A">' . esc_html( $title ) . '</td></tr>'
			. '<tr><td style="padding:4px 24px 14px;font:400 15px/1.6 Arial,sans-serif;color:#3B4354">' . nl2br( esc_html( $text ) ) . '</td></tr>'
			. ( $box ? '<tr><td style="padding:4px 24px 14px"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#FBF6EC;border:1px solid #E9C27A;border-radius:14px">' . $box . '</table></td></tr>' : '' )
			. ( $note ? '<tr><td style="padding:0 24px 18px;font:400 13px/1.55 Arial,sans-serif;color:#6B7280">' . nl2br( esc_html( $note ) ) . '</td></tr>' : '' )
			. '<tr><td style="padding:4px 24px 26px"><a href="' . $site . '#/kabinet" style="display:inline-block;background:#14213A;color:#ffffff;text-decoration:none;font:700 15px/1 Arial,sans-serif;padding:14px 22px;border-radius:999px">Сайтқа кіру · Войти на сайт</a></td></tr>'
			. '<tr><td style="padding:16px 24px;background:#FAFAF7;border-top:1px solid #EFE9DC;font:400 12px/1.5 Arial,sans-serif;color:#8A8F99">ALASH LAW · ' . esc_html( self::domain() ) . '<br>Бұл хат автоматты түрде жіберілді, жауап бермеңіз · Письмо отправлено автоматически, отвечать на него не нужно.</td></tr>'
			. '</table></td></tr></table></body></html>';
		$plain = $title . "\n\n" . $text . "\n\n";
		foreach ( $rows as $r ) {
			$plain .= $r[0] . ': ' . $r[1] . "\n";
		}
		$plain .= ( $note ? "\n" . $note . "\n" : '' ) . "\n" . $site;
		$alt = function ( $m ) use ( $plain ) {
			$m->AltBody = $plain;
		};
		add_action( 'phpmailer_init', $alt );
		$ok = wp_mail( $to, $subject, $html, array( 'Content-Type: text/html; charset=UTF-8' ) );
		remove_action( 'phpmailer_init', $alt );
		return $ok;
	}

	/** Проверка из админки: письмо на адрес сотрудника */
	public static function test( $to ) {
		delete_option( 'alashlaw_mail_last_error' );
		$ok = self::send( $to, 'ALASH LAW: тест почты', 'Почта сайта работает', "Бұл тексеру хаты. Егер сіз оны алсаңыз — сайт хат жібере алады.\nЭто проверочное письмо. Если вы его получили — сайт умеет отправлять письма.", array( array( 'Отправитель', self::from() ) ) );
		return array( 'ok' => $ok, 'to' => $to, 'from' => self::from(), 'smtp' => self::smtp(), 'error' => $ok ? '' : (string) get_option( 'alashlaw_mail_last_error', '' ) );
	}
}
