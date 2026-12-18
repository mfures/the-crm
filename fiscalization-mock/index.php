<?php

/*
 * A stand-in for the external fiscalization service.
 *
 *     POST /reports   records a report, needs an Idempotency-Key header
 *     GET  /reports   lists everything recorded, so anyone can check for duplicates
 *
 * FISCALIZATION_MOCK_MODE decides how a POST ends:
 *
 *     success   records the report and answers
 *     error     answers 500 and records nothing
 *     slow      records the report, but answers only after the client has given up
 *     random    one of the above (default)
 *
 * An X-Mock-Mode header overrides the mode for one request. Only tests send it.
 */

const REPORTS_FILE = __DIR__.'/data/reports.json';

// Must be longer than the HTTP timeout of the app, which is 5 seconds.
const SLOW_SECONDS = 8;

function respond(int $status, array $body): never
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($body, JSON_PRETTY_PRINT);
    exit;
}

/**
 * Opens the reports file and waits for an exclusive lock, so only one request at a time can use it.
 *
 * @return resource
 */
function openReports()
{
    $file = fopen(REPORTS_FILE, 'c+');
    flock($file, LOCK_EX);

    return $file;
}

/**
 * @param  resource  $file
 * @return array<string, array<string, mixed>> Reports by idempotency key
 */
function readReports($file): array
{
    return json_decode(stream_get_contents($file), true) ?? [];
}

/**
 * Looking up the key and adding it happen under one lock. Two requests with the same key
 * that arrive together therefore get the same confirmation number.
 */
function record(string $key, array $report): string
{
    $file = openReports();
    $reports = readReports($file);

    if (! isset($reports[$key])) {
        $reports[$key] = [
            'idempotency_key' => $key,
            'confirmation_number' => 'FISC-'.strtoupper(bin2hex(random_bytes(6))),
            'recorded_at' => date(DATE_ATOM),
            'report' => $report,
        ];

        rewind($file);
        ftruncate($file, 0);
        fwrite($file, json_encode($reports));
    }

    fclose($file); // Also releases the lock, before any slow answer.

    return $reports[$key]['confirmation_number'];
}

$route = $_SERVER['REQUEST_METHOD'].' '.parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

if ($route === 'GET /reports') {
    $file = openReports();

    respond(200, ['reports' => array_values(readReports($file))]);
}

if ($route !== 'POST /reports') {
    respond(404, ['message' => 'Use POST /reports or GET /reports.']);
}

$key = $_SERVER['HTTP_IDEMPOTENCY_KEY'] ?? '';
$report = json_decode(file_get_contents('php://input'), true);

if ($key === '' || ! isset($report['order_id'])) {
    respond(422, ['message' => 'An Idempotency-Key header and an order_id are required.']);
}

$mode = $_SERVER['HTTP_X_MOCK_MODE'] ?? (getenv('FISCALIZATION_MOCK_MODE') ?: 'random');

if ($mode === 'random') {
    $roll = random_int(1, 100);
    $mode = $roll <= 60 ? 'success' : ($roll <= 80 ? 'error' : 'slow');
}

if (! in_array($mode, ['success', 'error', 'slow'], true)) {
    respond(500, ['message' => "Unknown mode: {$mode}"]);
}

if ($mode === 'error') {
    respond(500, ['message' => 'Simulated error, nothing was recorded.']);
}

$confirmationNumber = record($key, $report);

if ($mode === 'slow') {
    sleep(SLOW_SECONDS);
}

respond(200, ['confirmation_number' => $confirmationNumber]);
