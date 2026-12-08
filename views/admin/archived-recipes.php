<?php
$adminSection = 'archived-recipes';
$ownerId = filter_var($_GET['owner'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
$query = $ownerId === null ? [] : ['owner' => $ownerId];
$results = admin_archived_recipes_page($pdo, $ownerId);
?>
<main id="adminWorkspace" class="container">
  <section class="hero">
    <div>
      <p class="eyebrow">Admin area</p>
      <h1>Archived recipes</h1>
    </div>
  </section>
  <?php require __DIR__ . '/navigation.php'; ?>
  <p id="adminNotice" role="status"></p>
  <?php if ($ownerId !== null): ?>
    <a class="back-link" href="<?= e(url('/admin/archived-recipes')) ?>">All deleted accounts with recipes</a>
    <h2>Deleted account #<?= $ownerId ?></h2>
    <?php if ($results['items'] || $results['page'] > 1): ?>
      <form class="recipe-actions" data-admin-path="/admin/archived-recipes/<?= $ownerId ?>/clear">
        <button class="danger" data-confirm="Permanently clear all archived recipes and uploaded photos for this deleted account?">Clear recipes</button>
      </form>
    <?php endif; ?>
  <?php endif; ?>
  <?php if (!$results['items']): ?><p>No archived recipes on this page.</p><?php endif; ?>
  <div class="admin-list">
    <?php foreach ($results['items'] as $item): ?>
      <article class="moderation-card">
        <?php if ($ownerId === null): ?>
          <h2><a href="<?= e(url('/admin/archived-recipes?owner=' . (int) $item['deleted_owner_id'])) ?>">Deleted account #<?= (int) $item['deleted_owner_id'] ?></a></h2>
          <p><?= (int) $item['recipe_count'] ?> archived <?= (int) $item['recipe_count'] === 1 ? 'recipe' : 'recipes' ?></p>
        <?php else: ?>
          <h2><a href="<?= e(url('/recipe?id=' . (int) $item['id'])) ?>"><?= e($item['title']) ?></a></h2>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
  </div>
  <?php require __DIR__ . '/pagination.php'; ?>
</main>
<script src="<?= e(url('/assets/js/admin.js')) ?>" defer></script>
