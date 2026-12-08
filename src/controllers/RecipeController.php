<?php
const RECIPE_TASTES = ['sweet' => 'Sweet', 'savory' => 'Savory', 'sour' => 'Sour', 'spicy' => 'Spicy'];

const EDITABLE_RECIPE_STATUSES = ['active', 'pending_approval', 'hidden', 'rejected'];

const MAX_COMMENT_REPLY_DEPTH = 5;

function owned_recipe_status(PDO $pdo, int $id, int $userId, bool $lock = false): string|false {
    $sql = 'SELECT status FROM recipes WHERE id = ? AND user_id = ?';
    if ($lock) $sql .= ' FOR UPDATE';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id, $userId]);
    return $stmt->fetchColumn();
}

function verified_recipe_author(PDO $pdo, int $userId): bool {
    $stmt = $pdo->prepare("SELECT id FROM users WHERE id = ? AND email <> '' AND email_verified_at IS NOT NULL AND suspended_at IS NULL FOR UPDATE");
    $stmt->execute([$userId]);
    return $stmt->fetchColumn() !== false;
}

function recipe_materials_available(PDO $pdo): bool {
    $schema = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'pgsql' ? 'current_schema()' : 'database()';
    return (bool) $pdo->query("SELECT 1 FROM information_schema.columns
                              WHERE table_schema = {$schema} AND table_name = 'recipes' AND column_name = 'materials'")->fetchColumn();
}

function recipe_form_fields(): array {
    $title = is_string($_POST['title'] ?? null) ? trim($_POST['title']) : '';
    if ($title === '' || mb_strlen($title) > 150) {
        json_response(false, null, 'Enter a recipe title of up to 150 characters', 422);
    }
    $taste = $_POST['taste'] ?? '';
    if (!is_string($taste) || ($taste !== '' && !isset(RECIPE_TASTES[$taste]))) {
        json_response(false, null, 'Select a valid taste', 422);
    }
    return [
        $title,
        is_string($_POST['description'] ?? null) ? trim($_POST['description']) : '',
        ($_POST['category_id'] ?? '') ?: null,
        ($_POST['cuisine_id'] ?? '') ?: null,
        max(0, (int) ($_POST['prep_time'] ?? 0)),
        max(0, (int) ($_POST['cook_time'] ?? 0)),
        max(1, (int) ($_POST['servings'] ?? 1)),
        in_array($_POST['difficulty'] ?? '', ['easy', 'medium', 'hard'], true) ? $_POST['difficulty'] : 'easy',
        $taste === '' ? null : $taste,
    ];
}

function recipe_form_rows(string $field, array $columns): array {
    $json = $_POST[$field] ?? '[]';
    $rows = is_string($json) ? json_decode($json, true) : null;
    if (!is_array($rows) || !array_is_list($rows)) {
        json_response(false, null, 'Invalid ' . $field . ' list', 422);
    }

    $result = [];
    foreach ($rows as $row) {
        if (!is_array($row)) json_response(false, null, 'Invalid ' . $field . ' entry', 422);
        $values = [];
        foreach ($columns as $column) {
            $value = $row[$column] ?? '';
            if (!is_scalar($value)) json_response(false, null, 'Invalid ' . $field . ' entry', 422);
            $values[] = trim((string) $value);
        }
        if ($values[0] !== '') $result[] = $values;
    }
    return $result;
}

function create_recipe(PDO $pdo): void {
    save_recipe($pdo, null);
}

function edit_recipe(PDO $pdo, int $id): void {
    save_recipe($pdo, $id);
}

function save_recipe(PDO $pdo, ?int $id): void {
    $userId = require_login();
    require_csrf();
    $fields = recipe_form_fields();
    $materials = null;
    $hasMaterials = array_key_exists('materials', $_POST);
    if ($hasMaterials) {
        $value = $_POST['materials'];
        if (!is_string($value) || mb_strlen($value) > 2000 || str_contains($value, "\0")) {
            json_response(false, null, 'Enter up to 2,000 characters of materials', 422);
        }
        $materials = trim($value);
        if (!recipe_materials_available($pdo)) {
            if ($materials !== '') json_response(false, null, 'Materials are not available yet', 409);
            $hasMaterials = false;
        }
    }
    $ingredients = recipe_form_rows('ingredients', ['name', 'quantity', 'unit']);
    $steps = recipe_form_rows('steps', ['instruction', 'id']);
    $removedIds = array_filter((array) ($_POST['remove_images'] ?? []), 'is_string');
    $newPaths = [];
    $stepImages = [];

    try {
        $pdo->beginTransaction();
        if (!verified_recipe_author($pdo, $userId)) {
            $pdo->rollBack();
            json_response(false, null, 'Verify your email in Account before submitting recipe changes', 403);
        }
        if ($id === null) {
            $recipeId = insert_and_get_id(
                $pdo,
                'INSERT INTO recipes (user_id,title,description,category_id,cuisine_id,prep_time,cook_time,servings,difficulty,taste) VALUES (?,?,?,?,?,?,?,?,?,?)',
                [$userId, ...$fields]
            );
        } else {
            $recipeId = $id;
            $status = owned_recipe_status($pdo, $recipeId, $userId, true);
            if ($status === false || !in_array($status, EDITABLE_RECIPE_STATUSES, true)) {
                $pdo->rollBack();
                if ($status === false) json_response(false, null, 'Recipe not found', 404);
                json_response(false, null, 'This recipe is under moderation and cannot be edited', 409);
            }
            $pdo->prepare("UPDATE recipes SET title=?,description=?,category_id=?,cuisine_id=?,prep_time=?,cook_time=?,servings=?,difficulty=?,taste=?,status='pending_approval',revision=revision+1,rejection_reason=NULL WHERE id=?")
                ->execute([...$fields, $recipeId]);
            $stepPaths = $pdo->prepare('SELECT id, image_path FROM recipe_steps WHERE recipe_id = ? AND image_path IS NOT NULL');
            $stepPaths->execute([$recipeId]);
            $stepImages = $stepPaths->fetchAll(PDO::FETCH_KEY_PAIR);
            $pdo->prepare('DELETE FROM recipe_ingredients WHERE recipe_id = ?')->execute([$recipeId]);
            $pdo->prepare('DELETE FROM recipe_steps WHERE recipe_id = ?')->execute([$recipeId]);
        }

        if ($hasMaterials) {
            $pdo->prepare('UPDATE recipes SET materials = ? WHERE id = ?')
                ->execute([$materials === '' ? null : $materials, $recipeId]);
        }

        $insertIngredient = $pdo->prepare('INSERT INTO recipe_ingredients (recipe_id,name,quantity,unit) VALUES (?,?,?,?)');
        foreach ($ingredients as $ingredient) {
            $insertIngredient->execute([$recipeId, ...$ingredient]);
        }
        $insertStep = $pdo->prepare('INSERT INTO recipe_steps (recipe_id,step_number,instruction,image_path) VALUES (?,?,?,?)');
        foreach ($steps as $index => [$instruction, $stepId]) {
            $insertStep->execute([$recipeId, $index + 1, $instruction, $stepImages[$stepId] ?? null]);
        }
        $removedPaths = update_recipe_images($pdo, $recipeId, $userId, $removedIds, $newPaths);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        foreach ($newPaths as $path) delete_image_file($path);
        error_log('Could not save recipe: ' . $e->getMessage());
        $message = $e instanceof PDOException ? 'Check the recipe fields and try again.' : $e->getMessage();
        json_response(false, null, 'Could not save recipe. ' . $message, 400);
    }

    foreach ($removedPaths as $path) delete_image_file($path);
    json_response(true, ['id' => $recipeId], 'Recipe submitted for approval', $id === null ? 201 : 200);
}

function update_recipe_images(PDO $pdo, int $recipeId, int $userId, array $removedIds, array &$newPaths): array {
    $files = normalise_uploads('images');
    if (!$files && !$removedIds) return [];

    $images = $pdo->prepare('SELECT id, image_path FROM recipe_images WHERE recipe_id = ?');
    $images->execute([$recipeId]);
    $delete = $pdo->prepare('DELETE FROM recipe_images WHERE recipe_id = ? AND id = ?');
    $removedPaths = [];
    foreach ($images->fetchAll() as $image) {
        if (!in_array((string) $image['id'], $removedIds, true)) continue;
        $delete->execute([$recipeId, $image['id']]);
        $removedPaths[] = $image['image_path'];
    }

    $order = $pdo->prepare('SELECT COALESCE(MAX(sort_order), -1) FROM recipe_images WHERE recipe_id = ?');
    $order->execute([$recipeId]);
    $nextOrder = (int) $order->fetchColumn() + 1;
    $insert = $pdo->prepare('INSERT INTO recipe_images (recipe_id,image_path,is_cover,sort_order) VALUES (?,?,FALSE,?)');
    foreach ($files as $file) {
        $path = save_image($file, $userId, $recipeId);
        $newPaths[] = $path;
        $insert->execute([$recipeId, $path, $nextOrder++]);
    }

    $cover = $pdo->prepare('SELECT id FROM recipe_images WHERE recipe_id = ? ORDER BY is_cover DESC, sort_order, id LIMIT 1');
    $cover->execute([$recipeId]);
    $coverId = $cover->fetchColumn();
    if ($coverId !== false) {
        $pdo->prepare('UPDATE recipe_images SET is_cover = TRUE WHERE id = ?')->execute([$coverId]);
    }
    return $removedPaths;
}

function normalise_uploads(string $key): array {
    if (empty($_FILES[$key]['name'])) return []; $result = [];
    foreach ((array) $_FILES[$key]['name'] as $i => $name) $result[] = ['name' => $name, 'error' => $_FILES[$key]['error'][$i], 'size' => $_FILES[$key]['size'][$i], 'tmp_name' => $_FILES[$key]['tmp_name'][$i]];
    return $result;
}
function public_recipe_author(PDO $pdo, string $username): ?array {
    $query = $pdo->prepare('SELECT id, username FROM users WHERE username=?');
    $query->execute([$username]);
    return $query->fetch() ?: null;
}

function catalog_page(PDO $pdo, array $query, bool $withPagination, ?int $authorId = null): array {
    $limit = 12;
    $requestedPage = $query['page'] ?? '1';
    $maxOffsetPage = intdiv(PHP_INT_MAX, $limit);
    $number = is_numeric($requestedPage) ? (float) $requestedPage : 1;
    $page = $number >= $maxOffsetPage ? $maxOffsetPage : (int) max(1, $number);
    $offset = ($page - 1) * $limit;
    $fetchLimit = $withPagination ? $limit + 1 : $limit;
    $search = is_string($query['search'] ?? null) ? trim($query['search']) : '';
    $category = (int) ($query['category'] ?? 0);
    $cuisine = (int) ($query['cuisine'] ?? 0);
    $minRating = min(5, max(0, (int) ($query['min_rating'] ?? 0)));
    $sortByRating = ($query['sort'] ?? '') === 'rating';

    $filters = "r.status = 'active'";
    $params = [];
    if ($authorId !== null) {
        $filters .= ' AND r.user_id = :author_id';
        $params[':author_id'] = $authorId;
    }
    if ($search !== '') {
        $filters .= ' AND (r.title LIKE :title OR r.description LIKE :description)';
        $params[':title'] = $params[':description'] = '%' . $search . '%';
    }
    if ($category) {
        $filters .= ' AND r.category_id = :category';
        $params[':category'] = $category;
    }
    if ($cuisine) {
        $filters .= ' AND r.cuisine_id = :cuisine';
        $params[':cuisine'] = $cuisine;
    }
    $requestedTastes = array_filter((array) ($query['taste'] ?? []), 'is_string');
    $tastes = array_values(array_intersect(array_keys(RECIPE_TASTES), $requestedTastes));
    if ($tastes) {
        $placeholders = [];
        foreach ($tastes as $index => $taste) {
            $placeholder = ':taste' . $index;
            $placeholders[] = $placeholder;
            $params[$placeholder] = $taste;
        }
        $filters .= ' AND r.taste IN (' . implode(', ', $placeholders) . ')';
    }

    $newest = 'r.created_at DESC, r.id DESC';
    $pagination = "LIMIT {$fetchLimit} OFFSET {$offset}";
    if ($minRating || $sortByRating) {
        $recipes = 'recipes r';
        $ratingsJoin = 'LEFT JOIN (
            SELECT recipe_id, ROUND(AVG(rating), 1) AS average_rating, COUNT(*) AS rating_count
            FROM recipe_ratings GROUP BY recipe_id
        ) rs ON rs.recipe_id = r.id';
        $average = 'COALESCE(rs.average_rating, 0)';
        $ratingCount = 'COALESCE(rs.rating_count, 0)';
        if ($minRating) {
            $filters .= " AND {$average} >= :min_rating";
            $params[':min_rating'] = $minRating;
        }
        $order = $sortByRating ? "{$average} DESC, {$ratingCount} DESC, {$newest}" : $newest;
        $tail = "WHERE {$filters} ORDER BY {$order} {$pagination}";
    } else {
        // Page first so rating and cover lookups run only for recipes we return.
        $recipes = "(
            SELECT r.id, r.title, r.description, r.prep_time, r.cook_time, r.difficulty,
                   r.user_id, r.category_id, r.cuisine_id, r.created_at
            FROM recipes r
            WHERE {$filters}
            ORDER BY {$newest} {$pagination}
        ) r";
        $ratingsJoin = '';
        $average = 'COALESCE((SELECT ROUND(AVG(rating), 1) FROM recipe_ratings WHERE recipe_id = r.id), 0)';
        $ratingCount = '(SELECT COUNT(*) FROM recipe_ratings WHERE recipe_id = r.id)';
        $tail = "ORDER BY {$newest}";
    }

    $sql = "SELECT r.id, r.title, r.description, r.prep_time, r.cook_time, r.difficulty,
                   u.username, c.name AS category_name, cu.name AS cuisine_name,
                   {$average} AS average_rating, {$ratingCount} AS rating_count,
                   (SELECT image_path FROM recipe_images WHERE recipe_id = r.id
                    ORDER BY is_cover DESC, sort_order LIMIT 1) AS cover
            FROM {$recipes}
            JOIN users u ON u.id = r.user_id
            LEFT JOIN categories c ON c.id = r.category_id
            LEFT JOIN cuisines cu ON cu.id = r.cuisine_id
            {$ratingsJoin}
            {$tail}";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $results = $stmt->fetchAll();
    if ($withPagination) {
        if (!$results && $page > 1) {
            // Count only when an entered page is out of range. Regular browsing keeps the existing query.
            $countJoin = $minRating ? $ratingsJoin : '';
            $count = $pdo->prepare("SELECT COUNT(*) FROM recipes r {$countJoin} WHERE {$filters}");
            $count->execute($params);
            $total = (int) $count->fetchColumn();
            $lastPage = $total ? intdiv($total - 1, $limit) + 1 : 1;
            if ($lastPage < $page) {
                $query['page'] = $lastPage;
                return catalog_page($pdo, $query, true, $authorId);
            }
        }
        return [
            'page' => $page,
            'recipes' => array_slice($results, 0, $limit),
            'has_more' => count($results) > $limit,
        ];
    }
    return $results;
}

