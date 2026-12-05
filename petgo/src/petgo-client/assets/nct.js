/* PetGo 42.18 — договор няни: подпись только через eGov mobile (SIGEX, CMS_WITH_DATA) */
(function () {
  "use strict";
  var D = document, S = { run: 0 };
  function $(s, r) { return (r || D).querySelector(s); }
  function esc(s) { return String(s == null ? "" : s).replace(/[&<>"']/g, function (c) { return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]; }); }
  function mob() { return !!(window.matchMedia && matchMedia("(pointer: coarse)").matches) && /Android|iPhone|iPad|iPod|Mobile/i.test(navigator.userAgent || ""); }
  function rj(r) { if (!r.ok) { var e = new Error("http"); e.status = r.status; throw e; } return r.json(); }
  function err(f, m, field) {
    var e = $("[data-nct-err]", f);
    if (e) { e.textContent = m || ""; e.hidden = !m; }
    [].forEach.call(f.querySelectorAll(".bad"), function (x) { x.classList.remove("bad"); });
    if (field && f.elements[field]) { var el = f.elements[field]; (el.closest("label") || el).classList.add("bad"); try { el.focus(); } catch (x) {} }
  }
  function busy(b, on) { if (b) { b.disabled = !!on; b.classList.toggle("busy", !!on); } }
  function post(f, data) {
    var fd = new FormData();
    fd.append("action", "petgo_nct"); fd.append("n", f.getAttribute("data-n"));
    Object.keys(data).forEach(function (k) { fd.append(k, data[k]); });
    return fetch(f.getAttribute("data-aj"), { method: "POST", body: fd, credentials: "same-origin" }).then(rj);
  }
  function retry(fn, run) {
    var n = 0, t0 = Date.now();
    return new Promise(function (ok, bad) {
      (function go() {
        if (run !== S.run) return;
        fn().then(ok).catch(function (e) {
          var st = e && e.status;
          if (run !== S.run) return;
          if ((st && st < 500 && st !== 408 && st !== 429) || ++n > 40 || Date.now() - t0 > 15 * 60000) { bad(e); return; }
          setTimeout(go, D.hidden ? 2500 : 1500);
        });
      })();
    });
  }
  function vals(f) {
    var g = function (n) { return f.elements[n] ? f.elements[n].value.replace(/\s+/g, " ").trim() : ""; };
    return { name: g("name"), iin: g("iin").replace(/\D/g, ""), addr: g("addr"), bank: g("bank"), agree: f.elements.agree && f.elements.agree.checked ? "1" : "0" };
  }
  function back(f, w, m) {
    S.run++;
    w.hidden = true; w.innerHTML = ""; f.hidden = false;
    busy($("[data-nct-sign]", f), false);
    err(f, m || "");
  }
  function sign(b) {
    var f = b.closest("[data-nct-form]"); if (!f) return;
    var w = $("[data-nct-wait]"), v = vals(f), m = mob();
    err(f, "");
    if (v.name.length < 5 || v.name.indexOf(" ") < 0 || /\d/.test(v.name)) { err(f, "Укажите фамилию, имя и отчество, как в удостоверении.", "name"); return; }
    if (!/^\d{12}$/.test(v.iin)) { err(f, "Проверьте ИИН: 12 цифр.", "iin"); return; }
    if (v.addr.length < 5) { err(f, "Укажите адрес проживания.", "addr"); return; }
    if (v.agree !== "1") { err(f, "Отметьте, что прочитали договор и согласны с ним.", "agree"); return; }
    var run = ++S.run;
    busy(b, true);
    v.op = "doc";
    post(f, v).then(function (j) {
      if (!j.ok) { var e = new Error("doc"); e.msg = j.msg; e.field = j.field; throw e; }
      return fetch(j.sigex + "/api/egovQr", { method: "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify({ description: j.title.ru }), cache: "no-store" }).then(rj).then(function (q) {
        if (!q || q.message || !q.dataURL || !q.signURL) { var e = new Error("sigex"); throw e; }
        return { doc: j, q: q };
      });
    }).then(function (r) {
      if (run !== S.run) return;
      wait(f, w, r.q, r.doc, m);
    }).catch(function (e) {
      if (run !== S.run) return;
      busy(b, false);
      err(f, e && e.message === "doc" ? e.msg : "eGov сейчас не отвечает. Попробуйте ещё раз через минуту.", e && e.field);
    });
  }
  function wait(f, w, q, doc, m) {
    var run = ++S.run;
    var qr = '<div class="pgnct-qr"><img src="data:image/gif;base64,' + esc(q.qrCode || "") + '" alt="QR-код для eGov mobile"></div>';
    w.innerHTML = '<div class="pgnct-w">' + (m
      ? '<b>Подпишите в eGov mobile</b><p class="mu">Откроется eGov mobile с договором. Подпишите его и вернитесь сюда — договор сохранится сам.</p><a class="pgc-btn wide lg" data-ext href="' + esc(q.eGovMobileLaunchLink || "#") + '">Открыть eGov mobile</a>' + (q.eGovBusinessLaunchLink ? '<a class="pgc-btn wide sec" data-ext href="' + esc(q.eGovBusinessLaunchLink) + '">Открыть eGov Business</a>' : "") + '<details class="pgnct-alt"><summary>Подписать с другого телефона</summary>' + qr + "</details>"
      : qr + '<b>Отсканируйте QR-код в eGov mobile</b><ol class="pgnct-steps"><li>Откройте eGov mobile на телефоне</li><li>Нажмите значок QR-сканера</li><li>Наведите камеру на код и подпишите договор</li></ol>') +
      '<p class="pgnct-st"><i class="pgnct-spin" aria-hidden="true"></i><span data-nct-st>Ждём подпись…</span></p><button type="button" class="pgc-btn sec wide" data-nct-cancel>Отмена</button></div>';
    f.hidden = true; w.hidden = false;
    try { w.scrollIntoView({ block: "start" }); } catch (x) {}
    var st = $("[data-nct-st]", w);
    var body = JSON.stringify({ signMethod: "CMS_WITH_DATA", version: 1, documentsToSign: [{ id: 1, nameRu: doc.title.ru, nameKz: doc.title.kk, nameEn: doc.title.en, meta: doc.meta, document: { file: { mime: "@file/pdf", data: doc.b64 } } }] });
    retry(function () { return fetch(q.dataURL, { method: "POST", headers: { "Content-Type": "application/json" }, body: body, cache: "no-store" }).then(rj); }, run).then(function (r) {
      if (run !== S.run) return;
      if (r && r.message) throw new Error("sigex");
      st.textContent = "Договор открыт в eGov mobile — подпишите его там";
      return retry(function () { return fetch(q.signURL, { cache: "no-store" }).then(rj); }, run);
    }).then(function (r) {
      if (run !== S.run || !r) return;
      if (r.status === "CANCELED") { var e1 = new Error("x"); e1.msg = "Подпись отменена в eGov mobile."; throw e1; }
      var x = r.documentsToSign && r.documentsToSign[0], cms = x && x.document && x.document.file && x.document.file.data;
      if (!cms) { var e2 = new Error("x"); e2.msg = "Подпись не получена. Попробуйте ещё раз."; throw e2; }
      st.textContent = "Проверяем подпись…";
      return post(f, { op: "sign", cms: cms }).then(function (j) {
        if (run !== S.run) return;
        if (!j.ok) { var e3 = new Error("x"); e3.msg = j.msg; throw e3; }
        if (navigator.vibrate) try { navigator.vibrate(30); } catch (z) {}
        location.href = j.go;
      });
    }).catch(function (e) {
      if (run !== S.run) return;
      back(f, w, e && e.msg ? e.msg : "Связь с eGov прервалась. Нажмите «Подписать через eGov» ещё раз.");
    });
    if (m && q.eGovMobileLaunchLink) setTimeout(function () { if (run === S.run) location.href = q.eGovMobileLaunchLink; }, 260);
  }
  D.addEventListener("click", function (e) {
    var t = e.target.closest && e.target.closest("[data-nct-sign],[data-nct-cancel]");
    if (!t) return;
    e.preventDefault();
    if (t.hasAttribute("data-nct-sign")) { sign(t); return; }
    var f = $("[data-nct-form]"), w = $("[data-nct-wait]");
    if (f && w) back(f, w, "");
  });
  D.addEventListener("input", function (e) {
    var t = e.target;
    if (t && t.name === "iin" && t.closest && t.closest("[data-nct-form]")) { var v = t.value.replace(/\D/g, "").slice(0, 12); if (v !== t.value) t.value = v; }
  });
})();
