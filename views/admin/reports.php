<?php
$adminSection = 'reports';
$query = [];
$results = admin_reports_page($pdo);
?>
<main id="adminWorkspace" class="container">
  <section class="hero">
    <div>
      <p class="eyebrow">Admin area</p>
      <h1>Content reports</h1>
    </div>
  </section>
  <?php require __DIR__ . '/navigation.php'; ?>
  <p id="adminNotice" role="status"></p>
  <?php if (!$results['items']): ?><p>No reports awaiting review.</p><?php endif; ?>
  <div class="admin-list">
    <?php foreach ($results['items'] as $report): ?>
      <article class="moderation-card">
        <h2><?= e(match ($report['target_type']) {
            'comment' => 'Comment report', 'user' => 'User report', 'concern' => 'General concern', default => 'Recipe report',
        }) ?></h2>
        <?php if ($report['recipe_id'] !== null): ?>
          <p><a href="<?= e(url('/recipe?id=' . (int) $report['recipe_id'])) ?>"><?= e($report['title']) ?></a></p>
        <?php elseif ($report['target_type'] === 'user'): ?>
          <?php if ($report['reported_username'] !== null): ?>
            <p><a href="<?= e(author_url($report['reported_username'])) ?>">@<?= e($report['reported_username']) ?></a></p>
            <p><a href="<?= e(url('/admin/users?' . http_build_query(['q' => $report['reported_username']]))) ?>">Open user management</a></p>
          <?php else: ?><p>User unavailable</p><?php endif; ?>
        <?php endif; ?>
        <?php if ($report['target_type'] === 'comment'): ?>
          <p><strong>Comment</strong> <?= $report['body'] !== null && !$report['deleted_at'] ? e($report['body']) : 'Comment unavailable' ?></p>
        <?php elseif ($report['target_type'] === 'recipe'): ?>
          <p><a href="<?= e(url('/admin/recipes?' . http_build_query(['q' => $report['title']]))) ?>">Open recipe moderation</a></p>
        <?php endif; ?>
        <p><strong>Reason</strong> <?= e($report['reason']) ?></p>
        <p class="meta">Reported by @<?= e($report['username']) ?> on <?= e($report['created_at']) ?></p>
        <form class="recipe-actions" data-admin-path="/admin/reports/<?= (int) $report['id'] ?>/review">
          <button name="decision" value="reviewed">Mark reviewed</button>
          <?php if ($report['target_type'] === 'comment' && $report['body'] !== null && !$report['deleted_at']): ?>
            <button name="decision" value="delete-comment" class="danger" data-confirm="Are you sure you want to delete this comment?">Delete comment</button>
          <?php endif; ?>
        </form>
      </article>
    <?php endforeach; ?>
  </div>
  <?php require __DIR__ . '/pagination.php'; ?>
</main>
<script src="<?= url('/assets/js/admin.js') ?>" defer></script>
