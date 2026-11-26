/* Admin: confirmation prompts for destructive forms (forms carry data-confirm). */
(function () {
  'use strict';
  document.addEventListener('submit', function (ev) {
    var msg = ev.target.getAttribute && ev.target.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) ev.preventDefault();
  });
})();
