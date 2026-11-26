/* Slideshow queue logic — pure (no DOM) so it can be unit-tested in Node. Works in browsers (window.SlideQueue) and Node (module.exports). */
(function (root, factory) {
  if (typeof module === 'object' && module.exports) module.exports = factory();
  else root.SlideQueue = factory();
})(typeof self !== 'undefined' ? self : this, function () {
  'use strict';

  function SlideQueue() {
    this.order = [];          // tokens in chronological order (as sent by the server; no duplicates)
    this.known = new Set();
    this.priority = [];       // newly uploaded photos: play next, ahead of the regular rotation
    this.cursor = null;       // last token shown by the regular rotation
    this.current = null;      // token on screen now
    this.failed = new Set();  // tokens whose image failed to load (skipped until clearFailed)
    this.playedEarly = new Set(); // priority photos already shown this cycle: the rotation skips them once (no back-to-back repeats)
    this.initialised = false;
  }

  /** Apply a fresh list from the server. Returns {added:[], removed:[], currentRemoved:boolean}. */
  SlideQueue.prototype.update = function (tokens) {
    var seen = new Set(), clean = [], i;
    for (i = 0; i < tokens.length; i++) if (!seen.has(tokens[i])) { seen.add(tokens[i]); clean.push(tokens[i]); }   // de-duplicate

    var oldOrder = this.order, wasInit = this.initialised, added = [], removed = [];
    clean.forEach(function (t) { if (!this.known.has(t)) added.push(t); }, this);
    oldOrder.forEach(function (t) { if (!seen.has(t)) removed.push(t); });

    if (wasInit) added.forEach(function (t) { this.priority.push(t); }, this);   // first load plays in order; later arrivals jump the queue
    this.priority = this.priority.filter(function (t) { return seen.has(t); });

    if (this.cursor !== null && !seen.has(this.cursor)) {   // step back to the nearest surviving predecessor
      var idx = oldOrder.indexOf(this.cursor), c = null;
      for (i = idx - 1; i >= 0; i--) if (seen.has(oldOrder[i])) { c = oldOrder[i]; break; }
      this.cursor = c;
    }
    var currentRemoved = this.current !== null && !seen.has(this.current);
    if (currentRemoved) this.current = null;

    this.failed.forEach(function (t) { if (!seen.has(t)) this.failed.delete(t); }, this);
    this.playedEarly.forEach(function (t) { if (!seen.has(t)) this.playedEarly.delete(t); }, this);
    this.order = clean; this.known = seen; this.initialised = true;
    return { added: added, removed: removed, currentRemoved: currentRemoved };
  };

  /** Choose the next token to show (null when nothing is playable). */
  SlideQueue.prototype.next = function () {
    var t = null;
    while (this.priority.length) {
      var p = this.priority.shift();
      if (this.known.has(p) && !this.failed.has(p)) { t = p; this.playedEarly.add(p); break; }
    }
    if (t === null && this.order.length) {
      var n = this.order.length, start = this.cursor === null ? -1 : this.order.indexOf(this.cursor);
      for (var pass = 0; pass < 2 && t === null; pass++) {
        for (var step = 1; step <= n; step++) {
          var cand = this.order[(start + step) % n];
          if (this.failed.has(cand)) continue;
          if (pass === 0 && this.playedEarly.has(cand)) { this.playedEarly.delete(cand); continue; }
          t = cand; this.cursor = cand; break;
        }
        // pass 1 (fallback) ignores the "already played early" rule so a lone photo can still repeat
      }
    }
    this.current = t;
    return t;
  };

  SlideQueue.prototype.markFailed = function (t) { this.failed.add(t); };
  SlideQueue.prototype.clearFailed = function () { this.failed.clear(); };
  SlideQueue.prototype.size = function () { return this.order.length; };

  return SlideQueue;
});
