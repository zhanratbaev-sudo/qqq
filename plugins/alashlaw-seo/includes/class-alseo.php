<?php
/**
 * SEO: теги для поисковиков на странице сайта, robots.txt, sitemap.xml, страница настроек.
 *
 * Сайт — одностраничное приложение (адреса вида /#/zan), поэтому поисковикам отдаётся одна
 * главная страница с правильными тегами. На хостинге с «простыми» ссылками запрос /robots.txt
 * не доходит до WordPress, поэтому плагин записывает robots.txt и sitemap.xml файлами в корень сайта.
 */
defined( 'ABSPATH' ) || exit;

class ALSEO {

	const OPT    = 'alashlaw_seo';
	const STATUS = 'alashlaw_seo_status';
	const MARK   = 'ALASHLAW SEO';
	const CRON   = 'alashlaw_seo_daily';

	public static function defaults() {
		return array(
			'name'        => 'ALASH LAW',
			'alt'         => 'ALASHLAW, Alash Law, AlashLaw, Алаш Лоу, Алаш Ло, alash-law.kz, Alash.ai',
			'title'       => 'ALASH LAW — Қазақстан заңдары түсінікті тілмен | Законы Казахстана простым языком',
			'description' => 'ALASH LAW (ALASHLAW) — Қазақстан заңдары түсінікті тілмен және Alash.ai заң көмекшісі. Законы Казахстана простым языком, ИИ‑помощник Alash.ai и цифровая безопасность.',
			'image'       => '',
			'google'      => '',
			'yandex'      => '',
			'bing'        => '',
			'same_as'     => '',
			'hide_users'  => 1,
			'noindex_wp'  => 1,
		);
	}

	public static function get() {
		$o = get_option( self::OPT, array() );
		return wp_parse_args( is_array( $o ) ? $o : array(), self::defaults() );
	}

	public static function init() {
		add_filter( 'alashlaw_head', array( __CLASS__, 'head' ), 5 );
		add_filter( 'alashlaw_html', array( __CLASS__, 'html' ) );
		add_filter( 'wp_sitemaps_enabled', '__return_false' );
		add_filter( 'robots_txt', array( __CLASS__, 'robots_filter' ), 99, 2 );
		add_action( 'init', array( __CLASS__, 'serve_sitemap' ), 1 );
		add_filter( 'rest_endpoints', array( __CLASS__, 'hide_users' ) );
		add_action( 'template_redirect', array( __CLASS__, 'author_redirect' ), 1 );
		add_filter( 'wp_robots', array( __CLASS__, 'wp_robots' ) );
		add_action( self::CRON, array( __CLASS__, 'write_files' ) );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_alashlaw_seo_save', array( __CLASS__, 'save' ) );
		add_action( 'admin_init', array( __CLASS__, 'maybe_upgrade' ) );
		add_action( 'update_option_blog_public', array( __CLASS__, 'write_files' ) );
		add_action( 'update_option_home', array( __CLASS__, 'write_files' ) );
	}

	/* ---------- адреса ---------- */

	/** Адрес самого сайта (главная или /alash/ — как настроено в плагине «Сайт»). */
	public static function url() {
		return class_exists( 'ALS_Front' ) ? ALS_Front::site_url() : home_url( '/' );
	}

	public static function image() {
		$o = self::get();
		return $o['image'] ? $o['image'] : ALSEO_URL . 'assets/og.png';
	}

	public static function logo() {
		return defined( 'ALS_URL' ) ? ALS_URL . 'web/assets/icons/favicon-512.png' : ALSEO_URL . 'assets/og.png';
	}

	public static function names() {
		$o = self::get();
		return array_values( array_filter( array_map( 'trim', explode( ',', (string) $o['alt'] ) ) ) );
	}

	/* ---------- страница сайта ---------- */

