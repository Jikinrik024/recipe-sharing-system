<?php
function log_admin_action(PDO $pdo, int $adminId, string $action, string $targetType, int $targetId, string $reason): void {
    $pdo->prepare('INSERT INTO admin_logs (admin_id,action,target_type,target_id,reason) VALUES (?,?,?,?,?)')
        ->execute([$adminId, $action, $targetType, $targetId, $reason]);
}

function admin_filter(string $name, array $choices, string $default): string {
    $value = $_GET[$name] ?? '';
    return in_array($value, $choices, true) ? $value : $default;
}

function admin_search(): string {
    return is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 100) : '';
}

function admin_page(PDO $pdo, string $sql, array $params): array {
    $size = 20;
    $page = max(1, min(1000000, (int) ($_GET['page'] ?? 1)));
    $offset = ($page - 1) * $size;
    $limit = $size + 1;
    $stmt = $pdo->prepare($sql . " LIMIT {$limit} OFFSET {$offset}");
    $stmt->execute($params);
    $items = $stmt->fetchAll();
    return ['items' => array_slice($items, 0, $size), 'page' => $page, 'has_more' => count($items) > $size];
}

function admin_users_page(PDO $pdo, string $search, string $access, string $verification): array {
    $sql = 'SELECT id, username, email, email_verified_at, role, suspended_at, created_at FROM users WHERE 1=1';
    $params = [];
    if ($search !== '') {
        $sql .= " AND (LOWER(username) LIKE LOWER(?) OR LOWER(COALESCE(email, '')) LIKE LOWER(?))";
        $params = ["%{$search}%", "%{$search}%"];
    }
    if ($access === 'active') $sql .= ' AND suspended_at IS NULL';
    if ($access === 'suspended') $sql .= ' AND suspended_at IS NOT NULL';
    if ($verification === 'verified') $sql .= ' AND email_verified_at IS NOT NULL';
    if ($verification === 'unverified') $sql .= " AND email <> '' AND email_verified_at IS NULL";
    if ($verification === 'missing') $sql .= " AND (email IS NULL OR email = '')";
    return admin_page($pdo, $sql . ' ORDER BY created_at DESC, id DESC', $params);
}

