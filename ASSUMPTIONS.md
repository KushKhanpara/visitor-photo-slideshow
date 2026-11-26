# Assumptions

## 1. Official requirements (not assumptions)
1. Each visitor is asked for their name and photos.
2. A photo plays on the slideshow display for a set duration as soon as its upload completes.
3. A returning visitor's previous photos also play.
4. Every gap-filling assumption is documented (this file).
Also required: README, ASSUMPTIONS, AI_LOG, ARCHITECTURE, tests/test plan, `.env.example`, meaningful Git history, one public GitHub repository.

## 2. Assumptions (gaps in the brief)
| Area | Assumption | Reason |
|---|---|---|
| **Returning visitors** | Identified by a private **visitor code** (`VPS-XXXX-XXXX-XXXX`), 12 characters from a 32-symbol alphabet (no 0/O/1/I) = 60 bits of randomness, generated with a CSPRNG. Shown once at registration. | Names are not unique and are guessable; no login/e-mail was specified for a walk-in event. |
| Code storage | Only an HMAC-SHA256 of the code (keyed with `APP_KEY`) plus the last 4 characters are stored. Lost codes cannot be recovered; the visitor registers again or an admin helps. | A database leak should not reveal working codes. |
| Code entry | Case, spaces and dashes are ignored; the `VPS-` prefix is optional. | Easier on phones/printed slips. |
| Visitor names | 2–60 characters, letters (any script), spaces, `. ' ’ -`. Not unique. | Basic hygiene; supports non-English names. |
| Visitor sessions | After registration/sign-in the PHP session identifies the visitor (idle timeout 120 min). Codes are never placed in URLs. | Prevents leaking the code via links/history/referrers. |
| **Display duration** | Default 8 s per photo; admin can set 3–300 s. Changes apply from the next slide. | Brief gave "a specific duration". |
| "As soon as upload completes" | The new photo plays **after the slide currently on screen finishes** (≤ the duration), ahead of the normal rotation, then rotation resumes. The TV page polls every 3 s, so detection delay is ≤ 3 s. | Cutting a slide short mid-display feels abrupt; the brief did not specify. |
| Slideshow order | Chronological (oldest first), looping. Recent uploads jump the queue once. | Simple and predictable; returning visitors' old photos appear in their original position. |
| Smart TV | Any modern browser (Chrome/Edge/Firefox, most Smart-TV browsers) opening `slideshow.php`. No casting/app. | Lowest-effort universal option. |
| **Supported formats** | JPG, JPEG, PNG, WEBP. Extension, real MIME type and image decoding must all agree. Animated WEBP and GIF are rejected. | Brief-defined formats; stricter checks avoid disguised files. |
| **Limits** | 10 MB per image, 10 files per request, 200 photos per visitor, minimum 16×16 px, maximum 40 megapixels, longest side stored at ≤ 1920 px. All except pixels/min side are in `.env`. Larger selections are sent as several 10-file requests. | Brief gave 10 MB / 10 files; the rest protect server memory and storage. |
| Stored format | With GD, every photo is re-encoded as JPEG (transparent PNG areas become white) plus a 480 px thumbnail. | Re-drawing removes EXIF/GPS and any hidden payload. |
| No GD | If PHP GD is missing and `REQUIRE_GD=0`, validated originals are stored **unchanged (EXIF not removed)**; with `REQUIRE_GD=1` uploads are refused. | Documented safe fallback. |
| **Consent** | Uploading requires ticking an explicit consent box; consent is recorded per photo with timestamp and consent-text version. The server rejects uploads without it. Admins can withdraw consent but **cannot grant it** on a visitor's behalf. | Photos of people are displayed publicly. No claim of legal compliance (GDPR/DPDP etc.) is made. |
| Withdrawal | Visitor withdraws → photo is excluded from the slideshow feed immediately (TV notices within ~3 s) and is no longer served to the public. Visitor may re-allow it. | Brief: "withdrawn photos must disappear". |
| **Removal request** | Photo is hidden at once (consent set to withdrawn, status `removal_requested`) and a request is queued; an admin deletes the file and row. Visitor cannot undo a request. | Visitor cannot self-delete per the brief ("request removal"); hiding first protects the person while waiting. |
| Retention | Photos are kept until an admin deletes them, the visitor's removal request is processed, or the admin deletes the visitor. No automatic expiry. | Not specified; event organisers decide. |
| Photo URLs | Images are served by `api/image.php` using a 128-bit random token. Public only if consent is granted and the photo is active; otherwise only to its owner or an admin. | Hides paths and sequential IDs. Anyone holding a token of a *public* photo can view it — acceptable because it is on a public screen anyway. |
| Duplicates | Same file (SHA-256) uploaded twice by the same visitor is rejected. Different visitors may upload identical files. Slideshow feed also de-duplicates tokens. | Prevents double-tap/re-submit duplicates. |
| **Concurrency** | Each upload is processed independently with random filenames; files are fully written before the DB row exists; a transaction locks the visitor row so one visitor's parallel uploads keep count/duplicate checks consistent; a unique key is the final guard. Sessions are released before processing so parallel requests don't queue. | Brief asks what happens when several people upload at once. |
| Incomplete uploads | A photo row (and thus slideshow entry) exists only after the files were written successfully; failures delete partial files; `scripts/cleanup_orphans.php` removes strays older than 1 h. | |
| Partial batch failure | Each file in a batch succeeds or fails independently and is reported individually. | |
| Rate limits (per IP) | 10 wrong visitor codes / 15 min; 5 wrong admin logins / 15 min; 10 registrations / hour; 60 upload requests / 10 min. Stored in MySQL. | Brute-force and abuse protection. Devices on one NAT/proxy share an IP; tune in code if needed. |
| Admin | Created only through the CLI script; password ≥ 10 chars, bcrypt via `password_hash`. No self-service reset (use `--reset`). Single role. | Brief: CLI-only setup, no hard-coded passwords. |
| Slide captions | Off by default; if enabled shows the visitor's **first name only**. | Privacy by default. |
| Hosting | Local XAMPP on Windows; HTTP on a trusted LAN. Use HTTPS for any public deployment (session cookie becomes `Secure` automatically). | Course environment. No deployment was made. |
| CDN | Bootstrap 5 is loaded from jsDelivr on visitor/admin pages. | Keeps the repo small; vendor it locally for offline events. |
| Error handling | Users see generic messages; details go to the PHP error log (and screen only if `APP_ENV=development`). | Avoid leaking internals. |
| Time | Timestamps are shown as stored by MySQL (server local time). | Single-venue event. |

## 3. Additional features (beyond the brief)
Thumbnails, drag-and-drop, admin search/pagination, removal-request queue, connection-lost badge on the TV page, wake-lock request, orphan-file cleanup script, configurable limits, HTTP smoke-test script.