	public static function head( $h ) {
		$o    = self::get();
		$url  = self::url();
		$img  = self::image();
		$t    = esc_attr( $o['title'] );
		$d    = esc_attr( $o['description'] );
		$tags = array(
			'<meta name="robots" content="' . ( self::public_site() ? 'index, follow, max-image-preview:large, max-snippet:-1' : 'noindex, nofollow' ) . '">',
			'<link rel="canonical" href="' . esc_url( $url ) . '">',
			'<meta property="og:type" content="website">',
			'<meta property="og:site_name" content="' . esc_attr( $o['name'] ) . '">',
			'<meta property="og:title" content="' . $t . '">',
			'<meta property="og:description" content="' . $d . '">',
			'<meta property="og:url" content="' . esc_url( $url ) . '">',
			'<meta property="og:image" content="' . esc_url( $img ) . '">',
			'<meta property="og:locale" content="kk_KZ">',
			'<meta property="og:locale:alternate" content="ru_RU">',
			'<meta name="twitter:card" content="summary_large_image">',
			'<meta name="twitter:title" content="' . $t . '">',
			'<meta name="twitter:description" content="' . $d . '">',
			'<meta name="twitter:image" content="' . esc_url( $img ) . '">',
		);
		if ( ! $o['image'] ) {
			$tags[] = '<meta property="og:image:width" content="1200"><meta property="og:image:height" content="630">';
		}
		foreach ( array( 'google' => 'google-site-verification', 'yandex' => 'yandex-verification', 'bing' => 'msvalidate.01' ) as $k => $n ) {
			if ( $o[ $k ] ) {
				$tags[] = '<meta name="' . $n . '" content="' . esc_attr( $o[ $k ] ) . '">';
			}
		}
		$tags[] = '<script type="application/ld+json">' . wp_json_encode( self::schema(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>';
		return $h . "<!-- " . self::MARK . " -->\n" . implode( "\n", $tags ) . "\n";
	}

	/** Сведения для поисковиков: название сайта (с вариантами написания) и организация. Без личных данных. */
	public static function schema() {
		$o     = self::get();
		$url   = self::url();
		$names = self::names();
		$same  = array_values( array_filter( array_map( 'esc_url_raw', array_map( 'trim', preg_split( '/\s+/', (string) $o['same_as'] ) ) ) ) );
		$site  = array(
			'@type'       => 'WebSite',
			'@id'         => $url . '#website',
			'url'         => $url,
			'name'        => $o['name'],
			'description' => $o['description'],
			'inLanguage'  => array( 'kk', 'ru' ),
			'publisher'   => array( '@id' => $url . '#org' ),
		);
		$org   = array(
			'@type' => 'Organization',
			'@id'   => $url . '#org',
			'name'  => $o['name'],
			'url'   => $url,
			'logo'  => array( '@type' => 'ImageObject', 'url' => self::logo(), 'width' => 512, 'height' => 512 ),
		);
		if ( $names ) {
			$site['alternateName'] = $names;
			$org['alternateName']  = $names;
		}
		if ( $same ) {
			$org['sameAs'] = $same;
		}
		return array( '@context' => 'https://schema.org', '@graph' => array( $site, $org ) );
	}

	/** Заголовок и описание страницы; текст для поисковиков без JavaScript. */
	public static function html( $html ) {
		$o    = self::get();
		$html = preg_replace( '#<title>.*?</title>#s', '<title>' . esc_html( $o['title'] ) . '</title>', $html, 1 );
		$html = preg_replace( '#<meta name="description" content="[^"]*">#', '<meta name="description" content="' . esc_attr( $o['description'] ) . '">', $html, 1 );
		$ns   = '<noscript><div style="max-width:720px;margin:40px auto;padding:0 16px;font-family:sans-serif"><h1>' . esc_html( $o['name'] ) . '</h1><p>' . esc_html( $o['description'] ) . '</p></div></noscript>';
		return preg_replace( '#<body([^>]*)>#', '<body$1>' . $ns, $html, 1 );
	}

	/* ---------- robots.txt и sitemap.xml ---------- */

	public static function public_site() {
		return '0' !== (string) get_option( 'blog_public', '1' );
	}

	public static function sitemap_url() {
		$st = get_option( self::STATUS, array() );
		return ( isset( $st['sitemap'] ) && 'ok' === $st['sitemap'] ) ? home_url( '/sitemap.xml' ) : add_query_arg( 'alash_sitemap', '1', home_url( '/' ) );
	}

	public static function robots() {
		$r = "# " . self::MARK . "\nUser-agent: *\n";
		if ( ! self::public_site() ) {
			return $r . "Disallow: /\n";
		}
		$base = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		$base = $base ? $base : '/';
		/* REST и файлы плагинов не закрыты: поисковику они нужны, чтобы показать сайт так же, как человеку */
		return $r . 'Disallow: ' . $base . "wp-admin/\nAllow: " . $base . "wp-admin/admin-ajax.php\nDisallow: " . $base . "wp-login.php\nDisallow: " . $base . "?s=\n\nSitemap: " . self::sitemap_url() . "\n";
	}

	public static function sitemap() {
		return '<?xml version="1.0" encoding="UTF-8"?>' . "\n<!-- " . self::MARK . " -->\n" .
			'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n" .
			"\t<url><loc>" . esc_url( self::url() ) . "</loc><changefreq>daily</changefreq><priority>1.0</priority></url>\n</urlset>\n";
	}

	public static function robots_filter( $out, $public ) {
		return self::robots();
	}

	/** Запасной адрес карты сайта (если файл в корень записать нельзя) и /sitemap.xml при «красивых» ссылках. */
	public static function serve_sitemap() {
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$want = isset( $_GET['alash_sitemap'] ) || preg_match( '#/sitemap\.xml$#', $uri ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! $want || is_admin() ) {
			return;
		}
		status_header( 200 );
		header( 'Content-Type: application/xml; charset=utf-8' );
		header( 'X-Robots-Tag: noindex' );
		echo self::sitemap(); // phpcs:ignore WordPress.Security.EscapeOutput
		exit;
	}

	/** Записывает robots.txt и sitemap.xml в корень сайта. Чужие файлы (без нашей метки) не трогает. */
	public static function write_files() {
		if ( ! function_exists( 'get_home_path' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		$root = trailingslashit( get_home_path() );
		$st   = array( 'time' => time() );
		/* сначала карта: от неё зависит адрес в robots.txt */
		foreach ( array( 'sitemap' => 'sitemap.xml', 'robots' => 'robots.txt' ) as $k => $f ) {
			$p = $root . $f;
			if ( file_exists( $p ) && false === strpos( (string) file_get_contents( $p ), self::MARK ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
				$st[ $k ] = 'foreign';
			} else {
				$ok       = @file_put_contents( $p, 'robots' === $k ? self::robots() : self::sitemap() ); // phpcs:ignore
				$st[ $k ] = $ok ? 'ok' : 'fail';
			}
			update_option( self::STATUS, $st, false );
		}
		return $st;
	}

	public static function remove_files() {
		if ( ! function_exists( 'get_home_path' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		foreach ( array( 'robots.txt', 'sitemap.xml' ) as $f ) {
			$p = trailingslashit( get_home_path() ) . $f;
			if ( file_exists( $p ) && false !== strpos( (string) file_get_contents( $p ), self::MARK ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
				@unlink( $p ); // phpcs:ignore
			}
		}
	}

	public static function activate() {
		self::write_files();
		if ( ! wp_next_scheduled( self::CRON ) ) {
			wp_schedule_event( time() + DAY_IN_SECONDS, 'daily', self::CRON );
		}
		update_option( 'alashlaw_seo_ver', ALSEO_VERSION, false );
	}

	public static function deactivate() {
		self::remove_files();
		wp_clear_scheduled_hook( self::CRON );
	}

	public static function maybe_upgrade() {
		if ( ALSEO_VERSION !== get_option( 'alashlaw_seo_ver' ) ) {
			self::activate();
		}
	}

	/* ---------- защита: логины пользователей не видны посторонним ---------- */

	public static function hide_users( $e ) {
		$o = self::get();
		if ( $o['hide_users'] && ! is_user_logged_in() ) {
			foreach ( array_keys( $e ) as $k ) {
				if ( 0 === strpos( $k, '/wp/v2/users' ) ) {
					unset( $e[ $k ] );
				}
			}
		}
		return $e;
	}

	public static function author_redirect() {
		$o = self::get();
		if ( $o['hide_users'] && ! is_user_logged_in() && ( is_author() || isset( $_GET['author'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			wp_safe_redirect( self::url(), 301 );
			exit;
		}
	}

	/** Служебные страницы WordPress (тема, «Hello world», рубрики) не нужны в поиске — сайт открывается на главной. */
	public static function wp_robots( $r ) {
		$o = self::get();
		if ( $o['noindex_wp'] && class_exists( 'ALS_Data' ) && ! empty( ALS_Data::settings()['front'] ) ) {
			$r['noindex'] = true;
			$r['follow']  = true;
			unset( $r['max-image-preview'] );
		}
		return $r;
	}

	/* ---------- настройки ---------- */

	public static function menu() {
		add_options_page( 'ALASHLAW — SEO', 'ALASHLAW — SEO', 'manage_options', 'alashlaw-seo', array( __CLASS__, 'page' ) );
	}

	/** Код подтверждения: можно вставить весь тег <meta …> или только код. */
	public static function code( $v ) {
		$v = trim( wp_unslash( (string) $v ) );
		if ( preg_match( '/content\s*=\s*["\']([^"\']+)["\']/i', $v, $m ) ) {
			$v = $m[1];
		}
		return preg_replace( '/[^A-Za-z0-9_\-]/', '', $v );
	}

	public static function save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Нет доступа' );
		}
		check_admin_referer( 'alashlaw_seo' );
		$d   = self::defaults();
		$in  = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$txt = function ( $k, $max ) use ( $in, $d ) {
			$v = isset( $in[ $k ] ) ? trim( sanitize_text_field( $in[ $k ] ) ) : '';
			return '' === $v ? $d[ $k ] : mb_substr( $v, 0, $max );
		};
		$o = array(
			'name'        => $txt( 'name', 80 ),
			'alt'         => isset( $in['alt'] ) ? mb_substr( sanitize_text_field( $in['alt'] ), 0, 400 ) : $d['alt'],
			'title'       => $txt( 'title', 120 ),
			'description' => $txt( 'description', 300 ),
			'image'       => isset( $in['image'] ) ? esc_url_raw( trim( $in['image'] ) ) : '',
			'google'      => self::code( isset( $in['google'] ) ? $in['google'] : '' ),
			'yandex'      => self::code( isset( $in['yandex'] ) ? $in['yandex'] : '' ),
			'bing'        => self::code( isset( $in['bing'] ) ? $in['bing'] : '' ),
			'same_as'     => isset( $in['same_as'] ) ? implode( "\n", array_filter( array_map( 'esc_url_raw', array_map( 'trim', preg_split( '/\s+/', $in['same_as'] ) ) ) ) ) : '',
			'hide_users'  => empty( $in['hide_users'] ) ? 0 : 1,
			'noindex_wp'  => empty( $in['noindex_wp'] ) ? 0 : 1,
		);
		if ( isset( $in['reset'] ) ) {
			$o = $d;
		}
		update_option( self::OPT, $o );
		self::write_files();
		if ( class_exists( 'ALS_Front' ) ) {
			ALS_Front::purge_caches();
		}
		wp_safe_redirect( admin_url( 'options-general.php?page=alashlaw-seo&saved=1' ) );
		exit;
	}

	private static function badge( $s ) {
		$m = array(
			'ok'      => array( '#1a7f37', 'Работает' ),
			'fail'    => array( '#b42318', 'Не удалось записать файл — нет прав на запись в корень сайта. Работает запасной адрес' ),
			'foreign' => array( '#9a6b22', 'В корне уже есть такой файл от другого плагина или хостинга — его не трогаем' ),
		);
		$x = isset( $m[ $s ] ) ? $m[ $s ] : array( '#667085', 'Ещё не проверено' );
		return '<b style="color:' . $x[0] . '">' . esc_html( $x[1] ) . '</b>';
	}

	public static function page() {
		$o  = self::get();
		$st = get_option( self::STATUS, array() );
		$f  = function ( $k, $label, $help = '', $area = false ) use ( $o ) {
			echo '<tr><th scope="row"><label for="seo-' . esc_attr( $k ) . '">' . esc_html( $label ) . '</label></th><td>';
			if ( $area ) {
				echo '<textarea class="large-text" rows="3" id="seo-' . esc_attr( $k ) . '" name="' . esc_attr( $k ) . '">' . esc_textarea( $o[ $k ] ) . '</textarea>';
			} else {
				echo '<input class="large-text" type="text" id="seo-' . esc_attr( $k ) . '" name="' . esc_attr( $k ) . '" value="' . esc_attr( $o[ $k ] ) . '">';
			}
			if ( $help ) {
				echo '<p class="description">' . wp_kses_post( $help ) . '</p>';
			}
			echo '</td></tr>';
		};
		?>
		<div class="wrap">
			<h1>ALASHLAW — SEO</h1>
			<?php if ( isset( $_GET['saved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
				<div class="notice notice-success is-dismissible"><p>Сохранено. Файлы robots.txt и sitemap.xml обновлены.</p></div>
			<?php endif; ?>
			<?php if ( ! self::public_site() ) : ?>
				<div class="notice notice-error"><p><b>Сайт закрыт от поисковиков.</b> В «Настройки → Чтение» стоит галочка «Попросить поисковые системы не индексировать сайт». Снимите её: <a href="<?php echo esc_url( admin_url( 'options-reading.php' ) ); ?>">открыть настройки чтения</a>.</p></div>
			<?php endif; ?>

			<h2>Состояние</h2>
			<table class="widefat striped" style="max-width:900px">
				<tr><td style="width:180px">Сайт для поисковиков</td><td><?php echo self::public_site() ? '<b style="color:#1a7f37">Открыт</b>' : '<b style="color:#b42318">Закрыт</b>'; // phpcs:ignore ?> — <a href="<?php echo esc_url( self::url() ); ?>" target="_blank" rel="noopener"><?php echo esc_html( self::url() ); ?></a></td></tr>
				<tr><td>robots.txt</td><td><?php echo self::badge( isset( $st['robots'] ) ? $st['robots'] : '' ); // phpcs:ignore ?> — <a href="<?php echo esc_url( home_url( '/robots.txt' ) ); ?>" target="_blank" rel="noopener">открыть</a></td></tr>
				<tr><td>Карта сайта</td><td><?php echo self::badge( isset( $st['sitemap'] ) ? $st['sitemap'] : '' ); // phpcs:ignore ?> — <a href="<?php echo esc_url( self::sitemap_url() ); ?>" target="_blank" rel="noopener"><?php echo esc_html( self::sitemap_url() ); ?></a></td></tr>
				<tr><td>Google</td><td><?php echo $o['google'] ? 'Код подтверждения добавлен' : 'Код не добавлен'; ?></td></tr>
				<tr><td>Яндекс</td><td><?php echo $o['yandex'] ? 'Код подтверждения добавлен' : 'Код не добавлен'; ?></td></tr>
			</table>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="alashlaw_seo_save">
				<?php wp_nonce_field( 'alashlaw_seo' ); ?>
				<h2>Как сайт выглядит в поиске</h2>
				<table class="form-table" role="presentation">
					<?php
					$f( 'name', 'Название сайта', 'Так Google и Яндекс будут называть сайт в выдаче.' );
					$f( 'alt', 'Другие написания', 'Через запятую: как люди могут искать сайт. Помогает найти сайт по названию, даже если его пишут по‑разному.' );
					$f( 'title', 'Заголовок', 'Синяя строка в результатах поиска. До 60–70 символов видно полностью.' );
					$f( 'description', 'Описание', 'Текст под заголовком в результатах поиска. До 160 символов видно полностью.', true );
					$f( 'image', 'Картинка для ссылок', 'Показывается, когда ссылкой на сайт делятся в WhatsApp, Telegram, Facebook. Пусто — стандартная картинка с логотипом (1200×630).' );
					$f( 'same_as', 'Страницы в соцсетях', 'Ссылки на официальные страницы сайта (Instagram, Telegram‑канал и т. п.), по одной в строке. Можно оставить пустым.', true );
					?>
				</table>
				<h2>Подтверждение сайта</h2>
				<p style="max-width:900px">Чтобы сайт быстрее появился в поиске и можно было видеть, по каким словам его находят, добавьте сайт в
					<a href="https://search.google.com/search-console" target="_blank" rel="noopener">Google Search Console</a> и
					<a href="https://webmaster.yandex.ru/" target="_blank" rel="noopener">Яндекс Вебмастер</a>.
					Выберите способ подтверждения «HTML‑тег», скопируйте тег и вставьте сюда целиком — плагин сам возьмёт код.</p>
				<table class="form-table" role="presentation">
					<?php
					$f( 'google', 'Google Search Console', 'Например: &lt;meta name="google-site-verification" content="…"&gt;' );
					$f( 'yandex', 'Яндекс Вебмастер', 'Например: &lt;meta name="yandex-verification" content="…"&gt;' );
					$f( 'bing', 'Bing Webmaster', 'Необязательно.' );
					?>
				</table>
				<h2>Защита и порядок</h2>
				<table class="form-table" role="presentation">
					<tr><th scope="row">Логины пользователей</th><td><label><input type="checkbox" name="hide_users" value="1" <?php checked( $o['hide_users'] ); ?>> Скрыть от посторонних список пользователей WordPress и страницы авторов (там видны логины, в том числе администратора)</label></td></tr>
					<tr><th scope="row">Служебные страницы</th><td><label><input type="checkbox" name="noindex_wp" value="1" <?php checked( $o['noindex_wp'] ); ?>> Не показывать в поиске стандартные страницы WordPress (тема, «Hello world», рубрики) — в поиске только сам сайт</label></td></tr>
				</table>
				<p class="submit"><button class="button button-primary">Сохранить и обновить файлы</button> <button class="button" name="reset" value="1" onclick="return confirm('Вернуть всё как было по умолчанию?')">Вернуть по умолчанию</button></p>
			</form>
			<p class="description" style="max-width:900px">После подтверждения в Google Search Console откройте «Файлы Sitemap» и добавьте адрес карты сайта: <code><?php echo esc_html( self::sitemap_url() ); ?></code>. В Яндекс Вебмастере — «Индексирование → Файлы Sitemap». Появление сайта в поиске обычно занимает от нескольких дней до 2–3 недель.</p>
		</div>
		<?php
	}
}
