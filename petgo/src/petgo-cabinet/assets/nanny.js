/* PetGo 41.0 — приложение зооняни: профиль (породы, карта, график), бейдж-уведомление, «рано завершать», зона прогулки.
   Страницы приложения меняются без перезагрузки, поэтому всё подключается заново при каждой смене содержимого. */
(function (W, D) {
  "use strict";
  if (W.__pgn41) return; W.__pgn41 = 1;
  function $(s, r) { return (r || D).querySelector(s); }
  function qa(s, r) { return Array.prototype.slice.call((r || D).querySelectorAll(s)); }
  function cfg() { try { return JSON.parse(($("#pgc-cfg") || {}).textContent || "{}"); } catch (e) { return {}; } }
  function esc(s) { return String(s == null ? "" : s).replace(/[&<>"']/g, function (c) { return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]; }); }
  function toast(t) { var b = $("#pgc-toasts"); if (!b) return; var e = D.createElement("div"); e.className = "pgc-toast"; e.textContent = t; b.appendChild(e); setTimeout(function () { e.remove(); }, 3500); }

  /* ---------- Leaflet по требованию ---------- */
  var LL = null;
  function leaflet(el) {
    if (W.L && W.L.map) return Promise.resolve(W.L);
    if (LL) return LL;
    var css = el.getAttribute("data-css"), js = el.getAttribute("data-js");
    if (css && !$('link[href="' + css + '"]')) { var l = D.createElement("link"); l.rel = "stylesheet"; l.href = css; D.head.appendChild(l); }
    LL = new Promise(function (ok, no) { var s = D.createElement("script"); s.src = js; s.onload = function () { ok(W.L); }; s.onerror = no; D.head.appendChild(s); });
    return LL;
  }
  function tiles(L, map) { L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", { maxZoom: 19, attribution: "© OpenStreetMap" }).addTo(map); }

  /* ---------- профиль: породы ---------- */
  function addBreed(form) {
    var inp = $("[data-pgn-brin]", form), box = $("[data-pgn-tags]", form);
    var v = (inp.value || "").trim(); if (!v) return;
    if (qa('input[name="breeds[]"]', box).some(function (x) { return x.value.toLowerCase() === v.toLowerCase(); })) { inp.value = ""; return; }
    var t = D.createElement("span"); t.className = "pgn-tag";
    t.innerHTML = esc(v) + '<input type="hidden" name="breeds[]" value="' + esc(v) + '"><button type="button" aria-label="Убрать">×</button>';
    box.appendChild(t); inp.value = ""; inp.focus();
  }
  D.addEventListener("click", function (e) {
    var t = e.target;
    if (t.closest("[data-pgn-bradd]")) { e.preventDefault(); addBreed(t.closest("form")); return; }
    var x = t.closest(".pgn-tag button"); if (x) { e.preventDefault(); x.parentNode.remove(); return; }
    if (t.closest("[data-pgn-locate]")) { e.preventDefault(); locate(t.closest("form")); return; }
  });
  D.addEventListener("keydown", function (e) { if (e.key === "Enter" && e.target.matches && e.target.matches("[data-pgn-brin]")) { e.preventDefault(); addBreed(e.target.closest("form")); } });
  D.addEventListener("change", function (e) {
    var t = e.target;
    if (t.matches("[data-pgn-brsel]")) {
      var v = t.value, bx = t.closest("[data-pgn-brbox]"), nm = bx.getAttribute("data-pgn-brbox"), tags = $("[data-pgn-tags]", bx);
      t.value = "";
      if (v && !qa("input", tags).some(function (x) { return x.value === v; })) {
        var g = D.createElement("span"); g.className = "pgn-tag";
        g.innerHTML = esc(v) + '<input type="hidden" name="' + nm + '[]" value="' + esc(v) + '"><button type="button" aria-label="Убрать">×</button>';
        tags.appendChild(g);
      }
    }
    if (t.matches("[data-pgn-on]")) { var d = t.closest("[data-pgn-day]"); if (d) { d.classList.toggle("off", !t.checked); if (t.checked && !qa("[data-pgn-hr]:checked", d).length) qa("[data-pgn-hr]", d).forEach(function (x) { x.checked = true; }); hrSum(d); } }
    /* 42.15: час нажали — день рабочий; убрали все часы — выходной */
    if (t.matches("[data-pgn-hr]")) { var dd = t.closest("[data-pgn-day]"), on = $("[data-pgn-on]", dd), n = qa("[data-pgn-hr]:checked", dd).length; if (on) { on.checked = n > 0; dd.classList.toggle("off", !n); } hrSum(dd); }
    if (t.name === "type" && t.closest(".pgn-nf")) { var o = $("[data-pgn-opts]", t.closest("form")); if (o) o.hidden = t.value !== "poll"; }
  });
  function hrSum(d) {
    var n = qa("[data-pgn-hr]:checked", d).length, all = qa("[data-pgn-hr]", d).length, s = $("[data-pgn-sum]", d), b = $("[data-pgn-all]", d);
    if (s) s.textContent = n ? (n === all ? "весь день" : n + " ч") : "";
    if (b) b.textContent = n === all ? "Очистить" : "Весь день";
  }
  qa("[data-pgn-day]").forEach(hrSum);
  D.addEventListener("click", function (e) {
    var b = e.target.closest && e.target.closest("[data-pgn-all]"); if (!b) return;
    e.preventDefault();
    var d = b.closest("[data-pgn-day]"), hs = qa("[data-pgn-hr]", d), full = hs.every(function (x) { return x.checked; });
    hs.forEach(function (x) { x.checked = !full; });
    var on = $("[data-pgn-on]", d); if (on) { on.checked = !full; d.classList.toggle("off", full); }
    hrSum(d);
  });
  /* перед отправкой: если в поле породы что-то написано, но не нажали «Добавить» — добавим сами */
  D.addEventListener("submit", function (e) { var f = e.target; if (f.matches && f.matches("[data-pgn-form]")) { var i = $("[data-pgn-brin]", f); if (i && i.value.trim()) addBreed(f); } }, true);

  /* ---------- профиль: адрес на карте ---------- */
  function setPoint(form, lat, lng) {
    form.elements.lat.value = lat.toFixed(5); form.elements.lng.value = lng.toFixed(5);
    var s = $("[data-pgn-geo]", form); if (s) s.textContent = "Точка отмечена — нажмите «Сохранить»";
    var el = $("[data-pgn-map]", form);
    if (el && el._m) { if (el._pin) el._pin.setLatLng([lat, lng]); else el._pin = W.L.marker([lat, lng], { icon: W.L.divIcon({ className: "", html: '<div class="pgn-pin"></div>', iconSize: [0, 0] }) }).addTo(el._m); el._m.setView([lat, lng], Math.max(el._m.getZoom(), 15)); }
  }
  function locate(form) {
    if (!navigator.geolocation) { toast("Геолокация недоступна"); return; }
    navigator.geolocation.getCurrentPosition(function (p) { setPoint(form, p.coords.latitude, p.coords.longitude); }, function () { toast("Разрешите доступ к геолокации или нажмите на карту"); }, { enableHighAccuracy: true, timeout: 15000 });
  }
  function initPick(el) {
    if (el._i) return; el._i = 1;
    leaflet(el).then(function (L) {
      var lat = parseFloat(el.getAttribute("data-lat")), lng = parseFloat(el.getAttribute("data-lng")), has = !isNaN(lat);
      var m = L.map(el, { zoomControl: true, attributionControl: false }).setView(has ? [lat, lng] : [43.2389, 76.8897], has ? 15 : 12);
      tiles(L, m); el._m = m;
      if (has) el._pin = L.marker([lat, lng], { icon: L.divIcon({ className: "", html: '<div class="pgn-pin"></div>', iconSize: [0, 0] }) }).addTo(m);
      m.on("click", function (ev) { setPoint(el.closest("form"), ev.latlng.lat, ev.latlng.lng); });
    }).catch(function () { el.textContent = "Карта не загрузилась. Нажмите «Где я сейчас»."; });
  }

  /* ---------- бейдж-уведомление ---------- */
  var BEFORE = 15 * 60;
  function ntfTick() {
    qa("[data-pgn-ntf]").forEach(function (n) {
      var id = n.getAttribute("data-pgn-ntf"), ts = +n.getAttribute("data-ts");
      var gone = false; try { gone = localStorage.getItem("pgn_ntf_" + id) === "1"; } catch (e) {}
      var show = !gone && Date.now() / 1000 >= ts - BEFORE;
      if (show && n.hidden) { n.hidden = false; if (navigator.vibrate) try { navigator.vibrate(30); } catch (e) {} }
      if (!show) n.hidden = true;
    });
  }
  function ntfDismiss(n) {
    try { localStorage.setItem("pgn_ntf_" + n.getAttribute("data-pgn-ntf"), "1"); } catch (e) {}
    n.classList.add("gone"); setTimeout(function () { n.hidden = true; n.classList.remove("gone"); n.style.transform = ""; }, 160);
  }
  function badgeOpen(n) {
    var tpl = $("[data-pgn-badge]"); if (!tpl) { location.href = (cfg().page || "") + (String(cfg().page).indexOf("?") > -1 ? "&" : "?") + "pg=badge"; return; }
    var id = n.getAttribute("data-pgn-ntf"), walk = n.getAttribute("data-walk") === "1";
    var o = D.createElement("div"); o.className = "pgn-bfs"; o.setAttribute("role", "dialog"); o.setAttribute("aria-label", "Бейдж");
    o.appendChild(tpl.content.cloneNode(true));
    var b = D.createElement("div"); b.className = "pgn-bfs-b";
    b.innerHTML = '<button type="button" class="pgc-btn sec" data-x>Закрыть</button><button type="button" class="pgc-btn" data-go>' + (walk ? "Я на месте" : "Открыть заказ") + "</button>";
    o.appendChild(b); (D.querySelector(".pgc") || D.body).appendChild(o);
    D.documentElement.classList.add("pgc-lock");
    if (W.qrcode) qa("[data-qr]", o).forEach(function (e) { var q = W.qrcode(0, "M"); q.addData(e.getAttribute("data-qr")); q.make(); e.innerHTML = q.createSvgTag({ cellSize: 4, margin: 0, scalable: true }); });
    o.addEventListener("click", function (e) {
      if (e.target.closest("[data-go]")) {
        try { if (walk) sessionStorage.setItem("pgn_arrive", id); } catch (x) {}
        close(); var p = cfg().page || location.pathname; location.href = p + (p.indexOf("?") > -1 ? "&" : "?") + "pg=orders&o=" + id; return;
      }
      if (e.target.closest("[data-x]") || e.target === o) close();
    });
    function close() { o.remove(); D.documentElement.classList.remove("pgc-lock"); }
  }
  /* смахнуть вверх или в сторону — убрать */
  var sw = null;
  D.addEventListener("touchstart", function (e) { var n = e.target.closest && e.target.closest("[data-pgn-ntf]"); if (!n) return; var t = e.touches[0]; sw = { n: n, x: t.clientX, y: t.clientY, dx: 0, dy: 0 }; n.style.transition = "none"; }, { passive: true });
  D.addEventListener("touchmove", function (e) {
    if (!sw) return; var t = e.touches[0]; sw.dx = t.clientX - sw.x; sw.dy = t.clientY - sw.y;
    if (Math.abs(sw.dx) > Math.abs(sw.dy)) sw.n.style.transform = "translateX(" + sw.dx + "px)";
    else if (sw.dy < 0) sw.n.style.transform = "translateY(" + sw.dy + "px)";
    sw.n.style.opacity = String(Math.max(.2, 1 - Math.max(Math.abs(sw.dx), -Math.min(0, sw.dy)) / 220));
  }, { passive: true });
  D.addEventListener("touchend", function () {
    if (!sw) return; var n = sw.n, s = sw; sw = null; n.style.transition = ""; n.style.opacity = "";
    if (Math.abs(s.dx) > 80 || s.dy < -40) { n.style.transform = Math.abs(s.dx) > 80 ? "translateX(" + (s.dx > 0 ? 120 : -120) + "%)" : "translateY(-120%)"; ntfDismiss(n); n._sw = Date.now(); }
    else n.style.transform = "";
  });
  D.addEventListener("click", function (e) { var n = e.target.closest && e.target.closest("[data-pgn-ntf]"); if (!n || (n._sw && Date.now() - n._sw < 400)) return; badgeOpen(n); });
  D.addEventListener("keydown", function (e) { var n = e.target.closest && e.target.closest("[data-pgn-ntf]"); if (n && (e.key === "Enter" || e.key === " ")) { e.preventDefault(); badgeOpen(n); } });

  /* после «Я на месте» в бейдже — сразу отмечаем приход в открытом заказе */
  function autoArrive() {
    var id; try { id = sessionStorage.getItem("pgn_arrive"); } catch (e) {}
    if (!id) return;
    var f = qa("form").filter(function (x) { return x.elements && x.elements.order && x.elements.order.value === id && $(".pgc-arrive", x); })[0];
    if (f) { try { sessionStorage.removeItem("pgn_arrive"); } catch (e) {} setTimeout(function () { var b = $(".pgc-arrive", f); if (b && !b.disabled) b.click(); }, 250); }
  }

  /* ---------- «Завершить можно в …» ---------- */
  function lockTick() {
    qa("[data-pgn-lock]").forEach(function (el) {
      var left = +el.getAttribute("data-pgn-lock") - Date.now() / 1000, o = $("[data-pgn-left]", el);
      if (left <= 0) { if (!el._r) { el._r = 1; toast("Время прогулки прошло — можно завершать"); setTimeout(function () { location.reload(); }, 800); } return; }
      var m = Math.floor(left / 60), s = Math.floor(left % 60);
      var txt = (m >= 60 ? Math.floor(m / 60) + " ч " + (m % 60) + " мин" : m + " мин " + (s < 10 ? "0" : "") + s + " с");
      /* 42.1: меняем только текст (без пересборки элемента) — приложение не «дёргается» каждую секунду */
      if (o) { if (o.firstChild && o.firstChild.nodeType === 3 && !o.firstChild.nextSibling) { if (o.firstChild.nodeValue !== txt) o.firstChild.nodeValue = txt; } else o.textContent = txt; }
    });
  }

  /* ---------- зона прогулки ---------- */
  function inPoly(p, poly) {
    var inside = false;
    for (var i = 0, j = poly.length - 1; i < poly.length; j = i++) {
      var yi = poly[i][0], xi = poly[i][1], yj = poly[j][0], xj = poly[j][1];
      if (((yi > p[0]) !== (yj > p[0])) && (p[1] < (xj - xi) * (p[0] - yi) / ((yj - yi) || 1e-12) + xi)) inside = !inside;
    }
    return inside;
  }
  /* расстояние до ближайшей границы, в метрах */
  function edgeDist(p, poly) {
    var kx = 111320 * Math.cos(p[0] * Math.PI / 180), ky = 110540, best = Infinity;
    for (var i = 0, j = poly.length - 1; i < poly.length; j = i++) {
      var ax = (poly[j][1] - p[1]) * kx, ay = (poly[j][0] - p[0]) * ky, bx = (poly[i][1] - p[1]) * kx, by = (poly[i][0] - p[0]) * ky;
      var dx = bx - ax, dy = by - ay, l = dx * dx + dy * dy, t = l ? Math.max(0, Math.min(1, -(ax * dx + ay * dy) / l)) : 0;
      var cx = ax + t * dx, cy = ay + t * dy; best = Math.min(best, Math.sqrt(cx * cx + cy * cy));
    }
    return best;
  }
  var alertEl = null, alertT = 0;
  function alertShow(t, warn) {
    if (!alertEl) { alertEl = D.createElement("div"); D.body.appendChild(alertEl); }
    alertEl.className = "pgn-alert" + (warn ? " warn" : ""); alertEl.textContent = t; alertEl.hidden = false;
    clearTimeout(alertT); alertT = setTimeout(function () { alertEl.hidden = true; }, 4500);
  }
  function initZone(el) {
    if (el._i) return; el._i = 1;
    var poly = []; try { poly = JSON.parse(el.getAttribute("data-pgz")) || []; } catch (e) {}
    if (poly.length < 3) return;
    var card = el.closest(".pgn-zone"), st = $("[data-pgz-st]", card), state = "", lastPost = 0, oid = el.getAttribute("data-order");
    leaflet(el).then(function (L) {
      var m = L.map(el, { zoomControl: false, attributionControl: false });
      tiles(L, m);
      var pg = L.polygon(poly, { color: "#2F6FED", weight: 3, fillColor: "#2F6FED", fillOpacity: .16 }).addTo(m);
      m.fitBounds(pg.getBounds(), { padding: [16, 16] });
      var me = null;
      if (!navigator.geolocation) return;
      el._w = navigator.geolocation.watchPosition(function (p) {
        if (!D.body.contains(el)) { navigator.geolocation.clearWatch(el._w); return; }
        var pt = [p.coords.latitude, p.coords.longitude], inside = inPoly(pt, poly), d = edgeDist(pt, poly), ns;
        if (!me) me = L.marker(pt, { icon: L.divIcon({ className: "", html: '<div class="pgn-me"></div>', iconSize: [0, 0] }) }).addTo(m); else me.setLatLng(pt);
        ns = !inside ? "out" : d < 30 ? "warn" : "ok";
        card.classList.toggle("out", ns === "out"); card.classList.toggle("warn", ns === "warn");
        if (st) st.textContent = ns === "out" ? "Вы вне зоны!" : ns === "warn" ? "Граница рядом — " + Math.round(d) + " м" : "Вы в зоне";
        if (ns !== state) {
          if (ns === "out") { alertShow("Вы вышли из зоны прогулки. Вернитесь в зону — хозяину пришло сообщение."); if (navigator.vibrate) try { navigator.vibrate([200, 100, 200]); } catch (e) {} }
          else if (ns === "warn") { alertShow("Вы приближаетесь к границе зоны прогулки", true); if (navigator.vibrate) try { navigator.vibrate(80); } catch (e) {} }
          state = ns;
        }
        if (ns === "out" && Date.now() - lastPost > 60000) {
          lastPost = Date.now(); var c = cfg(), fd = new FormData();
          fd.append("action", "petgo_zone"); fd.append("n", c.no || ""); fd.append("order", oid); fd.append("lat", pt[0]); fd.append("lng", pt[1]);
          fetch(c.aj, { method: "POST", body: fd, credentials: "same-origin" }).catch(function () {});
        }
      }, function () { if (st) st.textContent = "Нет геолокации"; }, { enableHighAccuracy: true, maximumAge: 5000, timeout: 20000 });
    }).catch(function () {});
  }

  /* ---------- подключение ---------- */
  function init() {
    qa("[data-pgn-map]").forEach(initPick);
    qa("[data-pgz]").forEach(initZone);
    ntfTick(); lockTick(); autoArrive();
  }
  var mt = 0;
  /* 42.1: перезапуск только когда появились новые элементы (а не на каждую смену текста) */
  new MutationObserver(function (recs) {
    for (var i = 0; i < recs.length; i++) for (var j = 0; j < recs[i].addedNodes.length; j++) {
      if (recs[i].addedNodes[j].nodeType === 1) { clearTimeout(mt); mt = setTimeout(init, 120); return; }
    }
  }).observe(D.body || D.documentElement, { childList: true, subtree: true });
  setInterval(function () { if (D.hidden) return; ntfTick(); lockTick(); }, 1000);
  if (D.readyState !== "loading") init(); else D.addEventListener("DOMContentLoaded", init);
})(window, document);
