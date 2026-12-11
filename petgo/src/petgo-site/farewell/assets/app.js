/* Goodbye for now, Cha — a little hardcover book.
   Spread (two pages) on wide screens, one page at a time on phones.
   Pages can be turned by dragging, swiping, tapping, arrows or the keyboard.
   Photos open in a viewer with pinch / double-tap / wheel zoom and swipe between photos. */
(function () {
  'use strict';
  var cfg = { since: '2025-02-01', depart: '2026-12-11', back: '2027-01-11' };
  if (window.CHA_CONFIG) for (var ck in window.CHA_CONFIG) cfg[ck] = window.CHA_CONFIG[ck];
  try {
    var q = new URLSearchParams(location.search);
    ['since', 'depart', 'back'].forEach(function (k) { var v = q.get(k === 'back' ? 'return' : k); if (v && /^\d{4}-\d{2}-\d{2}$/.test(v)) cfg[k] = v; });
  } catch (e) {}
  var day = function (s) { var a = s.split('-').map(Number); return new Date(a[0], a[1] - 1, a[2]); };
  var $ = function (id) { return document.getElementById(id); };
  var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
  var FLIP = reduce ? 1 : 900;
  var heartSVG = '<svg viewBox="0 0 24 22"><path d="M12 21 C 3 14, 0 9, 3 4.5 C 5.5 1, 10 1.5, 12 5 C 14 1.5, 18.5 1, 21 4.5 C 24 9, 21 14, 12 21Z" fill="currentColor"/></svg>';
  var colors = ['#ce1126', '#ff6f91', '#fec50c', '#ffffff', '#00afca'];

  /* ---------- floating hearts ---------- */
  var hh = '';
  for (var h = 0; h < 16; h++) hh += '<span class="heart" style="left:' + (Math.random() * 100) + '%;--s:' + (12 + Math.random() * 22) + 'px;--c:' + colors[h % 5] + ';--t:' + (10 + Math.random() * 10) + 's;--d:' + (-Math.random() * 20) + 's">' + heartSVG + '</span>';
  $('hearts').innerHTML = hh;

  /* ---------- photos ---------- */
  var PHOTOS = [
    { src: 'img/photo1.jpg', cap: 'Terracotta, 2025' },
    { src: 'img/photo2.jpg', cap: 'Naryn, summer 2025' },
    { src: 'img/photo3.jpg', cap: 'Naryn, summer 2025' },
    { src: 'img/photo4.jpg', cap: 'Kaganat, November 2026' },
    { src: 'img/photo5.jpg', cap: 'Narxoz, November 2026' },
    { src: 'img/photo6.jpg', cap: 'Narxoz, November 2026' }
  ];
  var zoomIcon = '<i class="zoomi" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="10.5" cy="10.5" r="6.5" fill="none" stroke="currentColor" stroke-width="2.6"/><path d="M15.5 15.5 L21 21" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"/></svg></i>';
  var pol = function (i, label, cls) {
    var p = PHOTOS[i];
    return '<button class="pol ' + cls + '" data-i="' + i + '" aria-label="Open photo: ' + p.cap + '"><img src="' + p.src + '" alt="Nurzhan and Cha, ' + p.cap + '" decoding="async" draggable="false"><span>' + label + '</span>' + zoomIcon + '</button>';
  };
  var photoPage = function (place, when, pics, say, extra) {
    return '<div class="pc photo"><h2 class="title t-mid">' + place + '</h2><p class="when">' + when + '</p><div class="pics ' + (pics.length > 1 ? 'two' : 'one') + '">' +
      pics.map(function (n, k) { return pol(n, place, k ? 'tilt-r' : 'tilt-l'); }).join('') + '</div><p class="say">' + say + '</p>' + (extra || '') + '</div>';
  };
  var flags = '<div class="flags"><img src="img/flag-kz.svg" alt="Flag of Kazakhstan"><svg viewBox="0 0 120 30" aria-hidden="true"><path d="M4 22 Q60 -6 116 22" fill="none" stroke="currentColor" stroke-width="2" stroke-dasharray="2 6" stroke-linecap="round"/><path d="M52 8 l14 -1 q4 1 0 2 l-14 1z M58 7.5 l-5 -6 h2.5 l6 6z M58 9.5 l-5 6 h2.5 l6 -6z" fill="currentColor"/></svg><img src="img/flag-ph.svg" alt="Flag of the Philippines"></div>';
  var icon = {
    plane: '<svg viewBox="0 0 48 48"><path d="M6 27 L42 16 Q47 15 46 19 L12 35 L6 34 Z M19 23 L13 10 L18 9 L28 20Z M22 30 L26 40 L30 39 L30 27Z" fill="#1e66b4"/></svg>',
    home: '<svg viewBox="0 0 48 48"><path d="M24 6 L44 22 H38 V42 H28 V30 H20 V42 H10 V22 H4Z" fill="#00a3bf"/></svg>',
    tree: '<svg viewBox="0 0 48 48"><path d="M24 4 L34 18 H29 L38 30 H31 L40 40 H8 L17 30 H10 L19 18 H14Z M21 40 H27 V46 H21Z" fill="#2e8b57"/></svg>',
    heart: '<svg viewBox="0 0 48 48"><path d="M24 42 C 6 30, 2 18, 10 11 C 16 6, 22 9, 24 14 C 26 9, 32 6, 38 11 C 46 18, 42 30, 24 42Z" fill="#ce1126"/></svg>'
  };

  /* ---------- pages ---------- */
  var P = {
    cover: { cls: 'cloth', html: '<div class="pc cover">' + flags + '<h1 class="title t-big">Goodbye for now, Cha!</h1><div class="pol tilt-l"><img src="img/photo5.jpg" alt="Nurzhan and Cha at Narxoz" draggable="false"><span>Narxoz, 2026</span></div><p class="from">with love, from Nurzhan</p><span class="tap">tap to open</span></div>' },
    endL: { cls: 'endpaper', html: '' },
    endR: { cls: 'endpaper', html: '' },
    blank: { cls: '', html: '' },
    title: { html: '<div class="pc inside"><div class="stamp">For Cha</div><p class="hand">A little book of our fun times</p></div>' },
    p1: { no: 1, html: '<div class="pc letter"><p class="greet">Dear Charlie,</p><p>Today you fly home to the Philippines!</p><p>I wish you a smooth, easy flight and the best time with your family and everyone you love back home.</p><p>Eat all the food you missed, sleep a lot, and enjoy every single day.</p></div>' },
    p2: { no: 2, html: '<div class="pc letter"><p>You became like a sister to me, and I am so thankful for all our fun times.</p><p>Our last meeting at your home was the best: my very first Christmas!</p><p>Come back to Kazakhstan safe and sound. So many restaurants are still waiting for us.</p><p class="sign">Your friend,<b>Nurzhan</b></p><svg class="doodle" viewBox="0 0 80 70" aria-hidden="true"><path d="M40 62 C 8 40, 4 18, 20 10 C 30 5, 38 12, 40 20 C 42 12, 50 5, 60 10 C 76 18, 72 40, 40 62Z" fill="none" stroke="#ce1126" stroke-width="3" stroke-linejoin="round"/></svg></div>' },
    p3: { no: 3, html: photoPage('Terracotta', '2025', [0], 'Our first photo together. This is where the fun started!', '<p class="lookhint">tap a photo to see it bigger</p>') },
    p4: { no: 4, html: photoPage('Naryn', 'summer 2025', [1, 2], 'Finger hearts, peace signs and way too much food.') },
    p5: { no: 5, html: photoPage('Kaganat', 'November 2026', [3], 'Tea, cake and the famous cheek pose.') },
    p6: { no: 6, html: photoPage('Narxoz', 'November 2026', [4, 5], 'Front-row selfies. Peace!') },
    p7: { no: 7, html: '<div class="pc photo xmas"><h2 class="title t-mid">Christmas at your home</h2><p class="when">December 2026</p><div class="pics"><svg viewBox="0 0 100 100" aria-hidden="true"><path d="M50 8 L70 38 H60 L78 62 H64 L84 84 H16 L36 62 H22 L40 38 H30Z" fill="#2e8b57"/><rect x="44" y="84" width="12" height="10" fill="#8a5a2b"/><circle cx="50" cy="8" r="6" fill="#fec50c"/><g fill="#ce1126"><circle cx="42" cy="46" r="3.5"/><circle cx="60" cy="60" r="3.5"/><circle cx="36" cy="74" r="3.5"/><circle cx="66" cy="78" r="3.5"/></g><g fill="#fec50c"><circle cx="56" cy="34" r="3"/><circle cx="46" cy="66" r="3"/><circle cx="54" cy="80" r="3"/></g></svg></div><p class="say">My very first Christmas! Thank you for having me.</p></div>' },
    p8: { no: 8, html: '<div class="pc wishes"><h2 class="title t-mid">I wish you</h2><ul class="wl"><li>' + icon.plane + '<div><b>A smooth flight</b><span>Good snacks and no turbulence</span></div></li><li>' + icon.home + '<div><b>Fun with family</b><span>Long dinners and lots of hugs</span></div></li><li>' + icon.tree + '<div><b>A merry Christmas</b><span>The best one in Manila</span></div></li><li>' + icon.heart + '<div><b>A safe way back</b><span>See you in Kazakhstan!</span></div></li></ul></div>' },
    p9: { no: 9, html: '<div class="pc count-p"><h2 class="title t-mid">Until you’re back</h2><div class="clock"><div><b data-cd="d">00</b><span>days</span></div><div><b data-cd="h">00</b><span>hours</span></div><div><b data-cd="m">00</b><span>min</span></div><div><b data-cd="s">00</b><span>sec</span></div></div><div class="trip"><div class="trip-bar"><i data-cd="fill"></i></div><div class="trip-ends"><span>Flew away</span><span data-cd="date">Back</span></div></div><div class="friends"><p class="sub">Friends for</p><b data-cd="friends">0</b><p class="sub">days, and counting</p></div></div>' },
    p10: { no: 10, html: '<div class="pc backc"><ul class="phr"><li><b class="cyr" style="color:#1e66b4">Жолың болсын!</b><span>Kazakh for “have a good journey”</span></li><li><b style="color:#ce1126">Ingat ka!</b><span>Tagalog for “take care”</span></li><li><b style="color:#1e66b4">Mamimiss kita</b><span>Tagalog for “I’ll miss you”</span></li></ul></div>' },
    end: { html: '<div class="pc inside"><p class="hand">To be continued…</p><svg viewBox="0 0 24 22" style="width:16cqw;color:#ce1126" aria-hidden="true"><path d="M12 21 C 3 14, 0 9, 3 4.5 C 5.5 1, 10 1.5, 12 5 C 14 1.5, 18.5 1, 21 4.5 C 24 9, 21 14, 12 21Z" fill="currentColor"/></svg></div>' },
    back: { cls: 'cloth', html: '<div class="pc backc">' + flags + '<h2 class="title t-big">See you soon, Cha!</h2><p class="sub">Nurzhan</p><button class="again">Read it again</button></div>' }
  };
  var content = ['p1', 'p2', 'p3', 'p4', 'p5', 'p6', 'p7', 'p8', 'p9', 'p10'];
  // spread: the cover's inside is an endpaper, the letter's two pages face each other
  var SEQ_SPREAD = ['cover', 'endL', 'title'].concat(content, ['end', 'endR', 'back']);
  var SEQ_SINGLE = ['cover', 'title'].concat(content, ['end', 'back']);
  var TOTAL = content.length;

  var pageHTML = function (key) {
    var p = P[key];
    return '<div class="page ' + (p.cls || '') + '">' + p.html + (p.no ? '<span class="pno">' + p.no + '</span>' : '') + '</div>';
  };

  /* ---------- book ---------- */
  var book = $('book'), wrap = $('bookWrap');
  var mode = '', cur = 0, leaves = [], seq = [], opened = false, zTop = 500;
  var maxCur = function () { return mode === 'spread' ? leaves.length : leaves.length - 1; };

  function build(newMode) {
    var oldKey = seq.length ? (mode === 'spread' ? seq[Math.min(seq.length - 1, 2 * cur)] : seq[cur]) : 'cover';
    mode = newMode;
    seq = mode === 'spread' ? SEQ_SPREAD : SEQ_SINGLE;
    var html = '<div class="board l"></div><div class="board r"></div><div class="stack l"></div><div class="stack r"></div><div class="ribbon"></div>';
    if (mode === 'spread') {
      for (var i = 0; i < seq.length; i += 2) {
        html += '<div class="leaf"><div class="side front' + (P[seq[i]].cls === 'cloth' ? ' cloth-side' : '') + '">' + pageHTML(seq[i]) + '<i class="curl"></i><div class="shade"></div></div>' +
          '<div class="side back' + (P[seq[i + 1]].cls === 'cloth' ? ' cloth-side' : '') + '">' + pageHTML(seq[i + 1]) + '<div class="shade"></div></div></div>';
      }
    } else {
      seq.forEach(function (k, i) {
        html += '<div class="leaf"><div class="side front' + (P[k].cls === 'cloth' ? ' cloth-side' : '') + '">' + pageHTML(k) + '<i class="curl"></i><div class="shade"></div></div>' +
          '<div class="side back">' + pageHTML(i === 0 ? 'endL' : 'blank') + '<div class="shade"></div></div></div>';
      });
    }
    book.className = 'book ' + mode;
    book.innerHTML = html;
    leaves = [].slice.call(book.querySelectorAll('.leaf'));
    // keep the reader on the same page when the screen turns
    var idx = seq.indexOf(oldKey); if (idx < 0) idx = 0;
    cur = mode === 'spread' ? Math.ceil(idx / 2) : idx;
    if (!opened) cur = 0;
    cur = Math.min(cur, maxCur());
    leaves.forEach(function (l) { l.style.transition = 'none'; });
    render();
    void book.offsetWidth;
    leaves.forEach(function (l) { l.style.transition = ''; });
    tick();
  }

  function label() {
    var nums = [];
    visibleSides().forEach(function (s) { var n = s.querySelector('.pno'); if (n) nums.push(+n.textContent); });
    var key = mode === 'spread' ? (cur === 0 ? 'cover' : seq[2 * cur - 1]) : seq[cur];
    if (cur === maxCur() || key === 'back') return 'The end';
    if (nums.length === 2) return nums[0] + '–' + nums[1] + ' of ' + TOTAL;
    if (nums.length === 1) return nums[0] + ' of ' + TOTAL;
    if (key === 'end' || seq[2 * cur] === 'end') return 'To be continued';
    return 'Start';
  }
  function visibleSides() {
    var out = [];
    if (mode === 'spread') {
      if (cur > 0) out.push(leaves[cur - 1].children[1]);
      if (cur < leaves.length) out.push(leaves[cur].children[0]);
    } else out.push(leaves[cur].children[0]);
    return out;
  }

  function render() {
    var L = leaves.length, mx = maxCur();
    leaves.forEach(function (l, i) {
      var f = i < cur;
      l.classList.toggle('flipped', f);
      l.classList.toggle('top', i === cur && cur > 0 && cur < mx);
      if (!l.classList.contains('turning') && !l.classList.contains('dragging')) l.style.zIndex = f ? 10 + i : 10 + 2 * L - i;
      l.children[0].setAttribute('aria-hidden', 'true');
      l.children[1].setAttribute('aria-hidden', 'true');
    });
    visibleSides().forEach(function (s) { s.setAttribute('aria-hidden', 'false'); });
    var atFront = cur === 0, atBack = cur === mx;
    wrap.classList.toggle('closed', atFront || atBack);
    wrap.classList.toggle('front', atFront);
    wrap.classList.toggle('back', atBack && !atFront);
    var x = 0;
    if (mode === 'spread') x = atFront ? -25 : cur === L ? 25 : 0;
    book.style.transform = 'translateX(' + x + '%)';
    var k = mode === 'spread' ? 1.4 : 0.9;
    book.style.setProperty('--ls', (mode === 'spread' ? cur * k : 0) + 'px');
    book.style.setProperty('--rs', Math.max(0, (mode === 'spread' ? L - cur : mx - cur)) * k + 'px');
    $('openBtn').hidden = cur !== 0;
    $('turn').hidden = cur === 0;
    $('prev').disabled = cur === 0;
    $('next').disabled = cur >= mx;
    $('count').textContent = label();
  }

  function turnLeaf(l, from, to, dur, done) {
    // animate one leaf from angle `from` to `to` (degrees), then settle into class-driven state
    l.classList.add('turning');
    l.style.zIndex = ++zTop;
    l.style.transition = 'none';
    l.style.transform = 'perspective(2400px) rotateY(' + from + 'deg)';
    void l.offsetWidth;
    l.style.transition = 'transform ' + dur + 'ms cubic-bezier(.45,.05,.2,1)';
    l.style.setProperty('--flip', dur + 'ms');
    l.style.transform = 'perspective(2400px) rotateY(' + to + 'deg)';
    setTimeout(function () {
      l.style.transition = 'none';
      l.style.transform = '';
      l.classList.remove('turning');
      l.style.removeProperty('--sh');
      l.style.removeProperty('--flip');
      void l.offsetWidth;
      l.style.transition = '';
      render();
      if (done) done();
    }, dur + 40);
  }

  function go(d, dur) {
    var nc = Math.max(0, Math.min(maxCur(), cur + d));
    if (nc === cur) return false;
    var l = leaves[d > 0 ? cur : nc];
    cur = nc;
    rustle();
    turnLeaf(l, d > 0 ? 0 : -180, d > 0 ? -180 : 0, dur || FLIP);
    render();
    return true;
  }

  /* ---------- size ---------- */
  function layout() {
    var W = window.innerWidth, H = window.innerHeight - 92 - 56;
    var ratio = 0.7;
    var spreadPw = Math.min(H * ratio, (W - 60) / 2, 540);
    var m = spreadPw >= 300 && W >= 760 ? 'spread' : 'single';
    // on phones the page sits below the music button
    var pw = m === 'spread' ? spreadPw : Math.min((window.innerHeight - 92 - 84) * ratio, W - 36, 500);
    document.body.classList.toggle('m-single', m === 'single');
    document.documentElement.style.setProperty('--pw', Math.floor(pw) + 'px');
    document.documentElement.style.setProperty('--ph', Math.floor(pw / ratio) + 'px');
    if (m !== mode) build(m);
  }
  var rt;
  window.addEventListener('resize', function () { clearTimeout(rt); rt = setTimeout(layout, 120); });

  /* ---------- sound ---------- */
  var mBtn = $('musicBtn'), actx = null, soundOn = true;
  function rustle() {
    if (!soundOn || reduce) return;
    try {
      actx = actx || new (window.AudioContext || window.webkitAudioContext)();
      if (actx.state === 'suspended') actx.resume();
      var len = 0.42, sr = actx.sampleRate, buf = actx.createBuffer(1, sr * len, sr), d = buf.getChannelData(0);
      for (var i = 0; i < d.length; i++) { var t = i / d.length; d[i] = (Math.random() * 2 - 1) * Math.pow(Math.sin(Math.PI * t), 2) * (0.6 + 0.4 * Math.random()); }
      var src = actx.createBufferSource(), bp = actx.createBiquadFilter(), g = actx.createGain();
      src.buffer = buf; bp.type = 'bandpass'; bp.frequency.value = 2400; bp.Q.value = 0.7; g.gain.value = 0.09;
      src.connect(bp); bp.connect(g); g.connect(actx.destination); src.start();
    } catch (e) {}
  }
  var setMusicUI = function (on) { mBtn.setAttribute('aria-pressed', on); mBtn.setAttribute('aria-label', on ? 'Pause music' : 'Play music'); };
  mBtn.addEventListener('click', function () {
    if (!window.ChaMusic) return;
    if (window.ChaMusic.isPlaying()) { window.ChaMusic.stop(); setMusicUI(false); }
    else { window.ChaMusic.start(); setMusicUI(true); }
  });

  function burst() {
    if (reduce) return;
    var r = book.getBoundingClientRect();
    for (var i = 0; i < 22; i++) {
      var b = document.createElement('span');
      var a = Math.random() * Math.PI * 2, dd = 140 + Math.random() * 220, s = 14 + Math.random() * 16;
      b.className = 'burst';
      b.style.cssText = 'left:' + (r.left + r.width / 2) + 'px;top:' + (r.top + r.height / 2) + 'px;--x:' + (Math.cos(a) * dd) + 'px;--y:' + (Math.sin(a) * dd) + 'px;--r:' + (Math.random() * 90 - 45) + 'deg;color:' + colors[i % 3] + ';width:' + s + 'px;height:' + s + 'px';
      b.innerHTML = heartSVG;
      document.body.appendChild(b);
      (function (el) { setTimeout(function () { el.remove(); }, 1500); })(b);
    }
  }
  function openFx() {
    if (opened) return;
    opened = true;
    try { if (window.ChaMusic) { window.ChaMusic.start(); setMusicUI(true); } } catch (e) {}
    mBtn.hidden = false;
    $('hint').hidden = false;
    setTimeout(burst, 500);
  }
  var opening = false;
  function openBook() {
    if (cur !== 0 || opening) return;
    openFx();
    opening = true;
    wrap.classList.remove('closed');   // the book settles flat first…
    setTimeout(function () { opening = false; go(1, reduce ? 1 : 1100); }, reduce ? 0 : 380); // …then the cover swings open
  }
  function rewind() {
    // "Read it again": pages fly back one after another, like riffling a book
    var step = function () { if (cur > 0) { go(-1, 520); setTimeout(step, 110); } };
    step();
  }

  /* ---------- book input: drag the page, tap, keys ---------- */
  var stage = $('stage');
  var drag = null, suppressClick = false;
  stage.addEventListener('pointerdown', function (e) {
    if (!$('lb').hidden || (e.button && e.button !== 0) || e.target.closest('.again')) return;
    drag = { x: e.clientX, y: e.clientY, t: performance.now(), id: e.pointerId, dir: null, leaf: null, p: 0, lx: e.clientX, lt: performance.now(), v: 0 };
  });
  stage.addEventListener('pointermove', function (e) {
    if (!drag || e.pointerId !== drag.id) return;
    var dx = e.clientX - drag.x, dy = e.clientY - drag.y;
    if (drag.dir === null) {
      if (Math.abs(dx) < 10 || Math.abs(dx) < Math.abs(dy)) { if (Math.abs(dy) > 30) drag.dir = 0; return; }
      var dir = dx < 0 ? 1 : -1;
      if ((dir > 0 && cur >= maxCur()) || (dir < 0 && cur <= 0) || opening) { drag.dir = 0; return; }
      drag.dir = dir;
      drag.leaf = leaves[dir > 0 ? cur : cur - 1];
      drag.W = (mode === 'spread' ? 1.7 : 1.15) * book.querySelector('.leaf').getBoundingClientRect().width;
      if (cur === 0) { openFx(); wrap.classList.remove('closed'); }
      var l = drag.leaf;
      l.classList.add('dragging');
      l.style.zIndex = ++zTop;
      l.style.transition = 'none';
      try { stage.setPointerCapture(e.pointerId); } catch (er) {}
    }
    if (!drag.dir) return;
    var now = performance.now();
    drag.v = (e.clientX - drag.lx) / Math.max(1, now - drag.lt); drag.lx = e.clientX; drag.lt = now;
    var p = Math.max(0, Math.min(1, (drag.dir > 0 ? -dx : dx) / drag.W));
    drag.p = p;
    var ang = drag.dir > 0 ? -180 * p : -180 * (1 - p);
    drag.leaf.style.transform = 'perspective(2400px) rotateY(' + ang + 'deg)';
    drag.leaf.style.setProperty('--sh', Math.sin(p * Math.PI).toFixed(3));
  });
  function endDrag(e) {
    if (!drag || e.pointerId !== drag.id) return;
    var d = drag; drag = null;
    if (!d.dir) { if (d.dir === 0) { suppressClick = true; setTimeout(function () { suppressClick = false; }, 60); } return; }
    suppressClick = true; setTimeout(function () { suppressClick = false; }, 60);
    var l = d.leaf;
    l.classList.remove('dragging');
    var flick = d.dir > 0 ? d.v < -0.45 : d.v > 0.45, back = d.dir > 0 ? d.v > 0.45 : d.v < -0.45;
    var commit = !back && (d.p > 0.28 || flick);
    var angNow = d.dir > 0 ? -180 * d.p : -180 * (1 - d.p);
    var remain = commit ? 1 - d.p : d.p;
    var dur = Math.max(220, Math.round((reduce ? 1 : FLIP) * remain));
    if (commit) { cur += d.dir; rustle(); }
    var target = commit ? (d.dir > 0 ? -180 : 0) : (d.dir > 0 ? 0 : -180);
    if (!commit && cur === 0) wrap.classList.add('closed');
    turnLeaf(l, angNow, target, dur);
    render();
  }
  stage.addEventListener('pointerup', endDrag);
  stage.addEventListener('pointercancel', endDrag);

  // listen on the whole stage: a tilted closed book is not always hit-tested on its pages
  stage.addEventListener('click', function (e) {
    if (suppressClick) return;
    var onBook = !!e.target.closest('.book-wrap');
    if (e.target.closest('.again') || (onBook && wrap.classList.contains('back'))) { rewind(); return; }
    if (cur === 0) { if (onBook) openBook(); return; }
    var p = e.target.closest('button.pol');
    if (p) { openPhoto(+p.dataset.i, p); return; }
    var side = e.target.closest('.side');
    if (!side) return;
    if (side.classList.contains('back')) { go(-1); return; }
    if (mode === 'single') {
      var r = side.getBoundingClientRect();
      go(e.clientX - r.left < r.width * 0.3 ? -1 : 1);
    } else go(1);
  });
  $('openBtn').addEventListener('click', openBook);
  $('next').addEventListener('click', function () { go(1); });
  $('prev').addEventListener('click', function () { go(-1); });
  document.addEventListener('keydown', function (e) {
    if (!$('lb').hidden) return lbKey(e);
    if (e.key === 'ArrowRight' || e.key === 'PageDown' || (e.key === ' ' && e.target === document.body)) { e.preventDefault(); cur === 0 ? openBook() : go(1); }
    if (e.key === 'ArrowLeft' || e.key === 'PageUp') { e.preventDefault(); go(-1); }
    if (e.key === 'Home') rewind();
  });

  /* ---------- photo viewer ---------- */
  var lb = $('lb'), frame = $('lbFrame'), img = $('lbImg');
  var lbI = 0, srcEl = null, lastFocus = null, z = 1, px = 0, py = 0, fw = 0, fh = 0, fx = 0, fy = 0, busy = false;
  PHOTOS.forEach(function (p) { var im = new Image(); im.src = p.src; });

  function fitRect() {
    var vw = window.innerWidth, vh = window.innerHeight, small = vw < 700;
    var top = small ? 70 : 76, bottom = small ? 96 : 96, side = small ? 10 : 90;
    var aw = vw - side * 2, ah = vh - top - bottom, ar = 0.75;
    if (img.naturalWidth) ar = img.naturalWidth / img.naturalHeight;
    var w = Math.min(aw, ah * ar), hh2 = w / ar;
    return { x: (vw - w) / 2, y: top + (ah - hh2) / 2, w: w, h: hh2 };
  }
  function placeFrame() {
    var r = fitRect(); fx = r.x; fy = r.y; fw = r.w; fh = r.h;
    frame.style.left = fx + 'px'; frame.style.top = fy + 'px'; frame.style.width = fw + 'px'; frame.style.height = fh + 'px';
  }
  function fromRect(el) {
    // transform that puts the frame exactly over the square-cropped polaroid picture
    var im = el.querySelector('img'), r = im.getBoundingClientRect();
    var s = r.width / fw, cropH = r.height / s, top = (fh - cropH) * 0.3;
    return { t: 'translate(' + (r.left - fx) + 'px,' + (r.top - fy - top * s) + 'px) scale(' + s + ')', c: 'inset(' + top + 'px 0 ' + (fh - cropH - top) + 'px 0 round 2px)' };
  }
  function sourceFor(i) {
    var found = null;
    visibleSides().forEach(function (s) { var b = s.querySelector('button.pol[data-i="' + i + '"]'); if (b) found = b; });
    return found;
  }
  function setPhoto(i) {
    lbI = (i + PHOTOS.length) % PHOTOS.length;
    img.src = PHOTOS[lbI].src;
    img.alt = 'Nurzhan and Cha, ' + PHOTOS[lbI].cap;
    $('lbCap').textContent = PHOTOS[lbI].cap;
    $('lbN').textContent = (lbI + 1) + ' / ' + PHOTOS.length;
  }
  function applyZoom(anim) {
    var minX = fw - fw * z, minY = fh - fh * z;
    px = Math.min(0, Math.max(minX, px)); py = Math.min(0, Math.max(minY, py));
    if (z <= 1.001) { z = 1; px = 0; py = 0; }
    img.style.transition = anim ? 'transform .32s cubic-bezier(.2,.8,.2,1)' : 'none';
    img.style.transform = 'translate(' + px + 'px,' + py + 'px) scale(' + z + ')';
    lb.classList.toggle('zoomed', z > 1);
    $('lbZoom').setAttribute('aria-label', z > 1 ? 'Zoom out' : 'Zoom in');
  }
  function zoomAt(nz, cx, cy, anim) {
    nz = Math.max(1, Math.min(5, nz));
    var mx = cx - fx, my = cy - fy;
    var c1 = (mx - px) / z, c2 = (my - py) / z;
    z = nz; px = mx - c1 * z; py = my - c2 * z;
    applyZoom(anim);
  }
  function openPhoto(i, el) {
    if (busy) return;
    lastFocus = el || document.activeElement;
    setPhoto(i);
    z = 1; px = py = 0; applyZoom(false);
    lb.hidden = false;
    lb.style.removeProperty('--bgo');
    placeFrame();
    srcEl = el || null;
    frame.style.transition = 'none';
    frame.style.opacity = '1';
    if (srcEl && !reduce) {
      var f = fromRect(srcEl);
      frame.style.transform = f.t; frame.style.clipPath = f.c;
      srcEl.querySelector('img').style.visibility = 'hidden';
    } else { frame.style.transform = 'scale(.92)'; frame.style.opacity = '0'; frame.style.clipPath = 'inset(0 0 0 0)'; }
    void frame.offsetWidth;
    busy = true;
    frame.style.transition = 'transform .5s cubic-bezier(.2,.85,.25,1), clip-path .5s cubic-bezier(.2,.85,.25,1), opacity .3s';
    frame.style.transform = 'none'; frame.style.clipPath = 'inset(0 0 0 0 round 4px)'; frame.style.opacity = '1';
    lb.classList.add('on');
    setTimeout(function () { busy = false; }, 500);
    $('lbClose').focus({ preventScroll: true });
  }
  function closePhoto() {
    if (busy || lb.hidden) return;
    busy = true;
    var target = sourceFor(lbI);
    z = 1; px = py = 0; applyZoom(true);
    img.style.transition = 'transform .3s'; img.style.transform = 'none';
    frame.style.transition = 'transform .45s cubic-bezier(.4,0,.2,1), clip-path .45s cubic-bezier(.4,0,.2,1), opacity .35s';
    if (target && !reduce) {
      var f = fromRect(target);
      target.querySelector('img').style.visibility = 'hidden';
      frame.style.transform = f.t; frame.style.clipPath = f.c;
    } else { frame.style.transform = 'scale(.9)'; frame.style.opacity = '0'; }
    lb.classList.remove('on');
    setTimeout(function () {
      lb.hidden = true; busy = false;
      book.querySelectorAll('.pol img').forEach(function (im) { im.style.visibility = ''; });
      frame.style.transform = ''; frame.style.clipPath = '';
      if (lastFocus && lastFocus.focus) lastFocus.focus({ preventScroll: true });
    }, 460);
  }
  function slideTo(d) {
    if (busy) return;
    busy = true;
    var W = window.innerWidth;
    z = 1; px = py = 0;
    img.style.transition = 'transform .28s cubic-bezier(.4,0,.2,1), opacity .28s';
    img.style.transform = 'translateX(' + (-d * W * 0.6) + 'px)'; img.style.opacity = '0';
    setTimeout(function () {
      setPhoto(lbI + d);
      img.style.transition = 'none';
      img.style.transform = 'translateX(' + (d * W * 0.4) + 'px)';
      void img.offsetWidth;
      img.style.transition = 'transform .34s cubic-bezier(.2,.8,.2,1), opacity .3s';
      img.style.transform = 'none'; img.style.opacity = '1';
      lb.classList.remove('zoomed');
      setTimeout(function () { busy = false; }, 340);
    }, 260);
  }
  function lbKey(e) {
    if (e.key === 'Escape') closePhoto();
    else if (e.key === 'ArrowRight') slideTo(1);
    else if (e.key === 'ArrowLeft') slideTo(-1);
    else if (e.key === '+' || e.key === '=') zoomAt(z * 1.5, fx + fw / 2, fy + fh / 2, true);
    else if (e.key === '-') zoomAt(z / 1.5, fx + fw / 2, fy + fh / 2, true);
  }
  $('lbClose').addEventListener('click', closePhoto);
  $('lbPrev').addEventListener('click', function () { slideTo(-1); });
  $('lbNext').addEventListener('click', function () { slideTo(1); });
  $('lbZoom').addEventListener('click', function () { zoomAt(z > 1 ? 1 : 2.5, fx + fw / 2, fy + fh / 2, true); });
  window.addEventListener('resize', function () { if (!lb.hidden) { placeFrame(); z = 1; px = py = 0; applyZoom(false); } });

  // gestures: pinch, pan, double-tap, swipe sideways for the next photo, swipe down to close
  var pts = new Map(), g = null, lastTap = { t: 0, x: 0, y: 0 };
  lb.addEventListener('pointerdown', function (e) {
    if (e.target.closest('button') || busy) return;
    pts.set(e.pointerId, { x: e.clientX, y: e.clientY });
    try { lb.setPointerCapture(e.pointerId); } catch (er) {}
    if (pts.size === 2) {
      var a = [].slice.call(pts.values());
      g = { type: 'pinch', d0: Math.hypot(a[0].x - a[1].x, a[0].y - a[1].y), z0: z, px0: px, py0: py, m0x: (a[0].x + a[1].x) / 2, m0y: (a[0].y + a[1].y) / 2 };
    } else if (pts.size === 1) {
      g = { type: 'one', x: e.clientX, y: e.clientY, px0: px, py0: py, t: performance.now(), mode: null, onImg: !!e.target.closest('.lb-frame') };
    }
  });
  lb.addEventListener('pointermove', function (e) {
    if (!pts.has(e.pointerId) || !g) return;
    pts.set(e.pointerId, { x: e.clientX, y: e.clientY });
    if (g.type === 'pinch' && pts.size >= 2) {
      var a = [].slice.call(pts.values());
      var d = Math.hypot(a[0].x - a[1].x, a[0].y - a[1].y), mx = (a[0].x + a[1].x) / 2, my = (a[0].y + a[1].y) / 2;
      var nz = Math.max(1, Math.min(5, g.z0 * d / g.d0));
      var c1 = (g.m0x - fx - g.px0) / g.z0, c2 = (g.m0y - fy - g.py0) / g.z0;
      z = nz; px = mx - fx - c1 * z; py = my - fy - c2 * z;
      applyZoom(false);
      return;
    }
    if (g.type !== 'one') return;
    var dx = e.clientX - g.x, dy = e.clientY - g.y;
    if (z > 1) { px = g.px0 + dx; py = g.py0 + dy; applyZoom(false); g.mode = 'pan'; return; }
    if (!g.mode && Math.hypot(dx, dy) > 10) g.mode = Math.abs(dx) > Math.abs(dy) ? 'x' : (dy > 0 ? 'down' : 'none');
    if (g.mode === 'x') { img.style.transition = 'none'; img.style.transform = 'translateX(' + dx + 'px) rotate(' + dx * 0.01 + 'deg)'; }
    if (g.mode === 'down') {
      img.style.transition = 'none';
      img.style.transform = 'translate(' + dx * 0.5 + 'px,' + dy + 'px) scale(' + Math.max(0.75, 1 - dy / 1200) + ')';
      lb.style.setProperty('--bgo', Math.max(0.15, 1 - dy / 420).toFixed(2));
    }
  });
  function lbUp(e) {
    if (!pts.has(e.pointerId)) return;
    pts.delete(e.pointerId);
    if (!g) return;
    if (g.type === 'pinch') { if (pts.size === 0) { g = null; applyZoom(true); } else g = null; return; }
    var dx = e.clientX - g.x, dy = e.clientY - g.y, dt = performance.now() - g.t, gg = g; g = null;
    if (gg.mode === 'x') {
      if (Math.abs(dx) > 70 || Math.abs(dx) / dt > 0.5) slideTo(dx < 0 ? 1 : -1);
      else { img.style.transition = 'transform .3s cubic-bezier(.2,.8,.2,1)'; img.style.transform = 'none'; }
      return;
    }
    if (gg.mode === 'down') {
      if (dy > 110 || dy / dt > 0.6) { lb.style.removeProperty('--bgo'); closePhoto(); }
      else { img.style.transition = 'transform .3s cubic-bezier(.2,.8,.2,1)'; img.style.transform = 'none'; lb.style.removeProperty('--bgo'); }
      return;
    }
    if (gg.mode) return;
    // a tap
    var now = performance.now();
    if (gg.onImg && now - lastTap.t < 320 && Math.hypot(e.clientX - lastTap.x, e.clientY - lastTap.y) < 40) {
      zoomAt(z > 1 ? 1 : 2.5, e.clientX, e.clientY, true);
      lastTap.t = 0; return;
    }
    lastTap = { t: now, x: e.clientX, y: e.clientY };
    if (!gg.onImg && z === 1) closePhoto();
  }
  lb.addEventListener('pointerup', lbUp);
  lb.addEventListener('pointercancel', lbUp);
  lb.addEventListener('wheel', function (e) {
    e.preventDefault();
    zoomAt(z * Math.exp(-e.deltaY * 0.0022), e.clientX, e.clientY, false);
  }, { passive: false });
  lb.addEventListener('dblclick', function (e) { e.preventDefault(); });

  /* ---------- countdown ---------- */
  var backD = day(cfg.back), departD = day(cfg.depart), sinceD = day(cfg.since);
  var pad = function (n) { return String(n).padStart(2, '0'); };
  function tick() {
    var now = new Date(), ms = Math.max(0, backD - now), v = {};
    v.d = Math.floor(ms / 864e5); ms -= v.d * 864e5;
    v.h = Math.floor(ms / 36e5); ms -= v.h * 36e5;
    v.m = Math.floor(ms / 6e4); ms -= v.m * 6e4;
    v.s = Math.floor(ms / 1e3);
    book.querySelectorAll('[data-cd]').forEach(function (el) {
      var k = el.dataset.cd;
      if (k in v) el.textContent = pad(v[k]);
      else if (k === 'fill') el.style.width = Math.min(100, Math.max(0, (now - departD) / (backD - departD) * 100)) + '%';
      else if (k === 'date') el.textContent = 'Back ' + backD.toLocaleDateString('en-GB', { day: 'numeric', month: 'short' });
      else if (k === 'friends') el.textContent = Math.max(0, Math.floor((now - sinceD) / 864e5)).toLocaleString('en-US');
    });
  }
  setInterval(tick, 1000);

  layout();
  $('openBtn').focus({ preventScroll: true });
})();