function list_recipes(PDO $pdo): void {
    $paged = ($_GET['with_pagination'] ?? '') === '1';
    $data = timed('catalog', fn () => catalog_page($pdo, $_GET, $paged));
    if (!$paged) json_response(true, $data);

    $body = json_body(true, $data, '');
    $tag = '"' . hash('sha256', $body) . '"';
    header('ETag: ' . $tag);
    finish_response();
    if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $tag) {
        http_response_code(304);
    } else {
        echo $body;
    }
    exit;
}

function catalog_filters(PDO $pdo): array {
    $rows = $pdo->query("SELECT 'category' AS kind, id, name FROM categories
                         UNION ALL SELECT 'cuisine' AS kind, id, name FROM cuisines
                         ORDER BY kind, name")->fetchAll();
    $filters = ['category' => [], 'cuisine' => []];
    foreach ($rows as $row) $filters[$row['kind']][] = $row;
    return $filters;
}

function load_recipe(PDO $pdo, int $id): ?array {
    $recipe = timed('recipe', function () use ($pdo, $id) {
        $stmt = $pdo->prepare("SELECT r.*,u.username,c.name category_name,cu.name cuisine_name,COALESCE(rs.average_rating,0) average_rating,COALESCE(rs.rating_count,0) rating_count FROM recipes r LEFT JOIN users u ON u.id=r.user_id LEFT JOIN categories c ON c.id=r.category_id LEFT JOIN cuisines cu ON cu.id=r.cuisine_id LEFT JOIN (SELECT recipe_id,ROUND(AVG(rating),1) average_rating,COUNT(*) rating_count FROM recipe_ratings GROUP BY recipe_id) rs ON rs.recipe_id=r.id WHERE r.id=?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    });
    if (!$recipe) return null;
    $isAdmin = ($_SESSION['role'] ?? '') === 'admin';
    $isOwner = $recipe['user_id'] !== null && (int) ($_SESSION['user_id'] ?? 0) === (int) $recipe['user_id'];
    if ($recipe['deleted_owner_id'] !== null ? !$isAdmin : ($recipe['status'] !== 'active' && !$isOwner && !$isAdmin)) return null;
    foreach (['ingredients' => 'recipe_ingredients', 'steps' => 'recipe_steps', 'images' => 'recipe_images'] as $key => $table) {
        $orderBy = $key === 'steps' ? 'step_number' : ($key === 'images' ? 'sort_order' : 'id');
        $q = $pdo->prepare("SELECT * FROM {$table} WHERE recipe_id=? ORDER BY {$orderBy}");
        $q->execute([$id]); $recipe[$key] = $q->fetchAll();
    }
    $recipe['comments'] = timed('comments', fn () => recipe_comments($pdo, $id));
    $recipe['my_rating'] = null;
    $recipe['is_saved'] = false;
    if (!empty($_SESSION['user_id'])) {
        $rating = $pdo->prepare('SELECT rating FROM recipe_ratings WHERE recipe_id=? AND user_id=?');
        $rating->execute([$id, $_SESSION['user_id']]);
        $recipe['my_rating'] = $rating->fetchColumn() ?: null;
        if ($recipe['status'] === 'active') {
            $saved = $pdo->prepare('SELECT 1 FROM saved_recipes WHERE recipe_id=? AND user_id=?');
            $saved->execute([$id, $_SESSION['user_id']]);
            $recipe['is_saved'] = $saved->fetchColumn() !== false;
        }
    }
    return $recipe;
}

function get_recipe(PDO $pdo, int $id): void {
    $recipe = load_recipe($pdo, $id);
    if (!$recipe) json_response(false, null, 'Recipe not found', 404);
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
function recipe_comments(PDO $pdo, int $recipeId, ?int $commentId = null): array {
    $sql = 'SELECT rc.id, rc.parent_id, rc.body, rc.created_at, rc.updated_at, rc.deleted_at, u.username, u.id user_id
            FROM recipe_comments rc JOIN users u ON u.id=rc.user_id WHERE rc.recipe_id=?';
    $params = [$recipeId];
    if ($commentId !== null) {
        $sql .= ' AND rc.id=?';
        $params[] = $commentId;
    }
    $stmt = $pdo->prepare($sql . ' ORDER BY rc.created_at DESC, rc.id DESC');
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function add_comment(PDO $pdo, int $id): void {
    $userId = require_login();
    require_csrf();
    assert_active_recipe($pdo, $id);
    $data = input();
    $body = is_string($data['body'] ?? null) ? trim($data['body']) : '';
    if ($body === '' || mb_strlen($body) > 1000) json_response(false, null, 'Comment must be between 1 and 1000 characters', 422);

    $parentId = filter_var($data['parent_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (isset($data['parent_id']) && !$parentId) json_response(false, null, 'Invalid parent comment', 422);

    if ($parentId) $pdo->beginTransaction();
    try {
        if ($parentId) {
            $parent = $pdo->prepare('SELECT id FROM recipe_comments WHERE id=? AND recipe_id=? AND deleted_at IS NULL FOR UPDATE');
            $parent->execute([$parentId, $id]);
            if (!$parent->fetchColumn()) {
                $pdo->rollBack();
                json_response(false, null, 'Comment not found', 404);
            }

            // A root has depth 0. Inspect only enough ancestors to decide if another level fits.
            $depth = $pdo->prepare('WITH RECURSIVE ancestors (id, parent_id, depth) AS (
                SELECT id, parent_id, 0 FROM recipe_comments WHERE id=?
                UNION ALL
                SELECT rc.id, rc.parent_id, ancestors.depth + 1
                FROM ancestors JOIN recipe_comments rc ON rc.id=ancestors.parent_id
                WHERE ancestors.depth < ?
            ) SELECT MAX(depth) FROM ancestors');
            $depth->execute([$parentId, MAX_COMMENT_REPLY_DEPTH]);
            if ((int) $depth->fetchColumn() >= MAX_COMMENT_REPLY_DEPTH) {
                $pdo->rollBack();
                json_response(false, null, 'Replies can be nested up to ' . MAX_COMMENT_REPLY_DEPTH . ' levels.', 422);
            }
        }
        $commentId = insert_and_get_id(
            $pdo,
            'INSERT INTO recipe_comments (recipe_id,user_id,body,parent_id) VALUES (?,?,?,?)',
            [$id, $userId, $body, $parentId ?: null]
        );
        $comment = recipe_comments($pdo, $id, $commentId)[0];
        if ($parentId) $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $error;
    }
    json_response(true, $comment, 'Comment added', 201);
}

function report_content(PDO $pdo, string $type, ?int $targetId = null, ?int $recipeId = null): void {
    $reporterId = require_login();
    require_csrf();
    $value = input()['reason'] ?? null;
    $reason = is_string($value) ? trim($value) : '';
    if ($reason === '' || mb_strlen($reason) > 500 || str_contains($reason, "\0")) {
        json_response(false, null, 'Enter a report reason of up to 500 characters', 422);
    }

    if ($recipeId !== null) assert_active_recipe($pdo, $recipeId);
    if ($type === 'comment') {
        $comment = $pdo->prepare('SELECT id FROM recipe_comments WHERE recipe_id=? AND id=? AND deleted_at IS NULL');
        $comment->execute([$recipeId, $targetId]);
        if (!$comment->fetchColumn()) json_response(false, null, 'Comment not found', 404);
    }
    if ($type === 'user') {
        if ($targetId === $reporterId) json_response(false, null, 'Use Report a concern for help with your own account', 422);
        $user = $pdo->prepare('SELECT id FROM users WHERE id=?');
        $user->execute([$targetId]);
        if (!$user->fetchColumn()) json_response(false, null, 'User not found', 404);
    }

    $sql = 'INSERT INTO content_reports (recipe_id, reporter_id, target_type, target_id, reason) VALUES (?,?,?,?,?)';
    $sql .= $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'pgsql'
        ? ' ON CONFLICT (reporter_id, target_type, target_id) DO NOTHING'
        : ' ON DUPLICATE KEY UPDATE id=content_reports.id';
    $pdo->prepare($sql)->execute([$recipeId, $reporterId, $type, $targetId, $reason]);
    json_response(true, null, 'Report received');
}

function delete_comment(PDO $pdo, int $recipeId, int $commentId): void {
    $userId = require_login();
    require_csrf();
    assert_active_recipe($pdo, $recipeId);
    $ownerId = ($_SESSION['role'] ?? '') === 'admin' ? null : $userId;
    if (!soft_delete_comment($pdo, $recipeId, $commentId, $ownerId)) {
        json_response(false, null, 'Comment not found', 404);
    }
    json_response(true, null, 'Comment deleted');
}

function soft_delete_comment(PDO $pdo, int $recipeId, int $commentId, ?int $ownerId = null): bool {
    $sql = "UPDATE recipe_comments SET body='', deleted_at=CURRENT_TIMESTAMP, updated_at=CURRENT_TIMESTAMP
            WHERE id=? AND recipe_id=? AND deleted_at IS NULL";
    $params = [$commentId, $recipeId];
    if ($ownerId !== null) {
        $sql .= ' AND user_id=?';
        $params[] = $ownerId;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->rowCount() > 0;
}

function delete_recipe(PDO $pdo, int $id): void {
    $userId = require_login();
    require_csrf();
    $pdo->beginTransaction();
    try {
        $status = owned_recipe_status($pdo, $id, $userId, true);
        if ($status === false || $status === 'pending_deletion') {
            $pdo->rollBack();
            if ($status === false) json_response(false, null, 'Recipe not found', 404);
            json_response(false, null, 'Respond to the removal request or wait for its decision before deleting the recipe', 409);
        }
        $images = $pdo->prepare('SELECT image_path FROM recipe_images WHERE recipe_id=?');
        $images->execute([$id]);
        $paths = $images->fetchAll(PDO::FETCH_COLUMN);
        $pdo->prepare('DELETE FROM recipes WHERE id=? AND user_id=?')->execute([$id, $userId]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    foreach ($paths as $path) delete_image_file($path);
    json_response(true, null, 'Recipe deleted');
}

function set_recipe_visibility(PDO $pdo, int $id): void {
    $userId = require_login();
    require_csrf();
    $visible = input()['visible'] ?? null;
    if (!is_bool($visible)) json_response(false, null, 'Choose whether to show or hide the recipe', 422);

    $pdo->beginTransaction();
    try {
        if ($visible && !verified_recipe_author($pdo, $userId)) {
            $pdo->rollBack();
            json_response(false, null, 'Verify your email in Account before showing this recipe', 403);
        }
        $status = owned_recipe_status($pdo, $id, $userId, true);
        if ($status !== 'active' && $status !== 'hidden') {
            $pdo->rollBack();
            if ($status === false) json_response(false, null, 'Recipe not found', 404);
            json_response(false, null, 'Only approved recipes can be shown or hidden', 409);
        }
        $newStatus = $visible ? 'active' : 'hidden';
        if ($status !== $newStatus) {
            $pdo->prepare('UPDATE recipes SET status=? WHERE id=? AND user_id=?')->execute([$newStatus, $id, $userId]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    json_response(true, ['status' => $newStatus]);
}

function owned_recipes(PDO $pdo, int $userId): array {
    $stmt = $pdo->prepare("SELECT r.id, r.title, r.status, r.rejection_reason, d.id AS request_id,
                                  d.reason AS removal_reason, d.status AS request_status, d.resolution_note
                           FROM recipes r
                           LEFT JOIN deletion_requests d ON r.status IN ('pending_deletion','active','hidden','removed') AND d.id=(
                               SELECT MAX(dr.id) FROM deletion_requests dr WHERE dr.recipe_id=r.id
                           )
                           WHERE r.user_id=? ORDER BY r.created_at DESC, r.id DESC");
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}
function toggle_save(PDO $pdo, int $id): void {
    $userId = require_login();
    require_csrf();
    $pdo->beginTransaction();
    try {
        $recipe = $pdo->prepare("SELECT id FROM recipes WHERE id=? AND status='active' FOR UPDATE");
        $recipe->execute([$id]);
        if ($recipe->fetchColumn() === false) {
            $pdo->rollBack();
            json_response(false, null, 'Recipe not found', 404);
        }
        $delete = $pdo->prepare('DELETE FROM saved_recipes WHERE user_id=? AND recipe_id=?');
        $delete->execute([$userId, $id]);
        $saved = $delete->rowCount() === 0;
        if ($saved) {
            $pdo->prepare('INSERT INTO saved_recipes (user_id,recipe_id) VALUES (?,?)')->execute([$userId, $id]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    json_response(true, ['saved' => $saved]);
}
function my_saved(PDO $pdo): void {
    $uid = require_login(); $stmt = $pdo->prepare("SELECT r.id,r.title,r.description,u.username,(SELECT image_path FROM recipe_images WHERE recipe_id=r.id ORDER BY is_cover DESC,sort_order LIMIT 1) AS cover FROM saved_recipes s JOIN recipes r ON r.id=s.recipe_id JOIN users u ON u.id=r.user_id WHERE s.user_id=? AND r.status='active' ORDER BY s.saved_at DESC"); $stmt->execute([$uid]); json_response(true, $stmt->fetchAll());
}

function remove_saved_recipe(PDO $pdo, int $id): void {
    $userId = require_login();
    require_csrf();
    $pdo->prepare('DELETE FROM saved_recipes WHERE user_id=? AND recipe_id=?')->execute([$userId, $id]);
    json_response(true, ['saved' => false]);
}
