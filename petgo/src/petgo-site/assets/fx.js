/* ============================================================
   42.36 ЖИВОЙ САЙТ: скелетон при загрузке, появление сверху вниз, шапка при прокрутке,
   «волна» на кнопках от места нажатия, кружок в кнопке, пока идёт ответ.
   ============================================================ */
(function () {
  "use strict";
  var D = document, W = window;
  var reduce = W.matchMedia && matchMedia("(prefers-reduced-motion: reduce)").matches;
  function qa(s, el) { return Array.prototype.slice.call((el || D).querySelectorAll(s)); }

  /* ---------- скелетон: ждём картинки первого экрана, затем показываем страницу сверху вниз ---------- */
  function imgsOf(root) {
    var vh = innerHeight * 1.4, out = [];
    qa("img", root).forEach(function (i) {
      /* 42.38: скрытые фото (например, фото входа на телефоне) не ждём */
      if (i.classList.contains("pg-lqi") || !i.getClientRects().length) return;
      var r = i.getBoundingClientRect();
      if (r.top < vh && !(i.complete && i.naturalWidth)) out.push(i);
    });
    return out;
  }
  function waitImgs(root, ms) {
    return new Promise(function (done) {
      var list = imgsOf(root), left = list.length, fin = false;
      function end() { if (!fin) { fin = true; done(); } }
      if (!left) return end();
      setTimeout(end, ms || 3000);
      list.forEach(function (i) {
        function one() { if (--left <= 0) end(); }
        i.addEventListener("load", one, { once: true });
        i.addEventListener("error", one, { once: true });
      });
    });
  }
  /* 42.38: фото главного экрана появляется своей шторкой (ui.js), после текста */
  var PICK = "main > * , .pg-hero-glass h1, .pg-hero-glass .pg-sub, .pg-hero-cta .pg-row > *, .pg-hero41-facts li, .pg-sec-head, .pg-h, .pg-card, .pg-tl li, .pg-picker, .pg-rv-head > *, .pgk-auth-h, .pgk-list, .pgk-go, .pg-foot";
  function reveal(root) {
    root = root || D.getElementById("pg");
    if (!root || !root.classList.contains("pg-skel")) return;
    root.classList.remove("pg-skel");
    try { D.dispatchEvent(new CustomEvent("pg:reveal", { detail: root })); } catch (e) {}
    if (reduce) return;
    var vh = innerHeight, n = 0, picked = [];
    qa(PICK, root).forEach(function (el) {
      if (n > 26) return;
      var r = el.getBoundingClientRect();
      if (r.bottom < 0 || r.top > vh || !r.height) return;
      for (var k = 0; k < picked.length; k++) if (picked[k].contains(el) && picked[k] !== el && picked[k].tagName !== "MAIN") { if (picked[k].matches("main > *")) break; return; }
      picked.push(el);
      el.style.animationDelay = (n++ * 45) + "ms";
      el.classList.add("pg-fx-up");
      setTimeout(function () { el.classList.remove("pg-fx-up"); el.style.animationDelay = ""; }, 600 + n * 45);
    });
  }
  function skel(root) { root = root || D.getElementById("pg"); if (root) root.classList.add("pg-skel"); }
  W.PGSkel = { on: skel, reveal: reveal, wait: waitImgs };
  function first() {
    var root = D.getElementById("pg");
    if (!root || !root.classList.contains("pg-skel")) return;
    /* фото первого экрана создаются скриптом — даём ему кадр */
    requestAnimationFrame(function () { waitImgs(root, 2600).then(function () { reveal(root); }); });
  }
  if (D.readyState === "loading") D.addEventListener("DOMContentLoaded", first); else first();
  W.addEventListener("pageshow", function (e) { if (e.persisted) reveal(); });

  /* ---------- шапка: вниз — прячется, вверх — появляется ---------- */
  var layer = D.getElementById("pg-layer"), lastY = W.scrollY || 0, ticking = false;
  function onScroll() {
    ticking = false;
    var y = W.scrollY || 0, dy = y - lastY;
    if (!layer) return;
    if (y < 90) layer.classList.remove("nav-up");
    else if (dy > 6 && !layer.classList.contains("sheet-open") && !layer.classList.contains("ai-open")) layer.classList.add("nav-up");
    else if (dy < -6) layer.classList.remove("nav-up");
    if (Math.abs(dy) > 6) lastY = y;
  }
  W.addEventListener("scroll", function () { if (!ticking) { ticking = true; requestAnimationFrame(onScroll); } }, { passive: true });

  /* ---------- кнопки: волна света от места нажатия ---------- */
  var BTN = ".pg-btn, .pgk-btn, .pga-chip, .pg-svc4-tab, .pg-nn5-more";
  D.addEventListener("pointerdown", function (e) {
    var b = e.target.closest ? e.target.closest(BTN) : null;
    if (!b || reduce || b.disabled) return;
    var r = b.getBoundingClientRect(), x = e.clientX - r.left, y = e.clientY - r.top;
    var far = Math.max(Math.hypot(x, y), Math.hypot(r.width - x, y), Math.hypot(x, r.height - y), Math.hypot(r.width - x, r.height - y));
    var s = D.createElement("span");
    s.className = "pg-fx-rip";
    s.style.setProperty("--rx", x + "px");
    s.style.setProperty("--ry", y + "px");
    s.style.setProperty("--rs", Math.ceil(far / 5) + 1);
    b.appendChild(s);
    setTimeout(function () { if (s.parentNode) s.parentNode.removeChild(s); }, 700);
  }, { passive: true });

  /* ---------- кнопка отправки формы ждёт ответа — кружок внутри ---------- */
  D.addEventListener("submit", function (e) {
    var f = e.target, b = f && f.querySelector('button[type="submit"], .pg-btn-primary');
    /* 42.38: формы кабинета показывают свой кружок сами (и убирают его, когда пришёл ответ) */
    if (!b || f.classList.contains("pgk-form") || e.defaultPrevented && !f.classList.contains("pg-form")) return;
    b.classList.add("pg-fx-busy");
    setTimeout(function () { b.classList.remove("pg-fx-busy"); }, 8000);
  }, true);
  W.PGBusy = function (b, on) { if (b) b.classList.toggle("pg-fx-busy", !!on); };
})();

