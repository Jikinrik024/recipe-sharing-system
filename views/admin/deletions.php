<?php
$adminSection = 'deletions';
$statuses = ['pending' => 'Awaiting owner response', 'appealed' => 'Appealed', 'accepted' => 'Accepted by owner', 'finalized' => 'Removal upheld', 'rejected' => 'Removal dismissed'];
$statusOptions = ['open' => 'Open requests', 'all' => 'All requests'] + $statuses;
$query = ['status' => admin_filter('status', array_keys($statusOptions), 'open')];
$results = admin_removals_page($pdo, $query['status']);
?>
<main id="adminWorkspace" class="container">
  <section class="hero">
    <div>
      <p class="eyebrow">Admin area</p>
      <h1>Removal requests</h1>
    </div>
  </section>
  <?php require __DIR__ . '/navigation.php'; ?>
  <form class="admin-filters" method="get" action="<?= url('/admin/deletions') ?>">
    <label>Request status
      <select name="status">
        <?php foreach ($statusOptions as $value => $label): ?>
          <option value="<?= e($value) ?>" <?= $value === $query['status'] ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <button>Filter requests</button>
  </form>
  <p id="adminNotice" role="status"></p>
  <?php if (!$results['items']): ?><p>No removal requests match this filter.</p><?php endif; ?>
  <div class="admin-list">
    <?php foreach ($results['items'] as $request): ?>
      <article class="moderation-card">
        <h2><a href="<?= url('/recipe?id=' . (int) $request['recipe_id']) ?>"><?= e($request['title']) ?></a></h2>
        <p class="meta"><?= e($statuses[$request['status']]) ?> · <?= e($request['owner_name']) ?></p>
        <p><strong>Removal reason</strong> <?= e($request['reason']) ?></p>
        <p>Requested by <?= e($request['admin_name']) ?></p>
        <?php if ($request['owner_response']): ?>
          <p class="admin-note"><strong>Owner appeal</strong> <?= e($request['owner_response']) ?></p>
        <?php endif; ?>
        <?php if ($request['resolution_note']): ?>
          <p class="admin-note"><strong>Decision note</strong> <?= e($request['resolution_note']) ?></p>
        <?php endif; ?>
        <?php if (in_array($request['status'], ['pending', 'appealed'], true) && $request['recipe_status'] === 'pending_deletion'): ?>
          <form data-admin-path="/admin/deletion-requests/<?= (int) $request['id'] ?>/resolve">
            <label>Decision note<textarea name="note" rows="2" maxlength="500" placeholder="Optional note for the owner"></textarea></label>
            <div class="recipe-actions">
              <button name="decision" value="restore"><?= $request['previous_status'] === 'hidden' ? 'Dismiss and keep hidden' : 'Dismiss and restore' ?></button>
              <button name="decision" value="remove" class="danger" data-confirm="Are you sure you want to uphold removal of this recipe?">Uphold removal</button>
            </div>
          </form>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
  </div>
  <?php require __DIR__ . '/pagination.php'; ?>
</main>
<script src="<?= url('/assets/js/admin.js') ?>" defer></script>
