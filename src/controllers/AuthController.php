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

function username_needs_filter(string $username): bool {
    $normalized = strtr(mb_strtolower($username), ['0'=>'o', '1'=>'i', '3'=>'e', '4'=>'a', '5'=>'s', '7'=>'t', '@'=>'a', '$'=>'s']);
    $normalized = preg_replace('/[^a-z]/', '', $normalized);
    return preg_match('/fuck|shit|bitch|asshole|putangina|tangina|pakyu|gago|tanga|ulol/', $normalized) === 1;
}

function fallback_username(int $userId): string {
    return 'user' . $userId;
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

    if (preg_match('/^user[0-9]+$/iD', $username)) {
        json_response(false, null, 'Choose a username outside the reserved user-number format', 422);
    }
    $filtered = username_needs_filter($username);
    if (!$filtered) {
        $check = $pdo->prepare('SELECT id FROM users WHERE LOWER(username) = LOWER(?)');
        $check->execute([$username]);
        if ($check->fetch()) json_response(false, null, 'Username already used', 409);
    }

    $check = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = ?');
    $check->execute([$email]);
    if ($check->fetch()) json_response(false, null, 'Email already in use', 409);

    $pdo->beginTransaction();
    try {
        $userId = insert_and_get_id(
            $pdo,
            'INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)',
            [$filtered ? 'pending-' . bin2hex(random_bytes(16)) : $username, $email, password_hash($password, PASSWORD_DEFAULT)]
        );
        if ($filtered) {
            $username = fallback_username($userId);
            if (!assign_fallback_username($pdo, $userId, $username)) {
                $pdo->rollBack();
                json_response(false, null, 'That default username is already in use. Choose a different username.', 409);
            }
        }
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
    json_response(true, ['verification_sent' => $emailSent, 'username' => $username, 'username_filtered' => $filtered], $message, 201);
}

function assign_fallback_username(PDO $pdo, int $id, string $username): bool {
    $check = $pdo->prepare('SELECT id FROM users WHERE LOWER(username)=LOWER(?) AND id<>?');
    $check->execute([$username, $id]);
    if ($check->fetchColumn() !== false) return false;
    $pdo->prepare('UPDATE users SET username=? WHERE id=?')->execute([$username, $id]);
    return true;
}

function login(PDO $pdo): void {
    $type = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
    if ($type !== 'application/json') json_response(false, null, 'JSON required', 415);
    $secure = getenv('VERCEL') === '1' || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    $origin = ($secure ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? '');
    if (($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '') === 'cross-site'
        || (isset($_SERVER['HTTP_ORIGIN']) && strcasecmp($_SERVER['HTTP_ORIGIN'], $origin) !== 0)) {
        json_response(false, null, 'Sign in from Savore', 403);
    }
    $in = input();
    $value = $in['identifier'] ?? $in['username'] ?? null;
    $identifier = is_string($value) ? trim($value) : '';
    $password = is_string($in['password'] ?? null) ? $in['password'] : '';
    $sql = 'SELECT * FROM users WHERE LOWER(username) = LOWER(?)';
    $params = [$identifier];
    $email = normalized_email($identifier);
    if ($email !== null) {
        $sql .= ' OR LOWER(email) = ?';
        $params[] = $email;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    // Older accounts may have an email-shaped username. Accept only an unambiguous password match.
    $accounts = $stmt->fetchAll();
    $source = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    if (getenv('VERCEL') === '1') {
        $forwarded = $_SERVER['HTTP_X_VERCEL_FORWARDED_FOR'] ?? '';
        if (filter_var($forwarded, FILTER_VALIDATE_IP)) $source = $forwarded;
    }
    $buckets = ['source:' . $source => 100];
    foreach ($accounts as $account) $buckets['account:' . $account['id']] = 10;
    ksort($buckets);
    $window = intdiv(time(), 900);
    $pdo->beginTransaction();
    try {
        $increment = 'INSERT INTO login_attempt_windows (bucket, window_id, attempts) VALUES (?,?,1)';
        $increment .= $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'pgsql'
            ? ' ON CONFLICT (bucket) DO UPDATE SET attempts=CASE WHEN login_attempt_windows.window_id=EXCLUDED.window_id THEN login_attempt_windows.attempts+1 ELSE 1 END, window_id=EXCLUDED.window_id'
            : ' ON DUPLICATE KEY UPDATE attempts=IF(window_id=VALUES(window_id),attempts+1,1), window_id=VALUES(window_id)';
        $reserve = $pdo->prepare($increment);
        $count = $pdo->prepare('SELECT attempts FROM login_attempt_windows WHERE bucket=?');
        foreach ($buckets as $key => $limit) {
            $bucket = hash('sha256', $key);
            $reserve->execute([$bucket, $window]);
            $count->execute([$bucket]);
            if ((int) $count->fetchColumn() > $limit) {
                $pdo->rollBack();
                header('Retry-After: ' . (900 - time() % 900));
                json_response(false, null, 'Too many sign-in attempts. Try again later.', 429);
            }
        }
        $matches = array_values(array_filter($accounts, static fn ($account) => password_verify($password, $account['password_hash'])));
        // Only failed attempts consume the shared account and source budgets.
        if (count($matches) === 1) $pdo->rollBack();
        else $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $error;
    }
    if (count($matches) !== 1) {
        json_response(false, null, 'Wrong email, username, or password', 401);
    }
    $user = $matches[0];
    if ($user['suspended_at'] !== null) json_response(false, null, 'This account is suspended', 403);
    $filtered = false;
    if (username_needs_filter($user['username'])) {
        $replacement = fallback_username((int) $user['id']);
        $filtered = assign_fallback_username($pdo, (int) $user['id'], $replacement);
        if ($filtered) $user['username'] = $replacement;
    }
    session_regenerate_id(true);
    $_SESSION = [
        'user_id' => (int) $user['id'],
        'role' => $user['role'],
        'session_version' => (int) $user['session_version'],
    ];
    json_response(true, [
        'id' => (int) $user['id'],
        'username' => $user['username'],
        'username_filtered' => $filtered,
        'role' => $user['role'],
        'email_verified' => $user['email_verified_at'] !== null,
        'redirectPath' => sign_in_path($user['role']),
        'csrfToken' => csrf_token(),
    ], 'Logged in');
}

function me(PDO $pdo): void {
    $user = current_user();
    if (!$user) json_response(false, null, 'Please log in', 401);
    $user['email_verified'] = $user['email_verified_at'] !== null;
    $user['csrfToken'] = csrf_token();
    json_response(true, $user);
}

function update_profile(PDO $pdo): void {
    $userId = require_login();
    require_csrf();
    $value = input()['username'] ?? null;
    $username = is_string($value) ? trim($value) : '';
    if ($username === '' || mb_strlen($username) > 50) {
        json_response(false, null, 'Enter a username of up to 50 characters', 422);
    }

    $filtered = username_needs_filter($username);
    if ($filtered) $username = fallback_username($userId);
    if (preg_match('/^user[0-9]+$/iD', $username) && $username !== fallback_username($userId)
        && $username !== current_user()['username']) {
        json_response(false, null, 'Choose a username outside the reserved user-number format', 422);
    }

    $check = $pdo->prepare('SELECT id FROM users WHERE LOWER(username) = LOWER(?) AND id <> ?');
    $check->execute([$username, $userId]);
    if ($check->fetchColumn() !== false) json_response(false, null, 'Username already used', 409);
    try {
        $pdo->prepare('UPDATE users SET username = ? WHERE id = ?')->execute([$username, $userId]);
    } catch (PDOException $e) {
        if (in_array($e->getCode(), ['23000', '23505'], true)) {
            json_response(false, null, 'Username already used', 409);
        }
        throw $e;
    }
    json_response(true, ['username' => $username, 'username_filtered' => $filtered], 'Profile updated');
}

function update_account_email(PDO $pdo): void {
    $userId = require_login();
    require_csrf();
    $data = input();
    $email = normalized_email($data['email'] ?? null);
    if ($email === null || strlen($email) > 100) json_response(false, null, 'Enter a valid email address', 422);
    issue_account_verification($pdo, $userId, $email, null, is_string($data['password'] ?? null) ? $data['password'] : '');
}

function resend_verification_email(PDO $pdo): void {
    $userId = require_login();
    require_csrf();
    issue_account_verification($pdo, $userId, null);
}

function issue_account_verification(PDO $pdo, int $userId, ?string $newEmail, ?int $adminId = null, ?string $password = null): void {
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT username, password_hash, email, email_verified_at, role, suspended_at FROM users WHERE id = ? FOR UPDATE');
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        if (!$user) {
            $pdo->rollBack();
            if ($adminId !== null) json_response(false, null, 'Account not found', 404);
            json_response(false, null, 'Please log in', 401);
        }
        if ($user['suspended_at'] !== null || ($adminId !== null && $user['role'] === 'admin')) {
            $pdo->rollBack();
            json_response(false, null, 'Verification is unavailable for this account', 403);
        }

        if ($newEmail !== null && !password_verify($password ?? '', $user['password_hash'])) {
            $pdo->rollBack();
            json_response(false, null, 'Confirm your current password', 403);
        }
        $pending = $pdo->prepare("SELECT target_email FROM account_email_tokens WHERE user_id=? AND purpose='verify_email' AND expires_at>?");
        $pending->execute([$userId, time()]);
        $email = $newEmail ?? ($pending->fetchColumn() ?: $user['email']);
        if (!$email) {
            $pdo->rollBack();
            json_response(false, null, 'Add an email address to your account first', 422);
        }
        $changed = $email !== normalized_email($user['email']);
        if (!$changed && $user['email_verified_at'] !== null) {
            $pdo->commit();
            json_response(true, ['email_sent' => false, 'email_verified' => true], 'Your email is already verified');
        }
        if (email_token_rate_limited($pdo, $userId, 'verify_email')) {
            $pdo->rollBack();
            json_response(false, null, 'Please wait one minute before requesting another verification email', 429);
        }

        if ($changed) {
            $check = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = ? AND id <> ?');
            $check->execute([$email, $userId]);
            if ($check->fetchColumn() !== false) {
                $pdo->rollBack();
                json_response(false, null, 'Email already in use', 409);
            }
        }
        $token = create_email_token($pdo, $userId, 'verify_email');
        if ($changed) {
            $pdo->prepare("UPDATE account_email_tokens SET target_email=? WHERE user_id=? AND purpose='verify_email'")->execute([$email, $userId]);
        }
        if ($adminId !== null) {
            log_admin_action($pdo, $adminId, 'request_email_verification', 'user', $userId, 'Requested an email verification link');
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($e instanceof PDOException && in_array($e->getCode(), ['23000', '23505'], true)) {
            json_response(false, null, 'Email already in use', 409);
        }
        throw $e;
    }

    try {
        send_verification_email($email, $user['username'], $token);
        $sent = true;
    } catch (Throwable $e) {
        error_log('Account verification email failed for user ' . $userId . ': ' . $e->getMessage());
        $sent = false;
    }
    json_response(true, ['email_sent' => $sent, 'email_verified' => $user['email_verified_at'] !== null, 'pending_change' => $changed], $sent
        ? 'Verification email sent. Check your inbox.'
        : 'The verification email could not be sent. Please try again later.');
}

function verify_email(PDO $pdo): void {
    $token = input()['token'] ?? null;
    if (!is_string($token) || !preg_match('/\A[a-f0-9]{64}\z/', $token)) {
        json_response(false, null, 'Invalid or expired verification link', 400);
    }

    $hash = hash('sha256', $token);
    $find = $pdo->prepare("SELECT user_id FROM account_email_tokens WHERE purpose = 'verify_email' AND token_hash = ? AND expires_at > ?");
    $find->execute([$hash, time()]);
    $userId = $find->fetchColumn();
    if ($userId === false) json_response(false, null, 'Invalid or expired verification link', 400);

    $pdo->beginTransaction();
    try {
        $lock = $pdo->prepare('SELECT email FROM users WHERE id = ? AND suspended_at IS NULL FOR UPDATE');
        $lock->execute([$userId]);
        $account = $lock->fetch();
        $target = $pdo->prepare("SELECT target_email FROM account_email_tokens WHERE user_id=? AND token_hash=? AND purpose='verify_email'");
        $target->execute([$userId, $hash]);
        $newEmail = $target->fetchColumn();
        $email = $newEmail ?: ($account['email'] ?? null);
        $consume = $pdo->prepare("DELETE FROM account_email_tokens WHERE user_id = ? AND purpose = 'verify_email' AND token_hash = ? AND expires_at > ?");
        $consume->execute([$userId, $hash, time()]);
        if (!$account || !$email || $consume->rowCount() !== 1) {
            $pdo->rollBack();
            json_response(false, null, 'Invalid or expired verification link', 400);
        }
        if ($newEmail) {
            $pdo->prepare("DELETE FROM account_email_tokens WHERE user_id=? AND purpose='password_reset'")->execute([$userId]);
        }
        $pdo->prepare('UPDATE users SET email=?, email_verified_at=CURRENT_TIMESTAMP WHERE id=?')->execute([$email, $userId]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($e instanceof PDOException && in_array($e->getCode(), ['23000', '23505'], true)) {
            json_response(false, null, 'Email already in use', 409);
        }
        throw $e;
    }

    json_response(true, null, 'Email verified. You can now submit recipes.');
}

function request_password_reset(PDO $pdo): void {
    $email = normalized_email(input()['email'] ?? null);
    if ($email === null) json_response(false, null, 'Enter a valid email address', 422);

    $token = null;
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT id, username, email FROM users WHERE LOWER(email) = ? AND email_verified_at IS NOT NULL AND suspended_at IS NULL FOR UPDATE');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user && !email_token_rate_limited($pdo, (int) $user['id'], 'password_reset')) {
            $token = create_email_token($pdo, (int) $user['id'], 'password_reset');
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    if ($token !== null) {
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

    $hash = hash('sha256', $token);
    $stmt = $pdo->prepare("SELECT user_id FROM account_email_tokens WHERE purpose = 'password_reset' AND token_hash = ? AND expires_at > ?");
    $stmt->execute([$hash, time()]);
    $userId = $stmt->fetchColumn();
    if ($userId === false) json_response(false, null, 'Invalid or expired reset link', 400);
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    $pdo->beginTransaction();
    try {
        $lock = $pdo->prepare('SELECT id FROM users WHERE id = ? AND suspended_at IS NULL AND email_verified_at IS NOT NULL FOR UPDATE');
        $lock->execute([$userId]);
        $eligible = $lock->fetchColumn() !== false;
        $consume = $pdo->prepare("DELETE FROM account_email_tokens WHERE user_id = ? AND purpose = 'password_reset' AND token_hash = ? AND expires_at > ?");
        $consume->execute([$userId, $hash, time()]);
        if (!$eligible || $consume->rowCount() !== 1) {
            $pdo->rollBack();
            json_response(false, null, 'Invalid or expired reset link', 400);
        }
        $pdo->prepare('UPDATE users SET password_hash = ?, session_version = session_version + 1 WHERE id = ?')
            ->execute([$passwordHash, $userId]);
        $pdo->prepare('DELETE FROM account_email_tokens WHERE user_id=? AND target_email IS NOT NULL')->execute([$userId]);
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
