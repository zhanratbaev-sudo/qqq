/*!
 * ALASH LAW — настройки подключения.
 * api — адрес сервера ИИ:
 *   • WordPress‑плагин подставляет свой адрес сам (window.ALASH_CONFIG задаётся до этого файла);
 *   • локальный сервер (node server/server.js) — 'api/';
 *   • GitHub Pages — рабочий сайт alashlaw.com (плагин разрешает запросы с github.io, см. настройки CORS).
 * Без сервера приложение работает в офлайн‑режиме: поиск по базе законов и подсказки из базы.
 */
window.ALASH_CONFIG = window.ALASH_CONFIG || {};
(function (c) {
	if (!c.api) c.api = /\.github\.io$/.test(location.hostname) ? 'https://alashlaw.com/wp-json/alashlaw/v1/' : 'api/';
	if (!c.base) c.base = './';
	c.site = c.site || 'https://alashlaw.com';
})(window.ALASH_CONFIG);
