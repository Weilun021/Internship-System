<?php
// Optional local forwarder: GET calls on a fixed endpoint list only.
// Start with PHP's local development server bound to 127.0.0.1:8004.
// Forwards credentials to the fixed loopback provider; never logs credentials.
if (PHP_SAPI !== 'cli-server') { fwrite(STDERR, "Start this file as the PHP router on 127.0.0.1:8004.\n"); exit(1); }
header('Content-Type: application/json'); header('Cache-Control: no-store, private');
$path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
$patterns = [
    '#^/api/v1/placements/[1-9][0-9]*/assessment-context$#',
    '#^/api/v1/accounts/[1-9][0-9]*/placement-summary$#',
    '#^/api/v1/placements/[1-9][0-9]*/progress-summary$#',
    '#^/api/v1/reporting/(placements|progress|evaluations|company)-summary$#',
    '#^/api/v1/opportunities/[1-9][0-9]*/eligibility$#',
    '#^/api/v1/accounts/[1-9][0-9]*/eligibility$#',
];
$allowed = is_string($path) && array_any($patterns, fn ($pattern) => preg_match($pattern, $path) === 1);
$requestId = $_GET['requestID'] ?? '';
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET' || ! $allowed
    || ! is_string($requestId) || ! preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/i', $requestId)) {
    http_response_code(400); echo json_encode(['error' => 'Use a supported local GET endpoint and UUID requestID.']); exit;
}
$authorization = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
$actor = $_SERVER['HTTP_X_ACTOR_ID'] ?? '';
$handle = curl_init('http://127.0.0.1:8002'.$path.'?'.http_build_query(['requestID' => $requestId]));
curl_setopt_array($handle, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 2,
    CURLOPT_TIMEOUT => 4, CURLOPT_FOLLOWLOCATION => false,
    CURLOPT_HTTPHEADER => ['Accept: application/json', 'Authorization: '.$authorization, 'X-Actor-ID: '.$actor]]);
$raw = curl_exec($handle); $status = curl_getinfo($handle, CURLINFO_RESPONSE_CODE); curl_close($handle);
if ($raw === false || ! $status) { $status = 502; $raw = json_encode(['error' => 'Local provider unavailable.']); }
$body = json_decode($raw, true);
$trace = ['trace' => 'local demonstration forwarder', 'recorded_utc' => gmdate('Y-m-d H:i:s'),
    'method' => 'GET', 'path' => $path, 'requestID' => $requestId,
    'actor_id' => ctype_digit($actor) ? (int) $actor : null, 'http_status' => $status,
    'response_requestID' => is_array($body) ? ($body['requestID'] ?? null) : null,
    'request_id_matched' => is_array($body) && ($body['requestID'] ?? null) === $requestId,
    'status' => is_array($body) ? ($body['status'] ?? null) : null,
    'timeStamp' => is_array($body) ? ($body['timeStamp'] ?? null) : null,
    'data' => is_array($body) ? ($body['data'] ?? null) : null];
file_put_contents(__DIR__.'/service-trace.jsonl', json_encode($trace, JSON_UNESCAPED_SLASHES)."\n", FILE_APPEND | LOCK_EX);
http_response_code($status); echo $raw;
