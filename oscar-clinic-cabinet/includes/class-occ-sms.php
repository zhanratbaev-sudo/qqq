<?php
/**
 * SMS: Mobizon.kz, SMSC.kz или «журнал» (без отправки — для проверки и демонстрации).
 * Все сообщения пишутся в журнал occ_sms; массовые и плановые идут через очередь (крон раз в минуту).
 */
defined( 'ABSPATH' ) || exit;

class OCC_SMS {

	/** Отправить сразу (код входа) или поставить в очередь. */
	public static function send( $phone, $text, $kind = 'info', $pid = 0, $now = false ) {
		global $wpdb;
		$phone = OCC_DB::phone( $phone );
		if ( ! $phone || '' === trim( $text ) ) {
			return false;
		}
		$wpdb->insert( OCC_DB::t( 'sms' ), array(
			'patient_id' => (int) $pid,
			'phone'      => $phone,
			'kind'       => $kind,
			'body'       => $text,
			'status'     => 'queued',
			'created'    => OCC_DB::now(),
		) );
		$id = (int) $wpdb->insert_id;
		if ( $now ) {
			return self::deliver( $id );
		}
		return $id;
	}

	/** Ночью (22:00–09:00) не беспокоим — кроме кода входа. */
	public static function quiet_now() {
		$s = OCC_Settings::get();
		$h = (int) current_time( 'G' );
		return ! empty( $s['sms']['night'] ) && ( $h >= 22 || $h < 9 );
	}

	/** Обработать очередь (вызывается кроном). */
	public static function process_queue( $max = 40 ) {
		global $wpdb;
		if ( self::quiet_now() ) {
			return;
		}
		$ids = $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM ' . OCC_DB::t( 'sms' ) . " WHERE status = 'queued' ORDER BY id ASC LIMIT %d", $max ) ); // phpcs:ignore
		foreach ( $ids as $id ) {
			self::deliver( (int) $id );
		}
	}

	public static function deliver( $id ) {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . OCC_DB::t( 'sms' ) . ' WHERE id = %d', $id ), ARRAY_A ); // phpcs:ignore
		if ( ! $row || 'queued' !== $row['status'] ) {
			return false;
		}
		$res = self::provider_send( $row['phone'], $row['body'] );
		$wpdb->update( OCC_DB::t( 'sms' ), array(
			'status' => $res['ok'] ? ( 'log' === $res['via'] ? 'logged' : 'sent' ) : 'error',
			'resp'   => mb_substr( $res['msg'], 0, 250 ),
			'sent'   => OCC_DB::now(),
		), array( 'id' => $id ) );
		return $res['ok'];
	}

	/** @return array {ok, via, msg} */
	public static function provider_send( $phone, $text ) {
		$s   = OCC_Settings::get();
		$cfg = $s['sms'];
		switch ( $cfg['provider'] ) {
			case 'mobizon':
				if ( ! $cfg['key'] ) {
					return array( 'ok' => false, 'via' => 'mobizon', 'msg' => 'Нет API‑ключа Mobizon' );
				}
				$body = array( 'recipient' => $phone, 'text' => $text );
				if ( $cfg['sender'] ) {
					$body['from'] = $cfg['sender'];
				}
				$r = wp_remote_post( 'https://api.mobizon.kz/service/message/sendsmsmessage?output=json&api=v1&apiKey=' . rawurlencode( $cfg['key'] ), array( 'timeout' => 15, 'body' => $body ) );
				if ( is_wp_error( $r ) ) {
					return array( 'ok' => false, 'via' => 'mobizon', 'msg' => $r->get_error_message() );
				}
				$j = json_decode( wp_remote_retrieve_body( $r ), true );
				$ok = isset( $j['code'] ) && 0 === (int) $j['code'];
				return array( 'ok' => $ok, 'via' => 'mobizon', 'msg' => $ok ? 'id ' . ( isset( $j['data']['messageId'] ) ? $j['data']['messageId'] : '' ) : ( isset( $j['message'] ) ? $j['message'] : 'Ошибка Mobizon' ) );

			case 'smsc':
				if ( ! $cfg['login'] || ! $cfg['password'] ) {
					return array( 'ok' => false, 'via' => 'smsc', 'msg' => 'Нет логина/пароля SMSC' );
				}
				$args = array(
					'login'   => $cfg['login'],
					'psw'     => $cfg['password'],
					'phones'  => $phone,
					'mes'     => $text,
					'fmt'     => 3,
					'charset' => 'utf-8',
				);
				if ( $cfg['sender'] ) {
					$args['sender'] = $cfg['sender'];
				}
				$r = wp_remote_post( 'https://smsc.kz/sys/send.php', array( 'timeout' => 15, 'body' => $args ) );
				if ( is_wp_error( $r ) ) {
					return array( 'ok' => false, 'via' => 'smsc', 'msg' => $r->get_error_message() );
				}
				$j  = json_decode( wp_remote_retrieve_body( $r ), true );
				$ok = isset( $j['id'] ) && empty( $j['error'] );
				return array( 'ok' => $ok, 'via' => 'smsc', 'msg' => $ok ? 'id ' . $j['id'] : ( isset( $j['error'] ) ? $j['error'] : 'Ошибка SMSC' ) );
		}
		return array( 'ok' => true, 'via' => 'log', 'msg' => 'Только журнал (SMS‑сервис не подключён)' );
	}

	public static function log_rows( $limit = 100 ) {
		global $wpdb;
		return (array) $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . OCC_DB::t( 'sms' ) . ' ORDER BY id DESC LIMIT %d', $limit ), ARRAY_A ); // phpcs:ignore
	}

	/** Отправляли ли такой тип сообщения пациенту за последние N дней (защита от повторов). */
	public static function sent_recently( $pid, $kind, $days ) {
		global $wpdb;
		return (bool) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . OCC_DB::t( 'sms' ) . ' WHERE patient_id = %d AND kind = %s AND created > %s LIMIT 1', $pid, $kind, gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - $days * DAY_IN_SECONDS ) ) ); // phpcs:ignore
	}
}