function manage_admin_user(PDO $pdo, int $userId): void {
    $adminId = require_admin();
    require_csrf();
    $data = input();
    $action = $data['action'] ?? '';
    if (!in_array($action, ['suspend', 'restore', 'send-verification', 'reset-verification', 'delete'], true)) {
        json_response(false, null, 'Choose an account action', 422);
    }
    if ($action === 'send-verification') issue_account_verification($pdo, $userId, null, $adminId);

    if ($action === 'delete') {
        $reason = is_string($data['reason'] ?? null) ? trim($data['reason']) : '';
        if ($reason === '' || mb_strlen($reason) > 500 || str_contains($reason, "\0")) {
            json_response(false, null, 'Enter a deletion reason of 1 to 500 characters', 422);
        }
        delete_managed_user($pdo, $adminId, $userId, $reason);
    }

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT role, suspended_at, email_verified_at FROM users WHERE id=? FOR UPDATE');
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        if (!$user || $user['role'] === 'admin') {
            $pdo->rollBack();
            if (!$user) json_response(false, null, 'Account not found', 404);
            json_response(false, null, 'Administrator accounts are protected', 403);
        }
        $suspended = $user['suspended_at'] !== null;
        if ($action === 'suspend' && !$suspended) {
            $pdo->prepare('UPDATE users SET suspended_at=CURRENT_TIMESTAMP, session_version=session_version+1 WHERE id=?')->execute([$userId]);
            $pdo->prepare('DELETE FROM account_email_tokens WHERE user_id=?')->execute([$userId]);
            log_admin_action($pdo, $adminId, 'suspend_user', 'user', $userId, 'Suspended account access');
            $suspended = true;
        } elseif ($action === 'restore' && $suspended) {
            $pdo->prepare('UPDATE users SET suspended_at=NULL WHERE id=?')->execute([$userId]);
            log_admin_action($pdo, $adminId, 'restore_user', 'user', $userId, 'Restored account access');
            $suspended = false;
        } elseif ($action === 'reset-verification' && $user['email_verified_at'] !== null) {
            $pdo->prepare('UPDATE users SET email_verified_at=NULL WHERE id=?')->execute([$userId]);
            $pdo->prepare('DELETE FROM account_email_tokens WHERE user_id=?')->execute([$userId]);
            log_admin_action($pdo, $adminId, 'reset_email_verification', 'user', $userId, 'Required the account to verify its email again');
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    json_response(true, [
        'suspended' => $suspended,
        'email_verified' => $action !== 'reset-verification' && $user['email_verified_at'] !== null,
    ]);
}

function delete_managed_user(PDO $pdo, int $adminId, int $userId, string $reason): void {
    $pdo->beginTransaction();
    try {
        $lookup = $pdo->prepare('SELECT role, email, email_verified_at FROM users WHERE id=? FOR UPDATE');
        $lookup->execute([$userId]);
        $user = $lookup->fetch();
        if (!$user || $user['role'] === 'admin') {
            $pdo->rollBack();
            if (!$user) json_response(false, null, 'Account not found', 404);
            json_response(false, null, 'Administrator accounts are protected', 403);
        }

        $archive = $pdo->prepare("UPDATE recipes SET user_id=NULL, deleted_owner_id=?, status='hidden' WHERE user_id=?");
        $archive->execute([$userId, $userId]);
        $archivedCount = $archive->rowCount();
        $pdo->prepare('DELETE FROM users WHERE id=?')->execute([$userId]);
        log_admin_action($pdo, $adminId, 'delete_user', 'user', $userId, $reason);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $error;
    }

    $notificationStatus = 'not_available';
    if (!empty($user['email']) && $user['email_verified_at'] !== null) {
        $notificationStatus = 'failed';
        try {
            send_app_email(
                $user['email'],
                'Your Savore account was deleted',
                '<p>Your Savore account was permanently deleted.</p><p>Reason: '
                    . nl2br(htmlspecialchars($reason, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) . '</p>',
                "Your Savore account was permanently deleted.\n\nReason: {$reason}"
            );
            $notificationStatus = 'sent';
        } catch (Throwable $error) {
            error_log('Account deletion email failed for user ' . $userId . ': ' . $error->getMessage());
        }
    }

    json_response(true, ['notification_status' => $notificationStatus, 'archived_count' => $archivedCount]);
}

function admin_archived_recipes_page(PDO $pdo, ?int $ownerId): array {
    if ($ownerId !== null) {
        return admin_page($pdo, 'SELECT id, title FROM recipes WHERE deleted_owner_id=? ORDER BY id DESC', [$ownerId]);
    }
    return admin_page($pdo, 'SELECT deleted_owner_id, COUNT(*) recipe_count FROM recipes
        WHERE deleted_owner_id IS NOT NULL GROUP BY deleted_owner_id ORDER BY deleted_owner_id DESC', []);
}

function clear_deleted_account_recipes(PDO $pdo, int $ownerId): void {
    $adminId = require_admin();
    require_csrf();
    $pdo->beginTransaction();
    try {
        $lock = $pdo->prepare('SELECT id FROM recipes WHERE deleted_owner_id=? AND user_id IS NULL ORDER BY id FOR UPDATE');
        $lock->execute([$ownerId]);
        if (!$lock->fetchAll(PDO::FETCH_COLUMN)) {
            $pdo->rollBack();
            json_response(false, null, 'No archived recipes found', 404);
        }
        $images = $pdo->prepare('SELECT i.image_path FROM recipe_images i
            JOIN recipes r ON r.id=i.recipe_id WHERE r.deleted_owner_id=? AND r.user_id IS NULL
            UNION
            SELECT s.image_path FROM recipe_steps s
            JOIN recipes r ON r.id=s.recipe_id WHERE r.deleted_owner_id=? AND r.user_id IS NULL AND s.image_path IS NOT NULL');
        $images->execute([$ownerId, $ownerId]);
        $paths = $images->fetchAll(PDO::FETCH_COLUMN);
        $delete = $pdo->prepare('DELETE FROM recipes WHERE deleted_owner_id=? AND user_id IS NULL');
        $delete->execute([$ownerId]);
        log_admin_action($pdo, $adminId, 'clear_deleted_account_recipes', 'user', $ownerId, 'Cleared archived recipes');
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $error;
    }

    $cleanupFailed = false;
    foreach ($paths as $path) {
        if (!delete_image_file($path)) $cleanupFailed = true;
    }
    json_response(true, ['image_cleanup_failed' => $cleanupFailed]);
}

const RECIPE_REVIEW_HOURS = 24;
const RECIPE_REVIEW_REMINDER_HOURS = 6;

function recipe_review_seconds_sql(PDO $pdo): string {
    // Pending recipes' updated_at records the latest submission or revision.
    $age = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'pgsql'
        ? 'EXTRACT(EPOCH FROM (LOCALTIMESTAMP - r.updated_at))'
        : 'TIMESTAMPDIFF(SECOND, r.updated_at, CURRENT_TIMESTAMP)';
    return (RECIPE_REVIEW_HOURS * 3600) . " - {$age}";
}

function admin_recipe_review_reminders(PDO $pdo): array {
    $remaining = recipe_review_seconds_sql($pdo);
    $dueSoon = RECIPE_REVIEW_REMINDER_HOURS * 3600;
    return $pdo->query("SELECT
        COUNT(CASE WHEN seconds_remaining <= 0 THEN 1 END) AS overdue,
        COUNT(CASE WHEN seconds_remaining > 0 AND seconds_remaining <= {$dueSoon} THEN 1 END) AS due_soon
        FROM (
            SELECT {$remaining} AS seconds_remaining
            FROM recipes r WHERE r.status='pending_approval'
        ) pending_reviews")->fetch();
}

function recipe_review_duration(int $seconds): string {
    if ($seconds < 60) return 'less than a minute';
    $minutes = intdiv($seconds, 60);
    $hours = intdiv($minutes, 60);
    $remainingMinutes = $minutes % 60;
    $parts = [];
    if ($hours) $parts[] = $hours . ' hr';
    if ($remainingMinutes) $parts[] = $remainingMinutes . ' min';
    return implode(' ', $parts);
}

function admin_recipe_statuses(): array {
    return [
        'pending_approval' => 'Awaiting approval',
        'active' => 'Published',
        'hidden' => 'Hidden',
        'rejected' => 'Rejected',
        'pending_deletion' => 'Pending removal',
        'removed' => 'Removed',
    ];
}

function admin_recipes_page(PDO $pdo, string $search, string $status): array {
    $remaining = recipe_review_seconds_sql($pdo);
    $sql = "SELECT r.id, r.title, r.description, r.status, r.revision, r.rejection_reason, u.username,
                CASE WHEN r.status='pending_approval' THEN {$remaining} END AS review_seconds_remaining
            FROM recipes r JOIN users u ON u.id=r.user_id WHERE 1=1";
    $params = [];
    if ($status !== 'all') {
        $sql .= ' AND r.status=?';
        $params[] = $status;
    }
    if ($search !== '') {
        $sql .= ' AND (LOWER(r.title) LIKE LOWER(?) OR LOWER(u.username) LIKE LOWER(?))';
        $params[] = "%{$search}%";
        $params[] = "%{$search}%";
    }
    $order = $status === 'pending_approval' ? 'r.updated_at ASC, r.id ASC' : 'r.updated_at DESC, r.id DESC';
    return admin_page($pdo, $sql . ' ORDER BY ' . $order, $params);
}

function removal_reason_options(): array {
    return [
        'spam' => 'Spam or promotional content',
        'inappropriate' => 'Inappropriate or offensive content',
        'copyright' => 'Copyright or ownership concern',
        'unsafe' => 'Unsafe food or preparation advice',
        'other' => 'Other policy violation',
    ];
}
function list_pending_recipes(PDO $pdo): void {
    require_admin();
    $stmt = $pdo->query("SELECT r.id,r.title,r.description,r.revision,r.created_at,u.username FROM recipes r JOIN users u ON u.id=r.user_id WHERE r.status='pending_approval' ORDER BY r.updated_at ASC,r.id ASC");
    json_response(true, $stmt->fetchAll());
}
function approve_recipe(PDO $pdo, int $recipeId): void {
    $adminId = require_admin();
    require_csrf();
    $revision = review_revision(input());
    try {
        $pdo->beginTransaction();
        review_recipe($pdo, $recipeId, 'active', null, $revision);
        log_admin_action($pdo, $adminId, 'approve_recipe', 'recipe', $recipeId, 'Approved for publication');
        $owner = $pdo->prepare('SELECT r.title,u.email,u.username,u.email_verified_at FROM recipes r JOIN users u ON u.id = r.user_id WHERE r.id = ?');
        $owner->execute([$recipeId]);
        $recipeOwner = $owner->fetch();
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }

    $notificationStatus = 'not_available';
    if ($recipeOwner && !empty($recipeOwner['email']) && $recipeOwner['email_verified_at'] !== null) {
        $notificationStatus = 'failed';
        try {
            $link = app_absolute_url('/recipe?id=' . $recipeId);
            $title = htmlspecialchars($recipeOwner['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $html = '<p>Hi ' . htmlspecialchars($recipeOwner['username'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                . ',</p><p>Your recipe <strong>' . $title . '</strong> has been approved and is now published.</p>'
                . '<p><a href="' . htmlspecialchars($link, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">View recipe</a></p>';
            $text = "Your recipe \"{$recipeOwner['title']}\" has been approved and is now published.\n\nView it here: {$link}";
            send_app_email($recipeOwner['email'], 'Your Savore recipe was approved', $html, $text);
            $notificationStatus = 'sent';
        } catch (Throwable $e) {
            error_log('Recipe approval email failed for recipe ' . $recipeId . ': ' . $e->getMessage());
        }
    }

    $message = match ($notificationStatus) {
        'sent' => 'Recipe approved and published; the owner was notified',
        'failed' => 'Recipe approved and published, but the owner notification could not be sent',
        default => 'Recipe approved and published; no verified owner email is available',
    };
    json_response(true, ['notification_status' => $notificationStatus], $message);
}

function review_revision(array $data): ?int {
    if (!array_key_exists('revision', $data)) return null;
    $revision = filter_var($data['revision'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($revision === false) json_response(false, null, 'Invalid recipe revision', 422);
    return $revision;
}

function review_recipe(PDO $pdo, int $recipeId, string $status, ?string $reason, ?int $revision): void {
    $sql = "UPDATE recipes SET status=?, rejection_reason=? WHERE id=? AND status='pending_approval'";
    $params = [$status, $reason, $recipeId];
    if ($revision !== null) {
        $sql .= ' AND revision=?';
        $params[] = $revision;
    }
    $update = $pdo->prepare($sql);
    $update->execute($params);
    if ($update->rowCount() !== 1) {
        $pdo->rollBack();
        json_response(false, null, 'The submission changed. Reload the queue and review its current version.', 409);
    }
}

function reject_recipe(PDO $pdo, int $recipeId): void {
    $adminId = require_admin();
    require_csrf();
    $data = input();
    $revision = review_revision($data);
    $reason = is_string($data['reason'] ?? null) ? trim($data['reason']) : '';
    if ($reason === '' || mb_strlen($reason) > 500) {
        json_response(false, null, 'Enter a rejection reason of up to 500 characters', 422);
    }
    $pdo->beginTransaction();
    try {
        review_recipe($pdo, $recipeId, 'rejected', $reason, $revision);
        log_admin_action($pdo, $adminId, 'reject_recipe', 'recipe', $recipeId, $reason);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    json_response(true, ['status' => 'rejected'], 'Recipe rejected');
}
function admin_removal_reasons(): void {
    require_admin();
    $options = [];
    foreach (removal_reason_options() as $code => $label) $options[] = ['code' => $code, 'label' => $label];
    json_response(true, $options);
}
function request_removal(PDO $pdo, int $recipeId): void {
    $adminId = require_admin();
    require_csrf();
    $data = input();
    $code = $data['reason_code'] ?? '';
    $options = removal_reason_options();
    if (!is_string($code) || !isset($options[$code])) json_response(false, null, 'Choose a removal reason', 422);
    $detail = is_string($data['details'] ?? null) ? trim($data['details']) : '';
    if (mb_strlen($detail) > 400) json_response(false, null, 'Enter up to 400 characters of details', 422);
    if ($code === 'other' && mb_strlen($detail) < 10) json_response(false, null, 'Explain the other reason in at least 10 characters', 422);
    $reason = $options[$code] . ($detail !== '' ? ': ' . $detail : '');
    $pdo->beginTransaction();
    try {
        $lookup = $pdo->prepare('SELECT status FROM recipes WHERE id=? AND user_id IS NOT NULL FOR UPDATE');
        $lookup->execute([$recipeId]);
        $previous = $lookup->fetchColumn();
        if ($previous !== 'active' && $previous !== 'hidden') {
            $pdo->rollBack();
            if ($previous === false) json_response(false, null, 'Recipe not found', 404);
            json_response(false, null, 'Only published or hidden recipes can be queued for removal', 409);
        }
        $pdo->prepare("UPDATE recipes SET status='pending_deletion' WHERE id=?")->execute([$recipeId]);
        $pdo->prepare('INSERT INTO deletion_requests (recipe_id,admin_id,reason,previous_status) VALUES (?,?,?,?)')
            ->execute([$recipeId, $adminId, $reason, $previous]);
        log_admin_action($pdo, $adminId, 'request_removal', 'recipe', $recipeId, $reason);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    json_response(true, null, 'Removal requested');
}

function deletion_requests_query(): string {
    return 'SELECT d.id, d.recipe_id, d.reason, d.status, d.owner_response, d.resolution_note,
                   d.created_at, d.resolved_at, d.previous_status, r.title, r.status AS recipe_status,
                   u.username AS owner_name, a.username AS admin_name
            FROM deletion_requests d
            JOIN recipes r ON r.id=d.recipe_id
            JOIN users u ON u.id=r.user_id
            JOIN users a ON a.id=d.admin_id';
}

function admin_removals_page(PDO $pdo, string $status): array {
    $sql = deletion_requests_query();
    $params = [];
    if ($status === 'open') {
        $sql .= " WHERE d.status IN ('pending','appealed')";
    } elseif ($status !== 'all') {
        $sql .= ' WHERE d.status=?';
        $params[] = $status;
    }
    return admin_page($pdo, $sql . ' ORDER BY d.created_at DESC, d.id DESC', $params);
}

function list_deletion_requests(PDO $pdo): void {
    require_admin();
    $stmt = $pdo->query(deletion_requests_query() . ' ORDER BY d.created_at DESC, d.id DESC');
    json_response(true, $stmt->fetchAll());
}

function resolve_removal(PDO $pdo, int $requestId): void {
    $adminId = require_admin();
    require_csrf();
    $data = input();
    $decision = $data['decision'] ?? '';
    $note = is_string($data['note'] ?? null) ? trim($data['note']) : '';
    if (!in_array($decision, ['remove', 'restore'], true) || mb_strlen($note) > 500) {
        json_response(false, null, 'Choose a decision and enter an optional note of up to 500 characters', 422);
    }

    $lookup = $pdo->prepare('SELECT recipe_id, previous_status FROM deletion_requests WHERE id=?');
    $lookup->execute([$requestId]);
    $request = $lookup->fetch();
    if (!$request) json_response(false, null, 'Removal request not found', 404);
    $recipeId = (int) $request['recipe_id'];
    $restore = $decision === 'restore';
    $recipeStatus = $restore ? ($request['previous_status'] === 'hidden' ? 'hidden' : 'active') : 'removed';
    $requestStatus = $restore ? 'rejected' : 'finalized';
    $fallbackNote = $restore ? 'Removal dismissed by an administrator' : 'Removal upheld by an administrator';

    $pdo->beginTransaction();
    try {
        $lock = $pdo->prepare('SELECT status FROM recipes WHERE id=? FOR UPDATE');
        $lock->execute([$recipeId]);
        if ($lock->fetchColumn() !== 'pending_deletion') {
            $pdo->rollBack();
            json_response(false, null, 'This recipe no longer has a pending removal', 409);
        }
        $update = $pdo->prepare("UPDATE deletion_requests SET status=?, resolution_note=?, resolved_at=CURRENT_TIMESTAMP
                                WHERE id=? AND status IN ('pending','appealed')");
        $update->execute([$requestStatus, $note !== '' ? $note : null, $requestId]);
        if ($update->rowCount() !== 1) {
            $pdo->rollBack();
            json_response(false, null, 'This removal request has already been resolved', 409);
        }
        $pdo->prepare('UPDATE recipes SET status=? WHERE id=?')->execute([$recipeStatus, $recipeId]);
        log_admin_action($pdo, $adminId, $restore ? 'restore_recipe' : 'finalize_removal', 'recipe', $recipeId, $note !== '' ? $note : $fallbackNote);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    json_response(true, ['status' => $requestStatus, 'recipe_status' => $recipeStatus], $fallbackNote);
}
function owner_respond(PDO $pdo, int $requestId): void {
    $userId = require_login();
    require_csrf();
    $data = input();
    $choice = $data['choice'] ?? '';
    $message = is_string($data['message'] ?? null) ? trim($data['message']) : '';
    if ($choice !== 'accept' && ($choice !== 'appeal' || $message === '' || mb_strlen($message) > 1000)) {
        json_response(false, null, 'Accept the removal or enter an appeal of up to 1,000 characters', 422);
    }
    $lookup = $pdo->prepare('SELECT recipe_id FROM deletion_requests WHERE id=?');
    $lookup->execute([$requestId]);
    $recipeId = (int) $lookup->fetchColumn();

    $pdo->beginTransaction();
    try {
        $status = owned_recipe_status($pdo, $recipeId, $userId, true);
        if ($status !== 'pending_deletion') {
            $pdo->rollBack();
            if ($status === false) json_response(false, null, 'Removal request not found', 404);
            json_response(false, null, 'This recipe no longer has a pending removal', 409);
        }
        if ($choice === 'accept') {
            $update = $pdo->prepare("UPDATE deletion_requests SET status='accepted',resolved_at=CURRENT_TIMESTAMP WHERE id=? AND status='pending'");
            $update->execute([$requestId]);
        } else {
            $update = $pdo->prepare("UPDATE deletion_requests SET status='appealed',owner_response=? WHERE id=? AND status='pending'");
            $update->execute([$message, $requestId]);
        }
        if ($update->rowCount() !== 1) {
            $pdo->rollBack();
            json_response(false, null, 'This removal request has already been answered', 409);
        }
        if ($choice === 'accept') {
            $pdo->prepare("UPDATE recipes SET status='removed' WHERE id=?")->execute([$recipeId]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    json_response(true, null, $choice === 'accept' ? 'Recipe removed' : 'Appeal sent');
}

function admin_reports_page(PDO $pdo): array {
    return admin_page($pdo, "SELECT cr.*, r.title, u.username,
        c.body, c.deleted_at, reported_user.username reported_username FROM content_reports cr
        JOIN users u ON u.id=cr.reporter_id
        LEFT JOIN recipes r ON r.id=cr.recipe_id
        LEFT JOIN users reported_user ON cr.target_type='user' AND reported_user.id=cr.target_id
        LEFT JOIN recipe_comments c ON cr.target_type='comment' AND c.id=cr.target_id AND c.recipe_id=cr.recipe_id
        WHERE cr.reviewed_at IS NULL ORDER BY cr.id DESC", []);
}

function review_content_report(PDO $pdo, int $id): void {
    $adminId = require_admin();
    require_csrf();
    $decision = input()['decision'] ?? '';
    if (!in_array($decision, ['reviewed', 'delete-comment'], true)) {
        json_response(false, null, 'Invalid report decision', 422);
    }

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT * FROM content_reports WHERE id=? AND reviewed_at IS NULL FOR UPDATE');
        $stmt->execute([$id]);
        $report = $stmt->fetch();
        if (!$report || ($decision === 'delete-comment' && $report['target_type'] !== 'comment')) {
            $pdo->rollBack();
            json_response(false, null, 'Report not available for this action', 404);
        }

        if ($decision === 'delete-comment' && soft_delete_comment($pdo, (int) $report['recipe_id'], (int) $report['target_id'])) {
            log_admin_action($pdo, $adminId, 'delete_comment', 'comment', (int) $report['target_id'], $report['reason']);
        }

        $pdo->prepare('UPDATE content_reports SET reviewed_at=CURRENT_TIMESTAMP WHERE id=?')->execute([$id]);
        log_admin_action($pdo, $adminId, 'review_report', $report['target_type'], (int) ($report['target_id'] ?? $id), $report['reason']);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $error;
    }
    json_response(true, null, 'Report reviewed');
}
