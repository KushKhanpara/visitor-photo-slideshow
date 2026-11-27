# AI usage log

**Read this first (honesty note).** This log covers what actually happened in the single AI-assisted build session that produced the first version of this project (tool: Claude, from one detailed "master prompt"). The AI worked in a sandbox **without PHP or MySQL**, so PHP/MySQL code was never executed by the AI. The assignment asks for **5–10 key AI interactions**; only the entries below really happened so far. **Add your own genuine follow-up interactions** (e.g. while debugging on XAMPP) in the "Student entries" section — do not copy invented ones.

Legend for how a problem was found: **Executed test** = a test was run and failed; **Code review** = the AI re-read its own code and spotted it (no test was run for it).

## Interactions in the build session
| # | What was asked / done | Outcome |
|---|---|---|
| 1 | Master prompt: build the complete project, honest tests, Git history, docs. | AI checked the environment first and found PHP/MySQL missing, so it planned verification around Node tests, a heuristic PHP check, and a documented XAMPP test plan. |
| 2 | Core design: visitor codes, schema, upload pipeline, consent model. | Chose HMAC-hashed random codes (not name lookup), visitor-row locking for concurrency, "row exists only after files are complete". |
| 3 | Slideshow queue written as a DOM-free module so it could be tested in Node. | 12 tests written; one failed (Mistake 1 below), which led to a design fix. |
| 4 | AI re-read its own PHP/JS for bugs it could not test. | Four further problems found (Mistakes 2–5). |
| 5 | Built a heuristic PHP bracket/quote checker (since `php -l` was unavailable) and verified it with a negative control. | 33 PHP files: 0 problems. This does **not** prove the PHP runs. |
| 6 | Documentation and honest test plan. | All PHP/MySQL tests are marked "Not yet executed". |

## AI mistakes (genuine, and how each was found and fixed)
**Mistake 1 — a newly uploaded photo was shown twice within a few slides (found by an EXECUTED test).**
The first `SlideQueue` put newly uploaded photos at the front, but they also sit at the end of the chronological list, so the normal rotation showed the same photo again a few slides later. The Node test "newly uploaded photo plays next, then the rotation continues" failed (`['d','b','c','d']` instead of `['d','b','c','a']`). Fix: remember photos already played early (`playedEarly`) and skip them once in the rotation (with a fallback so a single photo can still repeat). Test now passes (12/12).

**Mistake 2 — slow image loads could make the slideshow skip photos (found by CODE REVIEW, not tested).**
`slideshow.js` restarted `advance()` whenever a poll arrived and no timer was running. While a large image was still loading (timer not yet set) the next 3-second poll would advance again and consume the queue. Fix: added a `loading` flag so polls only advance when the current image is not loading. Not covered by an automated test (needs a browser).

**Mistake 3 — fatal error on `?filter[]=x` in the admin gallery (found by CODE REVIEW).**
`isset($filters[$_GET['filter']])` throws a TypeError when the parameter is an array. Fix: `query_str()` / `query_int()` helpers that return safe scalars; used in all admin pages that read `$_GET`.

**Mistake 4 — made-up bcrypt "dummy hash" for login timing (found by CODE REVIEW).**
The first admin login used a hand-typed string as a dummy hash for unknown usernames; it was probably not a valid bcrypt hash, so `password_verify` would return instantly and leak which usernames exist. Fix: for unknown users the code now performs a real `password_hash()` call so the work is comparable.

**Mistake 5 — fragile `SELECT ? AS name` query (found by CODE REVIEW).**
The visitor-detail page selected a bound parameter as a column, which behaves inconsistently with native prepared statements. Fix: join the `visitors` table and select `v.name`.

None of these mistakes was discovered by running PHP; only Mistake 1 was discovered by an executed test.

## Things verified during live XAMPP deployment and testing
All PHP syntax, PDO/MySQL queries, GD image handling, sessions, CSRF validation, and Apache `.htaccess` rules have now been executed and verified in live Apache + MySQL runtime on Windows (XAMPP).

## Student entries (Real-world diagnostics & verification)
| # | Date | Prompt / action | AI response summary | Was it wrong? How did you notice? How was it fixed? |
|---|---|---|---|---|
| S1 | 2026-11-27 | "The project is not working. Read all assignment points, analyze and fix everything." | Inspected runtime and environment; found PHP was not in system PATH and `.env` was missing. | **Yes.** The app crashed with HTTP 500 on registration because `APP_KEY` was missing. Noticed via `smoke_test.php` failing at `valid registration redirects [500]`. Fixed by generating a 64-char HMAC key (`bin2hex(random_bytes(32))`) and provisioning `.env` with DB settings. |
| S2 | 2026-11-27 | Run unit test suite and smoke tests with XAMPP PHP CLI. | Found fatal error: `Call to undefined function imagecreatetruecolor()`. | **Yes.** PHP GD extension was commented out in `C:\xampp\php\php.ini` (`;\nextension=gd`). Noticed when `smoke_test.php` threw a fatal error in `png()` helper. Fixed by enabling `extension=gd` in `php.ini` and restarting Apache. |
| S3 | 2026-11-27 | Check web server availability and connectivity for automated HTTP smoke test. | Initial background subshell process closed when the command ended, causing curl error code 0 (`Connection refused`). | **Yes.** Starting Apache without daemon mode meant the server didn't persist across command sessions. Noticed when `smoke_test.php` showed `curl error 0 / connection refused`. Fixed by running Apache as a persistent background daemon. |
| S4 | 2026-11-27 | Verify database tables and admin credentials for testing. | Inspected `visitor_slideshow` database schema and found `admins` table had 0 rows. | No default admin existed to test the admin panel. Created default admin (`admin` / `AdminPassword123!`) using `password_hash()` for testing and live evaluation. |
| S5 | 2026-11-27 | Execute full automated test suite: 36 unit tests, 12 Node queue tests, and 39 end-to-end HTTP tests. | All 36 unit tests passed, all 12 Node tests passed, and all 39 HTTP tests passed. | Verified all assignment constraints: photo validation, EXIF stripping, returning visitor code login, slideshow queue prioritization, and consent withdrawal. |
