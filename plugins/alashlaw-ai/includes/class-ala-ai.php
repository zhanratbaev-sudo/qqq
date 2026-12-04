<?php
/**
 * ИИ: Google Gemini через сервер (ключ не виден посетителям).
 *  • RAG: в системную инструкцию подставляются статьи из базы ALASHLAW (каталог + официальные тексты);
 *  • поиск Google (grounding) — ответ со ссылками на официальные источники;
 *  • перебор ключей и запасных моделей, как в плагине Oscar Clinic AI.
 */
defined( 'ABSPATH' ) || exit;

class ALA_AI {

	public static $q = '';
	const ENDPOINT = 'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent';

	public static function prompt( $mode, $lang, $hits ) {
		$file = ALA_DIR . 'prompts/' . ( 'cyber' === $mode ? 'cyber' : 'law' ) . '.md';
		$p    = (string) file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		$ctx  = array();
		foreach ( $hits as $h ) {
			$law = $h['law'];
			$url = ! empty( $h['url'] ) ? $h['url'] : ALS_Data::adilet( $law, $lang );
			if ( $h['a'] ) {
				$ctx[] = '- ' . $law['ru'] . ' / ' . $law['kz'] . ' — ст. ' . $h['a']['n'] . ' «' . $h['a']['ru'] . '»' . ( $h['official'] ? ' [ОФИЦИАЛЬНЫЙ ТЕКСТ]' : ' [краткое изложение]' ) . ': ' . $h['a']['sum_ru'] . ' [' . $url . ']';
			} else {
				$ctx[] = '- ' . $law['ru'] . ' / ' . $law['kz'] . ': ' . $law['sum_ru'] . ( ! empty( $law['note_ru'] ) ? ' ВНИМАНИЕ: ' . $law['note_ru'] : '' ) . ' [' . $url . ']';
			}
		}
		if ( 'cyber' === $mode ) {
			$cy = ALS_Data::cyber();
			if ( ! empty( $cy['algorithm_ru'] ) ) {
				$ctx[] = 'Алгоритм при мошенничестве: ' . implode( ' → ', $cy['algorithm_ru'] );
				$ctx[] = 'Официальные ресурсы: ' . implode( ', ', wp_list_pluck( $cy['resources'], 'url' ) );
			}
		}
		/* база знаний из админки: подходящие к вопросу записи (до ~6000 знаков) */
		$kb = array();
		$ts = class_exists( 'ALS_Data' ) ? ALS_Data::terms( self::$q ) : array();
		foreach ( ALA_Settings::kb() as $e ) {
			if ( empty( $e['on'] ) || ( 'all' !== $e['mode'] && $e['mode'] !== $mode ) ) {
				continue;
			}
			$h = mb_strtolower( $e['title'] . ' ' . ( isset( $e['q'] ) ? $e['q'] : '' ) . ' ' . $e['text'] );
			$sc = 0;
			foreach ( $ts as $t ) {
				$sc += false !== mb_strpos( $h, $t ) ? 1 : 0;
			}
			$kb[] = array( $sc, $e );
		}
		usort( $kb, function ( $a, $b ) { return $b[0] - $a[0]; } );
		$kbt = '';
		$qa  = '';
		$nqa = 0;
		foreach ( $kb as $x ) {
			if ( isset( $x[1]['type'] ) && 'qa' === $x[1]['type'] ) {
				/* образцы ответов: до 3 самых похожих на вопрос */
				if ( $x[0] > 0 && $nqa < 3 && mb_strlen( $qa ) < 6000 ) {
					$qa .= "\nВопрос: " . ( $x[1]['q'] ? $x[1]['q'] : $x[1]['title'] ) . "\nПравильный ответ: " . $x[1]['text'] . "\n";
					$nqa++;
				}
				continue;
			}
			$piece = '- ' . $x[1]['title'] . ': ' . $x[1]['text'] . "\n";
			if ( mb_strlen( $kbt . $piece ) > 6000 ) {
				break;
			}
			$kbt .= $piece;
		}
		if ( '' !== $qa ) {
			$p .= "\n\nОБРАЗЦЫ ОТВЕТОВ ОТ АДМИНИСТРАЦИИ (на похожие вопросы отвечай так же по сути и по фактам, но своими словами и на языке пользователя):" . $qa;
		}
		if ( '' !== $kbt ) {
			$p .= "\n\nБАЗА ЗНАНИЙ ALASHLAW (проверенные сведения от администрации сайта; используй их в первую очередь, если они относятся к вопросу):\n" . $kbt;
		}
		$ctx = $ctx ? implode( "\n", $ctx ) : '(в базе ALASHLAW нет точных совпадений — опирайся на общие знания законодательства РК и обязательно отсылай к adilet.zan.kz)';
		$H = array( 'Закон' => 'Заң', 'Статья' => 'Бап', 'Простыми словами' => 'Қарапайым тілмен', 'Ваша ситуация' => 'Сіздің жағдайыңыз', 'Что делать дальше' => 'Келесі қадам', 'Источник' => 'Дереккөз', 'номер не подтверждён' => 'нөмірі расталмаған' );
		$p = preg_replace_callback( '/\{\{H:([^}]+)\}\}/u', function ( $m ) use ( $H, $lang ) { return 'ru' === $lang || ! isset( $H[ $m[1] ] ) ? $m[1] : $H[ $m[1] ]; }, $p );
		$p .= "\n\nОТВЕЧАЙ ТОЛЬКО " . ( 'ru' === $lang ? 'НА РУССКОМ ЯЗЫКЕ.' : 'НА КАЗАХСКОМ ЯЗЫКЕ (қазақ тілінде).' ) . ' Второй язык не добавляй.';
		return str_replace( array( '{{LANG}}', '{{CONTEXT}}', '{{DATE}}' ), array( 'ru' === $lang ? 'русский' : 'қазақ тілі', $ctx, wp_date( 'd.m.Y' ) ), $p );
	}

