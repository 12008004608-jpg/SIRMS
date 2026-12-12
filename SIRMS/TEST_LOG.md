# Week 11 Test Log

Tests below are acceptance checks to run in the local environment. They are **not claimed as passed**; record actual results and date after running them.

## Local checks run

| Date | Check | Observed result |
|---|---|---|
| 2026-12-09 | PHP syntax check across project files | Passed |
| 2026-12-09 | Node syntax check for both Week 11 scripts | Passed |
| 2026-12-09 | Run `sirms.sql` twice against the configured local database | Not valid for the current migration: the target is `sirms_db`, and the additive feature migration has not been verified against it. |
| 2026-12-09 | GET `api/status.php` | HTTP 200, JSON `ok: true` |
| 2026-12-09 | GET staff-only student and report APIs without a session | HTTP 401, JSON login error |

No Registration/Admin credentials were available for authenticated browser checks. The acceptance cases below remain unrun.

| Test | Check | Expected result | Result |
|---|---|---|---|
| T1 | As Registration, search a synthetic student by a partial name | Matching rows appear without a page reload; row text is rendered safely | Not run |
| T2 | Stop the web server or use browser offline mode, then search | A friendly “Could not reach SIRMS” message appears | Not run |
| T3 | Search for a synthetic record whose name contains `<script>` | The text appears literally; no script executes | Not run |
| T4 | Compare report totals and groups with SQL counts | Total, programme, and corrections-by-status counts agree | Not run |
| T5 | As a Student, open student search and report pages/APIs | Access is denied (403 for authenticated student sessions) | Not run |
| T6 | Register synthetic data using Dzongkhag B → Gewog B1 → Village B1-2 | Profile displays the saved address | Not run |
| T7 | Submit a village ID that does not belong to the selected Gewog/Dzongkhag | Registration is rejected with “That address does not exist” | Not run |
| T8 | Review tracked files and release tag | No secrets or photos are tracked; tag exists only after a Git repository and release are prepared | Not run |
| T9 | As a Student, upload a synthetic profile photo and reload My Profile | Photo is saved and displayed without staff approval; that student cannot access another student's photo | Not run |
