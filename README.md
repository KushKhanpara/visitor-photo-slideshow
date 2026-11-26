# Visitor Photo Slideshow System

MCA Assignment 1 — Full-Stack Development. Visitors register with a name, upload photos, and each photo plays on a full-screen
slideshow (Smart TV or computer) within seconds. Returning visitors sign in with a private code and their earlier photos play again.

> **Status:** code complete, **not yet run on PHP/MySQL** (the build environment had neither). The JavaScript queue logic is unit-tested
> and passing; PHP/MySQL behaviour must be verified on XAMPP using [`tests/manual-test-plan.md`](tests/manual-test-plan.md).
> No deployed URL exists. GitHub URL: _add after you publish (see bottom of this file)_.

## Features
- New-visitor registration → secure random **visitor code** (shown once; only an HMAC hash is stored).
- Returning-visitor sign-in by code (rate-limited). A name alone never identifies anyone.
- Multi-photo upload with progress bar, per-file results, JPG/PNG/WEBP, ≤ 10 MB each, ≤ 10 files per request (all configurable).
- Server-side validation: extension, real MIME type, image decoding, pixel limits; GD **re-encode strips EXIF/GPS**; random filenames; duplicate detection.
- **Consent**: required tick-box at upload; visitors can withdraw consent, re-allow, or request removal; withdrawn photos leave the slideshow within ~3 s.
- Live **TV slideshow** (`slideshow.php`): full-screen, crossfade, polls every 3 s, new uploads play next, deleted/withdrawn photos disappear, empty-state screen, fullscreen button/`F` key.
- **Admin panel**: login, dashboard stats, removal requests, visitor list + details, photo gallery with filters, consent withdrawal, deletion, slideshow duration & settings.
- Security: PDO prepared statements, output escaping, CSRF tokens, session hardening, rate limiting, access-controlled image endpoint, private storage.

## Technology stack (and why)
| Layer | Choice | Reason |
|---|---|---|
| Backend | PHP 8.2+, PDO | Runs on XAMPP with no build step; PDO gives safe prepared statements |
| Database | MySQL / MariaDB | Relational model fits visitors→photos; transactions and unique keys protect concurrent uploads |
| Frontend | HTML5, CSS3, Bootstrap 5 (CDN), vanilla JS, Fetch/XHR | No framework needed; easy to explain |
| TV page | Own lightweight CSS/JS (no Bootstrap) | Fast on Smart-TV browsers |
| Tools | XAMPP, Git, GitHub | Required by the assignment |

Bootstrap is loaded from the jsDelivr CDN, so the PC needs internet access for the visitor/admin pages (the TV page has no external dependencies).
See [ARCHITECTURE.md](ARCHITECTURE.md) for diagrams and the data model.

## Setup on Windows with XAMPP
1. **Install XAMPP** (PHP 8.2 or newer) from apachefriends.org. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. **Copy the project** to `C:\xampp\htdocs\visitor-photo-slideshow`.
3. **PHP settings** — Control Panel → Apache → *Config* → `php.ini`, then confirm/enable (remove leading `;`):
   ```ini
   extension=gd
   extension=fileinfo
   extension=pdo_mysql
   extension=mbstring
   extension=exif
   extension=curl          ; only needed for the smoke test
   upload_max_filesize = 10M
   post_max_size = 128M    ; must hold 10 files x 10 MB
   max_file_uploads = 20
   memory_limit = 256M     ; GD needs RAM to decode large photos
   ```
   Restart Apache. (If GD is unavailable the app still works but stores originals **without** removing EXIF — see ASSUMPTIONS.md.)
4. **Create the database** — open `http://localhost/phpmyadmin` → *Import* → choose `database/schema.sql` → *Go*. This creates `visitor_slideshow`.
   For anything beyond local testing, create a dedicated MySQL user instead of using `root`.
5. **Configure `.env`** — copy `.env.example` to `.env` and edit:
   - `APP_KEY`: generate with `C:\xampp\php\php.exe -r "echo bin2hex(random_bytes(32));"`
   - `DB_USER` / `DB_PASS`: XAMPP default is `root` with an empty password (local testing only).
   - Keep `APP_ENV=development` while testing to see error details; use `production` afterwards.
