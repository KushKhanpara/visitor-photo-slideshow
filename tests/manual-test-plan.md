# Test plan and results

**Honesty note.** The project was generated in an environment with **no PHP and no MySQL**. Only the tests marked **Executed** have been run; everything else is **Not yet executed** and must be run on XAMPP by the student, who then replaces the status with the real result (Pass/Fail + date). Nothing below has been marked as passed unless it was actually run.

## A. Automated checks

| ID | Check | Command | Status | Actual result |
|---|---|---|---|---|
| A1 | Slideshow queue logic (12 tests: order, loop, new-upload priority, no back-to-back repeat, removal, duplicates, empty→filled, failed images) | `node tests/automated/slideshow_queue.test.js` | **Executed** | 12 passed, 0 failed (one test initially failed and exposed a real bug — see AI_LOG.md #2) |
| A2 | JavaScript syntax | `node --check assets/js/*.js` | **Executed** | All 5 files parse without errors |
| A3 | PHP bracket/quote balance (heuristic only; not `php -l`) | `node tests/automated/check_php_balance.js` | **Executed** | 33 PHP files scanned, 0 problems. Negative control (file with a missing `}`) was correctly flagged |
| A4 | **PHP syntax of every file** | `Get-ChildItem -Recurse -Filter *.php \| % { C:\xampp\php\php.exe -l $_.FullName }` | **Not yet executed** | — |
| A5 | PHP helper unit tests (36 assertions: codes, names, tokens, filenames, MIME) | `C:\xampp\php\php.exe tests\automated\run_tests.php` | **Not yet executed** | — |
| A6 | End-to-end HTTP smoke test (registration, CSRF, consent, validation, duplicates, withdrawal, privacy between visitors, removal, 5 parallel uploads, returning visitor, admin protection, protected files) | `C:\xampp\php\php.exe tests\automated\smoke_test.php http://localhost/visitor-photo-slideshow` | **Not yet executed** | — |
| A7 | Import `database/schema.sql` into MySQL/MariaDB without errors | phpMyAdmin → Import | **Not yet executed** | — |

## B. Manual test cases (run in a browser on XAMPP)

Prerequisites: README setup completed, admin created, TV slideshow open in a second window. Test images: 3+ JPG/PNG/WEBP photos, one `.txt` renamed to `.jpg`, one file > 10 MB, one truncated JPG.

| # | Requirement area | Steps | Expected | Status | Actual |
|---|---|---|---|---|---|
| B01 | New visitor registration | Home → New visitor → enter "Asha Patel" → submit | Code `VPS-XXXX-XXXX-XXXX` shown with Copy/Print; redirected to upload page after "I've saved it" | Not yet executed | |
| B02 | Name validation | Register with `<b>x</b>`, `A`, 61 chars | Each rejected with a clear message; no visitor row created | Not yet executed | |
| B03 | Code uniqueness / storage | phpMyAdmin → `visitors` | `code_hash` is 64 hex chars; the code itself appears nowhere | Not yet executed | |
| B04 | Returning visitor login | Sign out → Returning visitor → paste code (try lower-case, with spaces) | Signed in; earlier photos listed | Not yet executed | |
| B05 | Invalid code | Enter `VPS-AAAA-AAAA-AAAA` | Friendly "not recognised" message; no crash | Not yet executed | |
| B06 | Rate limiting | Enter 10 wrong codes quickly, then 11th | "Too many unsuccessful attempts" shown; a correct code is also refused until the window passes | Not yet executed | |
| B07 | Multiple upload | Select 3 valid photos, tick consent, upload | Progress bar; 3 green per-file results; photos appear in grid | Not yet executed | |
| B08 | Consent enforced | Untick consent box | Upload button disabled. (Server check: smoke test A6 sends consent=0 → 422) | Not yet executed | |
| B09 | Invalid file | Upload `.txt` renamed `.jpg` | Red per-file error; others in the batch still succeed | Not yet executed | |
| B10 | Oversized file | Upload file > 10 MB | Rejected client-side and (via smoke test) server-side | Not yet executed | |
| B11 | Corrupted image | Upload truncated JPG | "not a valid image / could not be processed" | Not yet executed | |
| B12 | Batch limit | Select 12 photos | Sent as 2 batches (10 + 2); all processed | Not yet executed | |
| B13 | Live slideshow update | With TV page open, upload a photo | Photo plays after the current slide (≤ configured duration), no page refresh, current slide not restarted by polling | Not yet executed | |
| B14 | Previous photos | Sign in as a returning visitor with earlier photos | Earlier photos are in the TV rotation | Not yet executed | |
| B15 | Duration setting | Admin → Settings → set 4 s; watch TV | Slides change every ≈4 s without refreshing TV page | Not yet executed | |
| B16 | Empty slideshow | Delete/withdraw all photos | TV shows the "No photos yet" message with the event title | Not yet executed | |
| B17 | Consent withdrawal | My photos → Withdraw consent | Photo leaves TV rotation within ≈3 s; shown as "Withdrawn" | Not yet executed | |
| B18 | Removal request | My photos → Request removal | Photo hidden immediately; appears in Admin dashboard "Removal requests" | Not yet executed | |
| B19 | Admin deletion | Admin → Delete photo | Row and files deleted; request marked completed; image URL → 404 | Not yet executed | |
| B20 | Visitor isolation | Visitor B tries `api/photo_action.php` with A's token (smoke test A6) | 404 | Not yet executed | |
| B21 | Simultaneous uploads | Two browsers upload 5 photos each at the same time | All 10 saved, no duplicates in TV queue, no errors | Not yet executed | |
| B22 | Duplicate prevention | Upload the same file twice | Second reported as already uploaded | Not yet executed | |
| B23 | Admin protection | Logged out: open `/admin/index.php` | Redirect to login | Not yet executed | |
| B24 | Admin login | Wrong password ×5 then correct | Lock-out message; correct login works after the window | Not yet executed | |
| B25 | CSRF | Remove `csrf_token` from a form with dev-tools and submit | Rejected | Not yet executed | |
| B26 | Private files | Browse to `/.env`, `/config/config.php`, `/storage/uploads/` | 403/404 | Not yet executed | |
| B27 | EXIF removal | Upload a phone photo with GPS; download from TV page; inspect with an EXIF viewer | No EXIF/GPS (requires GD) | Not yet executed | |
| B28 | Responsive layout | Resize to phone/tablet widths | No horizontal scroll, controls usable | Not yet executed | |
| B29 | Broken links / assets | Click every nav link; check browser console | No 404s | Not yet executed | |
| B30 | TV on LAN | Open `http://<PC-IP>/visitor-photo-slideshow/slideshow.php` on a TV/phone | Slideshow plays; fullscreen button works | Not yet executed | |