	/** Модели, которые Google сейчас даёт этому ключу (ListModels), кэш 12 ч. */
	private static function discover( $key ) {
		$ck = 'alashlaw_models_' . md5( $key );
		$c  = get_transient( $ck );
		if ( is_array( $c ) ) {
			return $c;
		}
		$out = array();
		$r   = wp_remote_get( 'https://generativelanguage.googleapis.com/v1beta/models?pageSize=200', array( 'timeout' => 15, 'headers' => array( 'x-goog-api-key' => $key ) ) );
		$j   = is_wp_error( $r ) ? null : json_decode( wp_remote_retrieve_body( $r ), true );
		foreach ( (array) ( isset( $j['models'] ) ? $j['models'] : array() ) as $m ) {
			$n = isset( $m['name'] ) ? preg_replace( '#^models/#', '', $m['name'] ) : '';
			if ( $n && in_array( 'generateContent', (array) ( isset( $m['supportedGenerationMethods'] ) ? $m['supportedGenerationMethods'] : array() ), true ) && preg_match( '/^gemini-.*flash/', $n ) && ! preg_match( '/image|tts|audio|live|embed|exp|robotics|computer/', $n ) ) {
				$out[] = $n;
			}
		}
		/* сначала стабильные flash-lite, затем flash, превью — в конце; новые версии раньше старых */
		usort( $out, function ( $a, $b ) {
			$w = function ( $n ) {
				return ( false !== strpos( $n, 'preview' ) ? 100 : 0 ) + ( false !== strpos( $n, 'lite' ) ? 0 : 10 ) + ( false !== strpos( $n, 'latest' ) ? 5 : 0 );
			};
			$d = $w( $a ) - $w( $b );
			return $d ? $d : strnatcmp( $b, $a );
		} );
		$out = array_slice( $out, 0, 6 );
		set_transient( $ck, $out, $out ? 12 * HOUR_IN_SECONDS : 10 * MINUTE_IN_SECONDS );
		return $out;
	}

