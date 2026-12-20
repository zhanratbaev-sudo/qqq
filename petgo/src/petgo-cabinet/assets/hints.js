/* PetGo 42 — подсказки при первом открытии: человек впервые видит страницу или окно — внизу карточка
   «как это работает» с кнопкой «Понятно». Один раз на каждое место (запоминается в браузере).
   Места описаны в списку H ниже: селектор, заголовок, шаги. Повторно показать: PGHint.reset(). */
(function () {
  "use strict";
  if (window.PGHint) return;
  var D = document;
  var H = [
    { k: "book2", s: "[data-k-bookform] .pgk-step[data-step=\"1\"]", t: "Заказ по шагам", x: ["Выберите питомца, услугу, день и время.", "Нажмите «Далее» — для выгула можно отметить зону прогулки.", "Потом поставьте адрес на карте и нажмите «Заказать»."] },
    { k: "zone2", s: ".pgk-zw", t: "Зона прогулки", x: ["Найдите свой дом на карте (оранжевый кружок).", "Нажмите синюю кнопку с карандашом внизу карты.", "Обведите пальцем место, где можно гулять. Карта при этом не двигается."] },
    { k: "adr2", s: ".pgk-aw", t: "Ваш адрес на карте", x: ["Двигайте карту пальцем — красная булавка в центре должна стоять на вашем доме.", "Или напишите улицу и дом и нажмите «Найти».", "Ниже укажите подъезд, этаж и квартиру."] },
    { k: "nanny-prof", s: ".pgn-hero", t: "Ваша анкета зооняни", x: ["Нажмите «Фото, имя, телефон» — фото можно приблизить и обрезать, как в WhatsApp.", "Заполните график, адрес, вес собак, породы и «О себе» — клиенты видят это на сайте.", "Чем больше выполненных заказов и хороших отзывов — тем выше галочка ✓."] }
  ];
  function seen(k) { try { return !!localStorage.getItem("pghint_" + k); } catch (e) { return true; } }
  function mark(k) { try { localStorage.setItem("pghint_" + k, "1"); } catch (e) {} }
  function css() {
    if (D.getElementById("pghint-css")) return;
    var s = D.createElement("style");
    s.id = "pghint-css";
    s.textContent = ".pghint{position:fixed;z-index:2147483500;left:12px;right:12px;bottom:calc(env(safe-area-inset-bottom,0px) + 78px);max-width:460px;margin:0 auto;padding:16px 16px 14px;border-radius:20px;background:#fff;color:#16302c;box-shadow:0 14px 40px rgba(10,40,35,.28),0 0 0 1px rgba(2,76,70,.08);font:15px/1.4 -apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;animation:pghIn .22s cubic-bezier(.2,.8,.2,1)}" +
      "@keyframes pghIn{from{transform:translateY(16px);opacity:0}to{transform:none;opacity:1}}" +
      ".pghint b{display:flex;align-items:center;gap:8px;font-size:17px;margin-bottom:8px}.pghint b i{display:grid;place-items:center;width:26px;height:26px;border-radius:50%;background:#E1F2E9;color:#024C46;font-style:normal;font-size:15px}" +
      ".pghint ol{margin:0 0 12px;padding-left:22px}.pghint li{margin:4px 0}" +
      ".pghint button{display:block;width:100%;height:54px;border:0;border-radius:16px;background:#024C46;color:#fff;font-family:inherit;font-size:18px;font-weight:700;line-height:54px;letter-spacing:.01em;cursor:pointer;-webkit-tap-highlight-color:transparent}.pghint button:active{transform:scale(.98);background:#013a35}" +
      ".pgk-zed ~ .pghint,.pgk-adr ~ .pghint{bottom:calc(env(safe-area-inset-bottom,0px) + 86px)}";
    D.head.appendChild(s);
  }
  var open = null, queue = [];
  function show(h) {
    if (open) { if (queue.indexOf(h) < 0) queue.push(h); return; }
    css();
    var c = D.createElement("div");
    c.className = "pghint"; c.setAttribute("role", "dialog"); c.setAttribute("aria-live", "polite");
    var li = h.x.map(function (t) { return "<li>" + t.replace(/</g, "&lt;") + "</li>"; }).join("");
    c.innerHTML = "<b><i>?</i>" + h.t + "</b>" + (h.x.length > 1 ? "<ol>" + li + "</ol>" : "<p style=\"margin:0 0 12px\">" + h.x[0] + "</p>") + '<button type="button">Понятно</button>';
    c.querySelector("button").addEventListener("click", function () {
      mark(h.k); c.remove(); open = null;
      var n = queue.shift(); if (n && !seen(n.k)) setTimeout(function () { check(n); }, 300);
    });
    D.body.appendChild(c);
    open = c;
  }
  function vis(e) { if (!e || !e.getBoundingClientRect) return false; var r = e.getBoundingClientRect(); return r.width > 4 && r.height > 4 && !e.closest("[hidden]"); }
  function check(h) {
    if (seen(h.k)) return;
    var e = D.querySelector(h.s);
    if (vis(e)) show(h);
  }
  var t = 0;
  function scan() { clearTimeout(t); t = setTimeout(function () { H.forEach(check); }, 600); }
  function boot() {
    /* не мешаем первому знакомству в кабинете клиента: ждём, пока закроют экскурсию */
    if (D.querySelector(".pgk-tour")) { setTimeout(boot, 1500); return; }
    scan();
    /* 42.1: лёгкое наблюдение — только новые окна/страницы; когда все подсказки показаны — выключаем совсем */
    var mo = new MutationObserver(function (recs) {
      if (H.every(function (h) { return seen(h.k); })) { mo.disconnect(); return; }
      for (var i = 0; i < recs.length; i++) if (recs[i].addedNodes.length || recs[i].attributeName) { scan(); return; }
    });
    if (!H.every(function (h) { return seen(h.k); })) mo.observe(D.body, { childList: true, subtree: true, attributes: true, attributeFilter: ["hidden"] });
  }
  if (D.readyState === "loading") D.addEventListener("DOMContentLoaded", function () { setTimeout(boot, 900); }); else setTimeout(boot, 900);
  window.PGHint = {
    add: function (h) { H.push(h); scan(); },
    reset: function () { H.forEach(function (h) { try { localStorage.removeItem("pghint_" + h.k); } catch (e) {} }); scan(); }
  };
})();
