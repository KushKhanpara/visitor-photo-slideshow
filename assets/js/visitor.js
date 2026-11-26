/* Visitor page: upload (drag/drop, batches, progress) and photo grid management. */
(function () {
  'use strict';
  var up = document.getElementById('uploader');
  var grid = document.getElementById('photoGrid');
  if (!up || !grid) return;

  var maxFiles = parseInt(up.dataset.maxFiles, 10);
  var maxBytes = parseInt(up.dataset.maxBytes, 10);
  var dz = document.getElementById('dropzone');
  var input = document.getElementById('fileInput');
  var list = document.getElementById('fileList');
  var consent = document.getElementById('consent');
  var btn = document.getElementById('uploadBtn');
  var wrap = document.getElementById('progressWrap');
  var bar = document.getElementById('progressBar');
  var results = document.getElementById('results');
  var selected = [];   // valid files only
  var busy = false;
  var OK_EXT = /\.(jpe?g|png|webp)$/i;

  function fmt(b) { return b >= 1048576 ? (b / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(b / 1024)) + ' KB'; }
  function li(text, cls) { var el = document.createElement('li'); el.className = 'result-row ' + (cls || ''); el.textContent = text; return el; }

  function refreshControls() { btn.disabled = busy || selected.length === 0 || !consent.checked; }

  function addFiles(fileList) {
    Array.prototype.forEach.call(fileList, function (f) {
      if (!OK_EXT.test(f.name)) { list.appendChild(li('✗ ' + f.name + ' — only JPG, PNG or WEBP allowed', 'text-danger')); return; }
      if (f.size > maxBytes) { list.appendChild(li('✗ ' + f.name + ' — larger than ' + fmt(maxBytes), 'text-danger')); return; }
      if (f.size === 0) { list.appendChild(li('✗ ' + f.name + ' — empty file', 'text-danger')); return; }
      selected.push(f);
      list.appendChild(li('✓ ' + f.name + ' (' + fmt(f.size) + ')', 'text-success'));
    });
    refreshControls();
  }

  dz.addEventListener('click', function () { input.click(); });
  dz.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); input.click(); } });
  input.addEventListener('change', function () { addFiles(input.files); input.value = ''; });
  ['dragenter', 'dragover'].forEach(function (n) { dz.addEventListener(n, function (e) { e.preventDefault(); dz.classList.add('dragover'); }); });
  ['dragleave', 'drop'].forEach(function (n) { dz.addEventListener(n, function (e) { e.preventDefault(); dz.classList.remove('dragover'); }); });
  dz.addEventListener('drop', function (e) { addFiles(e.dataTransfer.files); });
  consent.addEventListener('change', refreshControls);

  function sendBatch(batch, onProgress) {
    return new Promise(function (resolve) {
      var xhr = new XMLHttpRequest();
      var fd = new FormData();
      fd.append('consent', '1');
      batch.forEach(function (f) { fd.append('files[]', f, f.name); });
      xhr.open('POST', up.dataset.api);
      xhr.setRequestHeader('X-CSRF-Token', VPS.csrf());
      xhr.upload.onprogress = function (e) { if (e.lengthComputable) onProgress(e.loaded); };
      xhr.onload = function () {
        var data;
        try { data = JSON.parse(xhr.responseText); } catch (err) { data = null; }
        if (data && data.ok && data.results) return resolve(data.results);
        var msg = (data && data.error) || 'Upload failed (server error ' + xhr.status + ').';
        resolve(batch.map(function (f) { return { name: f.name, ok: false, message: msg }; }));
      };
      xhr.onerror = function () {
        resolve(batch.map(function (f) { return { name: f.name, ok: false, message: 'Network error — please try again.' }; }));
      };
      xhr.send(fd);
    });
  }

  btn.addEventListener('click', async function () {
    if (busy || !selected.length || !consent.checked) return;
    busy = true; refreshControls();
    results.textContent = '';
    wrap.classList.remove('d-none');
    var files = selected.slice();
    var total = files.reduce(function (s, f) { return s + f.size; }, 0);
    var done = 0, okCount = 0, failCount = 0;
    for (var i = 0; i < files.length; i += maxFiles) {
      var batch = files.slice(i, i + maxFiles);
      var batchBytes = batch.reduce(function (s, f) { return s + f.size; }, 0);
      var res = await sendBatch(batch, function (loaded) {
        var pct = Math.min(100, Math.round(((done + loaded) / total) * 100));
        bar.style.width = pct + '%'; bar.textContent = pct + '%';
      });
      done += batchBytes;
      res.forEach(function (r) {
        if (r.ok) okCount++; else failCount++;
        results.appendChild(li((r.ok ? '✓ ' : '✗ ') + r.name + ' — ' + r.message, r.ok ? 'text-success' : 'text-danger'));
      });
    }
    bar.style.width = '100%'; bar.textContent = '100%';
    selected = []; list.textContent = ''; busy = false; refreshControls();
    setTimeout(function () { wrap.classList.add('d-none'); bar.style.width = '0%'; }, 1200);
    VPS.toast(okCount + ' uploaded' + (failCount ? ', ' + failCount + ' failed' : '') + '.', failCount ? 'warning' : 'success');
    loadPhotos();
  });

  /* ---------- Photo grid ---------- */
  var LABEL = { on_screen: ['On screen', 'success'], withdrawn: ['Withdrawn — hidden', 'secondary'], removal_requested: ['Removal requested — hidden', 'warning'] };

  function button(text, cls, handler) {
    var b = document.createElement('button');
    b.type = 'button'; b.className = 'btn btn-sm ' + cls; b.textContent = text; b.addEventListener('click', handler);
    return b;
  }

  function renderGrid(photos) {
    grid.textContent = '';
    document.getElementById('photoCount').textContent = photos.length + (photos.length === 1 ? ' photo' : ' photos');
    if (!photos.length) {
      var empty = document.createElement('div');
      empty.className = 'empty-state col-12';
      empty.innerHTML = '<div class="emoji" aria-hidden="true">🖼️</div><h3 class="h5 mt-2">No photos yet</h3><p class="mb-0">Upload your first photo above and it will join the slideshow.</p>';
      grid.appendChild(empty);
      return;
    }
    photos.forEach(function (p) {
      var col = document.createElement('div'); col.className = 'col-6 col-md-4 col-lg-3 fade-in';
      var card = document.createElement('div'); card.className = 'photo-card';
      var img = document.createElement('img');
      img.className = 'thumb'; img.loading = 'lazy'; img.alt = 'Your photo uploaded ' + p.uploaded;
      img.src = grid.dataset.img + '?t=' + encodeURIComponent(p.token) + '&thumb=1';
      var body = document.createElement('div'); body.className = 'body';
      var lab = LABEL[p.state] || LABEL.withdrawn;
      var badge = document.createElement('span'); badge.className = 'badge text-bg-' + lab[1] + ' align-self-start'; badge.textContent = lab[0];
      var date = document.createElement('div'); date.className = 'small text-muted'; date.textContent = 'Uploaded ' + p.uploaded;
      body.appendChild(badge); body.appendChild(date);
      var actions = document.createElement('div'); actions.className = 'd-flex flex-wrap gap-1 mt-auto';
      if (p.state === 'on_screen') actions.appendChild(button('Withdraw consent', 'btn-outline-secondary', function () { act(p.token, 'withdraw_consent', 'Withdraw consent? The photo will be removed from the public screen.'); }));
      if (p.state === 'withdrawn') actions.appendChild(button('Allow on screen', 'btn-outline-success', function () { act(p.token, 'grant_consent', 'Allow this photo to be shown on the public screen again?'); }));
      if (p.state !== 'removal_requested') actions.appendChild(button('Request removal', 'btn-outline-danger', function () { act(p.token, 'request_removal', 'Request permanent removal? The photo is hidden immediately and an administrator will delete it.'); }));
      body.appendChild(actions);
      card.appendChild(img); card.appendChild(body); col.appendChild(card); grid.appendChild(col);
    });
  }

  function loadPhotos() {
    return fetch(grid.dataset.list, { credentials: 'same-origin', cache: 'no-store' })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (!d.ok) throw new Error(d.error);
        renderGrid(d.photos);
      })
      .catch(function () {
        grid.textContent = '';
        var m = document.createElement('div'); m.className = 'alert alert-danger col-12';
        m.textContent = 'Could not load your photos. Your session may have expired — please sign in again.';
        grid.appendChild(m);
      });
  }

  function act(token, action, confirmText) {
    if (!window.confirm(confirmText)) return;
    VPS.post(grid.dataset.action, { token: token, action: action }).then(function (d) {
      VPS.toast(d.ok ? d.message : (d.error || 'Action failed.'), d.ok ? 'success' : 'danger');
      loadPhotos();
    });
  }

  loadPhotos();
})();
