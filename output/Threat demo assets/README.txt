Threat presentation assets

Keep this folder in the project's output folder. Run commands from the
PHP interative project root, as shown in the Word guide. If the kit is moved,
each PHP helper accepts the internship-system folder as its final argument.

demo-valid.pdf: harmless one-page PDF used for normal upload/download.
fake-resume.pdf: plain text with a .pdf name, used for content rejection.
upload-test.php: plain text with a prohibited name, no executable PHP code.
browser-demo-snippets.txt: optional typed Console snippets for three demos.

safe_error_demo.php loads application classes without .env, database, mail or
sessions. It writes generated responses and safe diagnostics into the local
error-demo-output folder. It exits with a failure code if a checked marker leaks.

inspect_demo_record.php loads the local application's database configuration
and performs SELECT queries only. Use synthetic @example.test Student records.
It prints no database credentials. Evaluation snapshots contain synthetic marks
and feedback; keep snapshots private if used with other data.

hold_student_lock.php is an OPTIONAL concurrency rehearsal helper for a local
MySQL/MariaDB testing database. It holds one synthetic Student row for 25 seconds
and rolls back, with no record update. The browser requests can create a real
synthetic placement, so use disposable fixtures and follow the guide. Database
privileges may prevent inspecting waiters. Never call unobserved overlap proven.

The helpers are presentation aids, not the PHPUnit tests cited in the reports.
Those report test files are absent from the provided checkout. No live assessment,
confirmation race, login, upload or report-rate test was run when creating the kit.
