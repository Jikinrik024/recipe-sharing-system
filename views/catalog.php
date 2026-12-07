<?php
$catalog = timed('catalog', fn () => catalog_page($pdo, [], true));
$filters = timed('filters', fn () => catalog_filters($pdo));
?>
<main class="container">
  <section class="hero">
    <div class="intro">
      <h1>Recipe catalog</h1>
      <p>Browse by dish type, then narrow by cuisine, or start with a cuisine you like.</p>
    </div>
  </section>
  <form id="catalogFilters" role="search" aria-label="Filter recipes">
    <div class="filters">
      <label>Search <input class="search" name="search" type="search" placeholder="Search recipes"></label>
      <label>Dish type
        <select name="category">
          <option value="">All dish types</option>
          <?php foreach ($filters['category'] as $option): ?>
            <option value="<?= (int) $option['id'] ?>"><?= e($option['name']) ?></option>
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
</main>
<script src="<?= url('/assets/js/catalog.js') ?>" defer></script>
