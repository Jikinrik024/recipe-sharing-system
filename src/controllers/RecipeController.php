<?php
function require_recipe_owner(PDO $pdo, int $id): array {
    $stmt = $pdo->prepare('SELECT * FROM recipes WHERE id = ?'); $stmt->execute([$id]); $recipe = $stmt->fetch();
    if (!$recipe) json_response(false, null, 'Recipe not found', 404);
    if ((int) $recipe['user_id'] !== require_login()) json_response(false, null, 'Not your recipe', 403);
    return $recipe;
}
function create_recipe(PDO $pdo): void {
    $uid = require_login(); require_csrf(); $title = trim($_POST['title'] ?? '');
    $account = $pdo->prepare('SELECT email, email_verified_at FROM users WHERE id = ?');
    $account->execute([$uid]);
    $emailStatus = $account->fetch();
    if (!$emailStatus || empty($emailStatus['email']) || $emailStatus['email_verified_at'] === null) {
        json_response(false, null, 'Verify your email address before submitting recipes. Manage your email in Account.', 403);
    }
    if ($title === '') json_response(false, null, 'Title is required', 422);
    $ingredients = json_decode($_POST['ingredients'] ?? '[]', true) ?: []; $steps = json_decode($_POST['steps'] ?? '[]', true) ?: []; $files = [];
    try {
        $pdo->beginTransaction();
        $recipeId = insert_and_get_id(
            $pdo,
            'INSERT INTO recipes (user_id,title,description,category_id,cuisine_id,prep_time,cook_time,servings,difficulty) VALUES (?,?,?,?,?,?,?,?,?)',
            [$uid, $title, trim($_POST['description'] ?? ''), ($_POST['category_id'] ?? '') ?: null, ($_POST['cuisine_id'] ?? '') ?: null, max(0, (int) ($_POST['prep_time'] ?? 0)), max(0, (int) ($_POST['cook_time'] ?? 0)), max(1, (int) ($_POST['servings'] ?? 1)), in_array($_POST['difficulty'] ?? '', ['easy','medium','hard'], true) ? $_POST['difficulty'] : 'easy']
        );
        foreach ($ingredients as $ingredient) if (trim($ingredient['name'] ?? '') !== '') $pdo->prepare('INSERT INTO recipe_ingredients (recipe_id,name,quantity,unit) VALUES (?,?,?,?)')->execute([$recipeId, trim($ingredient['name']), trim($ingredient['quantity'] ?? ''), trim($ingredient['unit'] ?? '')]);
        foreach ($steps as $number => $step) if (trim($step['instruction'] ?? '') !== '') $pdo->prepare('INSERT INTO recipe_steps (recipe_id,step_number,instruction) VALUES (?,?,?)')->execute([$recipeId, $number + 1, trim($step['instruction'])]);
        foreach (normalise_uploads('images') as $number => $file) {
            $path = save_image($file, $uid, $recipeId);
            $files[] = $path;
            $isCover = $number === 0;
            if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'pgsql') $isCover = $isCover ? 'true' : 'false';
            $pdo->prepare('INSERT INTO recipe_images (recipe_id,image_path,is_cover,sort_order) VALUES (?,?,?,?)')
                ->execute([$recipeId, $path, $isCover, $number]);
        }
        $pdo->commit(); json_response(true, ['id' => $recipeId], 'Recipe created', 201);
    } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); foreach ($files as $file) delete_image_file($file); json_response(false, null, 'Could not create recipe: ' . $e->getMessage(), 400); }
}
function normalise_uploads(string $key): array {
    if (empty($_FILES[$key]['name'])) return []; $result = [];
    foreach ((array) $_FILES[$key]['name'] as $i => $name) $result[] = ['name' => $name, 'error' => $_FILES[$key]['error'][$i], 'size' => $_FILES[$key]['size'][$i], 'tmp_name' => $_FILES[$key]['tmp_name'][$i]];
    return $result;
}
function list_recipes(PDO $pdo): void {
    $page = max(1, (int) ($_GET['page'] ?? 1)); $limit = 12; $offset = ($page - 1) * $limit;
    $search = '%' . trim($_GET['search'] ?? '') . '%'; $category = (int) ($_GET['category'] ?? 0); $cuisine = (int) ($_GET['cuisine'] ?? 0); $minRating = min(5, max(0, (int) ($_GET['min_rating'] ?? 0)));
    $sql = "SELECT r.id,r.title,r.description,r.prep_time,r.cook_time,r.difficulty,u.username,c.name category_name,cu.name cuisine_name,COALESCE(rs.average_rating,0) average_rating,COALESCE(rs.rating_count,0) rating_count,(SELECT image_path FROM recipe_images WHERE recipe_id=r.id ORDER BY is_cover DESC,sort_order LIMIT 1) AS cover FROM recipes r JOIN users u ON u.id=r.user_id LEFT JOIN categories c ON c.id=r.category_id LEFT JOIN cuisines cu ON cu.id=r.cuisine_id LEFT JOIN (SELECT recipe_id,ROUND(AVG(rating),1) average_rating,COUNT(*) rating_count FROM recipe_ratings GROUP BY recipe_id) rs ON rs.recipe_id=r.id WHERE r.status='active' AND (r.title LIKE :title OR r.description LIKE :description)";
    $params = [':title' => $search, ':description' => $search];
    if ($category) { $sql .= ' AND r.category_id = :category'; $params[':category'] = $category; }
    if ($cuisine) { $sql .= ' AND r.cuisine_id = :cuisine'; $params[':cuisine'] = $cuisine; }
    if ($minRating) { $sql .= ' AND COALESCE(rs.average_rating,0) >= :min_rating'; $params[':min_rating'] = $minRating; }
    $order = ($_GET['sort'] ?? '') === 'rating' ? 'COALESCE(rs.average_rating,0) DESC, rs.rating_count DESC, r.created_at DESC' : 'r.created_at DESC';
    $sql .= " ORDER BY {$order} LIMIT {$limit} OFFSET {$offset}"; $stmt = $pdo->prepare($sql); $stmt->execute($params); json_response(true, $stmt->fetchAll());
}
function get_recipe(PDO $pdo, int $id): void {
    $stmt = $pdo->prepare("SELECT r.*,u.username,c.name category_name,cu.name cuisine_name,COALESCE(rs.average_rating,0) average_rating,COALESCE(rs.rating_count,0) rating_count FROM recipes r JOIN users u ON u.id=r.user_id LEFT JOIN categories c ON c.id=r.category_id LEFT JOIN cuisines cu ON cu.id=r.cuisine_id LEFT JOIN (SELECT recipe_id,ROUND(AVG(rating),1) average_rating,COUNT(*) rating_count FROM recipe_ratings GROUP BY recipe_id) rs ON rs.recipe_id=r.id WHERE r.id=?"); $stmt->execute([$id]); $recipe = $stmt->fetch();
    if (!$recipe || ($recipe['status'] !== 'active' && (int) ($_SESSION['user_id'] ?? 0) !== (int) ($recipe['user_id'] ?? 0) && ($_SESSION['role'] ?? '') !== 'admin')) json_response(false, null, 'Recipe not found', 404);
    foreach (['ingredients' => 'recipe_ingredients', 'steps' => 'recipe_steps', 'images' => 'recipe_images'] as $key => $table) {
        $orderBy = $key === 'steps' ? 'step_number' : ($key === 'images' ? 'sort_order' : 'id');
        $q = $pdo->prepare("SELECT * FROM {$table} WHERE recipe_id=? ORDER BY {$orderBy}");
        $q->execute([$id]); $recipe[$key] = $q->fetchAll();
    }
    $comments = $pdo->prepare('SELECT rc.id,rc.body,rc.created_at,rc.updated_at,u.username,u.id user_id FROM recipe_comments rc JOIN users u ON u.id=rc.user_id WHERE rc.recipe_id=? ORDER BY rc.created_at DESC');
    $comments->execute([$id]); $recipe['comments'] = $comments->fetchAll();
    $recipe['my_rating'] = null;
    if (!empty($_SESSION['user_id'])) { $rating = $pdo->prepare('SELECT rating FROM recipe_ratings WHERE recipe_id=? AND user_id=?'); $rating->execute([$id, $_SESSION['user_id']]); $recipe['my_rating'] = $rating->fetchColumn() ?: null; }
    json_response(true, $recipe);
}
function list_metadata(PDO $pdo, string $type): void {
    $table = $type === 'categories' ? 'categories' : 'cuisines';
    json_response(true, $pdo->query("SELECT id,name FROM {$table} ORDER BY name")->fetchAll());
}
function assert_active_recipe(PDO $pdo, int $id): void {
    $stmt = $pdo->prepare("SELECT id FROM recipes WHERE id=? AND status='active'"); $stmt->execute([$id]);
    if (!$stmt->fetch()) json_response(false, null, 'Recipe not found', 404);
}
function rate_recipe(PDO $pdo, int $id): void {
    $userId = require_login(); require_csrf(); assert_active_recipe($pdo, $id); $rating = (int) (input()['rating'] ?? 0);
    if ($rating < 1 || $rating > 5) json_response(false, null, 'Rating must be between 1 and 5', 422);
    $upsert = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'pgsql'
        ? 'INSERT INTO recipe_ratings (recipe_id,user_id,rating) VALUES (?,?,?) ON CONFLICT (recipe_id,user_id) DO UPDATE SET rating=EXCLUDED.rating,updated_at=CURRENT_TIMESTAMP'
        : 'INSERT INTO recipe_ratings (recipe_id,user_id,rating) VALUES (?,?,?) ON DUPLICATE KEY UPDATE rating=VALUES(rating),updated_at=CURRENT_TIMESTAMP';
    $pdo->prepare($upsert)->execute([$id,$userId,$rating]);
    $summary = $pdo->prepare('SELECT ROUND(AVG(rating),1) average_rating,COUNT(*) rating_count FROM recipe_ratings WHERE recipe_id=?'); $summary->execute([$id]);
    json_response(true, $summary->fetch(), 'Rating saved');
}
function add_comment(PDO $pdo, int $id): void {
    $userId = require_login(); require_csrf(); assert_active_recipe($pdo, $id); $body = trim(input()['body'] ?? '');
    if ($body === '' || mb_strlen($body) > 1000) json_response(false, null, 'Comment must be between 1 and 1000 characters', 422);
    $commentId = insert_and_get_id(
        $pdo,
        'INSERT INTO recipe_comments (recipe_id,user_id,body) VALUES (?,?,?)',
        [$id, $userId, $body]
    );
    $comment = $pdo->prepare('SELECT rc.id,rc.body,rc.created_at,rc.updated_at,u.username,u.id user_id FROM recipe_comments rc JOIN users u ON u.id=rc.user_id WHERE rc.id=?'); $comment->execute([$commentId]);
    json_response(true, $comment->fetch(), 'Comment added', 201);
}
function delete_recipe(PDO $pdo, int $id): void {
    require_csrf(); require_recipe_owner($pdo, $id); $imgs = $pdo->prepare('SELECT image_path FROM recipe_images WHERE recipe_id=?'); $imgs->execute([$id]); $paths = $imgs->fetchAll(PDO::FETCH_COLUMN);
    $pdo->prepare('DELETE FROM recipes WHERE id=?')->execute([$id]); foreach ($paths as $path) delete_image_file($path); json_response(true, null, 'Recipe deleted');
}
function toggle_save(PDO $pdo, int $id): void {
    $uid = require_login(); require_csrf(); $exists = $pdo->prepare("SELECT 1 FROM recipes WHERE id=? AND status='active'"); $exists->execute([$id]); if (!$exists->fetch()) json_response(false, null, 'Recipe not found', 404);
    $check = $pdo->prepare('SELECT 1 FROM saved_recipes WHERE user_id=? AND recipe_id=?'); $check->execute([$uid, $id]);
    if ($check->fetch()) { $pdo->prepare('DELETE FROM saved_recipes WHERE user_id=? AND recipe_id=?')->execute([$uid, $id]); json_response(true, ['saved' => false]); }
    $pdo->prepare('INSERT INTO saved_recipes (user_id,recipe_id) VALUES (?,?)')->execute([$uid, $id]); json_response(true, ['saved' => true]);
}
function my_saved(PDO $pdo): void {
    $uid = require_login(); $stmt = $pdo->prepare("SELECT r.id,r.title,r.description,u.username,(SELECT image_path FROM recipe_images WHERE recipe_id=r.id ORDER BY is_cover DESC,sort_order LIMIT 1) AS cover FROM saved_recipes s JOIN recipes r ON r.id=s.recipe_id JOIN users u ON u.id=r.user_id WHERE s.user_id=? AND r.status='active' ORDER BY s.saved_at DESC"); $stmt->execute([$uid]); json_response(true, $stmt->fetchAll());
}
