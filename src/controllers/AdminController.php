<?php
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
    $stmt = $pdo->query("SELECT r.id,r.title,r.description,r.created_at,u.username FROM recipes r JOIN users u ON u.id=r.user_id WHERE r.status='pending_approval' ORDER BY r.created_at ASC");
    json_response(true, $stmt->fetchAll());
}
function approve_recipe(PDO $pdo, int $recipeId): void {
    $adminId = require_admin();
    require_csrf();
    try {
        $pdo->beginTransaction();
        $update = $pdo->prepare("UPDATE recipes SET status='active' WHERE id=? AND status='pending_approval'");
        $update->execute([$recipeId]);
        if (!$update->rowCount()) {
            $pdo->rollBack();
            json_response(false, null, 'Recipe is not pending approval', 409);
        }
        $pdo->prepare("INSERT INTO admin_logs (admin_id,action,target_type,target_id,reason) VALUES (?,'approve_recipe','recipe',?,'Approved for publication')")
            ->execute([$adminId, $recipeId]);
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
function admin_removal_reasons(): void {
    require_admin();
    $options = [];
    foreach (removal_reason_options() as $code => $label) $options[] = ['code' => $code, 'label' => $label];
    json_response(true, $options);
}
function request_removal(PDO $pdo, int $recipeId): void {
    $adminId = require_admin(); require_csrf(); $input = input(); $code = $input['reason_code'] ?? ''; $options = removal_reason_options();
    if (!isset($options[$code])) json_response(false, null, 'Choose a removal reason', 422);
    $detail = trim($input['details'] ?? '');
    if ($code === 'other' && mb_strlen($detail) < 10) json_response(false, null, 'Explain the other reason in at least 10 characters', 422);
    $reason = $options[$code] . ($detail !== '' ? ': ' . $detail : '');
    try { $pdo->beginTransaction(); $update = $pdo->prepare("UPDATE recipes SET status='pending_deletion' WHERE id=? AND status='active'"); $update->execute([$recipeId]); if (!$update->rowCount()) { $pdo->rollBack(); json_response(false, null, 'Active recipe not found', 404); }
        $pdo->prepare('INSERT INTO deletion_requests (recipe_id,admin_id,reason) VALUES (?,?,?)')->execute([$recipeId, $adminId, $reason]); $pdo->prepare("INSERT INTO admin_logs (admin_id,action,target_type,target_id,reason) VALUES (?,'request_removal','recipe',?,?)")->execute([$adminId,$recipeId,$reason]); $pdo->commit(); json_response(true, null, 'Removal requested');
    } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); json_response(false, null, 'Could not request removal', 400); }
}
function list_deletion_requests(PDO $pdo): void {
    require_admin();
    $stmt = $pdo->query('SELECT d.id,d.recipe_id,d.reason,d.status,d.created_at,r.title,u.username owner_name,a.username admin_name FROM deletion_requests d JOIN recipes r ON r.id=d.recipe_id JOIN users u ON u.id=r.user_id JOIN users a ON a.id=d.admin_id ORDER BY d.created_at DESC');
    json_response(true, $stmt->fetchAll());
}
function owner_respond(PDO $pdo, int $requestId): void {
    $uid = require_login(); require_csrf(); $in = input(); $stmt = $pdo->prepare('SELECT d.*,r.user_id owner_id FROM deletion_requests d JOIN recipes r ON r.id=d.recipe_id WHERE d.id=?'); $stmt->execute([$requestId]); $request = $stmt->fetch();
    if (!$request || (int) $request['owner_id'] !== $uid) json_response(false, null, 'Not found', 404); if ($request['status'] !== 'pending') json_response(false, null, 'Already answered', 409);
    if (($in['choice'] ?? '') === 'accept') { $pdo->prepare("UPDATE deletion_requests SET status='accepted',resolved_at=NOW() WHERE id=?")->execute([$requestId]); $pdo->prepare("UPDATE recipes SET status='removed' WHERE id=?")->execute([$request['recipe_id']]); json_response(true, null, 'Recipe removed'); }
    if (($in['choice'] ?? '') === 'appeal' && trim($in['message'] ?? '') !== '') { $pdo->prepare("UPDATE deletion_requests SET status='appealed',owner_response=? WHERE id=?")->execute([trim($in['message']),$requestId]); json_response(true, null, 'Appeal sent'); }
    json_response(false, null, 'Provide accept, or appeal with a message', 422);
}
