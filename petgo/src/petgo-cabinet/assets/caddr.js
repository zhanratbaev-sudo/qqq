/* PetGo 42.25 — администратор указывает адрес клиента на карте */
(function (W, D) {
  "use strict";
  if (W.__pgca) return; W.__pgca = 1;
  function $(s, r) { return (r || D).querySelector(s); }
  var LL = null;
  function leaflet(el) {
    if (W.L && W.L.map) return Promise.resolve(W.L);
    if (LL) return LL;
    var css = el.getAttribute("data-css"), js = el.getAttribute("data-js");
    if (css && !$('link[href="' + css + '"]')) { var l = D.createElement("link"); l.rel = "stylesheet"; l.href = css; D.head.appendChild(l); }
    LL = new Promise(function (ok, no) { var s = D.createElement("script"); s.src = js; s.onload = function () { ok(W.L); }; s.onerror = no; D.head.appendChild(s); });
    return LL;
  }
  function st(f, t) { var e = $("[data-pgca-st]", f); if (e) e.textContent = t; }
  function street(a) {
    if (!a) return "";
    var r = a.road || a.pedestrian || a.residential || a.neighbourhood || a.suburb || "";
    return r ? r + (a.house_number ? ", " + a.house_number : "") : "";
  }
  function pin(f, lat, lng, fill) {
    var el = $("[data-pgca-map]", f); if (!el || !el._m) return;
    f.elements.lat.value = lat.toFixed(6); f.elements.lng.value = lng.toFixed(6);
    var L = W.L, ic = L.divIcon({ className: "", html: '<div class="pgn-pin"></div>', iconSize: [0, 0] });
    if (el._pin) el._pin.setLatLng([lat, lng]); else el._pin = L.marker([lat, lng], { icon: ic }).addTo(el._m);
    el._m.setView([lat, lng], Math.max(el._m.getZoom(), 16));
    st(f, "Дом отмечен — проверьте и нажмите «Сохранить адрес»");
    if (!fill) return;
    fetch("https://nominatim.openstreetmap.org/reverse?format=json&zoom=18&addressdetails=1&accept-language=ru&lat=" + lat.toFixed(6) + "&lon=" + lng.toFixed(6))
      .then(function (r) { return r.json(); }).then(function (j) { var s = street(j && j.address); if (s) f.elements.street.value = s; }).catch(function () {});
  }
  function boot(el) {
    if (el._i) return; el._i = 1;
    var f = el.closest("form");
    leaflet(el).then(function (L) {
      var lat = parseFloat(el.getAttribute("data-lat")), lng = parseFloat(el.getAttribute("data-lng")), has = !isNaN(lat);
      var m = L.map(el, { zoomControl: true, attributionControl: false }).setView(has ? [lat, lng] : [43.2389, 76.8897], has ? 16 : 12);
      L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", { maxZoom: 19 }).addTo(m);
      el._m = m;
      if (has) pin(f, lat, lng, false);
      m.on("click", function (e) { pin(f, e.latlng.lat, e.latlng.lng, true); });
      setTimeout(function () { m.invalidateSize(); }, 200);
    }).catch(function () { el.textContent = "Карта не загрузилась. Проверьте интернет."; });
  }
  function find(f) {
    var q = (f.elements.street.value || "").trim();
    if (q.length < 3) { st(f, "Напишите улицу и номер дома"); return; }
    st(f, "Ищем…");
    fetch("https://nominatim.openstreetmap.org/search?format=json&limit=1&countrycodes=kz&accept-language=ru&q=" + encodeURIComponent(/алматы|almaty/i.test(q) ? q : q + ", Алматы"))
      .then(function (r) { return r.json(); }).then(function (a) {
        if (!a || !a[0]) { st(f, "Адрес не найден — уточните или нажмите на карте на дом"); return; }
        pin(f, +a[0].lat, +a[0].lon, false);
      }).catch(function () { st(f, "Поиск не ответил — нажмите на карте на дом"); });
  }
  D.addEventListener("click", function (e) {
    var b = e.target.closest && e.target.closest("[data-pgca-find]"); if (!b) return;
    e.preventDefault(); find(b.closest("form"));
  });
  D.addEventListener("keydown", function (e) {
    if (e.key === "Enter" && e.target && e.target.name === "street" && e.target.closest && e.target.closest("[data-pgca]")) { e.preventDefault(); find(e.target.closest("form")); }
  });
  D.addEventListener("submit", function (e) {
    var f = e.target; if (!f.matches || !f.matches("[data-pgca]")) return;
    if (!f.elements.lat.value) { e.preventDefault(); e.stopPropagation(); st(f, "Отметьте дом на карте — нажмите на карте или «Найти»"); }
  }, true);
  function init() { Array.prototype.forEach.call(D.querySelectorAll("[data-pgca-map]"), boot); }
  var mt = 0;
  new MutationObserver(function (r) { for (var i = 0; i < r.length; i++) for (var j = 0; j < r[i].addedNodes.length; j++) if (r[i].addedNodes[j].nodeType === 1) { clearTimeout(mt); mt = setTimeout(init, 120); return; } }).observe(D.body || D.documentElement, { childList: true, subtree: true });
  if (D.readyState !== "loading") init(); else D.addEventListener("DOMContentLoaded", init);
})(window, document);
