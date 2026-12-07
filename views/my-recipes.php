<?php
$recipes = owned_recipes($pdo, $user['id']);
$statusLabels = [
    'active' => 'Published',
    'pending_approval' => 'Awaiting approval',
    'hidden' => 'Hidden',
    'rejected' => 'Rejected',
    'pending_deletion' => 'Pending removal',
    'removed' => 'Removed',
];
?>
<main>
  <div class="page-band"><div class="container">Profile</div></div>
  <div class="container profile-workspace">
    <?php require __DIR__ . '/profile-intro.php'; ?>
    <a class="create-tile" href="<?= url('/create') ?>"><span aria-hidden="true">＋</span> Upload new recipe</a>
  <p id="manageRecipeError" class="error" role="alert"></p>
  <div class="managed-recipes" id="managedRecipes">
    <?php if (!$recipes): ?>
      <p>You haven’t submitted any recipes yet.</p>
    <?php endif; ?>
    <?php foreach ($recipes as $recipe): ?>
      <?php
      $id = (int) $recipe['id'];
      $status = $recipe['status'];
      $verified = $user['email_verified_at'] !== null;
      ?>
      <article class="managed-recipe" data-recipe-id="<?= $id ?>">
        <h2><a href="<?= url('/recipe?id=' . $id) ?>"><?= e($recipe['title']) ?></a></h2>
        <p class="meta"><?= e($statusLabels[$status] ?? $status) ?></p>
        <?php if ($recipe['rejection_reason']): ?>
          <p class="approval-notice"><strong>Rejection reason</strong> <?= e($recipe['rejection_reason']) ?></p>
        <?php endif; ?>
        <div class="recipe-actions">
          <a href="<?= url('/recipe?id=' . $id) ?>">View recipe</a>
          <?php if ($verified && in_array($status, EDITABLE_RECIPE_STATUSES, true)): ?>
            <a href="<?= url('/recipe/edit?id=' . $id) ?>">Edit recipe</a>
          <?php endif; ?>
          <?php if ($status === 'active'): ?>
            <button type="button" data-recipe-action="hide">Hide recipe</button>
          <?php elseif ($status === 'hidden' && $verified): ?>
            <button type="button" data-recipe-action="show">Show recipe</button>
          <?php endif; ?>
          <?php if (!$verified && in_array($status, EDITABLE_RECIPE_STATUSES, true)): ?>
            <a href="<?= url('/account') ?>">Verify email to manage publishing</a>
          <?php endif; ?>
          <?php if ($status !== 'pending_deletion'): ?>
            <button type="button" class="danger" data-recipe-action="delete">Delete recipe</button>
          <?php endif; ?>
        </div>
        <?php if ($recipe['request_id']): ?>
          <section class="recipe-removal">
            <h3>Removal request</h3>
            <p><?= e($recipe['removal_reason']) ?></p>
            <?php if ($recipe['request_status'] === 'pending'): ?>
              <form class="removal-form" data-request-id="<?= (int) $recipe['request_id'] ?>">
                <label>Appeal message<textarea name="message" maxlength="1000" rows="2"></textarea></label>
                <div class="recipe-actions">
                  <button name="choice" value="appeal">Send appeal</button>
                  <button name="choice" value="accept">Accept removal</button>
                </div>
              </form>
            <?php elseif ($recipe['request_status'] === 'appealed'): ?>
              <p>Your appeal has been submitted.</p>
            <?php elseif ($recipe['request_status'] === 'rejected'): ?>
              <p>The removal request was dismissed.</p>
            <?php elseif ($recipe['request_status'] === 'finalized'): ?>
              <p>The removal request was upheld.</p>
            <?php endif; ?>
            <?php if ($recipe['resolution_note']): ?>
              <p><strong>Decision note</strong> <?= e($recipe['resolution_note']) ?></p>
            <?php endif; ?>
          </section>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
  </div>
  </div>
</main>
<script src="<?= url('/assets/js/my-recipes.js') ?>" defer></script>
