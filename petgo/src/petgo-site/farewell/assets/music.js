/* A small, friendly ukulele-style tune made in the browser (no audio files needed).
   If a page sets window.CHA_MUSIC_URL (or ?music=URL), that MP3 is played instead. */
window.ChaMusic = (function () {
  var ctx = null, master = null, verb = null, timer = null, playing = false;
  var nextTime = 0, step = 0, audioEl = null;
  var BPM = 104, EIGHTH = 60 / BPM / 2;
  var cache = {};

  function f(n) { return 440 * Math.pow(2, (n - 69) / 12); }
  // midi notes
  var C4 = 60, D4 = 62, E4 = 64, F4 = 65, G4 = 67, A4 = 69, B4 = 71, C5 = 72, D5 = 74, E5 = 76, F5 = 77, G5 = 79, A5 = 81;
  var chords = [
    { uke: [G4, C4, E4, C5], bass: 48 },   // C
    { uke: [G4, D4, G4, B4], bass: 43 },   // G
    { uke: [A4, C4, E4, A4], bass: 45 },   // Am
    { uke: [A4, C4, F4, A4], bass: 41 }    // F
  ];
  // melody: one note per quarter (2 eighths); 0 = rest; 16 bars loop (4 x progression)
  var melody = [
    E5, G5, A5, G5,  D5, E5, D5, B4,  C5, E5, A5, G5,  F5, E5, C5, 0,
    E5, G5, A5, C5 + 12, B4 + 12, A5, G5, 0,  A5, G5, E5, C5,  D5, C5, A4, 0,
    0, 0, 0, 0,  0, 0, 0, 0,  0, 0, 0, 0,  0, 0, 0, 0,
    G5, E5, G5, A5,  G5, D5, B4, D5,  E5, C5, E5, A5,  F5, E5, D5, C5
  ];
  var strum = { 0: 'D', 2: 'D', 3: 'U', 5: 'U', 6: 'D', 7: 'U' };

  function pluckBuffer(midi) {
    if (cache[midi]) return cache[midi];
    var sr = ctx.sampleRate, len = Math.floor(sr * 1.6);
    var buf = ctx.createBuffer(1, len, sr), d = buf.getChannelData(0);
    var N = Math.max(2, Math.round(sr / f(midi)));
    var seed = midi * 9301 + 49297;
    function rnd() { seed = (seed * 9301 + 49297) % 233280; return seed / 233280 * 2 - 1; }
    for (var i = 0; i < N; i++) d[i] = rnd() * 0.5;
    for (i = N; i < len; i++) d[i] = 0.497 * (d[i - N] + d[i - N + 1]);
    // soften attack
    for (i = 0; i < 40; i++) d[i] *= i / 40;
    cache[midi] = buf;
    return buf;
  }
  function pluck(midi, t, vol) {
    var src = ctx.createBufferSource(); src.buffer = pluckBuffer(midi);
    var g = ctx.createGain(); g.gain.value = vol;
    var lp = ctx.createBiquadFilter(); lp.type = 'lowpass'; lp.frequency.value = 3200;
    src.connect(lp); lp.connect(g); g.connect(master); g.connect(verb);
    src.start(t); src.stop(t + 1.6);
  }
  function bass(midi, t) {
    var o = ctx.createOscillator(), g = ctx.createGain();
    o.type = 'triangle'; o.frequency.value = f(midi);
    g.gain.setValueAtTime(0.0001, t);
    g.gain.exponentialRampToValueAtTime(0.22, t + 0.02);
    g.gain.exponentialRampToValueAtTime(0.0001, t + 0.7);
    o.connect(g); g.connect(master); o.start(t); o.stop(t + 0.75);
  }
  function bell(midi, t) {
    [[1, 0.13], [2, 0.03], [3.01, 0.015]].forEach(function (p) {
      var o = ctx.createOscillator(), g = ctx.createGain();
      o.type = 'sine'; o.frequency.value = f(midi) * p[0];
      g.gain.setValueAtTime(0.0001, t);
      g.gain.exponentialRampToValueAtTime(p[1], t + 0.01);
      g.gain.exponentialRampToValueAtTime(0.0001, t + 1.1);
      o.connect(g); g.connect(master); g.connect(verb); o.start(t); o.stop(t + 1.2);
    });
  }
  function makeVerb() {
    var sr = ctx.sampleRate, len = sr * 2, ir = ctx.createBuffer(2, len, sr);
    for (var c = 0; c < 2; c++) { var d = ir.getChannelData(c); for (var i = 0; i < len; i++) d[i] = (Math.random() * 2 - 1) * Math.pow(1 - i / len, 3); }
    var conv = ctx.createConvolver(); conv.buffer = ir;
    var g = ctx.createGain(); g.gain.value = 0.25; conv.connect(g); g.connect(master);
    return conv;
  }
  function schedule() {
    while (nextTime < ctx.currentTime + 0.2) {
      var bar = Math.floor(step / 8), e = step % 8;
      var ch = chords[bar % 4];
      var s = strum[e];
      if (s) {
        var notes = s === 'D' ? ch.uke : ch.uke.slice().reverse();
        var v = s === 'D' ? (e === 0 ? 0.32 : 0.24) : 0.15;
        notes.forEach(function (n, i) { pluck(n, nextTime + i * 0.014, v); });
      }
      if (e === 0 || e === 4) bass(ch.bass, nextTime);
      if (e % 2 === 0) {
        var m = melody[(Math.floor(step / 2)) % melody.length];
        if (m) bell(m, nextTime);
      }
      nextTime += EIGHTH; step++;
    }
  }
  function customUrl() {
    if (window.CHA_MUSIC_URL) return window.CHA_MUSIC_URL;
    try { var q = new URLSearchParams(location.search).get('music'); if (q && /^https?:\/\//.test(q)) return q; } catch (e) {}
    return '';
  }
  function start() {
    var url = customUrl();
    if (url) {
      if (!audioEl) { audioEl = new Audio(url); audioEl.loop = true; audioEl.volume = 0.6; }
      playing = true;
      return audioEl.play().catch(function () { playing = false; });
    }
    try {
      if (!ctx) {
        var AC = window.AudioContext || window.webkitAudioContext;
        ctx = new AC();
        master = ctx.createGain(); master.gain.value = 0; master.connect(ctx.destination);
        verb = makeVerb();
      }
      if (ctx.state === 'suspended') ctx.resume();
      master.gain.cancelScheduledValues(ctx.currentTime);
      master.gain.setValueAtTime(master.gain.value, ctx.currentTime);
      master.gain.linearRampToValueAtTime(0.55, ctx.currentTime + 1.5);
      nextTime = ctx.currentTime + 0.1;
      playing = true;
      clearInterval(timer); timer = setInterval(schedule, 40); schedule();
    } catch (e) { playing = false; }
    return Promise.resolve();
  }
  function stop() {
    playing = false;
    if (audioEl) { audioEl.pause(); return; }
    if (!ctx) return;
    master.gain.cancelScheduledValues(ctx.currentTime);
    master.gain.setValueAtTime(master.gain.value, ctx.currentTime);
    master.gain.linearRampToValueAtTime(0, ctx.currentTime + 0.4);
    setTimeout(function () { if (!playing) clearInterval(timer); }, 450);
  }
  return { start: start, stop: stop, isPlaying: function () { return playing; } };
})();
