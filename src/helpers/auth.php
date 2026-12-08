<?php
function input(): array {
    $data = json_decode(file_get_contents('php://input'), true);
    return is_array($data) ? $data : [];
}
function require_login(): int {
    if (empty($_SESSION['user_id'])) json_response(false, null, 'Please log in', 401);
    return (int) $_SESSION['user_id'];
}
function require_admin(): int {
    $id = require_login();
    if (($_SESSION['role'] ?? '') !== 'admin') json_response(false, null, 'Admins only', 403);
    return $id;
}
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}
function require_csrf(): void {
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    // 403 is a standard HTTP status code; 419 is non-standard and Apache converts it to a 500 response.
    if ($token === '' || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) json_response(false, null, 'Invalid CSRF token', 403);
}