	/**
	 * Роли моделей — чтобы одна модель не несла всю нагрузку (у Google лимиты считаются отдельно на каждую модель):
	 *   check  — проверка записей, выбор новостей, подбор фото, расшифровка голоса: лёгкая модель (flash-lite);
	 *   answer — ответы в чате Alash.ai и в комментариях: модель flash;
	 *   write  — статьи ИИ‑новостей: модель flash.
	 * Если у роли модель недоступна или без квоты — берётся следующая, в конце любая рабочая.
	 */
	const ROLES = array( 'check', 'answer', 'write' );
	public static function role( $r ) {
		return in_array( $r, self::ROLES, true ) ? $r : 'answer';
	}
	private static function models( $key = '', $role = 'answer' ) {
		$s    = ALA_Settings::get();
		$role = self::role( $role );
		$own  = preg_replace( '/[^a-z0-9.\-_]/i', '', (string) ( isset( $s[ 'model_' . $role ] ) ? $s[ 'model_' . $role ] : '' ) );
		$m    = preg_replace( '/[^a-z0-9.\-_]/i', '', (string) $s['model'] );
		$av   = $key ? self::discover( $key ) : array();
		$lite = array_values( array_filter( $av, function ( $n ) { return false !== strpos( $n, 'lite' ); } ) );
		$full = array_values( array_diff( $av, $lite ) );
		if ( 'check' === $role ) {
			$l = array_merge( array( $own, get_option( 'alashlaw_ai_model_ok_check' ) ), $lite, array( 'gemini-3.5-flash-lite', 'gemini-flash-lite-latest' ), array( $m ), $full, array( 'gemini-3.5-flash', 'gemini-flash-latest' ) );
		} else {
			$l = array_merge( array( $own, $m, get_option( 'alashlaw_ai_model_ok_' . $role ) ), $full, array( 'gemini-3.5-flash', 'gemini-flash-latest' ), $lite, array( 'gemini-3.5-flash-lite', 'gemini-flash-lite-latest' ) );
		}
		return array_values( array_unique( array_filter( $l ) ) );
	}
	/** Какая модель сейчас работает у каждой роли (для админки) */
	public static function role_models() {
		$o = array();
		foreach ( self::ROLES as $r ) {
			$o[ $r ] = (string) get_option( 'alashlaw_ai_model_ok_' . $r, '' );
		}
		return $o;
	}

	/** Язык вопроса: казахские буквы → kz; кириллица без них → ru; иначе — язык страницы. */
	public static function detect_lang( $q, $fallback ) {
		$q = mb_strtolower( (string) $q );
		if ( preg_match( '/[әғқңөұүһі]/u', $q ) ) {
			return 'kz';
		}
		if ( preg_match_all( '/[а-яё]/u', $q ) >= 4 ) {
			return 'ru';
		}
		return $fallback;
	}
	/** Чистка ответа: без арабской вязи и других чужих алфавитов, без эмодзи. */
	public static function clean( $t ) {
		$t = preg_replace( '/[\x{0600}-\x{06FF}\x{0750}-\x{077F}\x{08A0}-\x{08FF}\x{FB50}-\x{FDFF}\x{FE70}-\x{FEFF}\x{0590}-\x{05FF}\x{4E00}-\x{9FFF}\x{0E00}-\x{0E7F}]+/u', '', (string) $t );
		$t = preg_replace( '/[\x{1F000}-\x{1FFFF}\x{2600}-\x{27BF}\x{2300}-\x{23FF}\x{2B00}-\x{2BFF}\x{FE00}-\x{FE0F}\x{200D}\x{20E3}]/u', '', $t ); // эмодзи и стикеры
		return preg_replace( '/[ \t]{2,}/', ' ', $t );
	}

