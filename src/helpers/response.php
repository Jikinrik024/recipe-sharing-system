<?php
function timed(string $name, callable $work): mixed {
    $start = hrtime(true);
    try {
        return $work();
    } finally {
        $GLOBALS['savore_timings'][$name] = (hrtime(true) - $start) / 1e6;
    }
}

function send_server_timings(): void {
    $metrics = [];
    foreach ($GLOBALS['savore_timings'] ?? [] as $name => $duration) {
        $metrics[] = $name . ';dur=' . sprintf('%.2F', $duration);
    }
    if ($metrics) header('Server-Timing: ' . implode(', ', $metrics));
}

function finish_response(): void {
    // Save before sending headers or a success body so storage failures can return 500.
    if (session_status() === PHP_SESSION_ACTIVE && !session_write_close()) {
        throw new RuntimeException('Could not save session');
    }
    send_server_timings();
}

function json_body(bool $success, $data, string $message): string {
    return json_encode(['success' => $success, 'data' => $data, 'message' => $message], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
}

function json_response(bool $success, $data = null, string $message = '', int $status = 200): void {
    $body = json_body($success, $data, $message);
    finish_response();
    http_response_code($status);
    echo $body;
    exit;
}

function send_server_error(bool $isApi, int $bufferLevel): void {
    while (ob_get_level() > $bufferLevel) ob_end_clean();
    if (session_status() === PHP_SESSION_ACTIVE) session_abort();
    header_remove('Location');
    header_remove('ETag');
    header('Cache-Control: no-store');
    send_server_timings();
    http_response_code(500);
    if ($isApi) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_body(false, null, 'Server error');
    } else {
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Savore temporarily unavailable</title></head><body><main><h1>Savore temporarily unavailable</h1><p>Please try again shortly.</p></main></body></html>';
    }
}
