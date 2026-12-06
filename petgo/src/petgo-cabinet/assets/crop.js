/* PetGo 42 — редактор фото перед загрузкой, как в WhatsApp: приблизить двумя пальцами (или ползунком),
   передвинуть пальцем, повернуть, «Готово» — загружается уже обрезанное фото.
   Работает сам для любого поля выбора фото (input type=file с accept="image…").
   Только для полей с data-crop="4:5" | "1:1" | "free" | "site" (1:1 — круг, как аватар). */
(function () {
  "use strict";
  if (window.PGCrop) return;
  var BUSY = false;

  function css() {
    if (document.getElementById("pgcrop-css")) return;
    var s = document.createElement("style");
    s.id = "pgcrop-css";
    s.textContent =
      ".pgcrop{position:fixed;inset:0;z-index:2147483600;background:#0b0f0e;color:#fff;display:flex;flex-direction:column;font:16px/1.3 -apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;touch-action:none;user-select:none;-webkit-user-select:none}" +
      ".pgcrop-top{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:calc(env(safe-area-inset-top) + 10px) 14px 10px}" +
      ".pgcrop-top b{font-size:17px;font-weight:600}" +
      ".pgcrop button{font:inherit;border:0;cursor:pointer;-webkit-tap-highlight-color:transparent}" +
      ".pgcrop-x{background:none;color:#fff;padding:8px 6px;font-size:16px}" +
      ".pgcrop-ok{background:#1fb985;color:#fff;font-weight:600;padding:9px 18px;border-radius:999px}" +
      ".pgcrop-st{position:relative;flex:1;overflow:hidden}" +
      ".pgcrop-st img{position:absolute;left:0;top:0;transform-origin:0 0;max-width:none;pointer-events:none;will-change:transform}" +
      ".pgcrop-fr{position:absolute;box-shadow:0 0 0 9999px rgba(0,0,0,.62);border:2px solid rgba(255,255,255,.9);pointer-events:none}" +
      ".pgcrop-fr.round{border-radius:50%}" +
      ".pgcrop-fr i{position:absolute;inset:0;background:linear-gradient(to right,transparent 33.2%,rgba(255,255,255,.35) 33.3%,rgba(255,255,255,.35) 33.6%,transparent 33.7%,transparent 66.4%,rgba(255,255,255,.35) 66.5%,rgba(255,255,255,.35) 66.8%,transparent 66.9%),linear-gradient(to bottom,transparent 33.2%,rgba(255,255,255,.35) 33.3%,rgba(255,255,255,.35) 33.6%,transparent 33.7%,transparent 66.4%,rgba(255,255,255,.35) 66.5%,rgba(255,255,255,.35) 66.8%,transparent 66.9%);opacity:0;transition:opacity .15s}" +
      ".pgcrop.mv .pgcrop-fr i{opacity:1}.pgcrop-fr.round i{border-radius:50%}" +
      ".pgcrop-bot{padding:12px 18px calc(env(safe-area-inset-bottom) + 14px);display:flex;flex-direction:column;gap:12px}" +
      ".pgcrop-zr{display:flex;align-items:center;gap:12px}" +
      ".pgcrop-zr span{font-size:20px;opacity:.8;width:20px;text-align:center}" +
      ".pgcrop-zr input{flex:1;accent-color:#1fb985;height:28px}" +
      ".pgcrop-row{display:flex;gap:8px;justify-content:center;flex-wrap:wrap}" +
      ".pgcrop-row button{background:rgba(255,255,255,.12);color:#fff;padding:9px 14px;border-radius:999px;font-size:14.5px}" +
      ".pgcrop-row button.on{background:#fff;color:#0b0f0e}" +
      ".pgcrop-hint{text-align:center;font-size:13.5px;opacity:.7}";
    document.head.appendChild(s);
  }

  function ratioOf(v) {
    if (v === "free") return 0;
    var m = /^(\d+(?:\.\d+)?)[:\/](\d+(?:\.\d+)?)$/.exec(v || "");
    return m ? (+m[1] / +m[2]) : 1;
  }

  /* открыть редактор: file → cb(blob|null) */
  function open(file, opt, cb) {
    css();
    opt = opt || {};
    var url = URL.createObjectURL(file);
    var img = new Image();
    img.onerror = function () { URL.revokeObjectURL(url); cb(null, true); };
    img.onload = function () { build(img, url, file, opt, cb); };
    img.src = url;
  }

  function build(img, url, file, opt, cb) {
    var ratios = opt.ratios || null, ratio = ratioOf(opt.ratio || "1:1"), round = !!opt.round;
    var rot = 0;
    var W = document.createElement("div");
    W.className = "pgcrop";
    W.setAttribute("role", "dialog");
    W.innerHTML = '<div class="pgcrop-top"><button type="button" class="pgcrop-x">Отмена</button><b>' + (opt.title || "Изменить фото") + '</b><button type="button" class="pgcrop-ok">Готово</button></div>' +
      '<div class="pgcrop-st"></div><div class="pgcrop-bot"><div class="pgcrop-zr"><span>−</span><input type="range" min="0" max="1000" value="0" aria-label="Приблизить"><span>+</span></div>' +
      '<div class="pgcrop-row"></div><div class="pgcrop-hint">Двумя пальцами — приблизить, одним — передвинуть</div></div>';
    var st = W.querySelector(".pgcrop-st"), zr = W.querySelector("input[type=range]"), row = W.querySelector(".pgcrop-row");
    st.appendChild(img);
    var fr = document.createElement("div");
    fr.className = "pgcrop-fr" + (round ? " round" : "");
    fr.appendChild(document.createElement("i"));
    st.appendChild(fr);
    document.body.appendChild(W);
    var prevOv = document.documentElement.style.overflow;
    document.documentElement.style.overflow = "hidden";

    /* состояние: масштаб s, сдвиг x,y (в пикселях экрана), рамка F */
    var s = 1, x = 0, y = 0, smin = 1, F = { x: 0, y: 0, w: 0, h: 0 };
    function iw() { return rot % 180 ? img.naturalHeight : img.naturalWidth; }
    function ih() { return rot % 180 ? img.naturalWidth : img.naturalHeight; }
    function layout(keep) {
      var r = st.getBoundingClientRect(), pad = 20, aw = r.width - pad * 2, ah = r.height - pad * 2;
      var rr = ratio || iw() / ih();
      var w = aw, h = w / rr;
      if (h > ah) { h = ah; w = h * rr; }
      F = { x: (r.width - w) / 2, y: (r.height - h) / 2, w: w, h: h };
      fr.style.cssText = "left:" + F.x + "px;top:" + F.y + "px;width:" + F.w + "px;height:" + F.h + "px";
      smin = Math.max(F.w / iw(), F.h / ih());
      if (!keep || s < smin) { s = smin; x = F.x + (F.w - iw() * s) / 2; y = F.y + (F.h - ih() * s) / 2; }
      clamp(); draw();
    }
    function clamp() {
      var smax = smin * 6;
      if (s < smin) s = smin;
      if (s > smax) s = smax;
      var w = iw() * s, h = ih() * s;
      if (x > F.x) x = F.x;
      if (y > F.y) y = F.y;
      if (x + w < F.x + F.w) x = F.x + F.w - w;
      if (y + h < F.y + F.h) y = F.y + F.h - h;
    }
    function draw() {
      /* картинка рисуется повернутой: поворот вокруг своего угла и сдвиг */
      var t = "translate(" + x + "px," + y + "px) scale(" + s + ")";
      if (rot === 90) t += " translate(" + img.naturalHeight + "px,0) rotate(90deg)";
      else if (rot === 180) t += " translate(" + img.naturalWidth + "px," + img.naturalHeight + "px) rotate(180deg)";
      else if (rot === 270) t += " translate(0," + img.naturalWidth + "px) rotate(270deg)";
      img.style.transform = t;
      zr.value = Math.round(Math.log(s / smin) / Math.log(6) * 1000);
    }
    function zoomAt(ns, cx, cy) {
      var k = ns / s;
      x = cx - (cx - x) * k;
      y = cy - (cy - y) * k;
      s = ns;
      clamp(); draw();
    }
    zr.addEventListener("input", function () {
      zoomAt(smin * Math.pow(6, zr.value / 1000), F.x + F.w / 2, F.y + F.h / 2);
    });

    /* пальцы и мышь */
    var P = {}, last = null;
    function pts() { return Object.keys(P).map(function (k) { return P[k]; }); }
    function snap() {
      var a = pts();
      if (!a.length) { last = null; return; }
      var cx = 0, cy = 0;
      a.forEach(function (p) { cx += p.x; cy += p.y; });
      cx /= a.length; cy /= a.length;
      last = { cx: cx, cy: cy, d: a.length > 1 ? Math.hypot(a[0].x - a[1].x, a[0].y - a[1].y) : 0 };
    }
    function local(e) { var r = st.getBoundingClientRect(); return { x: e.clientX - r.left, y: e.clientY - r.top }; }
    st.addEventListener("pointerdown", function (e) {
      st.setPointerCapture && st.setPointerCapture(e.pointerId);
      P[e.pointerId] = local(e);
      W.classList.add("mv");
      snap();
    });
    st.addEventListener("pointermove", function (e) {
      if (!P[e.pointerId] || !last) return;
      P[e.pointerId] = local(e);
      var a = pts(), cx = 0, cy = 0;
      a.forEach(function (p) { cx += p.x; cy += p.y; });
      cx /= a.length; cy /= a.length;
      x += cx - last.cx; y += cy - last.cy;
      if (a.length > 1 && last.d) {
        var d = Math.hypot(a[0].x - a[1].x, a[0].y - a[1].y);
        var k = d / last.d, ns = s * k;
        x = cx - (cx - x) * k; y = cy - (cy - y) * k; s = ns;
      }
      clamp(); draw();
      snap();
    });
    function up(e) { delete P[e.pointerId]; snap(); if (!pts().length) W.classList.remove("mv"); }
    st.addEventListener("pointerup", up);
    st.addEventListener("pointercancel", up);
    st.addEventListener("wheel", function (e) {
      e.preventDefault();
      var p = local(e);
      zoomAt(s * Math.exp(-e.deltaY / 400), p.x, p.y);
    }, { passive: false });
    /* двойное касание — приблизить / вернуть */
    var lastTap = 0;
    st.addEventListener("pointerup", function (e) {
      var t = Date.now();
      if (t - lastTap < 280) { var p = local(e); zoomAt(s > smin * 1.4 ? smin : s * 2, p.x, p.y); t = 0; }
      lastTap = t;
    });

    /* кнопки под фото: поворот и формат */
    function btn(txt, on, fn) {
      var b = document.createElement("button");
      b.type = "button"; b.textContent = txt;
      if (on) b.className = "on";
      b.addEventListener("click", function () { fn(b); });
      row.appendChild(b);
      return b;
    }
    btn("⟳ Повернуть", false, function () { rot = (rot + 90) % 360; layout(false); });
    if (ratios) {
      var bs = [];
      ratios.forEach(function (r) {
        bs.push(btn(r[0], ratioOf(r[1]) === ratio, function (b) {
          bs.forEach(function (z) { z.className = ""; });
          b.className = "on";
          ratio = ratioOf(r[1]);
          layout(false);
        }));
      });
    }

    function close(blob) {
      window.removeEventListener("resize", onR);
      document.documentElement.style.overflow = prevOv;
      W.remove();
      URL.revokeObjectURL(url);
      cb(blob);
    }
    function onR() { layout(true); }
    window.addEventListener("resize", onR);
    W.querySelector(".pgcrop-x").addEventListener("click", function () { close(null); });
    W.querySelector(".pgcrop-ok").addEventListener("click", function () {
      /* рамка → пиксели исходного (повернутого) фото */
      var sx = (F.x - x) / s, sy = (F.y - y) / s, sw = F.w / s, sh = F.h / s;
      var max = opt.max || 1600, k = Math.min(1, max / Math.max(sw, sh));
      var c = document.createElement("canvas");
      c.width = Math.max(1, Math.round(sw * k)); c.height = Math.max(1, Math.round(sh * k));
      var g = c.getContext("2d");
      g.imageSmoothingQuality = "high";
      g.scale(k, k);
      g.translate(-sx, -sy);
      if (rot === 90) { g.translate(img.naturalHeight, 0); g.rotate(Math.PI / 2); }
      else if (rot === 180) { g.translate(img.naturalWidth, img.naturalHeight); g.rotate(Math.PI); }
      else if (rot === 270) { g.translate(0, img.naturalWidth); g.rotate(-Math.PI / 2); }
      g.drawImage(img, 0, 0);
      c.toBlob(function (b) { close(b); }, "image/jpeg", 0.88);
    });
    requestAnimationFrame(function () { layout(false); });
  }

  /* любое поле выбора фото: сначала редактор, потом — как обычно (превью, загрузка) */
  function optsFor(inp) {
    var v = inp.getAttribute("data-crop");
    if (v === "site") return { ratio: "free", ratios: [["Оригинал", "free"], ["1:1", "1:1"], ["4:5", "4:5"], ["16:9", "16:9"]], title: "Фото для сайта", max: 2200 };
    if (v === "4:5" || v === "sq") return { ratio: "1:1", title: "Фото сотрудника", max: 1500 };
    if (v === "free") return { ratio: "free", ratios: [["Оригинал", "free"], ["1:1", "1:1"], ["4:5", "4:5"]] };
    return { ratio: v || "1:1", round: !v || v === "1:1" };
  }
  document.addEventListener("change", function (e) {
    var inp = e.target;
    if (BUSY || !inp || inp.tagName !== "INPUT" || inp.type !== "file" || inp.multiple || !inp.hasAttribute("data-crop")) return;
    if (!/image/.test(inp.getAttribute("accept") || "")) return;
    var f = inp.files && inp.files[0];
    if (!f || !/^image\/(jpe?g|png|webp|heic|heif)$/i.test(f.type) || typeof DataTransfer === "undefined") return;
    e.stopImmediatePropagation();
    e.preventDefault();
    open(f, optsFor(inp), function (blob, bad) {
      if (!blob && !bad) { inp.value = ""; return; }
      if (blob) {
        try {
          var dt = new DataTransfer();
          dt.items.add(new File([blob], (f.name || "photo").replace(/\.[a-z0-9]+$/i, "") + ".jpg", { type: "image/jpeg" }));
          inp.files = dt.files;
        } catch (er) { /* старый браузер: загрузится исходное фото */ }
      }
      BUSY = true;
      inp.dispatchEvent(new Event("change", { bubbles: true }));
      inp.dispatchEvent(new Event("input", { bubbles: true }));
      BUSY = false;
    });
  }, true);

  window.PGCrop = { open: open };
})();
