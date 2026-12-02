/*!
 * ALASH LAW — настройки подключения.
 * WordPress‑плагин задаёт window.ALASH_CONFIG сам (адреса REST, nonce, включён ли ИИ).
 * Локальный сервер (node server/server.js) — 'api/'. GitHub Pages — API сайта alashlaw.com.
 */
window.ALASH_CONFIG = window.ALASH_CONFIG || {};
(function (c) {
	if (!c.api) c.api = /\.github\.io$/.test(location.hostname) ? 'https://alashlaw.com/wp-json/alashlaw/v1/' : 'api/';
	if (!c.aiApi) c.aiApi = c.api;
	if (!c.base) c.base = './';
	if (c.ai == null) c.ai = true;
	c.site = c.site || 'https://alashlaw.com';
})(window.ALASH_CONFIG);
