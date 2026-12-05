/* PetGo 42.1 — сайт и приложения ведут себя как приложение:
   1) экран нельзя приблизить или отдалить жестом (двумя пальцами, двойным касанием, Ctrl+колесо);
      карта и редактор фото по-прежнему приближаются — у них свои жесты;
   2) на телефоне нет «наведения»: эффекты кнопок только при нажатии, а не когда листаешь страницу;
   3) на сайте (не в кабинетах) текст нельзя выделить и скопировать. */
(function (W, D) {
  "use strict";
  if (W.PGTouch) return;
  W.PGTouch = 1;
  var R = D.documentElement;

  /* ---------- 1. без зума ---------- */
  var css = D.createElement("style");
  css.textContent = "html{-webkit-text-size-adjust:100%;text-size-adjust:100%;touch-action:manipulation}" +
    "a,button,input,select,textarea,label,summary,[role=button],[data-sheet]{-webkit-tap-highlight-color:transparent;touch-action:manipulation}" +
    /* сайт: текст не выделяется, долгое нажатие не открывает меню «Скопировать»; поля ввода — как обычно */
    "html.pg-html .pg,html.pg-html .pg-layer{-webkit-user-select:none;user-select:none;-webkit-touch-callout:none}" +
    "html.pg-html .pg input,html.pg-html .pg textarea,html.pg-html .pg-layer input,html.pg-html .pg-layer textarea,html.pg-html [contenteditable]{-webkit-user-select:text;user-select:text;-webkit-touch-callout:default}" +
    "html.pg-html img{-webkit-user-drag:none}";
  (D.head || R).appendChild(css);
  function stop(e) { if (e.cancelable) e.preventDefault(); }
  /* iOS Safari не слушает user-scalable=no — запрещаем жест сами */
  D.addEventListener("gesturestart", stop, { passive: false });
  D.addEventListener("gesturechange", stop, { passive: false });
  D.addEventListener("gestureend", stop, { passive: false });
  /* два пальца на странице: страницу не масштабируем (карта и фоторедактор получают касания как раньше) */
  D.addEventListener("touchmove", function (e) {
    if (e.touches && e.touches.length > 1 && !(e.target.closest && e.target.closest(".leaflet-container,.pgcrop,[data-zoom-ok]"))) stop(e);
  }, { passive: false });
  /* двойное касание: не приближает благодаря touch-action:manipulation (выше) */
  /* компьютер: Ctrl + колесо / Ctrl + «+» «−» «0» */
  W.addEventListener("wheel", function (e) { if (e.ctrlKey && !(e.target.closest && e.target.closest(".leaflet-container,.pgcrop"))) stop(e); }, { passive: false });
  W.addEventListener("keydown", function (e) { if ((e.ctrlKey || e.metaKey) && /^(=|\+|-|_|0)$/.test(e.key)) stop(e); });

  /* сайт: без меню «Скопировать» и перетаскивания картинок */
  if (R.classList.contains("pg-html")) {
    D.addEventListener("contextmenu", function (e) { if (!(e.target.closest && e.target.closest("input,textarea,[contenteditable]"))) stop(e); });
    D.addEventListener("copy", function (e) { if (!(e.target.closest && e.target.closest("input,textarea,[contenteditable]"))) stop(e); });
    D.addEventListener("dragstart", function (e) { if (e.target.tagName === "IMG") stop(e); });
  }

  /* ---------- 2. без «наведения» на сенсорных экранах ---------- */
  if (!(W.matchMedia && W.matchMedia("(hover: none)").matches)) return;
  R.classList.add("pg-touch");
  var done = typeof WeakSet === "function" ? new WeakSet() : null;
  function strip(list) {
    for (var i = list.length - 1; i >= 0; i--) {
      var r = list[i];
      if (r.cssRules && !r.selectorText) { try { strip(r.cssRules); } catch (e) {} continue; }
      var sel = r.selectorText;
      if (!sel || sel.indexOf(":hover") < 0) continue;
      var keep = sel.split(/,(?![^(]*\))/).filter(function (x) { return x.indexOf(":hover") < 0; });
      try {
        if (keep.length) r.selectorText = keep.join(",");
        else (r.parentRule || r.parentStyleSheet).deleteRule(i);
      } catch (e) {}
    }
  }
  function clean() {
    for (var i = 0; i < D.styleSheets.length; i++) {
      var s = D.styleSheets[i];
      if (done && done.has(s)) continue;
      var rules = null;
      try { rules = s.cssRules; } catch (e) { continue; } /* чужой домен (например, карта) — не трогаем */
      if (!rules) continue;
      if (done) done.add(s);
      strip(rules);
    }
  }
  clean();
  D.addEventListener("DOMContentLoaded", clean);
  W.addEventListener("load", clean);
  /* стили, которые подключаются позже (окна, карта, чат) */
  if (W.MutationObserver) {
    var t = 0;
    new MutationObserver(function (recs) {
      for (var i = 0; i < recs.length; i++) for (var j = 0; j < recs[i].addedNodes.length; j++) {
        var n = recs[i].addedNodes[j];
        if (n.nodeName === "STYLE" || n.nodeName === "LINK") { clearTimeout(t); t = setTimeout(clean, 50); if (n.nodeName === "LINK") n.addEventListener("load", clean); return; }
      }
    }).observe(D.head || R, { childList: true });
  }
})(window, document);
