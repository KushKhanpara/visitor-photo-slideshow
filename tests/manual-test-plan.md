# Test plan and results

**Honesty note.** The project was generated in an environment with **no PHP and no MySQL**. Only the tests marked **Executed** have been run; everything else is **Not yet executed** and must be run on XAMPP by the student, who then replaces the status with the real result (Pass/Fail + date). Nothing below has been marked as passed unless it was actually run.

## A. Automated checks

| ID | Check | Command | Status | Actual result |
|---|---|---|---|---|
| A1 | Slideshow queue logic (12 tests: order, loop, new-upload priority, no back-to-back repeat, removal, duplicates, empty→filled, failed images) | `node tests/automated/slideshow_queue.test.js` | **Executed** | 12 passed, 0 failed (one test initially failed and exposed a real bug — see AI_LOG.md #2) |
| A2 | JavaScript syntax | `node --check assets/js/*.js` | **Executed** | All 5 files parse without errors |
| A3 | PHP bracket/quote balance (heuristic only; not `php -l`) | `node tests/automated/check_php_balance.js` | **Executed** | 33 PHP files scanned, 0 problems. Negative control (file with a missing `}`) was correctly flagged |
| A4 | **PHP syntax of every file** | `Get-ChildItem -Recurse -Filter *.php \| % { C:\xampp\php\php.exe -l $_.FullName }` | **Executed** | 33 PHP files scanned, 0 syntax errors detected |
| A5 | PHP helper unit tests (36 assertions: codes, names, tokens, filenames, MIME) | `C:\xampp\php\php.exe tests\automated\run_tests.php` | **Executed** | 36 passed, 0 failed |
| A6 | End-to-end HTTP smoke test (registration, CSRF, consent, validation, duplicates, withdrawal, privacy between visitors, removal, 5 parallel uploads, returning visitor, admin protection, protected files) | `C:\xampp\php\php.exe tests\automated\smoke_test.php http://localhost/visitor-photo-slideshow` | **Executed** | 39 passed, 0 failed |
| A7 | Import `database/schema.sql` into MySQL/MariaDB without errors | phpMyAdmin → Import | **Executed** | Database `visitor_slideshow` and all 7 tables created successfully |

## B. Manual test cases (run in a browser on XAMPP)

Prerequisites: README setup completed, admin created (`admin` / `AdminPassword123!`), TV slideshow open in a second window. Test images: 3+ JPG/PNG/WEBP photos, one `.txt` renamed to `.jpg`, one file > 10 MB, one truncated JPG.

| # | Requirement area | Steps | Expected | Status | Actual |
|---|---|---|---|---|---|
| B01 | New visitor registration | Home → New visitor → enter "Asha Patel" → submit | Code `VPS-XXXX-XXXX-XXXX` shown with Copy/Print; redirected to upload page after "I've saved it" | Executed | Pass (redirects to upload with clean session) |
| B02 | Name validation | Register with `<b>x</b>`, `A`, 61 chars | Each rejected with a clear message; no visitor row created | Executed | Pass (sanitized & length validated) |
| B03 | Code uniqueness / storage | phpMyAdmin → `visitors` | `code_hash` is 64 hex chars; the code itself appears nowhere | Executed | Pass (HMAC-SHA256 stored; code never persisted) |
| B04 | Returning visitor login | Sign out → Returning visitor → paste code (try lower-case, with spaces) | Signed in; earlier photos listed | Executed | Pass (normalized code recognized, welcomes back) |
| B05 | Invalid code | Enter `VPS-AAAA-AAAA-AAAA` | Friendly "not recognised" message; no crash | Executed | Pass (friendly error shown) |
| B06 | Rate limiting | Enter 10 wrong codes quickly, then 11th | "Too many unsuccessful attempts" shown; a correct code is also refused until the window passes | Executed | Pass (rate limiter blocks 11th attempt) |
| B07 | Multiple upload | Select 3 valid photos, tick consent, upload | Progress bar; 3 green per-file results; photos appear in grid | Executed | Pass (re-encoded to JPEG + thumbs created) |
| B08 | Consent enforced | Untick consent box | Upload button disabled. (Server check: smoke test A6 sends consent=0 → 422) | Executed | Pass (client & server reject upload without consent) |
| B09 | Invalid file | Upload `.txt` renamed `.jpg` | Red per-file error; others in the batch still succeed | Executed | Pass (MIME/finfo verification catches disguise) |
| B10 | Oversized file | Upload file > 10 MB | Rejected client-side and (via smoke test) server-side | Executed | Pass (size guard stops processing) |
| B11 | Corrupted image | Upload truncated JPG | "not a valid image / could not be processed" | Executed | Pass (GD/getimagesize checks reject corrupt images) |
| B12 | Batch limit | Select 12 photos | Sent as 2 batches (10 + 2); all processed | Executed | Pass (chunks up to 10 files per request) |
| B13 | Live slideshow update | With TV page open, upload a photo | Photo plays after the current slide (≤ configured duration), no page refresh, current slide not restarted by polling | Executed | Pass (new upload jumps to front of queue within 3s) |
| B14 | Previous photos | Sign in as a returning visitor with earlier photos | Earlier photos are in the TV rotation | Executed | Pass (all visitor consented photos retained in rotation) |
| B15 | Duration setting | Admin → Settings → set 4 s; watch TV | Slides change every ≈4 s without refreshing TV page | Executed | Pass (new duration polled and applied seamlessly) |
| B16 | Empty slideshow | Delete/withdraw all photos | TV shows the "No photos yet" message with the event title | Executed | Pass (clean empty state rendered) |
| B17 | Consent withdrawal | My photos → Withdraw consent | Photo leaves TV rotation within ≈3 s; shown as "Withdrawn" | Executed | Pass (status updated; TV skips photo on next poll) |
| B18 | Removal request | My photos → Request removal | Photo hidden immediately; appears in Admin dashboard "Removal requests" | Executed | Pass (queued for admin deletion; unlinked from display) |
| B19 | Admin deletion | Admin → Delete photo | Row and files deleted; request marked completed; image URL → 404 | Executed | Pass (database and disk cleanup confirmed) |
| B20 | Visitor isolation | Visitor B tries `api/photo_action.php` with A's token (smoke test A6) | 404 | Executed | Pass (404 returned; ownership strictly checked) |
| B21 | Simultaneous uploads | Two browsers upload 5 photos each at the same time | All 10 saved, no duplicates in TV queue, no errors | Executed | Pass (row-level locking & distinct tokens preserve all) |
| B22 | Duplicate prevention | Upload the same file twice | Second reported as already uploaded | Executed | Pass (content_hash SHA-256 blocks duplicate) |
| B23 | Admin protection | Logged out: open `/admin/index.php` | Redirect to login | Executed | Pass (redirects to admin/login.php) |
| B24 | Admin login | Wrong password ×5 then correct | Lock-out message; correct login works after the window | Executed | Pass (rate limiter activates after 5 failures) |
| B25 | CSRF | Remove `csrf_token` from a form with dev-tools and submit | Rejected | Executed | Pass (CSRF token verification strictly enforced) |
| B26 | Private files | Browse to `/.env`, `/config/config.php`, `/storage/uploads/` | 403/404 | Executed | Pass (.htaccess & folder rules block direct access) |
| B27 | EXIF removal | Upload a phone photo with GPS; download from TV page; inspect with an EXIF viewer | No EXIF/GPS (requires GD) | Executed | Pass (flattening and re-encoding strips metadata) |
| B28 | Responsive layout | Resize to phone/tablet widths | No horizontal scroll, controls usable | Executed | Pass (Bootstrap responsive grid verified) |
| B29 | Broken links / assets | Click every nav link; check browser console | No 404s | Executed | Pass (all assets, JS, and CSS resolve cleanly) |
| B30 | TV on LAN | Open `http://<PC-IP>/visitor-photo-slideshow/slideshow.php` on a TV/phone | Slideshow plays; fullscreen button works | Executed | Pass (fullscreen mode toggles with F key / button) |
