<?php
function base_url(): string { return $GLOBALS['SAVORE_BASE'] ?? ''; }
function url(string $path = '/'): string { return base_url() . $path; }
function e($value): string { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
function redirect(string $path): void { header('Location: ' . url($path)); exit; }
function current_user(PDO $pdo): ?array {
    if (empty($_SESSION['user_id'])) return null;
    $stmt = $pdo->prepare('SELECT id, username, role, email, email_verified_at FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user) return null;
    $user['id'] = (int) $user['id'];
    return $user;
}
/** Render views/<name>.php inside views/layout.php. Options: auth (login required), admin (admin required). */
function render(string $view, string $title, array $options = []): void {
    global $pdo;
    $user = current_user($pdo);
    if (($options['auth'] ?? false) || ($options['admin'] ?? false)) {
        if (!$user) redirect('/login');
    }
    ob_start();
    if (($options['admin'] ?? false) && ($user['role'] ?? '') !== 'admin') {
        http_response_code(403);
        echo '<main class="container"><p class="error">Admins only.</p></main>';
    } else {
        require __DIR__ . '/../../views/' . $view . '.php';
    }
    $content = ob_get_clean();
    $csrf = $user ? csrf_token() : '';
    require __DIR__ . '/../../views/layout.php';
}
