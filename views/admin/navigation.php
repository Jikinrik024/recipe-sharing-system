<?php
$reviewReminders = admin_recipe_review_reminders($pdo);
$overdueReviews = (int) $reviewReminders['overdue'];
$dueSoonReviews = (int) $reviewReminders['due_soon'];
?>
<nav class="section-links admin-navigation" aria-label="Admin navigation">
  <?php foreach (['users' => 'Users and verification', 'recipes' => 'Recipe moderation', 'deletions' => 'Removal requests', 'reports' => 'Content reports', 'archived-recipes' => 'Archived recipes'] as $section => $label): ?>
    <a href="<?= url('/admin/' . $section) ?>" <?= $adminSection === $section ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
  <?php endforeach; ?>
</nav>
<?php if ($overdueReviews || $dueSoonReviews): ?>
  <aside class="approval-notice review-reminder<?= $overdueReviews ? ' review-overdue' : '' ?>" aria-label="Recipe approval reminder">
    <p><strong>Recipe approval reminder</strong></p>
    <?php if ($overdueReviews): ?>
      <p><?= $overdueReviews ?> <?= $overdueReviews === 1 ? 'recipe has' : 'recipes have' ?> passed the <?= RECIPE_REVIEW_HOURS ?>-hour review deadline.</p>
    <?php endif; ?>
    <?php if ($dueSoonReviews): ?>
      <p><?= $dueSoonReviews ?> <?= $dueSoonReviews === 1 ? 'recipe is' : 'recipes are' ?> due for review within <?= RECIPE_REVIEW_REMINDER_HOURS ?> hours.</p>
    <?php endif; ?>
    <a href="<?= url('/admin/recipes?status=pending_approval') ?>">Review pending recipes</a>
  </aside>
<?php endif; ?>
