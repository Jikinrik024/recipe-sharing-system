<?php
$recipeId = $_GET['id'] ?? '';
$id = is_string($recipeId) && ctype_digit($recipeId) ? (int) $recipeId : 0;
$recipe = $id ? load_recipe(database(), $id) : null;
if ($recipe) {
    $title = $recipe['title'];
    $minutes = (int) $recipe['prep_time'] + (int) $recipe['cook_time'];
    $summary = implode(" \u{00B7} ", array_filter([$recipe['cuisine_name'], $recipe['taste'], $minutes ? $minutes . ' min' : '']));
    $notice = match ($recipe['status']) {
        'pending_approval' => 'This recipe is awaiting admin approval before appearing in the catalog.',
        'hidden' => 'This recipe is hidden from the catalog.',
        'rejected' => 'Submission rejected. ' . ($recipe['rejection_reason'] ?? ''),
        default => '',
    };
    $ingredients = array_map(static fn ($row) => implode(' ', array_filter([$row['quantity'], $row['unit'], $row['name']])), $recipe['ingredients']);
    $materials = array_values(array_filter(array_map('trim', preg_split('/\r\n?|\n/', $recipe['materials'] ?? '')), static fn ($line) => $line !== ''));
    $sections = ['ingredients' => ['Ingredients', 'ul', $ingredients, 'No ingredients listed for this recipe.']];
    if ($materials) $sections['materials'] = ['Materials', 'ul', $materials, ''];
    $sections['instructions'] = ['Instructions', 'ol', array_column($recipe['steps'], 'instruction'), 'No instructions listed for this recipe.'];
    $detailData = array_intersect_key($recipe, array_flip(['id', 'user_id', 'status', 'my_rating', 'average_rating', 'rating_count', 'is_saved', 'comments']));
    $detailData['max_reply_depth'] = MAX_COMMENT_REPLY_DEPTH;
} else {
    http_response_code(404);
    $title = 'Recipe not found';
}
?>
<main class="recipe-page">
  <div class="page-band">
    <div class="container">
      <span id="recipeCategory"><?= e($recipe['category_name'] ?? 'Recipe') ?></span>
      <a id="recipeFilter" href="<?= e(url('/catalog?filters=1' . (!empty($recipe['category_id']) ? '&category=' . (int) $recipe['category_id'] : ''))) ?>">Filter <span aria-hidden="true">&#8964;</span></a>
    </div>
  </div>
  <div class="container detail recipe-detail">
    <a class="back-link" href="<?= url('/catalog') ?>"><span aria-hidden="true">&#8592;</span> Back to browsing</a>
    <div id="recipe">
      <?php if (!$recipe): ?>
        <h1>Recipe not found</h1>
      <?php else: ?>
        <div class="recipe-layout<?= $recipe['images'] ? '' : ' recipe-without-image' ?>">
          <div class="recipe-media">
            <?php if ($recipe['images']): ?>
              <div class="gallery">
                <?php foreach ($recipe['images'] as $index => $image):
                    $path = $image['image_path'];
                    if (!preg_match('~^https?://~i', $path)) $path = url('/' . $path);
                    $alt = $title . ($index ? ' (photo ' . ($index + 1) . ')' : '');
                ?>
                  <img src="<?= e($path) ?>" alt="<?= e($alt) ?>" loading="<?= $index ? 'lazy' : 'eager' ?>" decoding="async">
                <?php endforeach ?>
              </div>
            <?php endif ?>
            <?php if ($recipe['deleted_owner_id'] !== null): ?>
              <p class="recipe-author">Archived from deleted account #<?= (int) $recipe['deleted_owner_id'] ?></p>
            <?php else: ?>
              <p class="recipe-author">By <a class="author-link" href="<?= e(author_url($recipe['username'])) ?>">@<?= e($recipe['username']) ?></a></p>
            <?php endif; ?>
          </div>
          <div>
            <div class="recipe-heading">
              <div class="recipe-heading-main">
                <div class="recipe-title-line"><h1><?= e($title) ?></h1></div>
                <?php if ($summary !== ''): ?><p class="recipe-summary"><?= e($summary) ?></p><?php endif ?>
              </div>
            </div>
            <?php if ($notice !== ''): ?><p class="approval-notice"><?= e($notice) ?></p><?php endif ?>
            <?php if (!empty($recipe['description'])): ?><p class="recipe-description"><?= e($recipe['description']) ?></p><?php endif ?>
            <div>
              <div class="recipe-tabs" role="tablist" aria-label="Recipe details">
                <?php foreach ($sections as $sectionId => [$label]): ?>
                  <button type="button" id="recipe-tab-<?= $sectionId ?>" role="tab" aria-controls="<?= $sectionId ?>" aria-selected="<?= $sectionId === 'ingredients' ? 'true' : 'false' ?>" tabindex="<?= $sectionId === 'ingredients' ? '0' : '-1' ?>"><?= $label ?></button>
                <?php endforeach ?>
              </div>
              <?php foreach ($sections as $sectionId => [$label, $list, $items, $empty]): ?>
                <div class="recipe-tab-panel" id="<?= $sectionId ?>" role="tabpanel" aria-labelledby="recipe-tab-<?= $sectionId ?>" tabindex="0"<?= $sectionId === 'ingredients' ? '' : ' hidden' ?>>
                  <?php if ($items): ?>
                    <<?= $list ?>><?php foreach ($items as $item): ?><li><?= e($item) ?></li><?php endforeach ?></<?= $list ?>>
                  <?php else: ?>
                    <p><?= e($empty) ?></p>
                  <?php endif ?>
                </div>
              <?php endforeach ?>
            </div>
          </div>
        </div>
        <script type="application/json" id="recipe-data"><?= json_encode($detailData, JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) ?></script>
      <?php endif ?>
    </div>
  </div>
</main>
<?php if ($recipe): ?>
  <script src="<?= url('/assets/js/recipe.js') ?>" defer></script>
<?php endif ?>
