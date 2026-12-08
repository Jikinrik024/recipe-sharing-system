<?php
/** Dispatch /api/* requests. $path is everything after "api/", e.g. "recipes/12/save". */
function handle_api(string $path, string $method, PDO $pdo): void {
    $path = trim($path, '/'); $parts = $path === '' ? [] : explode('/', $path);
    $id = isset($parts[1]) && ctype_digit($parts[1]) ? (int) $parts[1] : 0;
    if ($path === 'auth/register' && $method === 'POST') register($pdo);
    elseif ($path === 'auth/login' && $method === 'POST') login($pdo);
    elseif ($path === 'auth/logout' && $method === 'POST') { require_login(); require_csrf(); logout(); }
    elseif ($path === 'auth/me' && $method === 'GET') me($pdo);
    elseif ($path === 'auth/profile' && $method === 'POST') update_profile($pdo);
    elseif ($path === 'auth/email' && $method === 'POST') update_account_email($pdo);
    elseif ($path === 'auth/email/resend-verification' && $method === 'POST') resend_verification_email($pdo);
    elseif ($path === 'auth/email/verify' && $method === 'POST') verify_email($pdo);
    elseif ($path === 'auth/password-reset/request' && $method === 'POST') request_password_reset($pdo);
    elseif ($path === 'auth/password-reset/complete' && $method === 'POST') complete_password_reset($pdo);
    elseif ($path === 'recipes' && $method === 'GET') list_recipes($pdo);
    elseif ($path === 'recipes' && $method === 'POST') create_recipe($pdo);
    elseif ($path === 'meta/categories' && $method === 'GET') list_metadata($pdo, 'categories');
    elseif ($path === 'meta/cuisines' && $method === 'GET') list_metadata($pdo, 'cuisines');
    elseif ($path === 'admin/recipes/pending-approval' && $method === 'GET') list_pending_recipes($pdo);
    elseif ($path === 'admin/removal-reasons' && $method === 'GET') admin_removal_reasons();
    elseif ($path === 'admin/deletion-requests' && $method === 'GET') list_deletion_requests($pdo);
    elseif ($method === 'POST' && preg_match('~^admin/users/([1-9][0-9]*)/manage$~D', $path, $match)) manage_admin_user($pdo, (int) $match[1]);
    elseif ($method === 'POST' && preg_match('~^admin/recipes/([1-9][0-9]*)/reject$~D', $path, $match)) reject_recipe($pdo, (int) $match[1]);
    elseif ($method === 'POST' && preg_match('~^admin/deletion-requests/([1-9][0-9]*)/resolve$~D', $path, $match)) resolve_removal($pdo, (int) $match[1]);
    elseif (($parts[0] ?? '') === 'recipes' && $id && !isset($parts[2]) && $method === 'GET') get_recipe($pdo, $id);
    elseif (($parts[0] ?? '') === 'recipes' && $id && !isset($parts[2]) && $method === 'DELETE') delete_recipe($pdo, $id);
    elseif (($parts[0] ?? '') === 'recipes' && $id && ($parts[2] ?? '') === 'edit' && $method === 'POST') edit_recipe($pdo, $id);
    elseif (($parts[0] ?? '') === 'recipes' && $id && ($parts[2] ?? '') === 'visibility' && $method === 'POST') set_recipe_visibility($pdo, $id);
    elseif (($parts[0] ?? '') === 'recipes' && $id && ($parts[2] ?? '') === 'save' && $method === 'POST') toggle_save($pdo, $id);
    elseif (($parts[0] ?? '') === 'recipes' && $id && ($parts[2] ?? '') === 'save' && $method === 'DELETE') remove_saved_recipe($pdo, $id);
    elseif (($parts[0] ?? '') === 'recipes' && $id && ($parts[2] ?? '') === 'rating' && $method === 'POST') rate_recipe($pdo, $id);
    elseif (($parts[0] ?? '') === 'recipes' && $id && ($parts[2] ?? '') === 'comments' && !isset($parts[3]) && $method === 'POST') add_comment($pdo, $id);
    elseif (($parts[0] ?? '') === 'recipes' && $id && ($parts[2] ?? '') === 'comments' && $method === 'DELETE'
        && ctype_digit($parts[3] ?? '') && !isset($parts[4])) delete_comment($pdo, $id, (int) $parts[3]);
    elseif ($method === 'POST' && preg_match('~^recipes/([1-9][0-9]*)(?:/comments/([1-9][0-9]*))?/report$~D', $path, $match)) {
        $recipeId = (int) $match[1];
        if (isset($match[2])) report_content($pdo, 'comment', (int) $match[2], $recipeId);
        else report_content($pdo, 'recipe', $recipeId, $recipeId);
    }
    elseif ($method === 'POST' && preg_match('~^users/([1-9][0-9]*)/report$~D', $path, $match)) report_content($pdo, 'user', (int) $match[1]);
    elseif ($method === 'POST' && $path === 'reports/concerns') report_content($pdo, 'concern');
    elseif ($method === 'POST' && preg_match('~^admin/archived-recipes/([1-9][0-9]*)/clear$~D', $path, $match)) clear_deleted_account_recipes($pdo, (int) $match[1]);
    elseif ($method === 'POST' && preg_match('~^admin/reports/([1-9][0-9]*)/review$~D', $path, $match)) review_content_report($pdo, (int) $match[1]);
    elseif ($path === 'saved' && $method === 'GET') my_saved($pdo);
    elseif (($parts[0] ?? '') === 'admin' && ($parts[1] ?? '') === 'recipes' && ctype_digit($parts[2] ?? '') && ($parts[3] ?? '') === 'approve' && $method === 'POST') approve_recipe($pdo, (int) $parts[2]);
    elseif (($parts[0] ?? '') === 'admin' && ($parts[1] ?? '') === 'recipes' && ctype_digit($parts[2] ?? '') && ($parts[3] ?? '') === 'request-removal' && $method === 'POST') request_removal($pdo, (int) $parts[2]);
    elseif (($parts[0] ?? '') === 'deletions' && $id && ($parts[2] ?? '') === 'respond' && $method === 'POST') owner_respond($pdo, $id);
    else json_response(false, null, 'Not found', 404);
}
