/* PetGo 42.18 — карта зоонянь: кто где сейчас, кто ближе к заказу */
(function (W, D) {
  "use strict";
  if (W.__pgm) return; W.__pgm = 1;
  function $(s, r) { return (r || D).querySelector(s); }
  function esc(s) { return String(s == null ? "" : s).replace(/[&<>"']/g, function (c) { return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]; }); }
  function cfg() { try { return JSON.parse(($("#pgc-cfg") || {}).textContent || "{}"); } catch (e) { return {}; } }
  var LL = null;
  function leaflet(el) {
    if (W.L && W.L.map) return Promise.resolve(W.L);
    if (LL) return LL;
    var css = el.getAttribute("data-css"), js = el.getAttribute("data-js");
    if (css && !$('link[href="' + css + '"]')) { var l = D.createElement("link"); l.rel = "stylesheet"; l.href = css; D.head.appendChild(l); }
    LL = new Promise(function (ok, no) { var s = D.createElement("script"); s.src = js; s.onload = function () { ok(W.L); }; s.onerror = no; D.head.appendChild(s); });
    return LL;
  }
  function km(a, b) {
    var r = 6371, dl = (b[0] - a[0]) * Math.PI / 180, dn = (b[1] - a[1]) * Math.PI / 180;
    var x = Math.sin(dl / 2) * Math.sin(dl / 2) + Math.cos(a[0] * Math.PI / 180) * Math.cos(b[0] * Math.PI / 180) * Math.sin(dn / 2) * Math.sin(dn / 2);
    return r * 2 * Math.atan2(Math.sqrt(x), Math.sqrt(1 - x));
  }
  function fk(v) { return (v < 1 ? Math.round(v * 1000) + " м" : v.toFixed(1).replace(".", ",") + " км"); }
  function pos(n) { return n.live ? [n.live.lat, n.live.lng] : (n.home ? [n.home[0], n.home[1]] : null); }
  function ini(s) { return String(s || "?").trim().split(/\s+/).map(function (w) { return w.charAt(0); }).slice(0, 2).join("").toUpperCase(); }
  function avHtml(n) { return n.av ? '<img src="' + esc(n.av) + '" alt="">' : "<b>" + esc(ini(n.name)) + "</b>"; }
  function stTxt(n) {
    if (n.live) return (n.live.st === "picked" ? "Гуляет с " : "На месте у ") + n.live.pet + " · " + (n.live.ago < 1 ? "только что" : n.live.ago > 30 ? "нет связи " + (n.live.ago > 90 ? Math.round(n.live.ago / 60) + " ч" : n.live.ago + " мин") : n.live.ago + " мин назад");
    return "Не на заказе" + (n.next ? " · следующий: " + n.next : "") + (n.home ? "" : " · район не отмечен");
  }

  function boot(el) {
    if (el._pgm) return; el._pgm = 1;
    var data; try { data = JSON.parse(($("[data-pgm-d]", el) || {}).textContent || "{}"); } catch (e) { data = { nn: [], ord: [] }; }
    var list = $("[data-pgm-list]"), hint = $("[data-pgm-hint]");
    leaflet(el).then(function (L) {
      var m = L.map(el, { zoomControl: true, attributionControl: true }).setView([43.238, 76.889], 12);
      L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", { maxZoom: 19, attribution: "© OpenStreetMap" }).addTo(m);
      var layer = L.layerGroup().addTo(m), probe = null, focus = null, first = true;
      function nnIcon(n) {
        return L.divIcon({ className: "pgm-mk" + (n.live ? " live" + (n.live.ago > 30 ? " stale" : "") : " home"), html: '<span class="pgm-av">' + avHtml(n) + "</span>" + (n.live && n.live.ago <= 30 ? '<i class="pgm-pulse"></i>' : ""), iconSize: [44, 44], iconAnchor: [22, 22] });
      }
      var ordIcon = L.divIcon({ className: "pgm-mk ord", html: '<span class="pgm-pin"></span>', iconSize: [26, 26], iconAnchor: [13, 13] });
      function near(pt, freeIds) {
        var a = data.nn.filter(function (n) { return pos(n); }).map(function (n) { return { n: n, d: km(pt, pos(n)), free: !freeIds || freeIds.indexOf(n.id) >= 0 }; });
        a.sort(function (x, y) { return (y.free - x.free) || (x.d - y.d); });
        return a;
      }
      function row(n, extra) {
        return '<div class="pgm-row" data-pgm-nn="' + n.id + '"><span class="pgm-av' + (n.live ? " live" : "") + '">' + avHtml(n) + '</span><span class="pgm-rt"><b>' + esc(n.name) + "</b><small>" + esc(stTxt(n)) + "</small></span>" + (extra || "") + "</div>";
      }
      function renderList() {
        if (!list) return;
        if (focus) {
          var r = near(focus.pt, focus.free);
          list.innerHTML = '<div class="pgm-lh"><b>' + esc(focus.title) + '</b><button type="button" class="pgc-btn sm sec" data-pgm-reset>Все зооняни</button></div>' +
            (r.length ? r.slice(0, 8).map(function (x, i) { return row(x.n, '<span class="pgm-km' + (i === 0 ? " best" : "") + '">' + fk(x.d) + (focus.free ? (x.free ? '<small class="ok">свободна</small>' : '<small>занята</small>') : "") + "</span>"); }).join("") : '<p class="mu">Ни одна зооняня не отметила район дома.</p>') +
            (focus.oid ? '<a class="pgc-btn wide" href="#" data-ov="' + focus.oid + '" data-name="' + esc(focus.pet) + '">Открыть заказ и назначить</a>' : "");
          return;
        }
        var nn = data.nn.slice().sort(function (a, b) { return (!!b.live - !!a.live) || a.name.localeCompare(b.name); });
        var live = nn.filter(function (n) { return n.live; }).length;
        list.innerHTML = '<div class="pgm-lh"><b>Зооняни · на заказе сейчас: ' + live + " из " + nn.length + "</b></div>" + (nn.length ? nn.map(function (n) { return row(n, n.ct ? "" : '<span class="pgc-badge late">нет договора</span>'); }).join("") : '<p class="mu">Зоонянь пока нет.</p>');
      }
      function draw() {
        layer.clearLayers();
        var b = [];
        data.nn.forEach(function (n) {
          var p = pos(n); if (!p) return;
          b.push(p);
          if (!n.live && n.home) L.circle(p, { radius: 400, color: "#8e8e93", weight: 1, fillOpacity: .06 }).addTo(layer);
          L.marker(p, { icon: nnIcon(n), zIndexOffset: n.live ? 500 : 0 }).bindTooltip(esc(n.name) + "<br>" + esc(stTxt(n)), { direction: "top", offset: [0, -20] }).addTo(layer);
        });
        data.ord.forEach(function (o) {
          b.push([o.lat, o.lng]);
          L.marker([o.lat, o.lng], { icon: ordIcon, zIndexOffset: 800 }).bindTooltip(esc(o.pet) + " · " + esc(o.when) + " — без зооняни", { direction: "top" }).on("click", function (e) {
            L.DomEvent.stopPropagation(e);
            setFocus({ pt: [o.lat, o.lng], title: o.pet + " · " + o.when + " — ближайшие зооняни", free: o.free, oid: o.id, pet: o.pet });
          }).addTo(layer);
        });
        if (first && b.length) { first = false; m.fitBounds(L.latLngBounds(b).pad(0.2), { maxZoom: 14 }); }
      }
      function setFocus(f) {
        focus = f;
        if (probe) { m.removeLayer(probe); probe = null; }
        if (f) probe = L.circleMarker(f.pt, { radius: 9, color: "#d70015", weight: 3, fillColor: "#fff", fillOpacity: 1 }).addTo(m);
        renderList();
        if (f && list && W.innerWidth < 900) list.scrollIntoView({ behavior: "smooth", block: "start" });
      }
      m.on("click", function (e) { setFocus({ pt: [e.latlng.lat, e.latlng.lng], title: "Ближайшие зооняни к этой точке" }); });
      D.addEventListener("click", function (e) {
        if (e.target.closest && e.target.closest("[data-pgm-reset]")) { setFocus(null); return; }
        var r = e.target.closest && e.target.closest("[data-pgm-nn]");
        if (r && D.body.contains(el)) {
          var n = data.nn.filter(function (x) { return String(x.id) === r.getAttribute("data-pgm-nn"); })[0], p = n && pos(n);
          if (p) { m.setView(p, 15); el.scrollIntoView({ behavior: "smooth", block: "center" }); }
        }
      });
      draw(); renderList();
      setTimeout(function () { m.invalidateSize(); }, 200);
      /* обновление каждые 20 секунд, пока страница открыта */
      var tm = setInterval(function () {
        if (!D.body.contains(el)) { clearInterval(tm); return; }
        if (D.hidden) return;
        var c = cfg(), fd = new FormData(); fd.append("action", "petgo_nmap"); fd.append("n", c.no || "");
        fetch(c.aj, { method: "POST", body: fd, credentials: "same-origin" }).then(function (r) { return r.json(); }).then(function (j) {
          if (!j || !j.ok) return;
          data = j; draw(); renderList();
        }).catch(function () {});
      }, 20000);
    }).catch(function () { el.innerHTML = '<p class="mu" style="padding:16px">Карта не загрузилась. Проверьте интернет.</p>'; });
  }
  function init() { Array.prototype.forEach.call(D.querySelectorAll("[data-pgm]"), boot); }
  var mt = 0;
  new MutationObserver(function (recs) {
    for (var i = 0; i < recs.length; i++) for (var j = 0; j < recs[i].addedNodes.length; j++) {
      if (recs[i].addedNodes[j].nodeType === 1) { clearTimeout(mt); mt = setTimeout(init, 120); return; }
    }
  }).observe(D.body || D.documentElement, { childList: true, subtree: true });
  if (D.readyState !== "loading") init(); else D.addEventListener("DOMContentLoaded", init);
})(window, document);
