<?php
// Presentation helper. It loads application classes without bootstrapping .env,
// sessions, mail or any database connection. All output stays beside this file.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$appRoot = realpath($argv[1] ?? dirname(__DIR__, 2).'/internship-system');
if (! $appRoot || ! is_file($appRoot.'/vendor/autoload.php')) {
    fwrite(STDERR, "Supply the internship-system folder as the first argument.\n"); exit(1);
}
require $appRoot.'/vendor/autoload.php';
$runRoot = __DIR__.'/error-demo-output';
if (! is_dir($runRoot)) mkdir($runRoot, 0700, true);
$application = new App\Core\Application($runRoot);
$GLOBALS['internshipNativeApplication'] = $application;
$application->configure('app.env', 'testing');
$error = new RuntimeException('DEMO_ONLY_SECRET SELECT * FROM users; C:/private/demo-config.php Stack trace');
$htmlRequest = App\Http\Request::create('/demo-error', 'GET');
$htmlRequest->headers->set('Accept', 'text/html');
$application->instance(App\Http\Request::class, $htmlRequest);
$html = App\Http\ExceptionResponse::make($error, $htmlRequest);
$jsonRequest = App\Http\Request::create('/api/demo-error', 'GET', [
    'requestID' => '11111111-1111-4111-8111-111111111111',
]);
$jsonRequest->headers->set('Accept', 'application/json');
$application->instance(App\Http\Request::class, $jsonRequest);
$json = App\Http\ExceptionResponse::make($error, $jsonRequest);
App\Core\SafeErrorLog::record($error, $runRoot);
$logPath = $runRoot.'/storage/logs/errors.log';
$log = file_get_contents($logPath);
$checks = [
    'HTML status is 500' => $html->getStatusCode() === 500,
    'JSON status is 500' => $json->getStatusCode() === 500,
    'HTML uses generic server error' => str_contains($html->getContent(), 'The request could not be completed.'),
    'JSON uses generic server error' => str_contains($json->getContent(), 'Internal Server Error'),
];
foreach (['DEMO_ONLY_SECRET', 'SELECT *', 'C:/private', 'Stack trace'] as $marker) {
    $checks['Marker excluded: '.$marker] = ! str_contains($html->getContent().$json->getContent().$log, $marker);
}
file_put_contents($runRoot.'/response.html', $html->getContent());
file_put_contents($runRoot.'/response.json', json_encode(json_decode($json->getContent(), true), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
echo "Isolated presentation check. No database, mail or live session was loaded.\n";
foreach ($checks as $name => $passed) echo ($passed ? 'PASS ' : 'FAIL ').$name."\n";
echo "\nHTML response:\n".strip_tags($html->getContent())."\n";
echo "\nJSON response:\n".file_get_contents($runRoot.'/response.json')."\n";
echo "\nOutput folder: ".$runRoot."\n";
exit(in_array(false, $checks, true) ? 1 : 0);
