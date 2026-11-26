# Architecture

## 1. Technology choices
| Choice | Why it fits this assignment |
|---|---|
| **PHP 8.2 + PDO** | Runs directly on XAMPP/Apache, no build tooling; PDO prepared statements stop SQL injection. |
| **MySQL (InnoDB)** | Relational data (visitor → many photos), foreign keys, unique keys and row-level locks for safe concurrent uploads. |
| **Bootstrap 5 + vanilla JS** | Responsive UI without a framework; Fetch/XHR for AJAX; small enough to explain line by line. |
| **PHP GD** | Re-encodes uploads (removes EXIF/GPS, kills polyglot payloads), makes thumbnails. Optional with a documented fallback. |
| **Polling (3 s) instead of WebSockets** | Works on plain Apache/PHP and every Smart-TV browser; easy to reason about; 3 s latency is acceptable. |
| **Server-side sessions for visitors** | Visitor code is typed once; afterwards the session identifies the visitor, so codes never appear in URLs. |

## 2. System overview
```mermaid
flowchart LR
  subgraph Browser["Visitor phone / PC"]
    P[Public pages<br/>index, register, login]
    V[visitor.php + visitor.js<br/>upload & manage]
  end
  subgraph TV["Smart TV / display"]
    S[slideshow.php + queue.js + slideshow.js]
  end
  subgraph Admin["Admin browser"]
    A[admin/*.php]
  end
  subgraph Apache["Apache + PHP 8.2"]
    API1[api/upload.php]
    API2[api/photo_action.php / my_photos.php]
    API3[api/slideshow.php<br/>public feed, no session]
    API4[api/image.php<br/>access-controlled]
    INC[includes/: auth, uploads, helpers]
  end
  DB[(MySQL<br/>visitors, photos, removal_requests,<br/>admins, settings, rate_limits)]
  FS[/storage/uploads<br/>outside web access/]
  P --> INC
  V -->|XHR multipart + CSRF header| API1
  V --> API2
  V -->|thumbnails| API4
  S -->|poll every 3 s| API3
  S -->|image per slide| API4
  A --> INC
  API1 & API2 & API3 & API4 & INC --> DB
  API1 -->|write re-encoded JPEG| FS
  API4 -->|readfile| FS
```

## 3. Database design
```mermaid
erDiagram
  visitors ||--o{ photos : uploads
  visitors ||--o{ removal_requests : files
  photos   ||--o{ removal_requests : "targets (SET NULL on delete)"
  visitors { int id PK
    varchar name
    char64 code_hash UK
    char4 code_hint
    datetime created_at
    datetime last_login_at }
  photos { int id PK
    int visitor_id FK
    char32 token UK
    varchar stored_name
    varchar thumb_name
    char64 content_hash "UK with visitor_id"
    enum consent_status "granted|withdrawn"
    datetime consent_at
    varchar consent_version
    enum status "active|removal_requested"
    datetime created_at }
  removal_requests { int id PK
    int photo_id FK
    char32 photo_token
    int visitor_id FK
    varchar reason
    enum status "pending|completed" }
  admins { int id PK
    varchar username UK
    varchar password_hash }
  settings { varchar setting_key PK
    varchar setting_value }
  rate_limits { bigint id PK
    varchar bucket
    varchar ip
    datetime created_at }
```
Key constraints: `visitors.code_hash` UNIQUE; `photos.token` UNIQUE; `(visitor_id, content_hash)` UNIQUE (duplicate prevention); `photos.visitor_id` FK `ON DELETE CASCADE`; index `(consent_status, status, created_at, id)` serves the slideshow query. Schema changes after release go in `database/migrations/`.

**Slideshow rule:** a photo is public ⇔ `consent_status='granted' AND status='active'`. This single predicate is used by the feed (`api/slideshow.php`) and the image endpoint, so hiding a photo needs one `UPDATE`.

## 4. Upload flow
```mermaid
sequenceDiagram
  participant B as Browser (visitor.js)
  participant U as api/upload.php
  participant P as uploads.php pipeline
  participant FS as storage/
  participant DB as MySQL
  B->>U: POST files[] (≤10) + consent=1 + X-CSRF-Token
  U->>U: session → visitor, CSRF check, release session lock, post_max_size, rate limit, consent=1
  loop each file (independent)
    U->>P: process_photo_upload()
    P->>P: size, extension, finfo MIME, getimagesize, pixel/memory limits
    P->>DB: duplicate? (visitor_id, sha256)
    P->>FS: GD re-encode → storage/tmp/*.part → rename to uploads/xx/<random>.jpg (+thumb)
    P->>DB: BEGIN; lock visitor row; count ≤ limit; INSERT photo (consent granted); COMMIT
    Note over P,DB: on any failure files are deleted — no row, no slideshow entry
  end
  U-->>B: JSON per-file results (success/failure + reason)
  B->>B: show results, reload "My photos"
```

## 5. Slideshow flow
```mermaid
sequenceDiagram
  participant TV as slideshow.js
  participant F as api/slideshow.php
  participant I as api/image.php
  loop every 3 s
    TV->>F: GET feed
    F-->>TV: duration + ordered tokens (consented & active only)
    TV->>TV: SlideQueue.update(): new tokens → priority list, missing tokens → dropped, duplicates collapsed
  end
  loop every <duration> s
    TV->>TV: SlideQueue.next() (priority first, else rotation cursor)
    TV->>I: preload image
    I-->>TV: bytes (404 if consent withdrawn meanwhile)
    TV->>TV: crossfade; start timer only after image is visible
  end
```
A poll that returns an unchanged list does nothing, so the current slide is never restarted. If the visible photo is withdrawn, the TV advances at once. Image errors skip to the next photo; if every image fails it retries after 10 s.

## 6. Security approach
| Threat | Control |
|---|---|
| SQL injection | PDO prepared statements everywhere (`EMULATE_PREPARES=false`); the only dynamic SQL fragments come from fixed whitelists or integers |
| XSS | `e()` (htmlspecialchars) on all output; JS builds DOM with `textContent`; CSP header limits scripts to self + jsDelivr |
| CSRF | Per-session token required on every state-changing request (form field or `X-CSRF-Token`), compared with `hash_equals` |
| Session attacks | HttpOnly + SameSite=Lax (+Secure on HTTPS) cookie, strict mode, `session_regenerate_id` on visitor/admin login, idle timeout |
| Brute force | IP rate limits on visitor-code lookup, admin login, registration, uploads; 60-bit random codes; constant-work admin login |
| Malicious uploads | Extension + MIME + decode agreement, size/pixel/memory limits, random server names, no original names stored, re-encode, storage outside any served path (`Require all denied`) |
| Privacy | Explicit consent record, instant withdrawal, removal workflow, EXIF stripping, tokens instead of IDs, first-name-only optional captions, owner-only access to non-public photos |
| Path traversal | Stored names must match `^[a-f0-9]{40}(_t)?\.(jpg|png|webp)$` before touching the filesystem |
| Info leakage | Generic errors in production; 404 (not 403) for inaccessible photos; secrets only in `.env` (git-ignored, web-denied) |
| Admin takeover | bcrypt via `password_hash`, CLI-only bootstrap, every admin page calls `require_admin()` |

Limitations: no claim of legal compliance; HTTP-only on a LAN exposes cookies to sniffing; no MFA; IP-based limits can affect users behind one NAT; not penetration-tested.
