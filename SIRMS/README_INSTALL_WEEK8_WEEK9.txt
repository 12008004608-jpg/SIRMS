SIRMS COMPLETE PROJECT — WEEK 8 + WEEK 9

This folder contains your original SIRMS project with the Week 8/9 integration overlaid.

INSTALLATION
1. Keep a backup of your existing C:\xampp\htdocs\SIRMS folder.
2. Extract this ZIP. It contains a folder named SIRMS.
3. Rename your current C:\xampp\htdocs\SIRMS folder to SIRMS_OLD (do not delete it yet).
4. Copy the new SIRMS folder from this ZIP into C:\xampp\htdocs.
5. Open http://localhost/SIRMS/ and test login.
6. Keep SIRMS_OLD until all pages and database operations have been tested.

DATABASE
- This project keeps your original includes/config.php and database connection settings.
- It does not import, recreate, or modify your database.
- Do not import sirms.sql; the uploaded file was empty.

SECURITY
- Your original config.php contains database credentials. Keep this ZIP private and do not upload it publicly. Change the database password if it has been exposed outside your own computer.
- If setup_accounts.php was already used, remove it from the live folder so it cannot be accessed again.

WEEK 8/9 ADDITIONS
- Session hardening and session ID regeneration at login.
- 30-minute inactivity timeout.
- Role-based access checks for Admin, Registration, and Student.
- Student profile ownership check.
- CSRF token generation and validation on the project's POST forms.
- POST-only logout with CSRF validation.

Please test all functions locally before deleting SIRMS_OLD.