	/**
	 * @param array $req {mode, lang, messages:[{role,text}], file?:{name,text}|{name,mime,data}}
	 * @return array|WP_Error {reply, sources, model, hits}
	 */
	public static function ask( $req ) {
		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 120 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors — несколько попыток ключей/моделей
		}
		$keys = ALA_Settings::keys();
		if ( ! $keys ) {
			return new WP_Error( 'al_no_key', 'AI not configured', array( 'status' => 503 ) );
		}
		$mode = isset( $req['mode'] ) && 'cyber' === $req['mode'] ? 'cyber' : 'law';
		$lang = isset( $req['lang'] ) && 'ru' === $req['lang'] ? 'ru' : 'kz';
		$msgs = array();
		foreach ( array_slice( (array) ( isset( $req['messages'] ) ? $req['messages'] : array() ), -12 ) as $m ) {
			$t = trim( mb_substr( (string) ( isset( $m['text'] ) ? $m['text'] : '' ), 0, 6000 ) );
			if ( '' !== $t ) {
				$msgs[] = array( 'role' => isset( $m['role'] ) && 'model' === $m['role'] ? 'model' : 'user', 'parts' => array( array( 'text' => $t ) ) );
			}
		}
		if ( ! $msgs || 'user' !== end( $msgs )['role'] ) {
			return new WP_Error( 'al_bad', 'Empty question', array( 'status' => 400 ) );
		}
		$q    = end( $msgs )['parts'][0]['text'];
		$lang = self::detect_lang( $q, $lang );
		self::$q = $q; // отвечаем на языке вопроса; если непонятно — на языке страницы
		$file = isset( $req['file'] ) && is_array( $req['file'] ) ? $req['file'] : null;
		$hits = ALS_Data::retrieve( $q . ' ' . ( $file && ! empty( $file['text'] ) ? mb_substr( (string) $file['text'], 0, 2000 ) : '' ), $mode );
		$last = count( $msgs ) - 1;
		if ( $file && ! empty( $file['text'] ) ) {
			$msgs[ $last ]['parts'][] = array( 'text' => "\n\n=== Документ пользователя «" . sanitize_text_field( mb_substr( (string) $file['name'], 0, 80 ) ) . "» ===\n" . mb_substr( (string) $file['text'], 0, 60000 ) );
		} elseif ( $file && ! empty( $file['data'] ) && isset( $file['mime'] ) && 'application/pdf' === $file['mime'] && strlen( $file['data'] ) < 11500000 ) {
			$msgs[ $last ]['parts'][] = array( 'inlineData' => array( 'mimeType' => 'application/pdf', 'data' => preg_replace( '/[^A-Za-z0-9+\/=]/', '', (string) $file['data'] ) ) );
		} elseif ( $file && ! empty( $file['data'] ) && isset( $file['mime'] ) && in_array( $file['mime'], array( 'image/jpeg', 'image/png', 'image/webp' ), true ) && strlen( $file['data'] ) < 4200000 ) {
			/* Фото или снимок с камеры (браузер уже уменьшил до 1600 px). На сервере не сохраняется. */
			$msgs[ $last ]['parts'][] = array( 'inlineData' => array( 'mimeType' => $file['mime'], 'data' => preg_replace( '/[^A-Za-z0-9+\/=]/', '', (string) $file['data'] ) ) );
		}
		$body = array(
			'systemInstruction' => array( 'parts' => array( array( 'text' => self::prompt( $mode, $lang, $hits ) ) ) ),
			'contents'          => $msgs,
			'generationConfig'  => array( 'temperature' => 0.2, 'maxOutputTokens' => 3072 ),
		);
		if ( ! empty( ALA_Settings::get()['grounding'] ) ) {
			$body['tools'] = array( array( 'google_search' => new stdClass() ) );
		}
		$res = self::request( $body, $keys, 'answer' );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		return array( 'reply' => trim( self::clean( $res['text'] ) ), 'sources' => self::sources( $res['json'], $hits, $lang ), 'model' => $res['model'], 'mode' => $mode, 'lang' => $lang, 'q' => $q );
	}

	public static function request( $body, $keys, $role = 'answer' ) {
		$role = self::role( $role );
		$errs = array();
		$keys = array_values( $keys );
		$n    = count( $keys );
		/* Несколько ключей: проверка берёт сначала вторую половину ключей, ответы и статьи — первую.
		   Так проверка записей не съедает квоту ответов. Закончились «свои» ключи — берутся остальные. */
		if ( $n > 1 ) {
			$h    = (int) floor( $n / 2 );
			$mine = 'check' === $role ? array_slice( $keys, $h ) : array_slice( $keys, 0, $h );
			$rest = 'check' === $role ? array_slice( $keys, 0, $h ) : array_slice( $keys, $h );
			$c    = count( $mine );
			$o    = ( (int) get_transient( 'alashlaw_ai_rr_' . $role ) ) % $c;
			set_transient( 'alashlaw_ai_rr_' . $role, $o + 1, DAY_IN_SECONDS );
			$keys = array_merge( array_slice( $mine, $o ), array_slice( $mine, 0, $o ), $rest );
		}
		$off = 0;
		if ( isset( $body['tools'] ) && get_transient( 'alashlaw_ai_nosearch' ) ) {
			unset( $body['tools'] ); // поиск Google недоступен на этом тарифе — отвечаем без него
		}
		$keys   = array_merge( array_slice( $keys, $off ), array_slice( $keys, 0, $off ) );
		$budget = min( 60, 10 + 4 * $n ); // каждому ключу хватает попыток: не сработал один — отвечает следующий
		$note   = function ( $k, $m, $t ) use ( &$errs ) {
			$errs[ $m . '|' . md5( $t ) ] = 'ключ ' . $k . ', ' . $m . ': ' . $t;
		};
		foreach ( $keys as $ki => $key ) {
			$queue = self::models( $key, $role );
			$done  = array();
			while ( $queue ) {
				$m = array_shift( $queue );
				if ( isset( $done[ $m ] ) || get_transient( 'alashlaw_nomodel_' . md5( $m ) ) || get_transient( 'alashlaw_noquota_' . md5( $key . $m ) ) ) {
					continue;
				}
				$done[ $m ] = 1;
				$b          = $body;
				if ( preg_match( '/^gemini-(3|4|flash)/', $m ) ) {
					$b['generationConfig']['thinkingConfig'] = array( 'thinkingLevel' => 'low' );
				} elseif ( 0 === strpos( $m, 'gemini-2.5-flash' ) ) {
					$b['generationConfig']['thinkingConfig'] = array( 'thinkingBudget' => 0 );
				}
				for ( $try = 0; $try < 3; $try++ ) {
					if ( $budget-- <= 0 ) {
						break 3;
					}
					$r = wp_remote_post( sprintf( self::ENDPOINT, rawurlencode( $m ) ), array(
						'timeout' => 60,
						'headers' => array( 'Content-Type' => 'application/json', 'x-goog-api-key' => $key ),
						'body'    => wp_json_encode( $b ),
					) );
					if ( is_wp_error( $r ) ) {
						$note( $ki + 1, 'сеть', $r->get_error_message() );
						continue 3;
					}
					$code = (int) wp_remote_retrieve_response_code( $r );
					$json = json_decode( wp_remote_retrieve_body( $r ), true );
					if ( 200 === $code ) {
						$text = '';
						foreach ( (array) ( isset( $json['candidates'][0]['content']['parts'] ) ? $json['candidates'][0]['content']['parts'] : array() ) as $p ) {
							if ( isset( $p['text'] ) && empty( $p['thought'] ) ) {
								$text .= $p['text'];
							}
						}
						if ( '' !== trim( $text ) ) {
							if ( get_option( 'alashlaw_ai_model_ok_' . $role ) !== $m ) {
								update_option( 'alashlaw_ai_model_ok_' . $role, $m, false );
							}
							if ( 'answer' === $role && get_option( 'alashlaw_ai_model_ok' ) !== $m ) {
								update_option( 'alashlaw_ai_model_ok', $m, false );
							}
							delete_option( 'alashlaw_ai_last_error' );
							return array( 'text' => $text, 'json' => $json, 'model' => $m );
						}
						$note( $ki + 1, $m, 'пустой ответ (' . ( isset( $json['candidates'][0]['finishReason'] ) ? $json['candidates'][0]['finishReason'] : '?' ) . ')' );
						continue 2;
					}
					$msg = isset( $json['error']['message'] ) ? (string) $json['error']['message'] : '';
					$note( $ki + 1, $m, 'HTTP ' . $code . ' ' . mb_substr( preg_replace( '/\s+/', ' ', $msg ), 0, 160 ) );
					if ( 400 === $code && false !== stripos( $msg, 'thinking' ) && isset( $b['generationConfig']['thinkingConfig'] ) ) {
						unset( $b['generationConfig']['thinkingConfig'] );
						continue;
					}
					if ( in_array( $code, array( 400, 403, 429 ), true ) && isset( $b['tools'] ) && ( 429 === $code || preg_match( '/tool|search|grounding/i', $msg ) ) ) {
						unset( $b['tools'], $body['tools'] ); // на бесплатном тарифе поиск Google часто без квоты — повторяем без него
						set_transient( 'alashlaw_ai_nosearch', 1, HOUR_IN_SECONDS );
						continue;
					}
					if ( preg_match( '/use (?:the )?model[:\s]+`?([a-z0-9][a-z0-9.\-]+)/i', $msg, $mm ) ) {
						array_unshift( $queue, rtrim( strtolower( $mm[1] ), '.' ) ); // Google сам подсказывает модель
					}
					if ( 404 === $code || ( 400 === $code && false !== stripos( $msg, 'model' ) ) ) {
						set_transient( 'alashlaw_nomodel_' . md5( $m ), 1, 6 * HOUR_IN_SECONDS );
						continue 2;
					}
					if ( 429 === $code ) {
						if ( preg_match( '/limit:\s*0\b|PerDay/i', $msg ) ) {
							set_transient( 'alashlaw_noquota_' . md5( $key . $m ), 1, preg_match( '/limit:\s*0\b/', $msg ) ? DAY_IN_SECONDS : HOUR_IN_SECONDS );
						}
						continue 2; // у другой модели свой лимит
					}
					continue 3; // 401/403/5xx — следующий ключ
				}
			}
		}
		update_option( 'alashlaw_ai_last_error', current_time( 'mysql' ) . ' — ' . implode( ' | ', array_slice( array_values( $errs ), -5 ) ), false );
		return new WP_Error( 'al_api', 'AI error', array( 'status' => 502 ) );
	}

	/** Проверка ИИ: короткий запрос по каждому ключу (без поиска), с точной ошибкой Google. */
	public static function probe() {
		$out  = array();
		$body = array( 'contents' => array( array( 'role' => 'user', 'parts' => array( array( 'text' => 'Ответь одним словом: работает' ) ) ) ), 'generationConfig' => array( 'temperature' => 0, 'maxOutputTokens' => 20 ) );
		$keys = ALA_Settings::keys();
		if ( ! $keys ) {
			return array( array( 'key' => '—', 'ok' => false, 'text' => 'Нет API‑ключей. Добавьте ключ Gemini (Google AI Studio → Get API key).' ) );
		}
		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 120 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		}
		$t0 = microtime( true );
		delete_transient( 'alashlaw_ai_nosearch' );
		foreach ( $keys as $k ) {
			delete_option( 'alashlaw_ai_last_error' );
			delete_transient( 'alashlaw_models_' . md5( $k ) );
			$r     = self::request( $body, array( $k ) );
			$out[] = array( 'key' => substr( $k, 0, 4 ) . '…' . substr( $k, -4 ), 'ok' => ! is_wp_error( $r ), 'text' => is_wp_error( $r ) ? (string) get_option( 'alashlaw_ai_last_error', $r->get_error_message() ) : 'Работает · модель ' . $r['model'] . ' · ' . round( microtime( true ) - $t0, 1 ) . ' с' );
			$t0    = microtime( true );
		}
		foreach ( array( 'check' => 'проверка', 'write' => 'статьи' ) as $ro => $rn ) {
			$r     = self::request( $body, $keys, $ro );
			$out[] = array( 'key' => $rn, 'ok' => ! is_wp_error( $r ), 'text' => is_wp_error( $r ) ? $r->get_error_message() : 'Модель для задачи «' . $rn . '»: ' . $r['model'] );
		}
		$av = self::discover( $keys[0] );
		$out[] = array( 'key' => 'модели', 'ok' => (bool) $av, 'text' => $av ? 'Доступны этому ключу: ' . implode( ', ', $av ) : 'Google не вернул список моделей для ключа — проверьте, что ключ создан в Google AI Studio и Generative Language API включён.' );
		if ( count( $keys ) > 1 ) {
			$out[] = array( 'key' => 'важно', 'ok' => true, 'text' => 'Лимиты Google считаются на проект, а не на ключ: несколько ключей из одного проекта делят одну квоту. Чтобы лимит действительно увеличился, создавайте ключи в разных проектах (в AI Studio: Create API key → Create in new project).' );
		}
		$host = wp_remote_get( 'https://generativelanguage.googleapis.com/', array( 'timeout' => 10 ) );
		if ( is_wp_error( $host ) ) {
			$out[] = array( 'key' => 'сеть', 'ok' => false, 'text' => 'Сервер сайта не может открыть generativelanguage.googleapis.com: ' . $host->get_error_message() . ' — попросите хостинг разрешить исходящие HTTPS‑запросы.' );
		}
		return $out;
	}

	/** Голос → текст (Gemini понимает аудио). $mime: audio/webm, audio/mp4, audio/ogg, audio/wav… */
	public static function transcribe( $mime, $b64, $lang ) {
		$keys = ALA_Settings::keys();
		if ( ! $keys ) {
			return new WP_Error( 'ala_no_key', 'AI not configured', array( 'status' => 503 ) );
		}
		$body = array(
			'contents'         => array( array( 'role' => 'user', 'parts' => array(
				array( 'inlineData' => array( 'mimeType' => $mime, 'data' => $b64 ) ),
				array( 'text' => 'Расшифруй это голосовое сообщение дословно. Язык — казахский или русский (вероятнее: ' . ( 'ru' === $lang ? 'русский' : 'казахский' ) . '). Верни только текст сообщения, без пояснений и кавычек. Если речи нет — верни пустую строку.' ),
			) ) ),
			'generationConfig' => array( 'temperature' => 0, 'maxOutputTokens' => 1024 ),
		);
		$res = self::request( $body, $keys, 'check' );
		return is_wp_error( $res ) ? $res : trim( $res['text'] );
	}

	/** Источники: ссылки поиска Google (grounding) + официальные ссылки найденных в базе актов. */
	public static function sources( $json, $hits, $lang ) {
		$out  = array();
		$seen = array();
		$add  = function ( $title, $url ) use ( &$out, &$seen ) {
			if ( $url && ! isset( $seen[ $url ] ) && preg_match( '#^https?://#', $url ) ) {
				$seen[ $url ] = 1;
				$out[]        = array( 'title' => wp_strip_all_tags( (string) $title ), 'url' => esc_url_raw( $url ) );
			}
		};
		foreach ( (array) ( isset( $json['candidates'][0]['groundingMetadata']['groundingChunks'] ) ? $json['candidates'][0]['groundingMetadata']['groundingChunks'] : array() ) as $c ) {
			if ( ! empty( $c['web']['uri'] ) ) {
				$add( ! empty( $c['web']['title'] ) ? $c['web']['title'] : $c['web']['uri'], $c['web']['uri'] );
			}
		}
		foreach ( array_slice( $hits, 0, 3 ) as $h ) {
			if ( ! empty( $h['law']['doc'] ) || ! empty( $h['url'] ) ) {
				$add( mb_substr( 'ru' === $lang ? $h['law']['ru'] : $h['law']['kz'], 0, 60 ), method_exists( 'ALS_Data', 'page_url' ) ? ALS_Data::page_url( $h['law'] ) . ( $h['a'] ? '/' . rawurlencode( $h['a']['n'] ) : '' ) : ALS_Data::adilet( $h['law'], $lang ) );
			}
		}
		return array_slice( $out, 0, 6 );
	}
}
