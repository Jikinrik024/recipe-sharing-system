<?php
function normalized_email($value): ?string {
    if (!is_string($value)) return null;
    $email = strtolower(trim($value));
    return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
}

function email_token_rate_limited(PDO $pdo, int $userId, string $purpose): bool {
    $stmt = $pdo->prepare('SELECT created_at FROM account_email_tokens WHERE user_id = ? AND purpose = ?');
    $stmt->execute([$userId, $purpose]);
    $createdAt = $stmt->fetchColumn();
    return $createdAt !== false && time() - (int) $createdAt < 60;
}

function create_email_token(PDO $pdo, int $userId, string $purpose): string {
    $token = bin2hex(random_bytes(32));
    $pdo->prepare('DELETE FROM account_email_tokens WHERE user_id = ? AND purpose = ?')->execute([$userId, $purpose]);
    $pdo->prepare('INSERT INTO account_email_tokens (user_id, purpose, token_hash, expires_at, created_at) VALUES (?, ?, ?, ?, ?)')
        ->execute([$userId, $purpose, hash('sha256', $token), time() + 3600, time()]);
    return $token;
}

function send_verification_email(string $email, string $username, string $token): void {
    $link = app_absolute_url('/verify-email#' . $token);
    $name = htmlspecialchars($username, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $html = '<p>Hi ' . $name . ',</p><p>Verify your Savore email address to enable recipe submissions.</p>'
        . '<p><a href="' . htmlspecialchars($link, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">Verify email address</a></p>'
        . '<p>This link expires in one hour. If you did not create this account, you can ignore this message.</p>';
    $text = "Hi {$username},\n\nVerify your Savore email address: {$link}\n\nThis link expires in one hour.";
    send_app_email($email, 'Verify your Savore email', $html, $text);
}

function send_password_reset_email(string $email, string $username, string $token): void {
    $link = app_absolute_url('/reset-password#' . $token);
    $name = htmlspecialchars($username, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $html = '<p>Hi ' . $name . ',</p><p>Use this link to reset your Savore password:</p>'
        . '<p><a href="' . htmlspecialchars($link, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">Reset password</a></p>'
        . '<p>This link expires in one hour. If you did not request a reset, you can ignore this message.</p>';
    $text = "Hi {$username},\n\nReset your Savore password: {$link}\n\nThis link expires in one hour.";
    send_app_email($email, 'Reset your Savore password', $html, $text);
}

function register(PDO $pdo): void {
    $in = input();
    $username = $in['username'] ?? null;
    $email = normalized_email($in['email'] ?? null);
    $password = $in['password'] ?? null;
    $passwordConfirmation = $in['password_confirmation'] ?? null;
    if (!is_string($username) || !is_string($password) || !is_string($passwordConfirmation) || $email === null) {
        json_response(false, null, 'Username, valid email, password, and password confirmation are required', 422);
    }

    $username = trim($username);
    if ($username === '' || mb_strlen($username) > 50 || strlen($password) < 8) {
        json_response(false, null, 'Enter a username and a password of at least 8 characters', 422);
    }
    if (!hash_equals($password, $passwordConfirmation)) {
        json_response(false, null, 'Password confirmation does not match', 422);
    }

    $check = $pdo->prepare('SELECT id FROM users WHERE LOWER(username) = LOWER(?)');
    $check->execute([$username]);
    if ($check->fetch()) json_response(false, null, 'Username already used', 409);

    $check = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = ?');
    $check->execute([$email]);
    if ($check->fetch()) json_response(false, null, 'Email already in use', 409);

    $pdo->beginTransaction();
    try {
        $userId = insert_and_get_id(
            $pdo,
            'INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)',
            [$username, $email, password_hash($password, PASSWORD_DEFAULT)]
        );
        $token = create_email_token($pdo, $userId, 'verify_email');
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }

    $emailSent = true;
    try {
        send_verification_email($email, $username, $token);
    } catch (Throwable $e) {
        $emailSent = false;
        error_log('Signup verification email failed for user ' . $userId . ': ' . $e->getMessage());
    }

    $message = $emailSent
        ? 'Account created. Verify your email before submitting recipes.'
        : 'Account created, but the verification email could not be sent. Sign in and retry from Account.';
    json_response(true, ['verification_sent' => $emailSent], $message, 201);
}

function login(PDO $pdo): void {
    $in = input();
    $username = trim(is_string($in['username'] ?? null) ? $in['username'] : '');
    $stmt = $pdo->prepare('SELECT * FROM users WHERE LOWER(username) = LOWER(?)');
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    if (!$user || !password_verify(is_string($in['password'] ?? null) ? $in['password'] : '', $user['password_hash'])) {
        json_response(false, null, 'Wrong username or password', 401);
    }
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['role'] = $user['role'];
    json_response(true, [
        'id' => (int) $user['id'],
        'username' => $user['username'],
        'role' => $user['role'],
        'email_verified' => $user['email_verified_at'] !== null,
        'csrfToken' => csrf_token(),
    ], 'Logged in');
}

function me(PDO $pdo): void {
    $id = require_login();
    $stmt = $pdo->prepare('SELECT id, username, role, email, email_verified_at FROM users WHERE id = ?');
    $stmt->execute([$id]);
    $user = $stmt->fetch();
    if (!$user) json_response(false, null, 'Please log in', 401);
    $user['email_verified'] = $user['email_verified_at'] !== null;
    $user['csrfToken'] = csrf_token();
    json_response(true, $user);
}

function update_account_email(PDO $pdo): void {
    $userId = require_login();
    require_csrf();
    $email = normalized_email(input()['email'] ?? null);
    if ($email === null) json_response(false, null, 'Enter a valid email address', 422);
    if (email_token_rate_limited($pdo, $userId, 'verify_email')) {
        json_response(false, null, 'Please wait one minute before requesting another verification email', 429);
    }

    $check = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = ? AND id <> ?');
    $check->execute([$email, $userId]);
    if ($check->fetch()) json_response(false, null, 'Email already in use', 409);

    $pdo->beginTransaction();
    try {
        $pdo->prepare('UPDATE users SET email = ?, email_verified_at = NULL WHERE id = ?')->execute([$email, $userId]);
        $token = create_email_token($pdo, $userId, 'verify_email');
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }

    $stmt = $pdo->prepare('SELECT username FROM users WHERE id = ?');
    $stmt->execute([$userId]);
    $username = (string) $stmt->fetchColumn();
    $emailSent = true;
    try {
        send_verification_email($email, $username, $token);
    } catch (Throwable $e) {
        $emailSent = false;
        error_log('Account verification email failed for user ' . $userId . ': ' . $e->getMessage());
    }
    json_response(true, ['email_sent' => $emailSent], $emailSent
        ? 'Email updated. Check your inbox to verify it.'
        : 'Email updated, but the verification message could not be sent. Please try again later.');
}

function resend_verification_email(PDO $pdo): void {
    $userId = require_login();
    require_csrf();
    $stmt = $pdo->prepare('SELECT username, email, email_verified_at FROM users WHERE id = ?');
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    if (!$user) json_response(false, null, 'Please log in', 401);
    if (empty($user['email'])) json_response(false, null, 'Add an email address to your account first', 422);
    if ($user['email_verified_at'] !== null) json_response(true, ['email_sent' => false], 'Your email is already verified');
    if (email_token_rate_limited($pdo, $userId, 'verify_email')) {
        json_response(false, null, 'Please wait one minute before requesting another verification email', 429);
    }

    $pdo->beginTransaction();
    try {
        $token = create_email_token($pdo, $userId, 'verify_email');
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }

    $emailSent = true;
    try {
        send_verification_email($user['email'], $user['username'], $token);
    } catch (Throwable $e) {
        $emailSent = false;
        error_log('Verification email resend failed for user ' . $userId . ': ' . $e->getMessage());
    }
    json_response(true, ['email_sent' => $emailSent], $emailSent
        ? 'Verification email sent'
        : 'The verification email could not be sent. Please try again later.');
}

function verify_email(PDO $pdo): void {
    $token = input()['token'] ?? null;
    if (!is_string($token) || !preg_match('/\A[a-f0-9]{64}\z/', $token)) {
        json_response(false, null, 'Invalid or expired verification link', 400);
    }

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("SELECT user_id FROM account_email_tokens WHERE purpose = 'verify_email' AND token_hash = ? AND expires_at > ?");
        $stmt->execute([hash('sha256', $token), time()]);
        $userId = $stmt->fetchColumn();
        if ($userId === false) {
            $pdo->rollBack();
            json_response(false, null, 'Invalid or expired verification link', 400);
        }
        $pdo->prepare('UPDATE users SET email_verified_at = CURRENT_TIMESTAMP WHERE id = ? AND email IS NOT NULL')
            ->execute([(int) $userId]);
        $pdo->prepare("DELETE FROM account_email_tokens WHERE user_id = ? AND purpose = 'verify_email'")->execute([(int) $userId]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }

    json_response(true, null, 'Email verified. You can now submit recipes.');
}

function request_password_reset(PDO $pdo): void {
    $email = normalized_email(input()['email'] ?? null);
    if ($email === null) json_response(false, null, 'Enter a valid email address', 422);

    $stmt = $pdo->prepare('SELECT id, username, email FROM users WHERE LOWER(email) = ? AND email_verified_at IS NOT NULL');
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if ($user && !email_token_rate_limited($pdo, (int) $user['id'], 'password_reset')) {
        $pdo->beginTransaction();
        try {
            $token = create_email_token($pdo, (int) $user['id'], 'password_reset');
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
        try {
            send_password_reset_email($user['email'], $user['username'], $token);
        } catch (Throwable $e) {
            error_log('Password reset email failed for user ' . (int) $user['id'] . ': ' . $e->getMessage());
        }
    }

    json_response(true, ['request_received' => true], 'If an account exists for that email, a password reset link will be sent.', 202);
}

function complete_password_reset(PDO $pdo): void {
    $in = input();
    $token = $in['token'] ?? null;
    $password = $in['password'] ?? null;
    $confirmation = $in['password_confirmation'] ?? null;
    if (
        !is_string($token)
        || !preg_match('/\A[a-f0-9]{64}\z/', $token)
        || !is_string($password)
        || !is_string($confirmation)
        || strlen($password) < 8
    ) {
        json_response(false, null, 'Use a valid reset link and a password of at least 8 characters', 422);
    }
    if (!hash_equals($password, $confirmation)) json_response(false, null, 'Password confirmation does not match', 422);

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("SELECT user_id FROM account_email_tokens WHERE purpose = 'password_reset' AND token_hash = ? AND expires_at > ?");
        $stmt->execute([hash('sha256', $token), time()]);
        $userId = $stmt->fetchColumn();
        if ($userId === false) {
            $pdo->rollBack();
            json_response(false, null, 'Invalid or expired reset link', 400);
        }
        $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($password, PASSWORD_DEFAULT), (int) $userId]);
        $pdo->prepare("DELETE FROM account_email_tokens WHERE user_id = ? AND purpose = 'password_reset'")->execute([(int) $userId]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }

    json_response(true, null, 'Password reset. You can now log in.');
}

function logout(): void {
    $_SESSION = [];
    session_destroy();
    json_response(true, null, 'Logged out');
}
