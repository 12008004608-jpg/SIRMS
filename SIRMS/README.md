# SIRMS — Student Information and Registration Management System

SIRMS is a PHP and MySQL classroom application for managing student profiles and correction requests. Registration staff and administrators can register and search profiles, review corrections, and view summary reports. Students can view their own profile and manage their own correction requests.

Use synthetic test records only. Do not put real student names, identifiers, contact details, photos, or passwords in test data or documentation.

## Requirements

- PHP with PDO MySQL, mbstring, and fileinfo extensions
- MySQL or MariaDB
- Apache (for example, XAMPP)

## Install

1. Copy this folder into the Apache web root.
2. Use the existing `sirms_db` database and its current schema.
3. Configure the database connection with `SIRMS_DB_HOST`, `SIRMS_DB_PORT`, `SIRMS_DB_NAME`, `SIRMS_DB_USER`, and `SIRMS_DB_PASSWORD`, or update the local configuration for your environment.
4. Back up `sirms_db`, then import `sirms.sql` into `sirms_db` to add the local settings table, guardian, last-school, enrolment-period, and profile-picture columns and seed RIM academic programmes. It does not create or alter student records or cohorts.
5. Open `http://localhost/SIRMS/` (adjust the folder name if needed).
6. Create an administrator account through your approved local setup process. There are no default test passwords in this repository.

The Add Student form uses the `programmes`, `cohorts`, and `enrolments` tables in `sirms_db`. Its programme options are based on RIM’s [official academic programme list](https://www.rim.edu.bt/index.php/programmes/); intake cohorts are not guessed or seeded. Profile photos use `students.profile_picture`; profile correction requests use the existing `corrections` table. Do not import this migration into `db_sirms`.

## Features

- Staff-only student list, student creation, and student search using Fetch.
- RIM academic programme and cohort selection, guardian details, last school attended, and enrolment period on the Add Student form.
- Staff-only report for total students, students grouped by programme, and corrections grouped by status.
- Dependent Dzongkhag → Gewog → Village selectors on the registration form.
- Server-side checks that the submitted village belongs to the selected Gewog and Dzongkhag.
- Student-owned profile with editable personal/contact details and direct JPG, PNG, or WebP profile-photo updates (maximum 2 MB, no staff approval); address changes continue through correction requests.
- Authenticated profile-photo delivery: students may load only their own photo, while Registration and Admin staff can view student photos.
- Role checks for Student, Registration, and Admin, plus CSRF protection, prepared SQL statements, escaped output, and a 30-minute idle timeout.

To use the Add Student form and its address dropdowns, sign in with a **Registration** or **Admin** account and open **Add Student**. Only programmes with a configured cohort can be used to register a student; the form explains when a cohort has not yet been set up. Student accounts are not allowed to use the staff form or its lookup APIs.

Existing programme and cohort records are used directly. Correction counts come from the existing `corrections` table and its Draft, Submitted, Approved, and Rejected statuses.

## Main endpoints

| Method | Endpoint | Access | Purpose |
|---|---|---|---|
| GET | `api/status.php` | Public | Service status |
| GET | `api/dzongkhag.php` | Registration, Admin | List Dzongkhags |
| GET | `api/gewog.php?dzongkhag_id=1` | Registration, Admin | List Gewogs |
| GET | `api/village.php?gewog_id=1` | Registration, Admin | List Villages |
| GET | `api/students.php?q=ma` | Registration, Admin | Search student number or name |
| GET | `api/report.php` | Registration, Admin | Report totals and grouped counts |
| GET | `profile_photo.php?id=1` | Owner, Registration, Admin | Serve a stored student photo |

Lookup endpoints return JSON with `ok` and `data` fields. Missing lookup lists return 404; invalid IDs return 400. The student and report APIs return 401 for anonymous callers and 403 for students.

## Checks

- `api-tests.json` contains sample API requests; set its `base`, `staff_session_id`, and IDs to match your local test environment.
- Manual release checks are listed in `TEST_LOG.md`.
- Peer testing is pending until a partner tests this release; record findings in `PEER_TEST.md`.
- Review `AI_USE.md`, supply the developer's own acknowledgement, and complete the pending checks before calling this a release candidate.

## Security and deployment notes

- Keep database credentials out of source control; use environment variables or a private local configuration.
- Use synthetic records only. This folder contains no default accounts or demo student records.
- Add Student creates a linked student account using the password hash configured in `sirms_settings` (`local_student_password_hash`) on both local and live servers. The shared password lets anyone who knows it sign in as any student, so use this only if that risk is acceptable; unique credentials are safer for a live site.
- Profile photos are stored in `uploads/profile_photos/` with generated filenames; only validated JPG, PNG, and WebP files are accepted and the folder blocks direct web access.
- This workspace is not currently a Git repository, so no release tag has been created.
