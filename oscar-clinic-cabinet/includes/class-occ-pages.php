<?php
/**
 * Страницы: /kabinet/ (пациент, светлая тема как сайт) и /doctor/ (врач и регистратура, тёмная тема как админка).
 * Оба — PWA: можно установить на телефон.
 */
defined( 'ABSPATH' ) || exit;

class OCC_Pages {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'add_rewrites' ) );
		add_action( 'init', function () {
			if ( get_option( 'occ_flush' ) ) {
				delete_option( 'occ_flush' );
				flush_rewrite_rules();
			}
		}, 99 );
		add_filter( 'query_vars', function ( $v ) { $v[] = 'occ'; return $v; } );
		add_action( 'template_redirect', array( __CLASS__, 'serve' ), -10 );
		add_action( 'parse_request', array( __CLASS__, 'well_known' ), 1 );
		add_action( 'oc_app_end', array( __CLASS__, 'site_button' ), 5, 5 );
	}

	public static function add_rewrites() {
		foreach ( array( 'kabinet', 'doctor' ) as $app ) {
			add_rewrite_rule( '^' . $app . '/?$', 'index.php?occ=' . $app, 'top' );
			add_rewrite_rule( '^' . $app . '/manifest\.webmanifest$', 'index.php?occ=' . $app . '-manifest', 'top' );
			add_rewrite_rule( '^' . $app . '/sw\.js$', 'index.php?occ=' . $app . '-sw', 'top' );
		}
		add_rewrite_rule( '^doctor/login/?$', 'index.php?occ=doctor-login', 'top' );
	}

	public static function url( $app, $path = '' ) {
		if ( get_option( 'permalink_structure' ) ) {
			return home_url( '/' . $app . '/' . $path );
		}
		$map = array( '' => '', 'manifest.webmanifest' => '-manifest', 'sw.js' => '-sw', 'login/' => '-login' );
		return add_query_arg( 'occ', $app . ( isset( $map[ $path ] ) ? $map[ $path ] : '' ), home_url( '/' ) );
	}

	public static function serve() {
		$what = get_query_var( 'occ' );
		if ( ! $what && isset( $_GET['occ'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$what = sanitize_key( wp_unslash( $_GET['occ'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		}
		if ( ! $what ) {
			return;
		}
		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow' );
		switch ( $what ) {
			case 'kabinet':
				self::kabinet();
				break;
			case 'doctor':
				self::doctor();
				break;
			case 'doctor-login':
				self::doctor_login();
				break;
			case 'kabinet-manifest':
			case 'doctor-manifest':
				self::manifest( strtok( $what, '-' ) );
				break;
			case 'kabinet-sw':
			case 'doctor-sw':
				self::sw( strtok( $what, '-' ) );
				break;
			default:
				return;
		}
		exit;
	}

	private static function ver( $files ) {
		$v = OCC_VERSION;
		foreach ( $files as $f ) {
			$v .= '-' . filemtime( OCC_DIR . 'assets/' . $f );
		}
		return $v;
	}

	private static function head( $title, $app, $theme, $css ) {
		?><!doctype html>
<html lang="ru"><head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex,nofollow">
<meta name="theme-color" content="<?php echo esc_attr( $theme ); ?>">
<meta name="apple-mobile-web-app-capable" content="yes"><meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="<?php echo '#000000' === $theme ? 'black-translucent' : 'default'; ?>">
<meta name="apple-mobile-web-app-title" content="<?php echo esc_attr( 'kabinet' === $app ? 'Oscar Clinic' : 'Oscar Doctor' ); ?>">
<title><?php echo esc_html( $title ); ?></title>
<link rel="manifest" href="<?php echo esc_url( self::url( $app, 'manifest.webmanifest' ) ); ?>">
<link rel="apple-touch-icon" href="<?php echo esc_url( OC_URL . 'assets/icons/apple-touch-icon.png' ); ?>">
<link rel="icon" href="<?php echo esc_url( OC_URL . 'assets/icons/icon-192.png' ); ?>">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap">
<link rel="stylesheet" href="<?php echo esc_url( OCC_URL . 'assets/' . $css ); ?>">
<?php if ( 'kabinet' === $app ) : ?>
<script>try{var th=localStorage.getItem('occ_theme');if(th==='dark')document.documentElement.setAttribute('data-theme',th);}catch(e){}</script>
<?php endif; ?>
</head>
		<?php
	}

	/* ------------------------------------------------------------------ *
	 * Кабинет пациента
	 * ------------------------------------------------------------------ */

	private static function kabinet() {
		$s = OCC_Settings::get();
		if ( empty( $s['enabled'] ) ) {
			wp_safe_redirect( home_url( '/' ) );
			exit;
		}
		header( 'Content-Type: text/html; charset=utf-8' );
		$site = OC_Data::settings();
		$lang = isset( $_GET['til'] ) && 'kz' === $_GET['til'] ? 'kz' : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$p    = OCC_Auth::patient();
		if ( ! $lang ) {
			$lang = $p ? $p['lang'] : ( isset( $_COOKIE['oc_lang'] ) && 'kz' === $_COOKIE['oc_lang'] ? 'kz' : 'ru' ); // phpcs:ignore
		}
		$staff = is_user_logged_in() && ! $p;
		$ver   = self::ver( array( 'cabinet.js', 'cabinet.css', 'liquid-glass.js' ) );
		$boot  = array(
			'rest'     => esc_url_raw( rest_url( 'occ/v1/' ) ),
			'nonce'    => wp_create_nonce( 'wp_rest' ),
			'logged'   => (bool) $p,
			'staff'    => $staff ? wp_get_current_user()->display_name : '',
			'logout'   => wp_logout_url( self::url( 'kabinet' ) ),
			'lang'     => $lang,
			'site'     => home_url( '/' ),
			'logo'     => OC_URL . 'assets/img/logo-gold.png',
			'app'      => self::in_app(),
			'stores'   => array( 'ios' => $s['app']['ios_url'], 'android' => $s['app']['android_url'] ),
			'mark'     => OC_URL . 'assets/img/mark-gold.png',
			'consent'  => $s['consent_url'] ? $s['consent_url'] : get_privacy_policy_url(),
			'cities'   => array_map( function ( $c ) use ( $site, $lang ) { return array( 'id' => $c, 'name' => OC_Data::t( $site['cities'][ $c ]['name'], $lang ) ); }, OC_Data::CITIES ),
			'city'     => $site['default_city'],
			'sw'       => self::url( 'kabinet', 'sw.js' ),
			'scope'    => wp_parse_url( self::url( 'kabinet' ), PHP_URL_PATH ),
			'ref'      => isset( $_GET['ref'] ) ? strtoupper( preg_replace( '/[^A-Z0-9]/i', '', wp_unslash( $_GET['ref'] ) ) ) : '', // phpcs:ignore
			'gold'     => $site['gold'] ? $site['gold'] : '#C7AF72',
		);
		self::head( 'kz' === $lang ? 'Жеке кабинет — Oscar Clinic' : 'Личный кабинет — Oscar Clinic', 'kabinet', '#F7F5F0', 'cabinet.css?v=' . $ver );
		?>
<body>
<div id="app" class="app"><div class="boot"><img src="<?php echo esc_url( OC_URL . 'assets/img/mark-gold.png' ); ?>" alt="" width="48"></div></div>
<script>window.OCC=<?php echo wp_json_encode( $boot, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ); ?>;</script>
<script src="<?php echo esc_url( OCC_URL . 'assets/vendor/qrcode.js?v=' . OCC_VERSION ); ?>"></script>
<script src="<?php echo esc_url( OCC_URL . 'assets/liquid-glass.js?v=' . $ver ); ?>"></script>
<script src="<?php echo esc_url( OCC_URL . 'assets/cabinet.js?v=' . $ver ); ?>"></script>
</body></html>
		<?php
	}

	/* ------------------------------------------------------------------ *
	 * Приложение врача и регистратуры
	 * ------------------------------------------------------------------ */

	private static function doctor() {
		if ( ! is_user_logged_in() ) {
			wp_safe_redirect( self::url( 'doctor', 'login/' ) );
			exit;
		}
		if ( ! OCC_Staff_Rest::is_staff() ) {
			if ( OCC_Auth::is_patient_user() ) {
				wp_safe_redirect( self::url( 'kabinet' ) );
				exit;
			}
			wp_die( 'Нет доступа. Войдите как врач или сотрудник клиники.', 'Oscar Clinic', array( 'response' => 403 ) );
		}
		header( 'Content-Type: text/html; charset=utf-8' );
		$ver  = self::ver( array( 'doctor.js', 'doctor.css', 'liquid-glass.js' ) );
		$boot = array(
			'rest'   => esc_url_raw( rest_url( 'occ/v1/' ) ),
			'wp'     => esc_url_raw( rest_url( 'oscar/v1/' ) ),
			'nonce'  => wp_create_nonce( 'wp_rest' ),
			'logout' => wp_logout_url( self::url( 'doctor', 'login/' ) ),
			'mark'   => OC_URL . 'assets/img/mark-gold.png',
			'jsqr'   => OCC_URL . 'assets/vendor/jsqr.js?v=' . OCC_VERSION,
			'sw'     => self::url( 'doctor', 'sw.js' ),
			'scope'  => wp_parse_url( self::url( 'doctor' ), PHP_URL_PATH ),
		);
		self::head( 'Oscar Clinic — Врач', 'doctor', '#000000', 'doctor.css?v=' . $ver );
		?>
<body>
<div id="app" class="app"><div class="boot"><img src="<?php echo esc_url( OC_URL . 'assets/img/mark-gold.png' ); ?>" alt="" width="44"></div></div>
<script>window.OCD=<?php echo wp_json_encode( $boot, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ); ?>;</script>
<script src="<?php echo esc_url( OCC_URL . 'assets/liquid-glass.js?v=' . $ver ); ?>"></script>
<script src="<?php echo esc_url( OCC_URL . 'assets/doctor.js?v=' . $ver ); ?>"></script>
</body></html>
		<?php
	}

	private static function doctor_login() {
		if ( is_user_logged_in() && OCC_Staff_Rest::is_staff() ) {
			wp_safe_redirect( self::url( 'doctor' ) );
			exit;
		}
		$err = '';
		if ( 'POST' === ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '' ) ) { // phpcs:ignore
			if ( ! isset( $_POST['_occnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_occnonce'] ) ), 'occ_login' ) ) {
				$err = 'Обновите страницу и попробуйте ещё раз.';
			} else {
				$user = wp_signon( array(
					'user_login'    => isset( $_POST['log'] ) ? sanitize_user( wp_unslash( $_POST['log'] ) ) : '',
					'user_password' => isset( $_POST['pwd'] ) ? (string) wp_unslash( $_POST['pwd'] ) : '', // phpcs:ignore
					'remember'      => true,
				), is_ssl() );
				if ( is_wp_error( $user ) ) {
					$err = 'Неверный логин или пароль';
				} elseif ( ! OC_Team::can( 'oc_app', $user ) ) {
					wp_logout();
					$err = 'У этого аккаунта нет доступа. Логин выдаёт администратор клиники.';
				} else {
					wp_safe_redirect( self::url( 'doctor' ) );
					exit;
				}
			}
		}
		header( 'Content-Type: text/html; charset=utf-8' );
		self::head( 'Вход для врачей — Oscar Clinic', 'doctor', '#000000', 'doctor.css?v=' . self::ver( array( 'doctor.css' ) ) );
		?>
<body>
<main class="login">
	<form class="login__card" method="post" autocomplete="on">
		<img class="login__mark" src="<?php echo esc_url( OC_URL . 'assets/img/mark-gold.png' ); ?>" alt="" width="52">
		<h1>Oscar Clinic</h1>
		<p class="login__sub">Врачи и регистратура · Дәрігерлер</p>
		<?php if ( $err ) : ?><div class="login__err"><?php echo esc_html( $err ); ?></div><?php endif; ?>
		<label class="f"><span>Логин</span><input class="in" name="log" autocomplete="username" autocapitalize="off" required value="<?php echo isset( $_POST['log'] ) ? esc_attr( sanitize_user( wp_unslash( $_POST['log'] ) ) ) : ''; // phpcs:ignore ?>"></label>
		<label class="f"><span>Пароль</span><input class="in" name="pwd" type="password" autocomplete="current-password" required></label>
		<?php wp_nonce_field( 'occ_login', '_occnonce' ); ?>
		<button class="btn btn--gold btn--block" type="submit">Войти</button>
		<p class="login__hint">Пациенты входят в <a href="<?php echo esc_url( self::url( 'kabinet' ) ); ?>">личный кабинет</a> по номеру телефона.</p>
	</form>
</main>
</body></html>
		<?php
	}

	private static function manifest( $app ) {
		header( 'Content-Type: application/manifest+json; charset=utf-8' );
		$icons = array();
		foreach ( array( 192, 512 ) as $s ) {
			$icons[] = array( 'src' => OC_URL . "assets/icons/icon-{$s}.png", 'sizes' => "{$s}x{$s}", 'type' => 'image/png', 'purpose' => 'any' );
			$icons[] = array( 'src' => OC_URL . "assets/icons/maskable-{$s}.png", 'sizes' => "{$s}x{$s}", 'type' => 'image/png', 'purpose' => 'maskable' );
		}
		$pat = 'kabinet' === $app;
		echo wp_json_encode( array(
			'name'             => $pat ? 'OSCAR CLINIC — Личный кабинет' : 'OSCAR CLINIC — Врач',
			'short_name'       => $pat ? 'Oscar Clinic' : 'Oscar Doctor',
			'id'               => self::url( $app ),
			'start_url'        => self::url( $app ),
			'scope'            => self::url( $app ),
			'display'          => 'standalone',
			'orientation'      => 'portrait',
			'background_color' => $pat ? '#F7F5F0' : '#000000',
			'theme_color'      => $pat ? '#F7F5F0' : '#000000',
			'lang'             => 'ru',
			'icons'            => $icons,
		), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
	}

	/** Простой service worker: оболочка из кэша, данные — всегда из сети. */
	private static function sw( $app ) {
		header( 'Content-Type: application/javascript; charset=utf-8' );
		header( 'Service-Worker-Allowed: ' . wp_parse_url( self::url( $app ), PHP_URL_PATH ) );
		$files = 'kabinet' === $app ? array( 'cabinet.js', 'cabinet.css', 'liquid-glass.js' ) : array( 'doctor.js', 'doctor.css', 'liquid-glass.js' );
		$ver   = self::ver( $files );
		echo "/* Oscar {$app} SW {$ver} */\n";
		echo 'const C=' . wp_json_encode( 'occ-' . $app . '-' . $ver ) . ',P=' . wp_json_encode( 'occ-' . $app . '-' ) . ";\n";
		echo <<<'JS'
self.addEventListener('install',e=>{self.skipWaiting()});
self.addEventListener('activate',e=>{e.waitUntil(caches.keys().then(k=>Promise.all(k.filter(x=>x!==C&&x.startsWith(P)).map(x=>caches.delete(x)))).then(()=>self.clients.claim()))});
self.addEventListener('fetch',e=>{
 const r=e.request;if(r.method!=='GET')return;const u=new URL(r.url);
 if(u.pathname.indexOf('/wp-json/')!==-1||u.search.indexOf('rest_route')!==-1)return;
 if(r.mode==='navigate'){e.respondWith(fetch(r).then(x=>{const c=x.clone();caches.open(C).then(k=>k.put(r,c));return x}).catch(()=>caches.match(r).then(m=>m||new Response('<meta name=viewport content="width=device-width"><body style="font:16px system-ui;display:grid;place-items:center;height:100vh;margin:0">Нет подключения к интернету · Интернет жоқ</body>',{headers:{'Content-Type':'text/html; charset=utf-8'}}))));return;}
 if(/\/oscar-clinic(-cabinet)?\/assets\//.test(u.pathname)){e.respondWith(caches.match(r).then(m=>m||fetch(r).then(x=>{const c=x.clone();caches.open(C).then(k=>k.put(r,c));return x})));}
});
JS;
	}

	/* ------------------------------------------------------------------ *
	 * Кнопка «Кабинет» на сайте (шапка + нижнее меню)
	 * ------------------------------------------------------------------ */

	public static function site_button( $s, $t, $lang, $city, $cityCfg ) {
		$o = OCC_Settings::get();
		if ( empty( $o['enabled'] ) || empty( $o['site_button'] ) ) {
			return;
		}
		$url   = add_query_arg( 'kz' === $lang ? array( 'til' => 'kz' ) : array(), self::url( 'kabinet' ) );
		$label = 'kz' === $lang ? 'Кабинет' : 'Кабинет';
		$title = 'kz' === $lang ? 'Жеке кабинет' : 'Личный кабинет';
		$dot   = '';
		$p     = OCC_Auth::patient();
		if ( $p ) {
			// Пациент уже вошёл: в шапке сайта — его имя, а точка подсказывает о скором приёме или новом ответе врача
			$label = OCC_Settings::first_name( $p['name'] );
			$soon  = '';
			foreach ( OCC_DB::visits( $p['id'] ) as $v ) {
				if ( $v['upcoming'] && $v['starts'] && strtotime( $v['starts'] ) - current_time( 'timestamp' ) < 3 * DAY_IN_SECONDS ) {
					$soon = wp_date( 'd.m H:i', strtotime( $v['starts'] ), new DateTimeZone( 'UTC' ) );
				}
			}
			$unread = OCC_DB::unread_for_patient( $p['id'] );
			if ( $soon || $unread ) {
				$dot   = '<i class="occ-cab__dot"></i>';
				$title .= $soon ? ( 'kz' === $lang ? ' · Қабылдау: ' : ' · Приём: ' ) . $soon : '';
				$title .= $unread ? ( 'kz' === $lang ? ' · Жаңа хабарлама' : ' · Новое сообщение' ) : '';
			}
		}
		$icon  = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/></svg>';
		?>
<style>
#oc-app .occ-cab{display:inline-flex;align-items:center;gap:6px;height:36px;padding:0 12px;border-radius:999px;font-weight:600;font-size:14px;color:var(--oc-ink);background:rgba(255,255,255,.55);box-shadow:inset 0 0 0 .5px rgba(15,23,42,.12);white-space:nowrap}
#oc-app .occ-cab:hover{background:#fff}
#oc-app .occ-cab{position:relative}
#oc-app .occ-cab__dot{position:absolute;top:4px;right:6px;width:8px;height:8px;border-radius:50%;background:#C7AF72;box-shadow:0 0 0 2px #fff}
@media (max-width:767px){#oc-app .occ-cab span{display:none}#oc-app .occ-cab{width:36px;padding:0;justify-content:center}}
</style>
<template id="occ-cab-tpl"><a class="occ-cab" href="<?php echo esc_url( $url ); ?>" title="<?php echo esc_attr( $title ); ?>" aria-label="<?php echo esc_attr( $title ); ?>"><?php echo $icon . $dot; // phpcs:ignore ?><span><?php echo esc_html( $label ); ?></span></a></template>
<script>(function(){var t=document.getElementById('occ-cab-tpl'),h=document.querySelector('#oc-app .oc-header__tools');if(!t||!h)return;var b=h.querySelector('[data-book]')||h.querySelector('.oc-burger');h.insertBefore(t.content.cloneNode(true),b);})();</script>
		<?php
	}

	/** Открыто ли внутри мобильного приложения (оно добавляет «OscarClinicApp» к User‑Agent). */
	public static function in_app() {
		return isset( $_SERVER['HTTP_USER_AGENT'] ) && false !== strpos( (string) $_SERVER['HTTP_USER_AGENT'], 'OscarClinicApp' ); // phpcs:ignore
	}

	/** Файлы привязки домена к приложению: ссылки на кабинет открываются сразу в приложении. */
	public static function well_known() {
		$path = wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '', PHP_URL_PATH ); // phpcs:ignore
		$base = rtrim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
		$a    = OCC_Settings::get()['app'];
		if ( $base . '/.well-known/assetlinks.json' === $path ) {
			$fp = array_values( array_filter( array_map( 'trim', explode( ',', strtoupper( (string) $a['android_sha256'] ) ) ) ) );
			$out = $fp ? array( array(
				'relation' => array( 'delegate_permission/common.handle_all_urls' ),
				'target'   => array( 'namespace' => 'android_app', 'package_name' => $a['android_package'], 'sha256_cert_fingerprints' => $fp ),
			) ) : array();
		} elseif ( $base . '/.well-known/apple-app-site-association' === $path ) {
			$out = array( 'applinks' => array( 'details' => $a['apple_team'] ? array( array(
				'appIDs'     => array( $a['apple_team'] . '.' . $a['ios_bundle'] ),
				'components' => array( array( '/' => '/kabinet*' ) ),
			) ) : array() ) );
		} else {
			return;
		}
		header( 'Content-Type: application/json' );
		header( 'Cache-Control: public, max-age=3600' );
		echo wp_json_encode( $out, JSON_UNESCAPED_SLASHES );
		exit;
	}
}
