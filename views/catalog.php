<?php
$filters = timed('filters', fn () => catalog_filters($pdo));
if (($_GET['directory'] ?? '') === '1') {
    require __DIR__ . '/catalog-directory.php';
    return;
}
$search = is_string($_GET['search'] ?? null) ? trim($_GET['search']) : '';
$category = is_string($_GET['category'] ?? null) ? (int) $_GET['category'] : 0;
$catalog = timed('catalog', fn () => catalog_page($pdo, ['search' => $search, 'category' => $category], true));
$categoryName = 'Recipe Catalog';
foreach ($filters['category'] as $option) {
    if ((int) $option['id'] === $category) $categoryName = $option['name'];
}
$featured = null;
foreach ($catalog['recipes'] as $listing) {
    if (!empty($listing['cover'])) {
        $featured = $listing;
        break;
    }
}
?>
<main class="catalog-view">
  <div class="page-band">
    <div class="container"><h1 id="catalogHeading"><?= e($categoryName) ?></h1><a href="<?= url('/catalog?directory=1') ?>">Dish Types</a></div>
  </div>
  <div class="container catalog-content">
    <details class="catalog-filter-panel" <?= $search !== '' ? 'open' : '' ?>>
      <summary>Filters</summary><form id="catalogFilters" role="search" aria-label="Filter recipes">
    <div class="filters">
      <label>Search <input class="search" name="search" type="search" placeholder="Search recipes" value="<?= e($search) ?>"></label>
      <label>Dish type
        <select name="category">
          <option value="">All dish types</option>
          <?php foreach ($filters['category'] as $option): ?>
            <option value="<?= (int) $option['id'] ?>" <?= (int) $option['id'] === $category ? 'selected' : '' ?>><?= e($option['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Cuisine
        <select name="cuisine">
          <option value="">All cuisines</option>
          <?php foreach ($filters['cuisine'] as $option): ?>
            <option value="<?= (int) $option['id'] ?>"><?= e($option['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Minimum rating
        <select name="min_rating">
          <option value="">Any rating</option>
          <option value="4">4★ &amp; up</option>
          <option value="3">3★ &amp; up</option>
          <option value="2">2★ &amp; up</option>
          <option value="1">1★ &amp; up</option>
        </select>
      </label>
      <label>Sort by
        <select name="sort">
          <option value="recent">Newest</option>
          <option value="rating">Top rated</option>
        </select>
      </label>
    </div>
    <fieldset class="taste-filters">
      <legend>Taste</legend>
      <?php foreach (RECIPE_TASTES as $taste => $label): ?>
        <label><input type="checkbox" name="taste[]" value="<?= e($taste) ?>"> <?= e($label) ?></label>
      <?php endforeach; ?>
    </fieldset>
      </form>
    </details>
    <div id="catalogFeatured" class="featured-recipe" <?= $featured ? '' : 'hidden' ?>>
      <?php if ($featured): ?>
        <?php $cover = $featured['cover']; if (!preg_match('~^https?://~i', $cover)) $cover = url('/' . $cover); ?>
        <a href="<?= url('/recipe?id=' . (int) $featured['id']) ?>">
          <img src="<?= e($cover) ?>" alt="" decoding="async">
          <span><small>★ Featured Recipe</small><strong><?= e($featured['title']) ?></strong><small>View Recipe →</small></span>
        </a>
      <?php endif; ?>
    </div>
  <p id="catalogError" class="error" role="alert"></p>
  <section aria-labelledby="catalogResultsHeading">
    <h2 id="catalogResultsHeading">Recipes</h2>
    <p id="catalogStatus" role="status"><?= $catalog['recipes'] ? 'Page 1' : 'No recipes match these filters.' ?></p>
    <div id="catalogGrid" data-save-data="<?= strtolower($_SERVER['HTTP_SAVE_DATA'] ?? '') === 'on' ? 'on' : 'off' ?>" class="recipe-grid catalog-grid">
      <?php foreach ($catalog['recipes'] as $index => $listing): ?>
        <?php require __DIR__ . '/catalog-card.php'; ?>
      <?php endforeach; ?>
    </div>
    <nav id="catalogPages" class="catalog-pages" aria-label="Recipe pages" <?= $catalog['has_more'] ? '' : 'hidden' ?>>
      <button id="catalogPrevious" type="button" disabled>Previous</button>
      <button id="catalogNext" type="button" <?= $catalog['has_more'] ? '' : 'disabled' ?>>Next</button>
    </nav>
  </section>
  </div>
</main>
<script src="<?= url('/assets/js/catalog.js') ?>" defer></script>
