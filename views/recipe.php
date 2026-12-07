<main class="recipe-page">
  <div class="page-band">
    <div class="container">
      <span id="recipeCategory">Recipe</span>
      <a id="recipeFilter" href="<?= url('/catalog?filters=1') ?>">Filter <span aria-hidden="true">⌄</span></a>
    </div>
  </div>
  <div class="container detail recipe-detail">
    <a class="back-link" href="<?= url('/catalog') ?>"><span aria-hidden="true">←</span> Back to browsing</a>
    <div id="recipe"></div>
  </div>
</main>
<script src="<?= url('/assets/js/recipe.js') ?>" defer></script>
