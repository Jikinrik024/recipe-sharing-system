<?php
function register(PDO $pdo): void {
    $in = input();
    $username = $in['username'] ?? null;
    $password = $in['password'] ?? null;
    $passwordConfirmation = $in['password_confirmation'] ?? null;
    if (!is_string($username) || !is_string($password) || !is_string($passwordConfirmation)) {
        json_response(false, null, 'Username, password, and password confirmation are required', 422);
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

    $pdo->prepare('INSERT INTO users (username, password_hash) VALUES (?, ?)')->execute([
        $username,
        password_hash($password, PASSWORD_DEFAULT),
    ]);
    json_response(true, null, 'Registered', 201);
}
function login(PDO $pdo): void {
    $in = input();
    $username = trim($in['username'] ?? '');
    $stmt = $pdo->prepare('SELECT * FROM users WHERE LOWER(username) = LOWER(?)');
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    if (!$user || !password_verify($in['password'] ?? '', $user['password_hash'])) json_response(false, null, 'Wrong username or password', 401);
    session_regenerate_id(true); $_SESSION['user_id'] = (int) $user['id']; $_SESSION['role'] = $user['role'];
    json_response(true, ['id' => (int) $user['id'], 'username' => $user['username'], 'role' => $user['role'], 'csrfToken' => csrf_token()], 'Logged in');
}
function me(PDO $pdo): void {
    $id = require_login(); $stmt = $pdo->prepare('SELECT id, username, role FROM users WHERE id = ?'); $stmt->execute([$id]);
    $user = $stmt->fetch(); if (!$user) json_response(false, null, 'Please log in', 401);
    $user['csrfToken'] = csrf_token(); json_response(true, $user);
}
function logout(): void { $_SESSION = []; session_destroy(); json_response(true, null, 'Logged out'); }