6. **Create the first administrator** (CLI only, password typed at the prompt, never stored in code):
   ```
   cd C:\xampp\htdocs\visitor-photo-slideshow
   C:\xampp\php\php.exe scripts\create_admin.php
   ```
   (On Windows the password is visible while typing; run `cls` afterwards. Use `--reset` to change an existing admin's password.)
7. **Open the app**: `http://localhost/visitor-photo-slideshow/`

## Using the app
- **New visitor:** Home → *I'm a new visitor* → enter name → copy/print the code → upload photos, tick the consent box.
- **Returning visitor:** Home → *I've been here before* → enter the code → your photos are listed; upload more if you wish.
- **Manage photos:** *My photos* shows each photo's upload date and status (On screen / Withdrawn / Removal requested). Buttons: *Withdraw consent*, *Allow on screen*, *Request removal*.
- **TV slideshow:** open `http://localhost/visitor-photo-slideshow/slideshow.php` on the display, press **F** or the button for fullscreen. For a real TV on the same Wi-Fi, use the PC's IP (`ipconfig` → IPv4), e.g. `http://192.168.1.20/visitor-photo-slideshow/slideshow.php`, and allow Apache through Windows Firewall (private networks).
- **Admin:** `http://localhost/visitor-photo-slideshow/admin/login.php` → Dashboard, Visitors, Photos, Settings (slideshow duration, title, caption option).

## Testing
```
node tests/automated/slideshow_queue.test.js        # slideshow queue logic (executed: 12 passed)
node tests/automated/check_php_balance.js           # heuristic PHP check, no PHP needed (executed: 0 problems)
C:\xampp\php\php.exe -l <file>                      # real PHP syntax check — run on every .php file
C:\xampp\php\php.exe tests\automated\run_tests.php  # PHP helper unit tests (not yet executed)
C:\xampp\php\php.exe tests\automated\smoke_test.php http://localhost/visitor-photo-slideshow   # end-to-end (not yet executed)
```
Full plan with results table: [tests/manual-test-plan.md](tests/manual-test-plan.md).

## Troubleshooting
| Problem | Fix |
|---|---|
| "APP_KEY is not configured" / blank error page | Create `.env` and set `APP_KEY`; set `APP_ENV=development` to see details; check `C:\xampp\apache\logs\error.log` |
| CSS missing / links 404 | Project must be in `htdocs`; if served from another path set `BASE_PATH` in `.env` |
| Uploads fail with "too large for the server" | Raise `post_max_size`/`upload_max_filesize` in `php.ini`, restart Apache |
| Only some of 10 files upload | `max_file_uploads` is too low in `php.ini` |
| "image could not be processed" for big photos | Increase `memory_limit` |
| Cannot connect to DB | MySQL not started, or wrong `DB_*` values in `.env` |
| TV page blank | Open `api/slideshow.php` directly — it should return JSON |
| TV cannot reach PC | Use PC's LAN IP; allow Apache in Windows Firewall |

Maintenance: `php scripts\cleanup_orphans.php` (dry run) / `--apply` removes unreferenced upload files.

## Screenshots
_Add screenshots here after running the app (home, registration code, upload page, TV slideshow, admin dashboard)._

## Documentation
[ASSUMPTIONS.md](ASSUMPTIONS.md) · [ARCHITECTURE.md](ARCHITECTURE.md) · [AI_LOG.md](AI_LOG.md) · [tests/manual-test-plan.md](tests/manual-test-plan.md) · [DEVELOPMENT_PROGRESS.md](DEVELOPMENT_PROGRESS.md)

## Publishing to GitHub
```
git config user.name  "Your Name"
git config user.email "you@example.com"
# optional: re-author the existing commits with your identity BEFORE publishing
git rebase -r --root --exec "git commit --amend --reset-author --no-edit"
git remote add origin https://github.com/<your-username>/visitor-photo-slideshow.git
git branch -M main
git push -u origin main
```
Create the empty **public** repository on github.com first (no README/licence). Verify it opens in a private/incognito window.
