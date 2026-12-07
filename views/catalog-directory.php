<?php
$sections = [
    'main' => ['Main Dish', ['main dish', 'main course'], 'Hearty meals and everyday favorites for lunch, dinner, and family meals.'],
    'soup' => ['Soup', ['soup'], 'Comforting bowls, rich stews, and warm soups for rainy days.'],
    'appetizer' => ['Appetizer', ['appetizer', 'snack'], 'Start the meal with small bites, party favorites, and extra-crispy snacks.'],
    'dessert' => ['Dessert', ['dessert'], 'Sweet favorites for celebrations, afternoon merienda, or a late-night craving.'],
    'drinks' => ['Drinks', ['drink', 'beverage'], 'Cool off with shakes, juices, and refreshing drinks.'],
];
?>
<main class="dish-directory">
  <section class="container directory-intro">
    <h1>Find your next favorite dish, one craving at a time.</h1>
    <nav class="directory-links" aria-label="Dish types">
      <a class="button" href="<?= url('/catalog') ?>">All</a>
      <?php foreach ($sections as $key => [$label]): ?>
        <a class="button" href="#<?= e($key) ?>"><?= e($label) ?></a>
      <?php endforeach; ?>
    </nav>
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
    <section class="directory-dish" id="<?= e($key) ?>">
      <div class="container directory-dish-content">
        <img src="<?= url('/assets/images/dish-' . $key . '.webp') ?>" width="274" height="369" alt="" loading="lazy">
        <div>
          <h2><?= e($label) ?></h2>
          <p><?= e($description) ?></p>
          <a class="button" href="<?= e(url($destination)) ?>">Explore <?= e($label) ?></a>
        </div>
      </div>
    </section>
  <?php endforeach; ?>
</main>
