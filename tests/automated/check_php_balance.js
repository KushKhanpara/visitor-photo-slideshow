// Heuristic static check for PHP files when `php -l` is unavailable: balanced (), [], {} and terminated strings/comments
// inside <?php ... ?> blocks. NOT a substitute for `php -l` — run `php -l` on XAMPP (see tests/manual-test-plan.md).
// Usage: node tests/automated/check_php_balance.js
const fs = require('fs'), path = require('path');
const root = path.join(__dirname, '..', '..');
function walk(d, out = []) {
  for (const f of fs.readdirSync(d, { withFileTypes: true })) {
    if (['.git', 'storage', 'node_modules'].includes(f.name)) continue;
    const p = path.join(d, f.name);
    f.isDirectory() ? walk(p, out) : p.endsWith('.php') && out.push(p);
  }
  return out;
}
function check(src) {
  const st = [], pairs = { ')': '(', ']': '[', '}': '{' };
  let i = 0, line = 1, php = false;
  const err = (m) => `line ${line}: ${m}`;
  while (i < src.length) {
    const c = src[i], n = src[i + 1];
    if (!php) {
      if (src.startsWith('<?php', i)) { php = true; i += 5; continue; }
      if (src.startsWith('<?=', i)) { php = true; i += 3; continue; }
      if (c === '\n') line++;
      i++; continue;
    }
    if (c === '\n') { line++; i++; continue; }
    if (c === '?' && n === '>') { php = false; i += 2; continue; }
    if ((c === '/' && n === '/') || c === '#') { while (i < src.length && src[i] !== '\n') { if (src[i] === '?' && src[i + 1] === '>') break; i++; } continue; }
    if (c === '/' && n === '*') { const e = src.indexOf('*/', i + 2); if (e < 0) return err('unterminated /* comment'); line += (src.slice(i, e).match(/\n/g) || []).length; i = e + 2; continue; }
    if (c === "'" || c === '"') {
      const q = c; i++; const startLine = line;
      while (i < src.length && src[i] !== q) { if (src[i] === '\\') i++; if (src[i] === '\n') line++; i++; }
      if (i >= src.length) return `line ${startLine}: unterminated string`;
      i++; continue;
    }
    if ('([{'.includes(c)) st.push([c, line]);
    else if (')]}'.includes(c)) { const t = st.pop(); if (!t || t[0] !== pairs[c]) return err(`unexpected '${c}'` + (t ? ` (opened '${t[0]}' at line ${t[1]})` : '')); }
    i++;
  }
  if (st.length) return `unclosed '${st[st.length - 1][0]}' opened at line ${st[st.length - 1][1]}`;
  return null;
}
let bad = 0;
const files = walk(root);
for (const f of files) { const r = check(fs.readFileSync(f, 'utf8')); if (r) { bad++; console.error('FAIL ' + path.relative(root, f) + ' — ' + r); } }
console.log(`${files.length} PHP files scanned, ${bad} problem(s) found (heuristic check only).`);
process.exitCode = bad ? 1 : 0;
