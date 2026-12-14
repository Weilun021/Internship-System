Leow's web service presentation aids

Keep this folder inside the PHP interative project's output folder.
Use the Word guide for exact startup commands and demonstration prerequisites.

provider_probe.php
Sends one explicit GET to one of Leow's five provider endpoints on 127.0.0.1:8002.
Loads the local project's configured consumer token privately and never prints it.
Supply actual local account/placement database IDs. This is a direct API request,
not proof that a website workflow called the API.

trace_router.php
Optional presentation forwarder for a separately started website on port 8003.
Start it on 127.0.0.1:8004. It forwards an allowlisted GET to 127.0.0.1:8002.
It records endpoint, request/response UUID, status, actor ID and response data in
service-trace.jsonl. It never records Authorization, cookies or other headers.
Logs may contain synthetic record IDs and cohort labels; use synthetic records.

The normal website on port 8001 and existing application files are not modified.
The optional trace website uses INTEGRATION_BASE_URL in its own terminal process.
Close that server and remove that terminal variable when finished.

These are new presentation aids, not previously recorded report evidence.
They were syntax-checked. No live provider call or website workflow was executed
when preparing this package. Rehearse against your own local demo database.
