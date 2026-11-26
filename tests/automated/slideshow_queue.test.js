// Run with:  node tests/automated/slideshow_queue.test.js   (Node 16+, no dependencies)
const assert = require('assert');
const SlideQueue = require('../../assets/js/queue.js');
let passed = 0;
function test(name, fn) { try { fn(); passed++; console.log('  ok   ' + name); } catch (e) { console.error('  FAIL ' + name + '\n       ' + e.message); process.exitCode = 1; } }
const play = (q, n) => Array.from({ length: n }, () => q.next());

test('first load plays photos in chronological order and loops', () => {
  const q = new SlideQueue(); q.update(['a', 'b', 'c']);
  assert.deepStrictEqual(play(q, 5), ['a', 'b', 'c', 'a', 'b']);
});
test('empty list returns null', () => { const q = new SlideQueue(); q.update([]); assert.strictEqual(q.next(), null); });
test('newly uploaded photo plays next, then the rotation continues where it left off', () => {
  const q = new SlideQueue(); q.update(['a', 'b', 'c']);
  assert.strictEqual(q.next(), 'a');
  q.update(['a', 'b', 'c', 'd']);                    // d uploaded while a is on screen
  assert.deepStrictEqual(play(q, 4), ['d', 'b', 'c', 'a']);
});
test('several simultaneous uploads all play before the rotation resumes, each exactly once', () => {
  const q = new SlideQueue(); q.update(['a', 'b']); q.next();
  q.update(['a', 'b', 'x', 'y', 'z']);
  assert.deepStrictEqual(play(q, 4), ['x', 'y', 'z', 'b']);
});
test('polling an unchanged list does not disturb the current slide or queue', () => {
  const q = new SlideQueue(); q.update(['a', 'b', 'c']); q.next();
  const r = q.update(['a', 'b', 'c']);
  assert.deepStrictEqual(r.added, []); assert.strictEqual(r.currentRemoved, false); assert.strictEqual(q.current, 'a');
  assert.strictEqual(q.next(), 'b');
});
test('withdrawn/deleted photo is removed from the rotation', () => {
  const q = new SlideQueue(); q.update(['a', 'b', 'c']); q.next();
  q.update(['a', 'c']);
  assert.deepStrictEqual(play(q, 3), ['c', 'a', 'c']);
});
test('removal of the photo currently on screen is reported', () => {
  const q = new SlideQueue(); q.update(['a', 'b', 'c']); q.next(); q.next();   // on b
  const r = q.update(['a', 'c']);
  assert.strictEqual(r.currentRemoved, true);
  assert.strictEqual(q.next(), 'c');                                           // continues after b's old position
});
test('removed photo that was waiting in the priority queue is never shown', () => {
  const q = new SlideQueue(); q.update(['a']); q.next();
  q.update(['a', 'n']); q.update(['a']);
  assert.deepStrictEqual(play(q, 2), ['a', 'a']);
});
test('duplicate tokens from the server are collapsed (no duplicate slides)', () => {
  const q = new SlideQueue(); q.update(['a', 'a', 'b', 'b']);
  assert.strictEqual(q.size(), 2); assert.deepStrictEqual(play(q, 4), ['a', 'b', 'a', 'b']);
});
test('empty slideshow gets its first photos: they are playable immediately', () => {
  const q = new SlideQueue(); q.update([]); assert.strictEqual(q.next(), null);
  q.update(['a', 'b']); assert.deepStrictEqual(play(q, 3), ['a', 'b', 'a']);
});
test('failed images are skipped; if all fail next() returns null until cleared', () => {
  const q = new SlideQueue(); q.update(['a', 'b']);
  q.markFailed('a'); assert.deepStrictEqual(play(q, 3), ['b', 'b', 'b']);
  q.markFailed('b'); assert.strictEqual(q.next(), null);
  q.clearFailed(); assert.notStrictEqual(q.next(), null);
});
test('previous photos of a returning visitor appear (they are simply part of the server list)', () => {
  const q = new SlideQueue(); q.update(['old1', 'old2', 'other']);
  q.next();
  q.update(['old1', 'old2', 'other', 'new1']);   // returning visitor uploads one more; old ones remain
  assert.ok(q.known.has('old1') && q.known.has('old2') && q.known.has('new1'));
});
console.log('\n' + passed + ' tests passed' + (process.exitCode ? ' — WITH FAILURES' : ''));
