<?php
function base_url(): string { return $GLOBALS['SAVORE_BASE'] ?? ''; }
function url(string $path = '/'): string { return base_url() . $path; }
function e($value): string { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
function redirect(string $path): void { header('Location: ' . url($path)); exit; }
function current_user(PDO $pdo): ?array {
    if (empty($_SESSION['user_id'])) return null;
    static $user;
    if ($user !== null) return $user;
    $stmt = $pdo->prepare('SELECT id, username, role, email, email_verified_at, suspended_at, session_version FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $account = $stmt->fetch();
    if (!$account || $account['suspended_at'] !== null || (int) $account['session_version'] !== (int) ($_SESSION['session_version'] ?? 0)) {
        $_SESSION = [];
        return null;
    }
    $account['id'] = (int) $account['id'];
    $_SESSION['role'] = $account['role'];
    unset($account['suspended_at'], $account['session_version']);
    $user = $account;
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
