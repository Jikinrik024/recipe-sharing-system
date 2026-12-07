<nav class="section-links admin-navigation" aria-label="Admin navigation">
  <?php foreach (['users' => 'Users and verification', 'recipes' => 'Recipe moderation', 'deletions' => 'Removal requests'] as $section => $label): ?>
    <a href="<?= url('/admin/' . $section) ?>" <?= $adminSection === $section ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
  <?php endforeach; ?>
</nav>
