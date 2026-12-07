<?php
$filters = timed('filters', fn () => catalog_filters($pdo));
if (($_GET['directory'] ?? '') === '1') {
    require __DIR__ . '/catalog-directory.php';
    return;
}
$search = is_string($_GET['search'] ?? null) ? trim($_GET['search']) : '';
$category = is_string($_GET['category'] ?? null) ? (int) $_GET['category'] : 0;
$pageJumpParams = array_filter(['search' => $search, 'category' => $category], static fn ($value) => $value !== '' && $value !== 0);
$pageJumpAction = url('/catalog');
$catalog = timed('catalog', fn () => catalog_page($pdo, $pageJumpParams + ['page' => $_GET['page'] ?? 1], true));
$page = $catalog['page'];
$categoryName = 'Recipe Catalog';
foreach ($filters['category'] as $option) {
    if ((int) $option['id'] === $category) $categoryName = $option['name'];
}
$featured = $page === 1
    ? array_slice(array_values(array_filter($catalog['recipes'], fn (array $recipe) => !empty($recipe['cover']))), 0, 5)
    : [];
?>
<main class="catalog-view">
  <div class="page-band">
    <div class="container"><h1 id="catalogHeading"><?= e($categoryName) ?></h1><a href="<?= url('/catalog?directory=1') ?>">Dish Types</a></div>
  </div>
  <div class="container catalog-content">
    <details class="catalog-filter-panel" <?= $search !== '' || ($_GET['filters'] ?? '') === '1' ? 'open' : '' ?>>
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
    <section id="catalogFeatured" class="featured-recipe" aria-label="Featured recipes" aria-roledescription="carousel"
      <?= $featured ? '' : 'hidden' ?> <?= count($featured) > 1 ? 'data-carousel-multiple' : '' ?>>
      <button class="carousel-button carousel-previous" type="button" aria-label="Previous featured recipe" data-carousel-step="-1" disabled>
        <span aria-hidden="true">‹</span>
      </button>
      <div class="carousel-viewport">
        <div class="carousel-track" aria-live="off">
          <?php foreach ($featured as $index => $recipe): ?>
            <?php $cover = $recipe['cover']; if (!preg_match('~^https?://~i', $cover)) $cover = url('/' . $cover); ?>
            <div class="carousel-slide" role="group" aria-roledescription="slide" aria-label="<?= $index + 1 ?> of <?= count($featured) ?>"
              <?= $index === 0 ? '' : 'aria-hidden="true" inert' ?>>
              <a href="<?= url('/recipe?id=' . (int) $recipe['id']) ?>">
                <img <?= $index === 0 ? 'src' : 'loading="lazy" data-src' ?>="<?= e($cover) ?>" alt="" decoding="async">
                <span><small>★ Featured Recipe</small><strong><?= e($recipe['title']) ?></strong><small>View Recipe →</small></span>
              </a>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
      <button class="carousel-button carousel-next" type="button" aria-label="Next featured recipe" data-carousel-step="1" disabled>
        <span aria-hidden="true">›</span>
      </button>
      <button class="carousel-button carousel-playback" type="button" aria-label="Pause featured recipes" data-carousel-playback disabled>
        <span aria-hidden="true">Ⅱ</span>
      </button>
      <span class="carousel-announcement" role="status"></span>
    </section>
  <p id="catalogError" class="error" role="alert"></p>
  <section aria-labelledby="catalogResultsHeading">
    <h2 id="catalogResultsHeading">Recipes</h2>
    <p id="catalogStatus" role="status"<?= $catalog['recipes'] ? ' class="catalog-page-announcement"' : '' ?>><?= $catalog['recipes'] ? 'Page ' . $page : 'No recipes match these filters.' ?></p>
    <div id="catalogGrid" data-save-data="<?= strtolower($_SERVER['HTTP_SAVE_DATA'] ?? '') === 'on' ? 'on' : 'off' ?>" class="recipe-grid catalog-grid">
      <?php foreach ($catalog['recipes'] as $index => $listing): ?>
        <?php require __DIR__ . '/catalog-card.php'; ?>
      <?php endforeach; ?>
    </div>
    <nav id="catalogPages" class="catalog-pages" aria-label="Recipe pages" <?= $page === 1 && !$catalog['has_more'] ? 'hidden' : '' ?>>
      <button id="catalogPrevious" class="page-previous" type="button" <?= $page === 1 ? 'disabled' : '' ?>>Previous</button>
      <?php require __DIR__ . '/page-jump.php'; ?>
      <button id="catalogNext" class="page-next" type="button" <?= $catalog['has_more'] ? '' : 'disabled' ?>>Next</button>
    </nav>
  </section>
  </div>
</main>
<script src="<?= url('/assets/js/catalog.js') ?>" defer></script>