/* ---------- 42.37 тарифы: «День / Неделя»; на телефоне карточки листаются вбок ---------- */
(function () {
  "use strict";
  var D = document;
  function place(sec) {
    var on = sec.querySelector('.pg-pr-tab[aria-selected="true"]'), ind = sec.querySelector(".pg-pr-ind");
    if (!on || !ind) return;
    ind.style.width = on.offsetWidth + "px";
    ind.style.transform = "translateX(" + on.offsetLeft + "px)";
  }
  function all() { Array.prototype.forEach.call(D.querySelectorAll(".pg-pr"), place); }
  /* точки под карточками: какая карточка сейчас на экране */
  var tk = 0;
  D.addEventListener("scroll", function (e) {
    var g = e.target;
    if (tk || !g || !g.classList || !g.classList.contains("pg-pr-grid")) return;
    tk = requestAnimationFrame(function () {
      tk = 0;
      var sec = g.closest(".pg-pr"), dots = sec ? sec.querySelectorAll(".pg-pr-dots i") : [], max = g.scrollWidth - g.clientWidth;
      if (!dots.length || max <= 0) return;
      var i = Math.round(g.scrollLeft / max * (dots.length - 1));
      Array.prototype.forEach.call(dots, function (d, j) { d.classList.toggle("on", j === i); });
    });
  }, true);
  D.addEventListener("click", function (e) {
    var t = e.target.closest ? e.target.closest(".pg-pr-tab") : null;
    if (!t) return;
    var sec = t.closest(".pg-pr");
    Array.prototype.forEach.call(sec.querySelectorAll(".pg-pr-tab"), function (x) { x.setAttribute("aria-selected", x === t ? "true" : "false"); });
    sec.setAttribute("data-per", t.getAttribute("data-per"));
    place(sec);
  });
  window.addEventListener("resize", all);
  if (D.readyState === "loading") D.addEventListener("DOMContentLoaded", all); else all();
  /* после перехода без перезагрузки и после скелетона — пересчитать */
  var old = window.PGInitPage;
  window.PGInitPage = function () { if (old) old.apply(this, arguments); setTimeout(all, 0); };
  if (window.PGSkel) { var rv = window.PGSkel.reveal; window.PGSkel.reveal = function (r) { rv(r); all(); }; }
  if (D.fonts && D.fonts.ready) D.fonts.ready.then(all);
})();
