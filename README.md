<!-- Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. -->
# Internship Management System

Native PHP MVC portal with standalone Eloquent ORM. The active application is internship-system. Use XAMPP PHP 8.5.13 and the existing MariaDB 10.11.19 on port 3306 through the mysql driver. The assignment's MySQL terminology and the actual local engine are recorded separately.

Start MySQL in XAMPP, then open two terminals:

```powershell
# Website, from internship-system
C:/xampp/php/php.exe -d post_max_size=128M -d upload_max_filesize=10M -S 127.0.0.1:8001 -t public public/router.php
```

```powershell
# Internal HTTP provider, in a second terminal
C:/xampp/php/php.exe -d post_max_size=128M -d upload_max_filesize=10M -S 127.0.0.1:8002 -t public public/router.php
```

Open http://127.0.0.1:8001/login. Use separate browser profiles for different roles. The local project includes installed libraries in `internship-system/vendor`. GitHub excludes that generated folder; run `composer install` from `internship-system` after cloning to install the locked dependencies.

The private ZIP includes the current `internship-system/.env`, email code, vendor libraries and demo importer. It excludes database records, uploads and runtime files. Keep the ZIP private and review its database, SMTP and integration settings before running it on another computer. Import `internship-system/database/sql/schema.sql` only into a new empty database; it contains table structures and migration history, with no sample accounts. Apply later additive migrations through `C:/xampp/php/php.exe bin/console.php migrate` from the application folder. Never import the schema over an existing database.

Registration verifies the Student/Company email once before creating an account. Later sign-ins use the saved password. Password recovery uses an emailed code. Password changes verify an emailed code before accepting the current password and a different confirmed new password. Existing SMTP settings remain private.

## Brief workflow

1. Admin creates future cohorts and Supervisor accounts, and publishes the assessment rubric. Students and Companies register, verify their email and complete their profiles. Students select a future open cohort; Admin reviews Company registration evidence.
2. Approved Companies publish opportunities. Students upload a resume and apply. The Company arranges and completes the interview, shortlists the Student and sends a signed offer letter. The Student accepts or declines the offer.
3. Before the cohort starts, the Student submits placement details and the required Company acceptance, parent acknowledgement and indemnity PDFs. Students with external offers can use Submit placement directly.
4. Admin assigns an eligible Supervisor for the Student's faculty, branch and cohort. The Supervisor reviews the placement request and approves it or requests corrections. Admin confirms approved requests and activates eligible placements within their recorded internship period.
5. The Supervisor sets Progress report assignments and one Final report, each with its own subtitle, instructions and deadline. Students submit each report separately, with up to two files per Progress report. Late submissions are accepted and labelled Late. The Supervisor approves reports or requests corrections; report resubmission requires changed files.
6. Once all required reports are approved, the assigned Supervisor grades the Student using the published rubric. Evaluations can be edited before finalisation; finalised evaluations are locked.
7. Admin releases finalised results individually or for selected Students. Release automatically marks the corresponding active placements as Completed. Students can then view their marks and feedback.

## Import the 120-account demo dataset

Start MySQL in XAMPP and run these commands from the `PHP interative` folder:

```powershell
C:/xampp/php/php.exe tools/import_demo_data.php --plan
C:/xampp/php/php.exe tools/import_demo_data.php --import
C:/xampp/php/php.exe tools/import_demo_data.php --verify
```

The importer adds **120 accounts total: 90 Students, 18 Companies, 10 Supervisors and 2 Admins**. It also adds 54 opportunities, 120 applications, 72 placements, separate Progress/Final report requirements, submissions, corrections and assessments. Past, current and future demo cohorts provide different report outcomes. Dates follow Malaysia time when the dataset is first imported.

The code is in `tools/import_demo_data.php` and `internship-system/app/Services/Setup/DemoDataImporter.php`. It uses the database configured in `.env`, requires the existing schema, and runs only from the command line in a local/testing environment. On a new empty installation, import `internship-system/database/sql/schema.sql` first. Do not import that schema over an existing database.

Existing records are preserved. The import runs in a transaction, uses a database lock and refuses conflicting demo IDs. Running `--import` again checks the saved batch instead of adding another 120 accounts. `--verify` checks the original demo baseline; changing demo records during manual tests can make those baseline checks fail.

Each account has a separate generated password. Open the private `internship-system/storage/app/private/demo-data/demo120-v1/accounts.csv` file for the role, email, password, cohort and scenario. Keep this CSV private; it includes working Admin logins. The importer keeps a private batch record alongside it to check repeat imports. Both files are created on import and excluded from the ZIP.

All names and documents are marked as synthetic. The reserved `@example.test` addresses do not receive email. These operator-created demo accounts use password sign-in; the importer does not send emails, verify real inboxes or change public registration rules. Use real test inboxes separately to test email verification and password recovery.

To inspect the data, sign in using a demo Admin or Supervisor and open Reports. Select a `[DEMO120]` cohort; use the Student search term `Demo` where available. Current placements include reports awaiting review/corrections, draft evaluations and ten finalised results awaiting release. Past placements include 24 Completed and six Terminated records; future Students cover recruitment and confirmed placements. Student accounts 089 and 090 are deliberately Inactive and Suspended. Other demo accounts are Active.

## Set up a GitHub checkout

The repository includes the PHP source, database schema, Composer lock file, presentation guides and demonstration helpers. Private configuration, uploaded documents, generated account credentials, logs and the private source ZIP stay on the local machine.

1. Run `composer install` from `internship-system`.
2. Copy `internship-system/.env.example` to `internship-system/.env`. Fill in your local database settings and private SMTP settings where needed.
3. Set each integration token to a different random value of at least 32 characters. The website and internal provider must use the same configured values. Keep all tokens and application keys in `.env`.
4. For a new empty database, follow the schema and migration instructions above. Existing database records and uploaded files are not included in GitHub.
5. Start MySQL and the two PHP processes shown above. Use the optional importer only when you need synthetic demonstration records.

The `output` folder contains the Word guides and their companion demonstration files. Helper output and service traces are ignored by Git. The helpers are presentation aids; follow their guides and rehearse with synthetic records before presenting.
