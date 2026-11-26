/* Shared helpers: CSRF token, toasts, copy-to-clipboard. Plain browser JS, no dependencies besides Bootstrap CSS. */
(function () {
  'use strict';
  window.VPS = window.VPS || {};

  VPS.csrf = function () {
    var m = document.querySelector('meta[name="csrf-token"]');
    return m ? m.content : '';
  };

  VPS.toast = function (message, type) {
    var box = document.getElementById('toasts');
    if (!box) return;
    var el = document.createElement('div');
    el.className = 'alert alert-' + (type || 'info') + ' shadow fade-in mb-0';
    el.setAttribute('role', type === 'danger' ? 'alert' : 'status');
    el.textContent = message;
    box.appendChild(el);
    setTimeout(function () { el.remove(); }, 5000);
  };

  /** POST form-encoded data with the CSRF header; resolves to parsed JSON (never throws on HTTP errors). */
  VPS.post = function (url, data) {
    return fetch(url, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-Token': VPS.csrf() },
      body: new URLSearchParams(data).toString()
    }).then(function (r) {
      return r.json().catch(function () { return { ok: false, error: 'Unexpected server response.' }; });
    }).catch(function () { return { ok: false, error: 'Network error. Please check your connection.' }; });
  };

  document.addEventListener('click', function (ev) {
    var btn = ev.target.closest('[data-copy]');
    if (btn) {
      var text = document.querySelector(btn.getAttribute('data-copy')).textContent.trim();
      var done = function () { VPS.toast('Visitor code copied to clipboard.', 'success'); };
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(done, function () { VPS.toast('Could not copy automatically — select the code and copy it manually.', 'warning'); });
      } else {
        var r = document.createRange(); r.selectNodeContents(document.querySelector(btn.getAttribute('data-copy')));
        var s = window.getSelection(); s.removeAllRanges(); s.addRange(r);
        VPS.toast('Code selected — press Ctrl+C to copy.', 'info');
      }
    }
    if (ev.target.closest('[data-print]')) window.print();
  });
})();
