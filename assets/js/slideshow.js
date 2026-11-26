/* TV slideshow: polls the feed every ~3 s, crossfades between two image layers, never restarts the current slide on a poll. */
(function () {
  'use strict';
  var stage = document.getElementById('stage');
  var layers = [document.getElementById('layerA'), document.getElementById('layerB')];
  var emptyEl = document.getElementById('empty');
  var statusEl = document.getElementById('status');
  var captionEl = document.getElementById('caption');
  var counterEl = document.getElementById('counter');
  var controls = document.getElementById('controls');
  var fsBtn = document.getElementById('fsBtn');
  var API = stage.dataset.api, IMG = stage.dataset.img, POLL = parseInt(stage.dataset.poll, 10) || 3000;

  var q = new SlideQueue();
  var duration = 8, timer = null, front = 0, pending = null, loading = false, names = {};

  function showEmpty(on) {
    emptyEl.hidden = !on;
    if (on) { layers.forEach(function (l) { l.classList.remove('show'); }); captionEl.hidden = true; counterEl.textContent = ''; }
  }

  function updateCounter(token) {
    var i = q.order.indexOf(token);
    counterEl.textContent = (i >= 0 ? i + 1 : '–') + ' / ' + q.size();
  }

  function advance() {
    clearTimeout(timer); timer = null;
    var token = q.next();
    if (token === null) {
      showEmpty(true);
      if (q.size() > 0) timer = setTimeout(function () { q.clearFailed(); advance(); }, 10000);   // every image failed: retry later
      return;
    }
    showEmpty(false);
    show(token);
  }

  function show(token) {
    pending = token; loading = true;
    var probe = new Image();
    probe.onload = function () {
      if (pending !== token) return;            // superseded by a newer request
      loading = false;
      var back = layers[1 - front], old = layers[front];
      back.src = probe.src;
      back.classList.add('show'); old.classList.remove('show');
      front = 1 - front;
      var cap = names[token];
      captionEl.hidden = !cap; captionEl.textContent = cap || '';
      updateCounter(token);
      timer = setTimeout(advance, duration * 1000);   // the full duration starts once the image is visible
    };
    probe.onerror = function () {
      if (pending !== token) return;
      loading = false;
      q.markFailed(token);
      timer = setTimeout(advance, 400);               // skip broken image quickly
    };
    probe.src = IMG + '?t=' + encodeURIComponent(token) + '&_=' + (Date.now() % 100000);
  }

  function apply(data) {
    duration = Math.min(300, Math.max(3, Number(data.duration) || 8));   // takes effect for the next slide
    names = {};
    data.photos.forEach(function (p) { if (p.name) names[p.token] = p.name; });
    var res = q.update(data.photos.map(function (p) { return p.token; }));
    if (q.size() === 0) { clearTimeout(timer); timer = null; pending = null; loading = false; showEmpty(true); return; }
    if (res.currentRemoved || (timer === null && !loading)) advance();     // only (re)start when needed; unchanged polls do nothing
    else updateCounter(q.current);
  }

  function setOnline(ok) { statusEl.hidden = ok; }

  function poll() {
    fetch(API + '?_=' + Date.now(), { cache: 'no-store' })
      .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
      .then(function (d) { if (!d.ok || !Array.isArray(d.photos)) throw new Error('bad feed'); apply(d); setOnline(true); })
      .catch(function () { setOnline(false); })
      .then(function () { setTimeout(poll, POLL); });
  }

  /* Fullscreen + auto-hiding controls */
  function toggleFs() {
    var d = document;
    if (!d.fullscreenElement) { (d.documentElement.requestFullscreen || function () { return Promise.reject(); }).call(d.documentElement).catch(function () {}); }
    else if (d.exitFullscreen) d.exitFullscreen();
  }
  fsBtn.addEventListener('click', toggleFs);
  document.addEventListener('keydown', function (e) { if (e.key === 'f' || e.key === 'F') toggleFs(); });
  var hideT;
  function wake() {
    controls.classList.add('visible'); document.body.classList.remove('hide-cursor');
    clearTimeout(hideT);
    hideT = setTimeout(function () { controls.classList.remove('visible'); document.body.classList.add('hide-cursor'); }, 3000);
  }
  ['mousemove', 'keydown', 'touchstart'].forEach(function (n) { document.addEventListener(n, wake, { passive: true }); });
  wake();

  // Retry images that failed earlier, once a minute.
  setInterval(function () { q.clearFailed(); }, 60000);

  // Ask the screen not to sleep (supported browsers only).
  function keepAwake() { try { if (navigator.wakeLock) navigator.wakeLock.request('screen').catch(function () {}); } catch (e) { /* ignore */ } }
  keepAwake(); document.addEventListener('visibilitychange', function () { if (!document.hidden) keepAwake(); });

  showEmpty(true);
  poll();
})();
