<?php
/**
 * Автоматическая загрузка официальных текстов всех законов с adilet.zan.kz.
 *
 * Сервер сайта сам, в фоне, по одному документу скачивает казахский и русский текст каждого закона,
 * делит его на статьи и сохраняет у нас (ALS_Data::fetch_adilet). Ничего нажимать не нужно:
 * загрузка стартует после обновления плагина и идёт, пока у всех законов не будет текста.
 * Если adilet не ответил — повтор позже (до 4 попыток на документ). Ход загрузки — в Админке → Законы.
 */
defined( 'ABSPATH' ) || exit;

class ALS_Import {

	const OPT  = 'alashlaw_import';   // ['started','done','ok'=>[key=>n],'fail'=>[key=>['n','err','ts']],'last']
	const DOCS = 'alashlaw_doc_ok';   // id => проверенный код документа (для законов без кода в каталоге)
	const HOOK = 'alashlaw_law_import';
	const TRIES = 4;

	/**
	 * Коды документов adilet для законов, у которых в каталоге кода нет. Перед сохранением сервер
	 * проверяет, что на странице именно этот закон (по названию) — неверный код просто не загрузится.
	 */
	public static function guesses() {
		return array(
			'tax'              => array( 'K2500000214', 'K1700000120' ),
			'budget'           => array( 'K080000095_' ),
			'water'            => array( 'K2500000178', 'K030000481_' ),
			'cl-constcourt'    => array( 'Z2200000153' ),
			'cl-ombudsman'     => array( 'Z2200000154' ),
			'online-platforms' => array( 'Z2300000018' ),
			'mass-media'       => array( 'Z2400000075' ),
			'bankruptcy'       => array( 'Z2200000228' ),
			'prevention'       => array( 'Z100000271_' ),
			'citizenship'      => array( 'Z910004000_' ),
		);
	}

	public static function init() {
		add_action( self::HOOK, array( __CLASS__, 'run' ) );
		add_action( 'init', array( __CLASS__, 'kick' ), 30 );
	}

	public static function state() {
		$s = get_option( self::OPT, array() );
		return wp_parse_args( is_array( $s ) ? $s : array(), array( 'started' => 0, 'done' => 0, 'ok' => array(), 'fail' => array(), 'last' => '' ) );
	}
	private static function save( $s ) {
		update_option( self::OPT, $s, false );
	}

	/** Есть ли у закона текст на языке в нашей базе */
	private static function have( $law_id, $lang ) {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . ALS_Data::t_art() . ' WHERE law_id = %s AND lang = %s', $law_id, $lang ) ); // phpcs:ignore WordPress.DB
	}

	/** Что осталось загрузить: [law_id, lang] */
	public static function queue( $s = null ) {
		$s = $s ? $s : self::state();
		$q = array();
		foreach ( ALS_Data::catalog()['laws'] as $l ) {
			if ( empty( $l['doc'] ) && empty( self::guesses()[ $l['id'] ] ) ) {
				continue;
			}
			foreach ( array( 'kz', 'ru' ) as $lg ) {
				$k = $l['id'] . '|' . $lg;
				if ( ! empty( $s['fail'][ $k ] ) && $s['fail'][ $k ]['n'] >= self::TRIES ) {
					continue;
				}
				if ( self::have( $l['id'], $lg ) ) {
					continue;
				}
				$q[] = array( $l['id'], $lg );
			}
		}
		return $q;
	}

	/** Запуск по расписанию: если есть незагруженные законы и задача не стоит в очереди */
	public static function kick( $force = false ) {
		if ( wp_next_scheduled( self::HOOK ) ) {
			return;
		}
		$s = self::state();
		if ( ! $force && $s['done'] && $s['done'] > time() - DAY_IN_SECONDS ) {
			return; // всё загружено (или исчерпаны попытки) — проверяем раз в сутки
		}
		if ( $s['done'] ) {
			$s['fail'] = array(); // новый день — новые попытки для того, что не загрузилось
			$s['done'] = 0;
			self::save( $s );
		}
		if ( ! $s['started'] ) {
			$s['started'] = time();
			self::save( $s );
		}
		wp_schedule_single_event( time() + 20, self::HOOK );
	}

	/** Начать заново (кнопка в админке): сбросить счётчики ошибок */
	public static function restart() {
		$s           = self::state();
		$s['fail']   = array();
		$s['done']   = 0;
		$s['started'] = time();
		self::save( $s );
		wp_clear_scheduled_hook( self::HOOK );
		wp_schedule_single_event( time() + 5, self::HOOK );
		if ( function_exists( 'spawn_cron' ) ) {
			spawn_cron();
		}
	}

	/** Один проход: сколько успеем за ~40 секунд, остальное — следующим проходом через минуту */
	public static function run() {
		if ( ! add_option( 'alashlaw_import_lock', time(), '', 'no' ) ) {
			if ( (int) get_option( 'alashlaw_import_lock' ) > time() - 300 ) {
				return;
			}
			update_option( 'alashlaw_import_lock', time(), false );
		}
		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		}
		$t0 = time();
		$s  = self::state();
		foreach ( self::queue( $s ) as $job ) {
			if ( time() - $t0 > 40 ) {
				break;
			}
			list( $id, $lg ) = $job;
			$k = $id . '|' . $lg;
			if ( ! empty( $s['fail'][ $k ] ) && time() - (int) $s['fail'][ $k ]['ts'] < 600 * (int) $s['fail'][ $k ]['n'] ) {
				continue; // после ошибки ждём 10, 20, 30 минут — adilet мог быть временно недоступен
			}
			$n = ALS_Data::fetch_adilet( $id, $lg );
			$s['last'] = $k;
			if ( is_wp_error( $n ) ) {
				$f              = isset( $s['fail'][ $k ] ) ? $s['fail'][ $k ] : array( 'n' => 0 );
				$s['fail'][ $k ] = array( 'n' => $f['n'] + 1, 'err' => mb_substr( $n->get_error_message(), 0, 200 ), 'ts' => time() );
			} else {
				$s['ok'][ $k ] = (int) $n;
				unset( $s['fail'][ $k ] );
			}
			self::save( $s );
		}
		delete_option( 'alashlaw_import_lock' );
		if ( self::queue( $s ) ) {
			wp_schedule_single_event( time() + 60, self::HOOK );
		} else {
			$s['done'] = time();
			self::save( $s );
			ALS_Data::bust();
		}
	}

	/** Для админки */
	public static function status() {
		$s     = self::state();
		$total = 0;
		$have  = 0;
		foreach ( ALS_Data::catalog()['laws'] as $l ) {
			foreach ( array( 'kz', 'ru' ) as $lg ) {
				$total++;
				if ( self::have( $l['id'], $lg ) ) {
					$have++;
				}
			}
		}
		$fails = array();
		foreach ( $s['fail'] as $k => $f ) {
			$fails[] = array( 'key' => $k, 'tries' => (int) $f['n'], 'error' => (string) $f['err'], 'ts' => wp_date( 'd.m.Y H:i', (int) $f['ts'] ) );
		}
		return array(
			'total'   => $total,
			'have'    => $have,
			'left'    => count( self::queue( $s ) ),
			'running' => (bool) wp_next_scheduled( self::HOOK ),
			'done'    => $s['done'] ? wp_date( 'd.m.Y H:i', (int) $s['done'] ) : '',
			'last'    => $s['last'],
			'fails'   => $fails,
		);
	}
}
