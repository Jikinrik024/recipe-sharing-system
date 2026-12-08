<?php
$editing = $options['editing'] ?? false;
$recipeId = $editing ? filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : null;
$recipeStatus = $recipeId ? owned_recipe_status($pdo, $recipeId, $user['id']) : false;
if ($editing && ($recipeStatus === false || !in_array($recipeStatus, EDITABLE_RECIPE_STATUSES, true))):
    http_response_code($recipeStatus === false ? 404 : 409);
?>
<main class="container">
  <section class="form">
    <h1><?= $recipeStatus === false ? 'Recipe not found' : 'Recipe under moderation' ?></h1>
    <a class="button" href="<?= url('/my-recipes') ?>">My Recipes</a>
  </section>
</main>
<?php elseif ($user['email_verified_at'] === null): ?>
<main class="container">
  <section class="form">
    <h1>Verify your email to submit recipes</h1>
    <p>Open Account to add your email or resend the verification link.</p>
    <a class="button" href="<?= url('/account') ?>">Account</a>
  </section>
</main>
<?php else: ?>
<main>
  <div class="page-band"><div class="container"><?= $editing ? 'Edit Recipe' : 'Upload' ?></div></div>
  <div class="container upload-workspace">
  <a class="back-link" href="<?= url('/my-recipes') ?>"><span aria-hidden="true">←</span> Back to profile</a>
  <form id="recipeForm" class="form upload-form" enctype="multipart/form-data" data-recipe-id="<?= $recipeId ?? '' ?>">
    <div class="recipe-photo-picker">
    <label class="upload-image"><span aria-hidden="true">＋</span> Insert picture
      <input name="images" type="file" accept="image/jpeg,image/png,image/webp" multiple>
    </label>
    <div id="selectedRecipeImages" class="recipe-photo-previews"></div>
    </div>
    <div class="upload-fields">
    <h1><?= $editing ? 'Edit recipe' : 'Add a recipe' ?></h1>
    <?php if ($editing): ?>
      <p>Saving changes sends this recipe back for approval.</p>
    <?php endif; ?>
    <p id="recipeFormError" class="error" role="alert"></p>
    <h2>Basic Recipe Info</h2>
    <label>Title<input name="title" maxlength="150" required></label>
    <label>Description<textarea name="description" rows="3"></textarea></label>
    <h2>Category &amp; Filter Tags</h2>
    <div class="form-row">
      <label>
        Dish type
        <select name="category_id" id="category">
          <option value="">Select dish type</option>
        </select>
      </label>
      <label>
        Cuisine
        <select name="cuisine_id" id="cuisine">
          <option value="">Select cuisine</option>
        </select>
      </label>
      <label>
        Difficulty
        <select name="difficulty">
          <option value="easy">Easy</option>
          <option value="medium">Medium</option>
          <option value="hard">Hard</option>
        </select>
      </label>
    </div>
    <div class="form-row">
      <label>Prep minutes<input name="prep_time" type="number" min="0" value="0"></label>
      <label>Cook minutes<input name="cook_time" type="number" min="0" value="0"></label>
      <label>Servings<input name="servings" type="number" min="1" value="1"></label>
    </div>
    <label>
      Taste
      <select name="taste">
        <option value="">Choose a primary taste (optional)</option>
        <?php foreach (RECIPE_TASTES as $taste => $label): ?>
          <option value="<?= e($taste) ?>"><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <?php if ($editing): ?>
      <div id="existingRecipeImages" class="recipe-photo-previews"></div>
    <?php endif; ?>
    <h2>Ingredients</h2>
    <div id="ingredients"></div>
    <button type="button" id="addIngredient">Add ingredient</button>
    <?php if (recipe_materials_available($pdo)): ?>
      <label>Materials (optional)
        <textarea name="materials" rows="3" maxlength="2000" placeholder="One item per line"></textarea>
      </label>
    <?php endif; ?>
    <h2>Steps</h2>
    <div id="steps"></div>
    <button type="button" id="addStep">Add step</button>
    <p><button id="submitRecipe" disabled><?= $editing ? 'Save changes for approval' : 'Submit for approval' ?></button></p>
    </div>
  </form>
  </div>
</main>
<script src="<?= url('/assets/js/recipe-form.js') ?>" defer></script>
<?php endif; ?>
