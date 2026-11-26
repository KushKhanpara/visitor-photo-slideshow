# Development progress

## Completed (code written and committed)
Stage 1 setup · Stage 2 core backend (schema, config, auth, upload pipeline) · Stage 3 frontend (home, register, login, visitor page) · Stage 4 TV slideshow · Stage 5 admin panel · Stage 6 hardening (rate limits, CSRF, locking, duplicate prevention, removal requests) · Stage 7 tests written · Stage 8 documentation.

## Verified so far
- `node tests/automated/slideshow_queue.test.js` → 12 passed.
- `node --check` on all JS → OK.
- Heuristic PHP balance check → 33 files, 0 problems (not `php -l`).

## NOT verified (no PHP/MySQL in build environment)
Everything in tests/manual-test-plan.md marked "Not yet executed" (A4–A7, B01–B30).

## Next steps for the student
1. Follow README setup on XAMPP; run `php -l` on all files; run `run_tests.php`, then `smoke_test.php`.
2. Fix any failures (commit each fix with a clear message); record real bugs in AI_LOG.md.
3. Work through manual tests B01–B30, record Pass/Fail with dates.
4. Add screenshots to README; set your Git identity (commits currently use the placeholder `MCA Student <student@example.invalid>`) and publish (commands in README).
