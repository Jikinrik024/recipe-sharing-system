<?php
$adminSection = 'recipes';
$statuses = admin_recipe_statuses();
$statusOptions = ['all' => 'All statuses'] + $statuses;
$query = [
    'q' => admin_search(),
    'status' => admin_filter('status', array_keys($statusOptions), 'all'),
];
$results = admin_recipes_page($pdo, $query['q'], $query['status']);
$removalReasons = removal_reason_options();
?>
<main id="adminWorkspace" class="container">
  <section class="hero">
    <div>
      <p class="eyebrow">Admin area</p>
      <h1>Recipe moderation</h1>
    </div>
  </section>
  <?php require __DIR__ . '/navigation.php'; ?>
  <form class="admin-filters" method="get" action="<?= url('/admin/recipes') ?>" role="search">
    <label>Search recipes <input type="search" name="q" value="<?= e($query['q']) ?>" placeholder="Title or author" maxlength="100"></label>
    <label>Recipe status
      <select name="status">
        <?php foreach ($statusOptions as $value => $label): ?>
          <option value="<?= e($value) ?>" <?= $value === $query['status'] ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <button>Filter recipes</button>
  </form>
  <p id="adminNotice" role="status"></p>
  <?php if (!$results['items']): ?><p>No recipes match these filters.</p><?php endif; ?>
  <div class="admin-list">
    <?php foreach ($results['items'] as $recipe): ?>
      <?php $id = (int) $recipe['id']; ?>
      <article class="moderation-card">
        <h2><a href="<?= url('/recipe?id=' . $id) ?>"><?= e($recipe['title']) ?></a></h2>
        <p class="meta"><?= e($statuses[$recipe['status']]) ?> · <?= e($recipe['username']) ?></p>
        <?php if ($recipe['description']): ?><p><?= e($recipe['description']) ?></p><?php endif; ?>
        <?php if ($recipe['rejection_reason']): ?><p><?= e($recipe['rejection_reason']) ?></p><?php endif; ?>
        <?php if ($recipe['status'] === 'pending_approval'):
            $secondsRemaining = (int) ceil((float) $recipe['review_seconds_remaining']);
            $overdue = $secondsRemaining <= 0;
            $dueSoon = $secondsRemaining <= RECIPE_REVIEW_REMINDER_HOURS * 3600;
        ?>
          <p class="review-deadline<?= $overdue ? ' review-overdue' : '' ?><?= !$overdue && $dueSoon ? ' review-due-soon' : '' ?>">
            <?php if ($overdue): ?>
              <?= $secondsRemaining === 0 ? 'Review deadline reached' : 'Review overdue by ' . e(recipe_review_duration(abs($secondsRemaining))) ?>
            <?php else: ?>
              Review due in <?= e(recipe_review_duration($secondsRemaining)) ?>
            <?php endif; ?>
          </p>
          <div class="admin-decisions">
            <form class="recipe-actions" data-admin-path="/admin/recipes/<?= $id ?>/approve">
              <input type="hidden" name="revision" value="<?= (int) $recipe['revision'] ?>">
              <button>Approve and publish</button>
            </form>
            <details>
              <summary>Reject submission</summary>
              <form data-admin-path="/admin/recipes/<?= $id ?>/reject">
                <input type="hidden" name="revision" value="<?= (int) $recipe['revision'] ?>">
                <label>Reason for the author<textarea name="reason" rows="2" maxlength="500" required></textarea></label>
                <button>Reject recipe</button>
              </form>
            </details>
          </div>
        <?php elseif (in_array($recipe['status'], ['active', 'hidden'], true)): ?>
          <details>
            <summary>Request removal</summary>
            <form data-admin-path="/admin/recipes/<?= $id ?>/request-removal">
              <label>Reason
                <select name="reason_code" required>
                  <?php foreach ($removalReasons as $code => $label): ?>
                    <option value="<?= e($code) ?>"><?= e($label) ?></option>
                  <?php endforeach; ?>
                </select>
              </label>
              <label>Details<textarea name="details" rows="2" maxlength="400" placeholder="Required for Other policy violation"></textarea></label>
              <button>Request removal</button>
            </form>
          </details>
        <?php elseif ($recipe['status'] === 'pending_deletion'): ?>
          <a href="<?= url('/admin/deletions') ?>">Review removal requests</a>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
  </div>
  <?php require __DIR__ . '/pagination.php'; ?>
</main>
<script src="<?= url('/assets/js/admin.js') ?>" defer></script>
