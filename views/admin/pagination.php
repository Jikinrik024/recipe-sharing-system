<?php if ($results['page'] > 1 || $results['has_more']): ?>
  <nav class="section-links admin-pagination" aria-label="Results pages">
    <?php if ($results['page'] > 1): ?>
      <a href="<?= e(url('/admin/' . $adminSection . '?' . http_build_query($query + ['page' => $results['page'] - 1]))) ?>">Previous</a>
    <?php endif; ?>
    <span>Page <?= $results['page'] ?></span>
    <?php if ($results['has_more']): ?>
      <a href="<?= e(url('/admin/' . $adminSection . '?' . http_build_query($query + ['page' => $results['page'] + 1]))) ?>">Next</a>
    <?php endif; ?>
  </nav>
<?php endif; ?>
