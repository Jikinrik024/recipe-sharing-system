<?php
function json_response(bool $success, $data = null, string $message = '', int $status = 200): void {
    http_response_code($status);
    echo json_encode(['success' => $success, 'data' => $data, 'message' => $message], JSON_UNESCAPED_SLASHES);
    exit;
}
