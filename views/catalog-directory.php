<?php
$sections = [
    'main' => ['Main Dish', ['main dish', 'main course'], 'Hearty meals and everyday favorites for lunch, dinner, and family meals.'],
    'soup' => ['Soup', ['soup'], 'Comforting bowls, rich stews, and warm soups for rainy days.'],
    'appetizer' => ['Appetizer', ['appetizer', 'snack'], 'Start the meal with small bites, party favorites, and extra-crispy snacks.'],
    'dessert' => ['Dessert', ['dessert'], 'Sweet favorites for celebrations, afternoon merienda, or a late-night craving.'],
    'drinks' => ['Drinks', ['drink', 'beverage'], 'Cool off with shakes, juices, and refreshing drinks.'],
];
?>
<main class="dish-directory" data-section-slider aria-label="Recipe directory">
  <nav class="container section-slider-nav" aria-label="Browse dish types">
    <button type="button" class="carousel-button section-slider-prev" aria-label="Previous dish type" hidden>‹</button>
    <div class="section-slider-links">
      <a href="#intro" data-section-target>Overview</a>
      <?php foreach ($sections as $key => [$label]): ?>
        <a href="#<?= e($key) ?>" data-section-target><?= e($label) ?></a>
      <?php endforeach; ?>
    </div>
    <button type="button" class="carousel-button section-slider-next" aria-label="Next dish type" hidden>›</button>
  </nav>
  <div class="section-slider-viewport">
    <div class="section-slider-track">
      <section class="section-slider-panel" id="intro" aria-labelledby="directory-intro-title">
        <div class="container directory-intro">
          <h1 id="directory-intro-title" tabindex="-1">Find your next favorite dish, one craving at a time.</h1>
          <a class="button" href="<?= url('/catalog') ?>">All recipes</a>
        </div>
      </section>
      <?php foreach ($sections as $key => [$label, $names, $description]): ?>
        <?php
        $match = null;
        foreach ($filters['category'] as $option) {
            if (in_array(rtrim(strtolower($option['name']), 's'), $names, true)) {
                $match = (int) $option['id'];
                break;
            }
        }
        $destination = $match ? '/catalog?category=' . $match : '/catalog?search=' . rawurlencode($label);
        ?>
        <section class="section-slider-panel directory-dish" id="<?= e($key) ?>" aria-labelledby="<?= e($key) ?>-title">
          <div class="container directory-dish-content">
            <img src="<?= url('/assets/images/dish-' . $key . '.webp') ?>" width="274" height="369" alt="" loading="lazy">
            <div>
              <h2 id="<?= e($key) ?>-title" tabindex="-1"><?= e($label) ?></h2>
              <p><?= e($description) ?></p>
              <a class="button" href="<?= e(url($destination)) ?>">Explore <?= e($label) ?></a>
            </div>
          </div>
        </section>
      <?php endforeach; ?>
    </div>
  </div>
  <span class="carousel-announcement" role="status"></span>
</main>
<script src="<?= url('/assets/js/section-slider.js') ?>" defer></script>
